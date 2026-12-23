<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPageSetting;
use App\Support\Catalog;
use App\Support\ImageUpload;
use App\Support\LandingPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function edit(): View
    {
        $setting = LandingPage::ensureDatabaseSeeded() ?? new LandingPageSetting(LandingPage::defaultAttributes());

        return view('admin.landing-page.edit', [
            'setting' => $setting,
            'landing' => LandingPage::current(),
            'filterOptions' => array_merge(Catalog::filters(), ['custom' => 'URL Kustom']),
            'imagePresets' => LandingPage::imagePresets(),
            'positionOptions' => LandingPage::positionOptions(),
            'catalogProducts' => Catalog::products(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $setting = LandingPage::ensureDatabaseSeeded();
        abort_if($setting === null, 500, 'Tabel pengaturan landing page belum tersedia.');

        $allowedFilters = array_merge(array_keys(Catalog::filters()), ['custom']);
        $allowedPositions = array_keys(LandingPage::positionOptions());
        $allowedProductSlugs = array_column(Catalog::products(), 'slug');

        $validated = $request->validate([
            'hero_eyebrow' => ['required', 'string', 'max:120'],
            'hero_title' => ['required', 'string', 'max:160'],
            'hero_description' => ['required', 'string', 'max:600'],
            'hero_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hero_image' => ['nullable', 'string', 'max:255'],
            'hero_image_alt' => ['required', 'string', 'max:255'],
            'hero_image_position' => ['required', 'string', Rule::in($allowedPositions)],
            'hero_primary_cta_label' => ['required', 'string', 'max:80'],
            'hero_primary_cta_url' => ['required', 'string', 'max:255'],
            'hero_secondary_cta_label' => ['nullable', 'string', 'max:80'],
            'hero_secondary_cta_url' => ['nullable', 'string', 'max:255'],

            'lookbook_eyebrow' => ['required', 'string', 'max:120'],
            'lookbook_title' => ['required', 'string', 'max:160'],
            'lookbook_description' => ['required', 'string', 'max:600'],
            'palette_label' => ['required', 'string', 'max:120'],
            'palette_items' => ['required', 'array', 'min:1', 'max:10'],
            'palette_items.*.name' => ['required', 'string', 'max:50'],
            'palette_items.*.hex' => ['required', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],

            'lookbook_tiles' => ['required', 'array', 'min:1', 'max:8'],
            'lookbook_tiles.*.eyebrow' => ['nullable', 'string', 'max:60'],
            'lookbook_tiles.*.name' => ['required', 'string', 'max:80'],
            'lookbook_tiles.*.filter' => ['required', 'string', Rule::in($allowedFilters)],
            'lookbook_tiles.*.url' => ['nullable', 'string', 'max:255'],
            'lookbook_tiles.*.image' => ['nullable', 'string', 'max:255'],
            'lookbook_tiles.*.position' => ['required', 'string', Rule::in($allowedPositions)],
            'lookbook_tile_files' => ['nullable', 'array'],
            'lookbook_tile_files.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            'lookbook_callout_eyebrow' => ['nullable', 'string', 'max:120'],
            'lookbook_callout_text' => ['nullable', 'string', 'max:500'],
            'lookbook_callout_cta_label' => ['nullable', 'string', 'max:80'],
            'lookbook_callout_cta_url' => ['nullable', 'string', 'max:255'],

            'about_eyebrow' => ['required', 'string', 'max:120'],
            'about_title' => ['required', 'string', 'max:160'],
            'about_description' => ['required', 'string', 'max:800'],
            'about_points' => ['required', 'array', 'min:1', 'max:8'],
            'about_points.*.title' => ['required', 'string', 'max:100'],
            'about_points.*.text' => ['required', 'string', 'max:500'],

            'arc_product_slugs' => ['nullable', 'array', 'min:1', 'max:10'],
            'arc_product_slugs.*' => ['required', 'string', Rule::in($allowedProductSlugs)],

            'lumina_slides' => ['nullable', 'array', 'min:1', 'max:8'],
            'lumina_slides.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'lumina_slides.*.title' => ['required', 'string', 'max:160'],
            'lumina_slides.*.subtitle' => ['nullable', 'string', 'max:500'],
            'lumina_slides.*.image' => ['nullable', 'string', 'max:255'],
            'lumina_slides.*.position' => ['required', 'string', Rule::in($allowedPositions)],
            'lumina_slides.*.cta_label' => ['required', 'string', 'max:80'],
            'lumina_slides.*.cta_url' => ['required', 'string', 'max:255'],
            'lumina_slide_files' => ['nullable', 'array'],
            'lumina_slide_files.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'hero_image_file.image' => 'Foto hero harus berupa file gambar.',
            'hero_image_file.mimes' => 'Format foto hero harus JPG, JPEG, PNG, atau WebP.',
            'hero_image_file.max' => 'Ukuran foto hero maksimal 5 MB.',
            'palette_items.required' => 'Tambahkan minimal satu warna pada palet musim.',
            'palette_items.*.hex.regex' => 'Kode warna palet harus berupa hex valid (contoh: #8e1f2f).',
            'lookbook_tiles.required' => 'Tambahkan minimal satu banner lookbook.',
            'lookbook_tile_files.*.image' => 'Foto banner lookbook harus berupa file gambar.',
            'lookbook_tile_files.*.mimes' => 'Format foto banner lookbook harus JPG, JPEG, PNG, atau WebP.',
            'lookbook_tile_files.*.max' => 'Ukuran foto banner lookbook maksimal 5 MB.',
            'about_points.required' => 'Tambahkan minimal satu poin keunggulan pada bagian Tentang B&V.',
            'arc_product_slugs.*.in' => 'Salah satu produk yang dipilih untuk Arc Showcase tidak ditemukan di katalog.',
            'lumina_slide_files.*.image' => 'Foto slide Lumina harus berupa file gambar.',
            'lumina_slide_files.*.mimes' => 'Format foto slide Lumina harus JPG, JPEG, PNG, atau WebP.',
            'lumina_slide_files.*.max' => 'Ukuran foto slide Lumina maksimal 5 MB.',
        ]);

        $previousManagedImages = $this->collectManagedImages($setting);

        $heroImage = $this->resolveHeroImage($request, $validated, $setting);
        if ($heroImage === '') {
            throw ValidationException::withMessages([
                'hero_image' => 'Unggah foto hero atau isi path gambar hero.',
            ]);
        }

        $tiles = [];
        $uploadedTileFiles = $request->file('lookbook_tile_files', []);

        foreach ($validated['lookbook_tiles'] as $index => $tile) {
            $file = is_array($uploadedTileFiles) ? ($uploadedTileFiles[$index] ?? null) : null;
            $imagePath = $file instanceof UploadedFile
                ? ImageUpload::store($file, 'landing-page')
                : trim((string) ($tile['image'] ?? ''));

            if ($imagePath === '') {
                throw ValidationException::withMessages([
                    "lookbook_tiles.{$index}.image" => "Banner lookbook \"{$tile['name']}\" wajib memiliki foto atau path gambar.",
                ]);
            }

            if ($tile['filter'] === 'custom' && trim((string) ($tile['url'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    "lookbook_tiles.{$index}.url" => "Isi URL tujuan untuk banner lookbook \"{$tile['name']}\".",
                ]);
            }

            $tiles[] = [
                'eyebrow' => trim((string) ($tile['eyebrow'] ?? '')) ?: 'Koleksi',
                'name' => trim((string) $tile['name']),
                'image' => $imagePath,
                'position' => $tile['position'],
                'filter' => $tile['filter'],
                'url' => $tile['filter'] === 'custom' ? trim((string) ($tile['url'] ?? '')) : '',
            ];
        }

        $paletteItems = array_values(array_map(fn (array $item): array => [
            'name' => trim((string) $item['name']),
            'hex' => strtolower(trim((string) $item['hex'])),
        ], $validated['palette_items']));

        $aboutPoints = array_values(array_map(fn (array $point): array => [
            'title' => trim((string) $point['title']),
            'text' => trim((string) $point['text']),
        ], $validated['about_points']));

        $arcProductSlugs = $request->has('arc_product_slugs')
            ? array_values(array_unique(array_map('strval', $validated['arc_product_slugs'] ?? [])))
            : ($setting->arc_product_slugs ?? LandingPage::defaultAttributes()['arc_product_slugs']);

        $luminaSlides = $setting->lumina_slides ?? LandingPage::defaultAttributes()['lumina_slides'];

        if ($request->has('lumina_slides')) {
            $luminaSlides = [];
            $uploadedSlideFiles = $request->file('lumina_slide_files', []);

            foreach (($validated['lumina_slides'] ?? []) as $index => $slide) {
                $file = is_array($uploadedSlideFiles) ? ($uploadedSlideFiles[$index] ?? null) : null;
                $imagePath = $file instanceof UploadedFile
                    ? ImageUpload::store($file, 'landing-page')
                    : trim((string) ($slide['image'] ?? ''));

                if ($imagePath === '') {
                    throw ValidationException::withMessages([
                        "lumina_slides.{$index}.image" => "Slide Lumina \"{$slide['title']}\" wajib memiliki foto atau path gambar.",
                    ]);
                }

                $luminaSlides[] = [
                    'eyebrow' => trim((string) ($slide['eyebrow'] ?? '')) ?: 'B&V Editorial',
                    'title' => trim((string) $slide['title']),
                    'subtitle' => trim((string) ($slide['subtitle'] ?? '')),
                    'image' => $imagePath,
                    'position' => $slide['position'],
                    'cta_label' => trim((string) $slide['cta_label']),
                    'cta_url' => trim((string) $slide['cta_url']),
                ];
            }
        }

        $setting->update([
            'hero_eyebrow' => trim($validated['hero_eyebrow']),
            'hero_title' => trim($validated['hero_title']),
            'hero_description' => trim($validated['hero_description']),
            'hero_image' => $heroImage,
            'hero_image_alt' => trim($validated['hero_image_alt']),
            'hero_image_position' => $validated['hero_image_position'],
            'hero_primary_cta_label' => trim($validated['hero_primary_cta_label']),
            'hero_primary_cta_url' => trim($validated['hero_primary_cta_url']),
            'hero_secondary_cta_label' => trim((string) ($validated['hero_secondary_cta_label'] ?? '')) ?: null,
            'hero_secondary_cta_url' => trim((string) ($validated['hero_secondary_cta_url'] ?? '')) ?: null,
            'lookbook_eyebrow' => trim($validated['lookbook_eyebrow']),
            'lookbook_title' => trim($validated['lookbook_title']),
            'lookbook_description' => trim($validated['lookbook_description']),
            'palette_label' => trim($validated['palette_label']),
            'palette_items' => $paletteItems,
            'lookbook_tiles' => $tiles,
            'lookbook_callout_eyebrow' => trim((string) ($validated['lookbook_callout_eyebrow'] ?? '')) ?: null,
            'lookbook_callout_text' => trim((string) ($validated['lookbook_callout_text'] ?? '')) ?: null,
            'lookbook_callout_cta_label' => trim((string) ($validated['lookbook_callout_cta_label'] ?? '')) ?: null,
            'lookbook_callout_cta_url' => trim((string) ($validated['lookbook_callout_cta_url'] ?? '')) ?: null,
            'about_eyebrow' => trim($validated['about_eyebrow']),
            'about_title' => trim($validated['about_title']),
            'about_description' => trim($validated['about_description']),
            'about_points' => $aboutPoints,
            'arc_product_slugs' => $arcProductSlugs,
            'lumina_slides' => $luminaSlides,
        ]);

        $currentManagedImages = $this->collectManagedImages($setting);
        foreach (array_diff($previousManagedImages, $currentManagedImages) as $orphanPath) {
            ImageUpload::deleteIfManaged($orphanPath);
        }

        return redirect()
            ->route('admin.landing-page.edit')
            ->with('status', 'Pengaturan Landing Page berhasil disimpan dan langsung tampil di beranda toko.');
    }

    public function reset(): RedirectResponse
    {
        $setting = LandingPage::ensureDatabaseSeeded();
        abort_if($setting === null, 500, 'Tabel pengaturan landing page belum tersedia.');

        foreach ($this->collectManagedImages($setting) as $managedPath) {
            ImageUpload::deleteIfManaged($managedPath);
        }

        $setting->update(LandingPage::defaultAttributes());

        return redirect()
            ->route('admin.landing-page.edit')
            ->with('status', 'Konten Landing Page berhasil dikembalikan ke pengaturan bawaan.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveHeroImage(Request $request, array $validated, LandingPageSetting $setting): string
    {
        if ($request->hasFile('hero_image_file')) {
            return ImageUpload::store($request->file('hero_image_file'), 'landing-page');
        }

        $submitted = trim((string) ($validated['hero_image'] ?? ''));

        return $submitted !== '' ? $submitted : (string) $setting->hero_image;
    }

    /**
     * @return array<int, string>
     */
    private function collectManagedImages(LandingPageSetting $setting): array
    {
        $paths = [(string) $setting->hero_image];

        foreach ((array) $setting->lookbook_tiles as $tile) {
            if (is_array($tile) && ! empty($tile['image'])) {
                $paths[] = (string) $tile['image'];
            }
        }

        foreach ((array) $setting->lumina_slides as $slide) {
            if (is_array($slide) && ! empty($slide['image'])) {
                $paths[] = (string) $slide['image'];
            }
        }

        return array_values(array_unique(array_filter(
            $paths,
            fn (string $path): bool => str_starts_with(ltrim(str_replace('\\', '/', $path), '/'), 'storage/'),
        )));
    }
}
