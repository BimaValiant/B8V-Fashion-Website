<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StyleHintLook;
use App\Support\Catalog;
use App\Support\ImageUpload;
use App\Support\StyleHint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StyleHintController extends Controller
{
    public function index(Request $request): View
    {
        Catalog::ensureDatabaseSeeded();
        StyleHint::ensureDatabaseSeeded();

        $categories = collect(StyleHint::categories())->except('semua')->all();
        $requestedCategory = $request->query('kategori');
        $activeCategory = is_string($requestedCategory) && array_key_exists($requestedCategory, $categories)
            ? $requestedCategory
            : null;

        $rawQuery = $request->query('q');
        $search = is_string($rawQuery) ? trim($rawQuery) : '';

        $looks = StyleHintLook::query()
            ->when($activeCategory !== null, fn ($query) => $query->where('category', $activeCategory))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('title', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('stylist_name', 'like', $like)
                        ->orWhere('occasion', 'like', $like);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.stylehint.index', [
            'looks' => $looks,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        Catalog::ensureDatabaseSeeded();

        return view('admin.stylehint.form', [
            'look' => new StyleHintLook([
                'eyebrow' => 'StyleHint · Look Baru',
                'category' => 'wanita',
                'image' => 'images/lookbook.jpg',
                'image_position' => 'object-[50%_22%]',
                'is_active' => true,
                'items' => [
                    [
                        'role' => 'Atasan',
                        'slug' => 'oversized-cotton-tee',
                        'sku' => 'BV-TEE-WHT',
                        'model_size' => 'M',
                        'x' => 50,
                        'y' => 42,
                    ],
                ],
            ]),
            'categories' => collect(StyleHint::categories())->except('semua')->all(),
            'products' => Product::query()->with('variants')->orderBy('sort_order')->orderBy('id')->get(),
            'imagePresets' => $this->imagePresets(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLook($request);

        $slug = isset($validated['slug']) && trim($validated['slug']) !== ''
            ? Str::slug($validated['slug'])
            : Str::slug($validated['title']);

        if (StyleHintLook::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $categories = collect(StyleHint::categories())->except('semua')->all();
        $imagePath = $this->resolveLookImage($request, $validated);

        $look = StyleHintLook::query()->create([
            'slug' => $slug,
            'eyebrow' => $validated['eyebrow'],
            'title' => $validated['title'],
            'category' => $validated['category'],
            'category_label' => $categories[$validated['category']] ?? ucfirst($validated['category']),
            'stylist_name' => $validated['stylist_name'],
            'model_height' => $validated['model_height'] ?? null,
            'occasion' => $validated['occasion'] ?? null,
            'description' => $validated['description'],
            'image' => $imagePath,
            'image_position' => $validated['image_position'] ?: 'object-[50%_22%]',
            'items' => $validated['items'],
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) StyleHintLook::query()->max('sort_order') + 1,
        ]);

        return redirect()
            ->route('admin.stylehint.edit', $look)
            ->with('status', "Look StyleHint \"{$look->title}\" berhasil ditambahkan dan langsung tampil di toko.");
    }

    public function edit(StyleHintLook $styleHint): View
    {
        Catalog::ensureDatabaseSeeded();

        return view('admin.stylehint.form', [
            'look' => $styleHint,
            'categories' => collect(StyleHint::categories())->except('semua')->all(),
            'products' => Product::query()->with('variants')->orderBy('sort_order')->orderBy('id')->get(),
            'imagePresets' => $this->imagePresets(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, StyleHintLook $styleHint): RedirectResponse
    {
        $validated = $this->validateLook($request, $styleHint->id);
        $categories = collect(StyleHint::categories())->except('semua')->all();
        $imagePath = $this->resolveLookImage($request, $validated, $styleHint);

        $styleHint->update([
            'slug' => isset($validated['slug']) && trim($validated['slug']) !== ''
                ? Str::slug($validated['slug'])
                : $styleHint->slug,
            'eyebrow' => $validated['eyebrow'],
            'title' => $validated['title'],
            'category' => $validated['category'],
            'category_label' => $categories[$validated['category']] ?? ucfirst($validated['category']),
            'stylist_name' => $validated['stylist_name'],
            'model_height' => $validated['model_height'] ?? null,
            'occasion' => $validated['occasion'] ?? null,
            'description' => $validated['description'],
            'image' => $imagePath,
            'image_position' => $validated['image_position'] ?: 'object-[50%_22%]',
            'items' => $validated['items'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('admin.stylehint.edit', $styleHint)
            ->with('status', "Look StyleHint \"{$styleHint->title}\" berhasil diperbarui.");
    }

    public function destroy(StyleHintLook $styleHint): RedirectResponse
    {
        $title = $styleHint->title;
        ImageUpload::deleteIfManaged($styleHint->image);
        $styleHint->delete();

        return redirect()
            ->route('admin.stylehint.index')
            ->with('status', "Look StyleHint \"{$title}\" telah dihapus.");
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveLookImage(Request $request, array $validated, ?StyleHintLook $existing = null): string
    {
        if ($request->hasFile('image_file')) {
            return ImageUpload::store(
                $request->file('image_file'),
                'stylehint',
                $existing?->image,
            );
        }

        $fallback = $existing?->image ?? 'images/lookbook.jpg';
        $submitted = trim((string) ($validated['image'] ?? ''));

        return $submitted !== '' ? $submitted : $fallback;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLook(Request $request, ?int $ignoreId = null): array
    {
        $categories = array_keys(collect(StyleHint::categories())->except('semua')->all());

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => [
                'nullable',
                'string',
                'max:150',
                'alpha_dash',
                Rule::unique('style_hints', 'slug')->ignore($ignoreId),
            ],
            'eyebrow' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::in($categories)],
            'stylist_name' => ['required', 'string', 'max:80'],
            'model_height' => ['nullable', 'string', 'max:40'],
            'occasion' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image' => ['nullable', 'string', 'max:255', 'required_without:image_file'],
            'image_position' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:8'],
            'items.*.role' => ['required', 'string', 'max:60'],
            'items.*.slug' => ['required', 'string', 'exists:products,slug'],
            'items.*.sku' => ['required', 'string', 'max:60'],
            'items.*.model_size' => ['required', 'string', 'max:40'],
            'items.*.x' => ['required', 'integer', 'min:5', 'max:95'],
            'items.*.y' => ['required', 'integer', 'min:5', 'max:95'],
        ], [
            'image_file.image' => 'File foto OOTD harus berupa gambar.',
            'image_file.mimes' => 'Format foto OOTD harus JPG, JPEG, PNG, atau WebP.',
            'image_file.max' => 'Ukuran foto OOTD maksimal 5 MB.',
            'image.required_without' => 'Unggah foto OOTD atau isi path/preset gambar bawaan.',
            'items.required' => 'Tambahkan minimal 1 item produk yang ditandai pada foto OOTD.',
            'items.*.slug.exists' => 'Produk yang dipilih tidak ditemukan di katalog.',
        ]);

        $data['items'] = array_values(array_map(fn (array $item): array => [
            'role' => trim($item['role']),
            'slug' => trim($item['slug']),
            'sku' => trim($item['sku']),
            'model_size' => trim($item['model_size']),
            'x' => (int) $item['x'],
            'y' => (int) $item['y'],
        ], $data['items']));

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function imagePresets(): array
    {
        return [
            'images/stylehint/city-burgundy-statement.jpg' => 'Studio Look 01 · City Burgundy',
            'images/stylehint/weekend-street-layer.jpg' => 'Studio Look 02 · Weekend Street',
            'images/stylehint/effortless-denim-day.jpg' => 'Studio Look 03 · Effortless Denim',
            'images/stylehint/smart-denim-commute.jpg' => 'Studio Look 04 · Smart Commute',
            'images/stylehint/soft-pastel-stroll.jpg' => 'Studio Look 05 · Soft Pastel',
            'images/stylehint/active-kids-playday.jpg' => 'Studio Look 06 · Active Kids',
            'images/hero.jpg' => 'Hero Editorial (Burgundy Look)',
            'images/lookbook.jpg' => 'Lookbook Street Layer',
            'images/categories/wanita.jpg' => 'Editorial Wanita',
            'images/categories/pria.jpg' => 'Editorial Pria',
            'images/products/straight-leg-jeans.jpg' => 'Denim Street',
            'images/products/kids-rain-jacket.jpg' => 'Kids Active',
        ];
    }
}
