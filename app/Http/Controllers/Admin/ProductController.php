<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\RestockNotification;
use App\Models\WishlistItem;
use App\Support\Catalog;
use App\Support\ImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        Catalog::ensureDatabaseSeeded();

        $categories = collect(Catalog::filters())->except('semua')->all();
        $requestedCategory = $request->query('kategori');
        $activeCategory = is_string($requestedCategory) && array_key_exists($requestedCategory, $categories)
            ? $requestedCategory
            : null;

        $rawQuery = $request->query('q');
        $search = is_string($rawQuery) ? trim($rawQuery) : '';

        $products = Product::query()
            ->with('variants')
            ->when($activeCategory !== null, fn ($query) => $query->where('category', $activeCategory))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('keywords', 'like', $like)
                        ->orWhereHas('variants', fn ($v) => $v->where('sku', 'like', $like)->orWhere('color', 'like', $like));
                });
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => collect(Catalog::filters())->except('semua')->all(),
            'charts' => [
                'top' => 'Atasan / Dress (S, M, L, XL)',
                'pants' => 'Bawahan / Jeans (28, 30, 32, 34)',
                'kids' => 'Anak (4-5 th – 10-11 th)',
                '' => 'Aksesori (All Size)',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('variant_sku')) {
            $request->merge(['variant_sku' => strtoupper(trim((string) $request->input('variant_sku')))]);
        }

        $categories = array_keys(collect(Catalog::filters())->except('semua')->all());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:150', 'alpha_dash', 'unique:products,slug'],
            'category' => ['required', 'string', Rule::in($categories)],
            'description' => ['required', 'string', 'max:2000'],
            'keywords' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'compare_price' => ['nullable', 'integer', 'min:1000', 'max:100000000'],
            'badge' => ['nullable', 'string', 'max:50'],
            'chart' => ['nullable', 'string', Rule::in(['top', 'pants', 'kids'])],
            'sizes_input' => ['required', 'string', 'max:200'],
            'variant_color' => ['required', 'string', 'max:60'],
            'variant_hex' => ['required', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'variant_sku' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:product_variants,sku'],
            'variant_stock' => ['required', 'integer', 'min:0', 'max:10000'],
            'variant_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'variant_image' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'variant_hex.regex' => 'Kode warna hex harus diawali # (contoh: #141312).',
            'variant_image_file.image' => 'File foto produk harus berupa gambar.',
            'variant_image_file.mimes' => 'Format foto produk harus JPG, JPEG, PNG, atau WebP.',
            'variant_image_file.max' => 'Ukuran foto produk maksimal 5 MB.',
        ]);

        $sizes = array_values(array_unique(array_filter(array_map(
            fn (string $s): string => trim($s),
            explode(',', $data['sizes_input']),
        ))));

        if ($sizes === []) {
            return back()->withInput()->withErrors([
                'sizes_input' => 'Masukkan minimal satu ukuran (pisahkan dengan koma, contoh: S, M, L, XL).',
            ]);
        }

        $slug = isset($data['slug']) && trim($data['slug']) !== ''
            ? Str::slug($data['slug'])
            : Str::slug($data['name']);

        if (Product::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $categoryLabels = collect(Catalog::filters())->except('semua')->all();
        $stockPerSize = max(0, (int) $data['variant_stock']);
        $sizeStock = array_fill_keys($sizes, $stockPerSize);

        $variantImage = $request->hasFile('variant_image_file')
            ? ImageUpload::store($request->file('variant_image_file'), 'products')
            : (($data['variant_image'] ?? '') !== '' ? trim((string) $data['variant_image']) : 'images/products/oversized-cotton-tee');

        $product = DB::transaction(function () use ($data, $slug, $categoryLabels, $sizes, $sizeStock, $variantImage, $request): Product {
            $product = Product::create([
                'slug' => $slug,
                'name' => $data['name'],
                'category' => $data['category'],
                'category_label' => $categoryLabels[$data['category']] ?? ucfirst($data['category']),
                'keywords' => $data['keywords'] ?? '',
                'description' => $data['description'],
                'price' => (int) $data['price'],
                'compare_price' => $data['compare_price'] ?? null,
                'badge' => ($data['badge'] ?? '') !== '' ? $data['badge'] : null,
                'sizes' => $sizes,
                'chart' => ($data['chart'] ?? '') !== '' ? $data['chart'] : null,
                'model_info' => [
                    'height' => null,
                    'size_worn' => $sizes[0],
                    'summary' => 'Mengenakan ukuran '.$sizes[0],
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak depan', 'caption' => $data['description'], 'origin' => '50% 50%', 'scale' => 1.0],
                ],
                'is_active' => $request->boolean('is_active', true),
                'sort_order' => (int) Product::max('sort_order') + 1,
            ]);

            ProductVariant::create([
                'product_id' => $product->id,
                'sku' => strtoupper($data['variant_sku']),
                'color' => $data['variant_color'],
                'hex' => $data['variant_hex'],
                'image' => $variantImage,
                'size_stock' => $sizeStock,
                'stock' => array_sum($sizeStock),
                'sort_order' => 0,
            ]);

            return $product;
        });

        Catalog::flushCache();

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Produk baru {$product->name} berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product->load('variants'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'compare_price' => ['nullable', 'integer', 'min:1000', 'max:100000000'],
            'limited_offer_price' => ['nullable', 'integer', 'min:1000', 'lt:price'],
            'limited_offer_ends_at' => ['nullable', 'date', 'required_with:limited_offer_price'],
            'is_active' => ['nullable', 'boolean'],
            'variants' => ['nullable', 'array'],
            'variants.*.size_stock' => ['required', 'array'],
            'variants.*.size_stock.*' => ['required', 'integer', 'min:0', 'max:100000'],
            'variants.*.image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'limited_offer_price.lt' => 'Harga Limited Offer harus lebih rendah dari harga normal.',
            'limited_offer_ends_at.required_with' => 'Tanggal berakhir wajib diisi bila harga Limited Offer ditentukan.',
            'variants.*.image_file.image' => 'File foto varian harus berupa gambar.',
            'variants.*.image_file.mimes' => 'Format foto varian harus JPG, JPEG, PNG, atau WebP.',
            'variants.*.image_file.max' => 'Ukuran foto varian maksimal 5 MB.',
        ]);

        $wasActive = (bool) $product->is_active;

        $product->update([
            'name' => $data['name'],
            'description' => $data['description'],
            'price' => (int) $data['price'],
            'compare_price' => $data['compare_price'] ?? null,
            'limited_offer_price' => $data['limited_offer_price'] ?? null,
            'limited_offer_ends_at' => $data['limited_offer_ends_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $stockIncreased = false;

        foreach ($product->variants as $variant) {
            if ($request->hasFile("variants.{$variant->id}.image_file")) {
                $oldImage = $variant->image;
                $variant->image = ImageUpload::store(
                    $request->file("variants.{$variant->id}.image_file"),
                    'products',
                );
                $this->deleteVariantImageIfUnused($oldImage, $variant->id);
            }

            $submitted = $data['variants'][$variant->id]['size_stock'] ?? null;

            if (is_array($submitted)) {
                if ($this->hasSizeStockIncrease($variant->size_stock, $submitted)) {
                    $stockIncreased = true;
                }

                $variant->syncSizeStock($submitted);
            } elseif ($variant->isDirty('image')) {
                $variant->save();
            }
        }

        $becameActive = ! $wasActive && (bool) $product->is_active;
        $dispatchedAlerts = ($stockIncreased || $becameActive)
            ? RestockNotification::dispatchAvailableAlerts($product->slug)
            : 0;

        $status = "Produk {$product->name} berhasil diperbarui.";

        if ($dispatchedAlerts > 0) {
            $status .= " {$dispatchedAlerts} email notifikasi restock otomatis dikirim.";
        }

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', $status);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $productName = $product->name;
        $productSlug = $product->slug;
        $variantImages = $product->variants()->pluck('image')->filter()->unique()->all();

        DB::transaction(function () use ($product, $productSlug): void {
            if (Schema::hasTable('wishlist_items')) {
                WishlistItem::query()->where('product_slug', $productSlug)->delete();
            }

            if (RestockNotification::tableAvailable()) {
                RestockNotification::query()
                    ->where('product_slug', $productSlug)
                    ->whereNull('notified_at')
                    ->delete();
            }

            $product->delete();
        });

        foreach ($variantImages as $imagePath) {
            $this->deleteVariantImageIfUnused($imagePath);
        }

        Catalog::flushCache();

        return redirect()
            ->route('admin.products.index')
            ->with('status', "Produk {$productName} berhasil dihapus.");
    }

    public function storeVariant(Request $request, Product $product): RedirectResponse
    {
        if ($request->has('sku')) {
            $request->merge(['sku' => strtoupper(trim((string) $request->input('sku')))]);
        }

        $data = $request->validate([
            'color' => ['required', 'string', 'max:60'],
            'hex' => ['required', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
            'sku' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:product_variants,sku'],
            'size_stock' => ['nullable', 'array'],
            'size_stock.*' => ['required', 'integer', 'min:0', 'max:100000'],
            'default_stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image' => ['nullable', 'string', 'max:255'],
        ], [
            'hex.regex' => 'Kode warna hex harus diawali # (contoh: #141312).',
            'sku.unique' => 'SKU varian tersebut sudah digunakan oleh produk lain.',
            'image_file.image' => 'File foto varian harus berupa gambar.',
            'image_file.mimes' => 'Format foto varian harus JPG, JPEG, PNG, atau WebP.',
            'image_file.max' => 'Ukuran foto varian maksimal 5 MB.',
        ]);

        $sizes = is_array($product->sizes) && $product->sizes !== [] ? array_values($product->sizes) : ['All Size'];
        $defaultStock = max(0, (int) ($data['default_stock'] ?? 0));
        $sizeStock = [];

        foreach ($sizes as $size) {
            $sizeStock[(string) $size] = max(0, (int) ($data['size_stock'][$size] ?? $defaultStock));
        }

        $fallbackImage = $product->variants()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->value('image') ?: 'images/products/oversized-cotton-tee';

        $variantImage = $request->hasFile('image_file')
            ? ImageUpload::store($request->file('image_file'), 'products')
            : (trim((string) ($data['image'] ?? '')) !== '' ? trim((string) $data['image']) : $fallbackImage);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => strtoupper($data['sku']),
            'color' => trim($data['color']),
            'hex' => $data['hex'],
            'image' => $variantImage,
            'size_stock' => $sizeStock,
            'stock' => array_sum($sizeStock),
            'sort_order' => (int) $product->variants()->max('sort_order') + 1,
        ]);

        Catalog::flushCache();

        $dispatchedAlerts = ($variant->stock > 0 && $product->is_active)
            ? RestockNotification::dispatchAvailableAlerts($product->slug)
            : 0;

        $status = "Varian warna {$variant->color} ({$variant->sku}) berhasil ditambahkan.";

        if ($dispatchedAlerts > 0) {
            $status .= " {$dispatchedAlerts} email notifikasi restock otomatis dikirim.";
        }

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', $status);
    }

    public function destroyVariant(Product $product, ProductVariant $variant): RedirectResponse
    {
        abort_if($variant->product_id !== $product->id, 404);

        if ($product->variants()->count() <= 1) {
            return redirect()
                ->route('admin.products.edit', $product)
                ->withErrors([
                    'variant' => 'Produk minimal harus memiliki 1 varian warna. Hapus produk jika ingin menghapus seluruhnya.',
                ]);
        }

        $imagePath = $variant->image;
        $color = $variant->color;
        $sku = $variant->sku;

        $variant->delete();
        $this->deleteVariantImageIfUnused($imagePath);

        Catalog::flushCache();

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Varian warna {$color} ({$sku}) berhasil dihapus.");
    }

    /**
     * @param  array<string, int|string>|null  $previous
     * @param  array<string, int|string>  $submitted
     */
    private function hasSizeStockIncrease(?array $previous, array $submitted): bool
    {
        $previousMap = is_array($previous) ? $previous : [];

        foreach ($submitted as $size => $qty) {
            if (max(0, (int) $qty) > max(0, (int) ($previousMap[$size] ?? 0))) {
                return true;
            }
        }

        return false;
    }

    private function deleteVariantImageIfUnused(?string $imagePath, ?int $ignoringVariantId = null): void
    {
        if ($imagePath === null || $imagePath === '') {
            return;
        }

        $stillInUse = ProductVariant::query()
            ->when($ignoringVariantId !== null, fn ($query) => $query->where('id', '!=', $ignoringVariantId))
            ->where('image', $imagePath)
            ->exists();

        if (! $stillInUse) {
            ImageUpload::deleteIfManaged($imagePath);
        }
    }
}
