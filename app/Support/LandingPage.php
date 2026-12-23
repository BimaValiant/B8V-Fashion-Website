<?php

namespace App\Support;

use App\Models\LandingPageSetting;

class LandingPage
{
    /**
     * @return array<string, mixed>
     */
    public static function defaultAttributes(): array
    {
        return [
            'hero_eyebrow' => 'Koleksi Terbaru 2026',
            'hero_title' => "Everyday\nEdit",
            'hero_description' => 'Potongan bersih, bahan adem, dan warna netral yang gampang dipadupadankan untuk dipakai setiap hari.',
            'hero_image' => 'images/hero.jpg',
            'hero_image_alt' => 'Model mengenakan coat burgundy dan kacamata hitam',
            'hero_image_position' => 'object-[50%_24%]',
            'hero_primary_cta_label' => 'Jelajahi Koleksi',
            'hero_primary_cta_url' => '/katalog',
            'hero_secondary_cta_label' => 'StyleHint OOTD',
            'hero_secondary_cta_url' => '/stylehint',
            'lookbook_eyebrow' => 'Lookbook',
            'lookbook_title' => 'Satu warna berani, sisanya netral',
            'lookbook_description' => 'Pilih satu item mencolok sebagai fokus, lalu padukan dengan potongan netral yang nyaman dari pagi sampai malam.',
            'palette_label' => 'Palet musim ini',
            'palette_items' => [
                ['name' => 'Burgundy', 'hex' => '#8e1f2f'],
                ['name' => 'Hitam Ink', 'hex' => '#141312'],
                ['name' => 'Ecru', 'hex' => '#efece7'],
                ['name' => 'Sand', 'hex' => '#d8c9b6'],
            ],
            'lookbook_tiles' => [
                [
                    'eyebrow' => 'Koleksi',
                    'name' => 'Wanita',
                    'image' => 'images/lookbook.jpg',
                    'position' => 'object-[50%_20%]',
                    'filter' => 'wanita',
                    'url' => '',
                ],
                [
                    'eyebrow' => 'Koleksi',
                    'name' => 'Pria',
                    'image' => 'images/categories/pria.jpg',
                    'position' => 'object-[50%_18%]',
                    'filter' => 'pria',
                    'url' => '',
                ],
                [
                    'eyebrow' => 'Koleksi',
                    'name' => 'Anak',
                    'image' => 'images/categories/anak.jpg',
                    'position' => 'object-[50%_22%]',
                    'filter' => 'anak',
                    'url' => '',
                ],
                [
                    'eyebrow' => 'Koleksi',
                    'name' => 'Aksesori',
                    'image' => 'images/categories/aksesori.jpg',
                    'position' => 'object-[62%_52%]',
                    'filter' => 'aksesori',
                    'url' => '',
                ],
            ],
            'lookbook_callout_eyebrow' => 'StyleHint · Shop the Look',
            'lookbook_callout_text' => 'Lihat tag produk di setiap foto OOTD, pilih ukuran masing-masing item, dan beli satu tampilan sekaligus.',
            'lookbook_callout_cta_label' => 'Jelajahi StyleHint',
            'lookbook_callout_cta_url' => '/stylehint',
            'about_eyebrow' => 'Tentang B&V',
            'about_title' => 'Pakaian harian yang pas dipakai setiap hari',
            'about_description' => 'B&V merancang pakaian dasar di Jakarta dengan fokus pada kenyamanan bahan, jahitan yang awet, dan potongan yang sesuai dengan postur lokal.',
            'about_points' => [
                [
                    'title' => 'Bahan Pilihan',
                    'text' => 'Katun combed, denim washed, dan linen blend yang adem dipakai di cuaca tropis.',
                ],
                [
                    'title' => 'Potongan Pas',
                    'text' => 'Ukuran disesuaikan dengan postur lokal, lengkap dengan panduan ukuran di setiap produk.',
                ],
                [
                    'title' => 'Pengiriman & Tukar Ukuran',
                    'text' => 'Gratis ongkir di atas Rp 300.000 dan pengajuan tukar ukuran langsung dari halaman akun.',
                ],
            ],
            'arc_product_slugs' => [
                'button-down-midi-dress',
                'rust-bomber-jacket',
                'oversized-cotton-tee',
                'straight-leg-jeans',
                'heavyweight-hoodie',
                'structured-mini-bag',
                'kids-denim-jacket',
            ],
            'lumina_slides' => [
                [
                    'eyebrow' => 'B&V Editorial · 01',
                    'title' => 'Lumina Silhouette',
                    'subtitle' => 'Minimalisme malam dengan tekstur tebal, garis bahu tegas, dan warna monokrom hangat.',
                    'image' => 'images/lookbook.jpg',
                    'position' => 'object-[50%_20%]',
                    'cta_label' => 'Belanja Koleksi Baru',
                    'cta_url' => '/katalog?koleksi=baru',
                ],
                [
                    'eyebrow' => 'B&V Editorial · 02',
                    'title' => 'Crimson Architecture',
                    'subtitle' => 'Potongan midi berstruktur dalam palet burgundy yang langsung mencuri perhatian.',
                    'image' => 'images/hero.jpg',
                    'position' => 'object-[50%_22%]',
                    'cta_label' => 'Lihat Look 01',
                    'cta_url' => '/stylehint/city-burgundy-statement',
                ],
                [
                    'eyebrow' => 'B&V Editorial · 03',
                    'title' => 'Raw Indigo Studio',
                    'subtitle' => 'Denim washed dan siluet kasual harian yang dirancang untuk bergerak bebas dari pagi ke malam.',
                    'image' => 'images/categories/pria.jpg',
                    'position' => 'object-[50%_18%]',
                    'cta_label' => 'Eksplorasi Katalog',
                    'cta_url' => '/katalog?kategori=pria',
                ],
            ],
        ];
    }

