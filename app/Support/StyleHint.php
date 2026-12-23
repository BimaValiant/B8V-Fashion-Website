<?php

namespace App\Support;

use App\Models\StyleHintLook;

class StyleHint
{
    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'semua' => 'Semua Gaya',
            'wanita' => 'Wanita',
            'pria' => 'Pria',
            'anak' => 'Anak',
        ];
    }

    public static function ensureDatabaseSeeded(): void
    {
        if (! StyleHintLook::tableAvailable() || StyleHintLook::query()->exists()) {
            return;
        }

        foreach (self::defaultDefinitions() as $index => $definition) {
            StyleHintLook::query()->create([
                'slug' => $definition['slug'],
                'eyebrow' => $definition['eyebrow'],
                'title' => $definition['title'],
                'category' => $definition['category'],
                'category_label' => $definition['category_label'],
                'stylist_name' => $definition['stylist_name'],
                'model_height' => $definition['model_height'] ?: null,
                'occasion' => $definition['occasion'] ?: null,
                'description' => $definition['description'],
                'image' => $definition['image'],
                'image_position' => $definition['image_position'],
                'items' => $definition['items'],
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function looks(?MySizeAssist $mySizeAssist = null): array
    {
        $assist = $mySizeAssist ?? app(MySizeAssist::class);

        if (StyleHintLook::tableAvailable()) {
            self::ensureDatabaseSeeded();
            $definitions = StyleHintLook::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (StyleHintLook $look): array => $look->toDefinition())
                ->all();
        } else {
            $definitions = self::defaultDefinitions();
        }

        return array_values(array_filter(array_map(
            fn (array $definition): ?array => self::enrichLook($definition, $assist),
            $definitions,
        )));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function defaultDefinitions(): array
    {
        return [
            [
                'slug' => 'city-burgundy-statement',
                'eyebrow' => 'StyleHint · Look 01',
                'title' => 'City Burgundy Statement',
                'category' => 'wanita',
                'category_label' => 'Wanita',
                'stylist_name' => 'Nadia',
                'model_height' => '168 cm',
                'occasion' => 'Kantor hingga makan malam',
                'description' => 'Padukan warna burgundy yang tegas sebagai fokus utama dengan siluet celana kulot hitam dan aksen tas mini hangat.',
                'image' => 'images/stylehint/city-burgundy-statement.jpg',
                'image_position' => 'object-[50%_15%]',
                'items' => [
                    [
                        'role' => 'Atasan / Dress',
                        'slug' => 'button-down-midi-dress',
                        'sku' => 'BV-DRS-BRG',
                        'model_size' => 'M',
                        'x' => 49,
                        'y' => 42,
                    ],
                    [
                        'role' => 'Bawahan Layer',
                        'slug' => 'pleated-wide-pants',
                        'sku' => 'BV-PNT-BLK',
                        'model_size' => 'M',
                        'x' => 47,
                        'y' => 80,
                    ],
                    [
                        'role' => 'Tas & Aksesori',
                        'slug' => 'structured-mini-bag',
                        'sku' => 'BV-BAG-TNG',
                        'model_size' => 'All Size',
                        'x' => 63,
                        'y' => 63,
                    ],
                ],
            ],
            [
                'slug' => 'weekend-street-layer',
                'eyebrow' => 'StyleHint · Look 02',
                'title' => 'Weekend Street Layer',
                'category' => 'pria',
                'category_label' => 'Pria',
                'stylist_name' => 'Raka',
                'model_height' => '176 cm',
                'occasion' => 'Kopi sore & akhir pekan',
                'description' => 'Kombinasi bomber hitam berpotongan santai di luar kaos katun putih bersih, disempurnakan topi klasik warna ivory.',
                'image' => 'images/stylehint/weekend-street-layer.jpg',
                'image_position' => 'object-[50%_15%]',
                'items' => [
                    [
                        'role' => 'Outer',
                        'slug' => 'rust-bomber-jacket',
                        'sku' => 'BV-BMB-BLK',
                        'model_size' => 'L',
                        'x' => 38,
                        'y' => 36,
                    ],
                    [
                        'role' => 'Atasan',
                        'slug' => 'oversized-cotton-tee',
                        'sku' => 'BV-TEE-WHT',
                        'model_size' => 'L',
                        'x' => 50,
                        'y' => 37,
                    ],
                    [
                        'role' => 'Aksesori Kepala',
                        'slug' => 'classic-baseball-cap',
                        'sku' => 'BV-CAP-IVY',
                        'model_size' => 'All Size',
                        'x' => 50,
                        'y' => 8,
                    ],
                ],
            ],
            [
                'slug' => 'effortless-denim-day',
                'eyebrow' => 'StyleHint · Look 03',
                'title' => 'Effortless Denim Day',
                'category' => 'wanita',
                'category_label' => 'Wanita',
                'stylist_name' => 'Clara',
                'model_height' => '166 cm',
                'occasion' => 'Kasual harian',
                'description' => 'Potongan straight-leg jeans warna mid blue klasik yang memberikan siluet jenjang saat dipadukan dengan kaos esensial dan jam minimalis.',
                'image' => 'images/stylehint/effortless-denim-day.jpg',
                'image_position' => 'object-[50%_15%]',
                'items' => [
                    [
                        'role' => 'Atasan',
                        'slug' => 'oversized-cotton-tee',
                        'sku' => 'BV-TEE-BLK',
                        'model_size' => 'S',
                        'x' => 49,
                        'y' => 34,
                    ],
                    [
                        'role' => 'Bawahan',
                        'slug' => 'straight-leg-jeans',
                        'sku' => 'BV-JNS-MBL',
                        'model_size' => '30',
                        'x' => 44,
                        'y' => 62,
                    ],
                    [
                        'role' => 'Jam & Aksesori',
                        'slug' => 'minimalist-round-watch',
                        'sku' => 'BV-WTC-SLV',
                        'model_size' => 'All Size',
                        'x' => 61,
                        'y' => 51,
                    ],
                ],
            ],
            [
                'slug' => 'smart-denim-commute',
                'eyebrow' => 'StyleHint · Look 04',
                'title' => 'Smart Casual Commute',
                'category' => 'pria',
                'category_label' => 'Pria',
                'stylist_name' => 'Dimas',
                'model_height' => '178 cm',
                'occasion' => 'Kerja kreatif & perjalanan kota',
                'description' => 'Kemeja denim washed bernuansa ringan yang tetap rapi untuk bekerja, ditemani hoodie tebal hangat dan aksen jam tangan gold.',
                'image' => 'images/stylehint/smart-denim-commute.jpg',
                'image_position' => 'object-[50%_15%]',
                'items' => [
                    [
                        'role' => 'Kemeja',
                        'slug' => 'washed-denim-shirt',
                        'sku' => 'BV-DNM-LBL',
                        'model_size' => 'L',
                        'x' => 50,
                        'y' => 34,
                    ],
                    [
                        'role' => 'Outer Hangat',
                        'slug' => 'heavyweight-hoodie',
                        'sku' => 'BV-HOD-BLK',
                        'model_size' => 'L',
                        'x' => 37,
                        'y' => 38,
                    ],
                    [
                        'role' => 'Aksesori',
                        'slug' => 'minimalist-round-watch',
                        'sku' => 'BV-WTC-GLD',
                        'model_size' => 'All Size',
                        'x' => 65,
                        'y' => 53,
                    ],
                ],
            ],
            [
                'slug' => 'soft-pastel-stroll',
                'eyebrow' => 'StyleHint · Look 05',
                'title' => 'Soft Pastel City Stroll',
                'category' => 'wanita',
                'category_label' => 'Wanita',
                'stylist_name' => 'Rina',
                'model_height' => '165 cm',
                'occasion' => 'Brunch & jalan sore',
                'description' => 'Siluet mengalir antara midi dress berpotongan bersih, celana wide-leg warna dusty rose, serta tas mini berstruktur yang ringan dibawa.',
                'image' => 'images/stylehint/soft-pastel-stroll.jpg',
                'image_position' => 'object-[50%_15%]',
                'items' => [
                    [
                        'role' => 'Dress / Tunik',
                        'slug' => 'button-down-midi-dress',
                        'sku' => 'BV-DRS-RED',
                        'model_size' => 'M',
                        'x' => 55,
                        'y' => 42,
                    ],
                    [
                        'role' => 'Bawahan',
                        'slug' => 'pleated-wide-pants',
                        'sku' => 'BV-PNT-DRS',
                        'model_size' => 'M',
                        'x' => 45,
                        'y' => 80,
                    ],
                    [
                        'role' => 'Tas Selempang',
                        'slug' => 'structured-mini-bag',
                        'sku' => 'BV-BAG-TNG',
                        'model_size' => 'All Size',
                        'x' => 36,
                        'y' => 63,
                    ],
                ],
            ],
            [
                'slug' => 'active-kids-playday',
                'eyebrow' => 'StyleHint · Look 06',
                'title' => 'Active Kids Playday',
                'category' => 'anak',
                'category_label' => 'Anak',
                'stylist_name' => 'Arka',
                'model_height' => '118 cm',
                'occasion' => 'Bermain & petualangan luar ruang',
                'description' => 'Lapisan jaket denim yang lembut di dalam jaket hujan berwarna mustard cerah agar anak bebas bergerak di segala cuaca.',
                'image' => 'images/stylehint/active-kids-playday.jpg',
                'image_position' => 'object-[50%_15%]',
                'items' => [
                    [
                        'role' => 'Outer Tahan Air',
                        'slug' => 'kids-rain-jacket',
                        'sku' => 'BV-KRJ-MST',
                        'model_size' => '6-7 th',
                        'x' => 37,
                        'y' => 42,
                    ],
                    [
                        'role' => 'Layer Denim',
                        'slug' => 'kids-denim-jacket',
                        'sku' => 'BV-KDJ-BLU',
                        'model_size' => '6-7 th',
                        'x' => 50,
                        'y' => 39,
                    ],
                    [
                        'role' => 'Pelindung Kepala',
                        'slug' => 'classic-baseball-cap',
                        'sku' => 'BV-CAP-SND',
                        'model_size' => 'All Size',
                        'x' => 50,
                        'y' => 14,
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function filter(string $category = 'semua', ?MySizeAssist $mySizeAssist = null): array
    {
        $looks = self::looks($mySizeAssist);

        if ($category === 'semua' || $category === '') {
            return $looks;
        }

        return array_values(array_filter(
            $looks,
            fn (array $look): bool => $look['category'] === $category,
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug, ?MySizeAssist $mySizeAssist = null): ?array
    {
        foreach (self::looks($mySizeAssist) as $look) {
            if ($look['slug'] === $slug) {
                return $look;
            }
        }

        return null;
    }

    /**
     * Find all curated StyleHint looks featuring a specific catalog product slug.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forProduct(string $productSlug, ?MySizeAssist $mySizeAssist = null): array
    {
        return array_values(array_filter(
            self::looks($mySizeAssist),
            fn (array $look): bool => in_array($productSlug, $look['product_slugs'], true),
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function others(string $excludeSlug, int $limit = 3, ?MySizeAssist $mySizeAssist = null): array
    {
        $filtered = array_values(array_filter(
            self::looks($mySizeAssist),
            fn (array $look): bool => $look['slug'] !== $excludeSlug,
        ));

        return array_slice($filtered, 0, $limit);
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>|null
     */
    private static function enrichLook(array $definition, MySizeAssist $mySizeAssist): ?array
    {
        $enrichedItems = [];
        $totalPrice = 0;
        $availableTotalPrice = 0;
        $availableCount = 0;
        $productSlugs = [];

        foreach ($definition['items'] as $rawItem) {
            $product = Catalog::find($rawItem['slug']);

            if ($product === null) {
                continue;
            }

            $variant = Catalog::variant($product, $rawItem['sku']) ?? $product['variants'][0];
            $recommendation = $mySizeAssist->recommend($product);
            $recommendedSize = $recommendation['size'] ?? null;

            $defaultSize = $rawItem['model_size'];
            $sizeSource = 'model';

            if (
                $recommendedSize !== null
                && in_array($recommendedSize, $product['sizes'], true)
                && Catalog::stockFor($product, $variant['sku'], $recommendedSize) > 0
            ) {
                $defaultSize = $recommendedSize;
                $sizeSource = 'mysize';
            } elseif (Catalog::stockFor($product, $variant['sku'], $defaultSize) <= 0) {
                foreach ($product['sizes'] as $candidateSize) {
                    if (Catalog::stockFor($product, $variant['sku'], $candidateSize) > 0) {
                        $defaultSize = $candidateSize;
                        $sizeSource = 'available';
                        break;
                    }
                }
            }

            $isAvailable = Catalog::stockFor($product, $variant['sku'], $defaultSize) > 0;
            $price = (int) $product['price'];
            $totalPrice += $price;

            if ($isAvailable) {
                $availableTotalPrice += $price;
                $availableCount++;
            }

            $variantMap = [];

            foreach ($product['variants'] as $productVariant) {
                $variantMap[$productVariant['sku']] = [
                    'color' => $productVariant['color'],
                    'image_url' => $productVariant['image_url'],
                    'sizes' => $productVariant['size_stock'],
                ];
            }

            $productSlugs[] = $product['slug'];

            $enrichedItems[] = [
                'role' => $rawItem['role'],
                'slug' => $product['slug'],
                'product' => $product,
                'default_sku' => $variant['sku'],
                'default_color' => $variant['color'],
                'default_image' => $variant['image'],
                'default_image_url' => $variant['image_url'],
                'model_size' => $rawItem['model_size'],
                'default_size' => $defaultSize,
                'size_source' => $sizeSource,
                'recommended_size' => $recommendedSize,
                'is_available' => $isAvailable,
                'price' => $price,
                'price_formatted' => Catalog::rupiah($price),
                'x' => (int) $rawItem['x'],
                'y' => (int) $rawItem['y'],
                'variant_map' => $variantMap,
            ];
        }

        if ($enrichedItems === []) {
            return null;
        }

        return [
            'slug' => $definition['slug'],
            'eyebrow' => $definition['eyebrow'],
            'title' => $definition['title'],
            'category' => $definition['category'],
            'category_label' => $definition['category_label'],
            'stylist_name' => $definition['stylist_name'],
            'model_height' => $definition['model_height'],
            'occasion' => $definition['occasion'],
            'description' => $definition['description'],
            'image' => $definition['image'],
            'image_url' => Catalog::imageUrl($definition['image'], 'images/lookbook.jpg'),
            'image_position' => $definition['image_position'],
            'items' => $enrichedItems,
            'product_slugs' => array_values(array_unique($productSlugs)),
            'item_count' => count($enrichedItems),
            'total_price' => $totalPrice,
            'total_price_formatted' => Catalog::rupiah($totalPrice),
            'available_count' => $availableCount,
            'available_total_price' => $availableTotalPrice,
            'available_total_formatted' => Catalog::rupiah($availableTotalPrice),
        ];
    }
}