    public static function ensureDatabaseSeeded(): ?LandingPageSetting
    {
        if (! LandingPageSetting::tableAvailable()) {
            return null;
        }

        $setting = LandingPageSetting::query()->orderBy('id')->first();

        if ($setting !== null) {
            return $setting;
        }

        return LandingPageSetting::query()->create(self::defaultAttributes());
    }

    /**
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        $defaults = self::defaultAttributes();
        $setting = self::ensureDatabaseSeeded();

        $attributes = $setting !== null
            ? array_merge($defaults, $setting->toArray())
            : $defaults;

        $rawTitle = trim((string) ($attributes['hero_title'] ?? $defaults['hero_title']));
        $titleLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $rawTitle) ?: []),
            fn (string $line): bool => $line !== '',
        ));

        if ($titleLines === []) {
            $titleLines = ['Everyday', 'Edit'];
        }

        $paletteItems = collect(is_array($attributes['palette_items'] ?? null) ? $attributes['palette_items'] : $defaults['palette_items'])
            ->map(function (mixed $item): ?array {
                if (! is_array($item)) {
                    return null;
                }

                $name = trim((string) ($item['name'] ?? ''));
                $hex = trim((string) ($item['hex'] ?? ''));

                if ($name === '' || ! preg_match('/^#[0-9a-fA-F]{3,8}$/', $hex)) {
                    return null;
                }

                return [
                    'name' => $name,
                    'hex' => $hex,
                ];
            })
            ->filter()
            ->values()
            ->all();

        $lookbookTiles = collect(is_array($attributes['lookbook_tiles'] ?? null) ? $attributes['lookbook_tiles'] : $defaults['lookbook_tiles'])
            ->map(function (mixed $tile): ?array {
                if (! is_array($tile)) {
                    return null;
                }

                $name = trim((string) ($tile['name'] ?? ''));
                $image = trim((string) ($tile['image'] ?? ''));

                if ($name === '' || $image === '') {
                    return null;
                }

                $filter = trim((string) ($tile['filter'] ?? ''));
                $customUrl = trim((string) ($tile['url'] ?? ''));

                $href = match (true) {
                    $filter !== '' && $filter !== 'custom' && $filter !== 'semua' => route('catalog.index', ['kategori' => $filter]),
                    $filter === 'semua' => route('catalog.index'),
                    $customUrl !== '' => self::resolveUrl($customUrl, '/katalog'),
                    default => route('catalog.index'),
                };

                return [
                    'eyebrow' => trim((string) ($tile['eyebrow'] ?? '')) ?: 'Koleksi',
                    'name' => $name,
                    'image' => $image,
                    'image_url' => Catalog::imageUrl($image, 'images/lookbook.jpg'),
                    'position' => self::normalizePosition((string) ($tile['position'] ?? 'object-[50%_20%]')),
                    'filter' => $filter,
                    'url' => $customUrl,
                    'href' => $href,
                ];
            })
            ->filter()
            ->values()
            ->all();

        $aboutPoints = collect(is_array($attributes['about_points'] ?? null) ? $attributes['about_points'] : $defaults['about_points'])
            ->map(function (mixed $point): ?array {
                if (! is_array($point)) {
                    return null;
                }

                $title = trim((string) ($point['title'] ?? ''));
                $text = trim((string) ($point['text'] ?? ''));

                if ($title === '' && $text === '') {
                    return null;
                }

                return [
                    'title' => $title,
                    'text' => $text,
                ];
            })
            ->filter()
            ->values()
            ->all();

        $arcSlugs = collect(is_array($attributes['arc_product_slugs'] ?? null) ? $attributes['arc_product_slugs'] : $defaults['arc_product_slugs'])
            ->map(fn (mixed $slug): string => trim((string) $slug))
            ->filter(fn (string $slug): bool => $slug !== '' && Catalog::find($slug) !== null)
            ->unique()
            ->values()
            ->all();

        if ($arcSlugs === []) {
            $arcSlugs = $defaults['arc_product_slugs'];
        }

        $luminaSlides = collect(is_array($attributes['lumina_slides'] ?? null) ? $attributes['lumina_slides'] : $defaults['lumina_slides'])
            ->map(function (mixed $slide): ?array {
                if (! is_array($slide)) {
                    return null;
                }

                $title = trim((string) ($slide['title'] ?? ''));
                $image = trim((string) ($slide['image'] ?? ''));

                if ($title === '' || $image === '') {
                    return null;
                }

                $ctaUrl = trim((string) ($slide['cta_url'] ?? '/katalog'));

                return [
                    'eyebrow' => trim((string) ($slide['eyebrow'] ?? '')) ?: 'B&V Editorial',
                    'title' => $title,
                    'subtitle' => trim((string) ($slide['subtitle'] ?? '')),
                    'image' => $image,
                    'image_url' => Catalog::imageUrl($image, 'images/lookbook.jpg'),
                    'position' => self::normalizePosition((string) ($slide['position'] ?? 'object-[50%_20%]'), 'object-[50%_20%]'),
                    'cta_label' => trim((string) ($slide['cta_label'] ?? '')) ?: 'Jelajahi Koleksi',
                    'cta_url' => $ctaUrl,
                    'cta_href' => self::resolveUrl($ctaUrl, '/katalog'),
                ];
            })
            ->filter()
            ->values()
            ->all();

        if ($luminaSlides === []) {
            $luminaSlides = self::resolveDefaultLuminaSlides($defaults['lumina_slides']);
        }

        return [
            'hero' => [
                'eyebrow' => (string) $attributes['hero_eyebrow'],
                'title' => $rawTitle,
                'title_lines' => $titleLines,
                'description' => (string) $attributes['hero_description'],
                'image' => (string) $attributes['hero_image'],
                'image_url' => Catalog::imageUrl((string) $attributes['hero_image'], 'images/hero.jpg'),
                'image_alt' => (string) $attributes['hero_image_alt'],
                'image_position' => self::normalizePosition((string) ($attributes['hero_image_position'] ?? 'object-[50%_24%]')),
                'primary_cta_label' => (string) $attributes['hero_primary_cta_label'],
                'primary_cta_url' => self::resolveUrl((string) $attributes['hero_primary_cta_url'], '/katalog'),
                'secondary_cta_label' => trim((string) ($attributes['hero_secondary_cta_label'] ?? '')),
                'secondary_cta_url' => trim((string) ($attributes['hero_secondary_cta_url'] ?? '')) !== ''
                    ? self::resolveUrl((string) $attributes['hero_secondary_cta_url'], '/stylehint')
                    : '',
            ],
            'lookbook' => [
                'eyebrow' => (string) $attributes['lookbook_eyebrow'],
                'title' => (string) $attributes['lookbook_title'],
                'description' => (string) $attributes['lookbook_description'],
                'palette_label' => (string) $attributes['palette_label'],
                'callout_eyebrow' => trim((string) ($attributes['lookbook_callout_eyebrow'] ?? '')),
                'callout_text' => trim((string) ($attributes['lookbook_callout_text'] ?? '')),
                'callout_cta_label' => trim((string) ($attributes['lookbook_callout_cta_label'] ?? '')),
                'callout_cta_url' => trim((string) ($attributes['lookbook_callout_cta_url'] ?? '')) !== ''
                    ? self::resolveUrl((string) $attributes['lookbook_callout_cta_url'], '/stylehint')
                    : '',
            ],
            'palette' => $paletteItems,
            'lookbook_tiles' => $lookbookTiles,
            'about' => [
                'eyebrow' => (string) $attributes['about_eyebrow'],
                'title' => (string) $attributes['about_title'],
                'description' => (string) $attributes['about_description'],
                'points' => $aboutPoints,
            ],
            'arc_product_slugs' => $arcSlugs,
            'lumina_slides' => $luminaSlides,
        ];
    }

    /**
     * @param  array<int, array<string, string>>  $rawSlides
     * @return array<int, array<string, string>>
     */
    private static function resolveDefaultLuminaSlides(array $rawSlides): array
    {
        return array_values(array_map(function (array $slide): array {
            return [
                'eyebrow' => $slide['eyebrow'],
                'title' => $slide['title'],
                'subtitle' => $slide['subtitle'],
                'image' => $slide['image'],
                'image_url' => Catalog::imageUrl($slide['image'], 'images/lookbook.jpg'),
                'position' => self::normalizePosition($slide['position'], 'object-[50%_20%]'),
                'cta_label' => $slide['cta_label'],
                'cta_url' => $slide['cta_url'],
                'cta_href' => self::resolveUrl($slide['cta_url'], '/katalog'),
            ];
        }, $rawSlides));
    }

    public static function resolveUrl(?string $url, string $fallback = '/katalog'): string
    {
        $trimmed = trim((string) $url);

        if ($trimmed === '') {
            return url($fallback);
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '#')) {
            return $trimmed;
        }

        return url('/'.ltrim($trimmed, '/'));
    }

    public static function normalizePosition(?string $position, string $fallback = 'object-[50%_24%]'): string
    {
        $trimmed = trim((string) $position);

        return array_key_exists($trimmed, self::positionOptions()) ? $trimmed : $fallback;
    }

    /**
     * @return array<string, string>
     */
    public static function positionOptions(): array
    {
        return [
            'object-[50%_18%]' => 'Atas (50% 18%)',
            'object-[50%_20%]' => 'Editorial Atas (50% 20%)',
            'object-[50%_22%]' => 'Standar Editorial (50% 22%)',
            'object-[50%_24%]' => 'Fokus Hero (50% 24%)',
            'object-[50%_30%]' => 'Tengah Atas (50% 30%)',
            'object-[50%_50%]' => 'Tengah (50% 50%)',
            'object-[62%_52%]' => 'Tengah Kanan (62% 52%)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function imagePresets(): array
    {
        return [
            'images/hero.jpg' => 'Hero Coat Burgundy (images/hero.jpg)',
            'images/lookbook.jpg' => 'Lookbook Wanita (images/lookbook.jpg)',
            'images/categories/wanita.jpg' => 'Kategori Wanita (images/categories/wanita.jpg)',
            'images/categories/pria.jpg' => 'Kategori Pria (images/categories/pria.jpg)',
            'images/categories/anak.jpg' => 'Kategori Anak (images/categories/anak.jpg)',
            'images/categories/aksesori.jpg' => 'Kategori Aksesori (images/categories/aksesori.jpg)',
        ];
    }
}
