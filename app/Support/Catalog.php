<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Catalog
{
    public const FREE_SHIPPING_THRESHOLD = 300000;

    public const SHIPPING_COST = 25000;

    /**
     * @var array<int, array<string, mixed>>|null
     */
    private static ?array $resolvedProducts = null;

    /**
     * @var array<string, int>
     */
    private static array $stockOverrides = [];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function categories(): array
    {
        return [
            [
                'name' => 'Wanita',
                'tagline' => 'Siluet yang mudah dipadupadankan',
                'image' => 'images/categories/wanita.jpg',
                'position' => 'object-[50%_24%]',
                'filter' => 'wanita',
            ],
            [
                'name' => 'Pria',
                'tagline' => 'Rapi, santai, tetap berselera',
                'image' => 'images/categories/pria.jpg',
                'position' => 'object-[50%_18%]',
                'filter' => 'pria',
            ],
            [
                'name' => 'Anak',
                'tagline' => 'Nyaman untuk bergerak seharian',
                'image' => 'images/categories/anak.jpg',
                'position' => 'object-[50%_22%]',
                'filter' => 'anak',
            ],
            [
                'name' => 'Aksesori',
                'tagline' => 'Detail kecil yang menyempurnakan',
                'image' => 'images/categories/aksesori.jpg',
                'position' => 'object-[62%_52%]',
                'filter' => 'aksesori',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function filters(): array
    {
        return [
            'semua' => 'Semua',
            'wanita' => 'Wanita',
            'pria' => 'Pria',
            'anak' => 'Anak',
            'aksesori' => 'Aksesori',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function collections(): array
    {
        return [
            'semua' => 'Semua',
            'baru' => 'Baru',
            'diskon' => 'Diskon',
            'terlaris' => 'Terlaris',
            'terbatas' => 'Edisi Terbatas',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function priceRanges(): array
    {
        return [
            'semua' => 'Semua harga',
            'under_150k' => 'Di bawah Rp 150.000',
            '150k_300k' => 'Rp 150.000 – Rp 300.000',
            '300k_500k' => 'Rp 300.000 – Rp 500.000',
            'over_500k' => 'Di atas Rp 500.000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function sortOptions(): array
    {
        return [
            'rekomendasi' => 'Rekomendasi',
            'harga-terendah' => 'Harga terendah',
            'harga-tertinggi' => 'Harga tertinggi',
            'diskon' => 'Diskon terbesar',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allSizes(): array
    {
        $preferredOrder = ['S', 'M', 'L', 'XL', '28', '30', '32', '34', '36', '37', '38', '39', '40', '41', '42', '43', '4-5 th', '6-7 th', '8-9 th', '10-11 th', 'All Size'];
        $sizes = [];

        foreach (self::products() as $product) {
            foreach ($product['sizes'] as $size) {
                if (! in_array($size, $sizes, true)) {
                    $sizes[] = $size;
                }
            }
        }

        usort($sizes, function (string $a, string $b) use ($preferredOrder): int {
            $positionA = array_search($a, $preferredOrder, true);
            $positionB = array_search($b, $preferredOrder, true);

            return ($positionA === false ? PHP_INT_MAX : $positionA) <=> ($positionB === false ? PHP_INT_MAX : $positionB);
        });

        return array_values($sizes);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function onSale(): array
    {
        return array_values(array_filter(
            self::products(),
            fn (array $product): bool => $product['compare_price'] !== null && $product['compare_price'] > $product['price'],
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function newArrivals(): array
    {
        return array_values(array_filter(
            self::products(),
            fn (array $product): bool => ($product['badge'] ?? null) === 'Baru',
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function featured(int $limit = 4): array
    {
        $priority = ['Best Seller' => 0, 'Edisi Terbatas' => 1, '-19%' => 2, 'Baru' => 3];
        $products = self::products();

        usort($products, fn (array $a, array $b): int => ($priority[$a['badge'] ?? ''] ?? 99) <=> ($priority[$b['badge'] ?? ''] ?? 99));

        return array_slice($products, 0, $limit);
    }

    /**
     * @param  array{q?: string, kategori?: string, koleksi?: string, ukuran?: string, harga?: string, urutkan?: string}  $filters
     * @return array<int, array<string, mixed>>
     */
    public static function filter(array $filters): array
    {
        $query = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        $terms = $query === '' ? [] : preg_split('/\s+/', $query, -1, PREG_SPLIT_NO_EMPTY);
        $category = (string) ($filters['kategori'] ?? 'semua');
        $collection = (string) ($filters['koleksi'] ?? 'semua');
        $size = (string) ($filters['ukuran'] ?? 'semua');
        $priceRange = (string) ($filters['harga'] ?? 'semua');
        $sort = (string) ($filters['urutkan'] ?? 'rekomendasi');

        $products = array_values(array_filter(self::products(), function (array $product) use ($terms, $category, $collection, $size, $priceRange): bool {
            if ($terms !== []) {
                $colors = implode(' ', array_column($product['variants'], 'color'));
                $haystack = mb_strtolower(implode(' ', [
                    $product['name'],
                    $product['category_label'],
                    $product['keywords'] ?? '',
                    $colors,
                ]));

                foreach ($terms as $term) {
                    if (! str_contains($haystack, $term)) {
                        return false;
                    }
                }
            }

            if ($category !== 'semua' && $product['category'] !== $category) {
                return false;
            }

            if ($collection !== 'semua' && ! self::matchesCollection($product, $collection)) {
                return false;
            }

            if ($size !== 'semua' && ! in_array($size, $product['sizes'], true)) {
                return false;
            }

            if ($priceRange !== 'semua' && ! self::matchesPriceRange((int) $product['price'], $priceRange)) {
                return false;
            }

            return true;
        }));

        if ($sort === 'harga-terendah') {
            usort($products, fn (array $a, array $b): int => $a['price'] <=> $b['price']);
        } elseif ($sort === 'harga-tertinggi') {
            usort($products, fn (array $a, array $b): int => $b['price'] <=> $a['price']);
        } elseif ($sort === 'diskon') {
            usort($products, function (array $a, array $b): int {
                $discountA = $a['compare_price'] ? ($a['compare_price'] - $a['price']) / $a['compare_price'] : 0;
                $discountB = $b['compare_price'] ? ($b['compare_price'] - $b['price']) / $b['compare_price'] : 0;

                return $discountB <=> $discountA;
            });
        }

        return $products;
    }

    /**
     * @param  array<string, mixed>  $product
     */
    private static function matchesCollection(array $product, string $collection): bool
    {
        return match ($collection) {
            'baru' => ($product['badge'] ?? null) === 'Baru',
            'diskon' => $product['compare_price'] !== null && $product['compare_price'] > $product['price'],
            'terlaris' => ($product['badge'] ?? null) === 'Best Seller',
            'terbatas' => ($product['badge'] ?? null) === 'Edisi Terbatas',
            default => false,
        };
    }

    private static function matchesPriceRange(int $price, string $range): bool
    {
        return match ($range) {
            'under_150k' => $price < 150000,
            '150k_300k' => $price >= 150000 && $price < 300000,
            '300k_500k' => $price >= 300000 && $price < 500000,
            'over_500k' => $price >= 500000,
            default => true,
        };
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function limitedOffers(): array
    {
        return array_values(array_filter(
            self::products(),
            fn (array $product): bool => ! empty($product['is_limited_offer']),
        ));
    }

    public static function flushCache(): null
    {
        self::$resolvedProducts = null;

        return null;
    }

    /**
     * Seed the baseline catalog into `products` & `product_variants` when the database table is empty.
     */
    public static function ensureDatabaseSeeded(): void
    {
        if (! Product::tableAvailable() || Product::query()->exists()) {
            return;
        }

        self::syncDefaultDefinitionsToDatabase();
    }

    public static function syncDefaultDefinitionsToDatabase(): void
    {
        foreach (self::defaultDefinitions() as $productIndex => $definition) {
            $endsAt = isset($definition['limited_offer_ends_at']) && $definition['limited_offer_ends_at'] !== null
                ? Carbon::parse((string) $definition['limited_offer_ends_at'])
                : null;

            $product = Product::updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['name'],
                    'category' => $definition['category'],
                    'category_label' => $definition['category_label'],
                    'keywords' => $definition['keywords'] ?? '',
                    'description' => $definition['description'],
                    'price' => (int) $definition['price'],
                    'compare_price' => $definition['compare_price'] !== null ? (int) $definition['compare_price'] : null,
                    'limited_offer_price' => $definition['limited_offer_price'] ?? null,
                    'limited_offer_ends_at' => $endsAt,
                    'badge' => $definition['badge'] ?? null,
                    'sizes' => $definition['sizes'],
                    'chart' => $definition['chart'] ?? null,
                    'model_info' => $definition['model_info'] ?? null,
                    'angles' => $definition['angles'] ?? [],
                    'is_active' => true,
                    'sort_order' => $productIndex,
                ],
            );

            foreach ($definition['variants'] as $variantIndex => $rawVariant) {
                $sizeStock = self::resolveSizeStock(
                    slug: $definition['slug'],
                    sku: $rawVariant['sku'],
                    sizes: $definition['sizes'],
                    totalStock: (int) $rawVariant['stock'],
                    explicitSizeStock: $rawVariant['size_stock'] ?? null,
                );

                ProductVariant::updateOrCreate(
                    ['sku' => $rawVariant['sku']],
                    [
                        'product_id' => $product->id,
                        'color' => $rawVariant['color'],
                        'hex' => $rawVariant['hex'],
                        'image' => $rawVariant['image'],
                        'size_stock' => $sizeStock,
                        'stock' => array_sum($sizeStock),
                        'sort_order' => $variantIndex,
                    ],
                );
            }
        }

        self::flushCache();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function products(): array
    {
        if (self::$resolvedProducts !== null) {
            return self::$resolvedProducts;
        }

        if (Product::tableAvailable() && Product::query()->exists()) {
            $models = Product::query()
                ->where('is_active', true)
                ->with('variants')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            $definitions = $models
                ->filter(fn (Product $model): bool => $model->variants->isNotEmpty())
                ->map(fn (Product $model): array => $model->toCatalogDefinition())
                ->values()
                ->all();

            self::$resolvedProducts = array_map(fn (array $product): array => self::enrich($product), $definitions);

            return self::$resolvedProducts;
        }

        self::$resolvedProducts = array_map(
            fn (array $product): array => self::enrich($product),
            self::defaultDefinitions(),
        );

        return self::$resolvedProducts;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function defaultDefinitions(): array
    {
        return [
            [
                'slug' => 'button-down-midi-dress',
                'keywords' => 'dress gaun midi wanita merah',
                'name' => 'Button-Down Midi Dress',
                'category' => 'wanita',
                'category_label' => 'Wanita',
                'price' => 349000,
                'compare_price' => 429000,
                'is_limited_offer' => true,
                'limited_offer_ends_at' => now()->addDays(5)->endOfDay()->toIso8601String(),
                'badge' => '-19%',
                'description' => 'Dress midi dengan potongan rapi dan detail kancing depan. Warna merah yang berani untuk tampilan yang langsung menonjol.',
                'sizes' => ['S', 'M', 'L'],
                'chart' => 'top',
                'model_info' => [
                    'height' => '168 cm',
                    'size_worn' => 'M',
                    'summary' => 'Tinggi model 168 cm, mengenakan ukuran M',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak penuh', 'caption' => 'Siluet midi A-line penuh · Tinggi model 168 cm, mengenakan ukuran M.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail kerah & bahu', 'caption' => 'Potongan kerah V rapi dengan lipit bahu yang jatuh lembut.', 'origin' => '50% 28%', 'scale' => 1.7],
                    ['key' => 'stitching', 'label' => 'Detail pinggang & sabuk', 'caption' => 'Aksen sabuk anyam di pinggang dengan jahitan lipit yang presisi.', 'origin' => '50% 52%', 'scale' => 1.85],
                    ['key' => 'fabric', 'label' => 'Tekstur kain & motif', 'caption' => 'Detail motif bordir halus di atas kain yang ringan dan adem.', 'origin' => '46% 72%', 'scale' => 2.1],
                ],
                'variants' => [
                    ['color' => 'Red', 'hex' => '#c8202f', 'sku' => 'BV-DRS-RED', 'image' => 'images/products/button-down-midi-dress', 'stock' => 8, 'size_stock' => ['S' => 3, 'M' => 5, 'L' => 0]],
                    ['color' => 'Burgundy', 'hex' => '#6f1523', 'sku' => 'BV-DRS-BRG', 'image' => 'images/products/button-down-midi-dress-burgundy', 'stock' => 6, 'size_stock' => ['S' => 0, 'M' => 4, 'L' => 2]],
                ],
            ],
            [
                'slug' => 'oversized-cotton-tee',
                'keywords' => 'kaos t-shirt tee pria putih',
                'name' => 'Oversized Cotton Tee',
                'category' => 'pria',
                'category_label' => 'Pria',
                'price' => 149000,
                'compare_price' => null,
                'badge' => 'Best Seller',
                'description' => 'Kaos katun oversized dengan drop shoulder yang nyaman dipakai seharian. Esensial yang mudah dipadukan dengan jeans, kulot, atau outer.',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'chart' => 'top',
                'model_info' => [
                    'height' => '178 cm',
                    'size_worn' => 'L',
                    'summary' => 'Tinggi model 178 cm, mengenakan ukuran L',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak depan', 'caption' => 'Siluet boxy jatuh santai · Tinggi model 178 cm, mengenakan ukuran L.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail kerah & bahu', 'caption' => 'Kerah crew rib padat yang tidak mudah melar setelah dicuci.', 'origin' => '48% 14%', 'scale' => 1.8],
                    ['key' => 'stitching', 'label' => 'Detail lengan & jahitan', 'caption' => 'Potongan drop-shoulder dengan kelim lengan jahit ganda yang rapi.', 'origin' => '74% 34%', 'scale' => 1.9],
                    ['key' => 'fabric', 'label' => 'Tekstur katun & kelim', 'caption' => 'Permukaan katun combed lembut dengan ketebalan pas untuk harian.', 'origin' => '50% 78%', 'scale' => 2.1],
                ],
                'variants' => [
                    ['color' => 'White', 'hex' => '#f2efe9', 'sku' => 'BV-TEE-WHT', 'image' => 'images/products/oversized-cotton-tee', 'stock' => 18, 'size_stock' => ['S' => 4, 'M' => 7, 'L' => 5, 'XL' => 2]],
                    ['color' => 'Black', 'hex' => '#1c1b1a', 'sku' => 'BV-TEE-BLK', 'image' => 'images/products/oversized-cotton-tee-black', 'stock' => 14, 'size_stock' => ['S' => 3, 'M' => 6, 'L' => 5, 'XL' => 0]],
                ],
            ],
            [
                'slug' => 'rust-bomber-jacket',
                'keywords' => 'jaket bomber outer pria rust',
                'name' => 'Rust Bomber Jacket',
                'category' => 'pria',
                'category_label' => 'Pria',
                'price' => 499000,
                'compare_price' => null,
                'badge' => 'Baru',
                'description' => 'Bomber jacket dengan warna rust hangat dan siluet sedikit oversized. Ringan, mudah dipadukan, cocok untuk cuaca sejuk atau malam yang berangin.',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'chart' => 'top',
                'model_info' => [
                    'height' => '176 cm',
                    'size_worn' => 'L',
                    'summary' => 'Tinggi model 176 cm, mengenakan ukuran L',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak depan', 'caption' => 'Siluet bomber klasik yang ringan · Tinggi model 176 cm, mengenakan ukuran L.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail kerah & ritsleting', 'caption' => 'Kerah rib bomber lembut dengan ritsleting logam penuh di bagian depan.', 'origin' => '50% 26%', 'scale' => 1.8],
                    ['key' => 'stitching', 'label' => 'Detail saku lengan', 'caption' => 'Saku utilitas beritsleting di lengan kiri dengan jahitan penguat.', 'origin' => '76% 48%', 'scale' => 2.0],
                    ['key' => 'fabric', 'label' => 'Detail saku & rib bawah', 'caption' => 'Saku samping miring dan rib elastis yang menjaga bentuk jaket.', 'origin' => '52% 76%', 'scale' => 1.85],
                ],
                'variants' => [
                    ['color' => 'Rust', 'hex' => '#a8553c', 'sku' => 'BV-BMB-RST', 'image' => 'images/products/rust-bomber-jacket', 'stock' => 6, 'size_stock' => ['S' => 2, 'M' => 2, 'L' => 2, 'XL' => 0]],
                    ['color' => 'Black', 'hex' => '#1c1b1a', 'sku' => 'BV-BMB-BLK', 'image' => 'images/products/rust-bomber-jacket-black', 'stock' => 8, 'size_stock' => ['S' => 2, 'M' => 3, 'L' => 2, 'XL' => 1]],
                ],
            ],
            [
                'slug' => 'structured-mini-bag',
                'keywords' => 'tas handbag selempang aksesori tangerine',
                'name' => 'Structured Mini Bag',
                'category' => 'aksesori',
                'category_label' => 'Aksesori',
                'price' => 459000,
                'compare_price' => null,
                'badge' => 'Edisi Terbatas',
                'description' => 'Tas mini berstruktur dengan ruang cukup untuk barang harian. Warna tangerine yang ceria jadi aksen untuk outfit netral.',
                'sizes' => ['All Size'],
                'chart' => null,
                'model_info' => [
                    'height' => null,
                    'size_worn' => 'All Size',
                    'summary' => 'Dimensi 22 × 16 × 9 cm · Ukuran All Size',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak utama', 'caption' => 'Siluet tas mini berstruktur · Dimensi 22 × 16 × 9 cm (All Size).', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail pegangan & strap', 'caption' => 'Pegangan atas kokoh dilengkapi pengait tali selempang di sisi samping.', 'origin' => '50% 24%', 'scale' => 1.8],
                    ['key' => 'stitching', 'label' => 'Detail penutup & pengait', 'caption' => 'Flap penutup halus dengan aksen pengunci logam yang aman.', 'origin' => '50% 52%', 'scale' => 2.0],
                    ['key' => 'fabric', 'label' => 'Tekstur anyaman', 'caption' => 'Detail anyaman padat yang rapi dan menjaga struktur tas tetap tegak.', 'origin' => '50% 76%', 'scale' => 2.1],
                ],
                'variants' => [
                    ['color' => 'Tangerine', 'hex' => '#e07a3f', 'sku' => 'BV-BAG-TNG', 'image' => 'images/products/structured-mini-bag', 'stock' => 4, 'size_stock' => ['All Size' => 4]],
                    ['color' => 'Black', 'hex' => '#1c1b1a', 'sku' => 'BV-BAG-BLK', 'image' => 'images/products/structured-mini-bag-black', 'stock' => 0, 'size_stock' => ['All Size' => 0]],
                ],
            ],
            [
                'slug' => 'heavyweight-hoodie',
                'keywords' => 'hoodie sweater sweatshirt jaket pria',
                'name' => 'Heavyweight Hoodie',
                'category' => 'pria',
                'category_label' => 'Pria',
                'price' => 379000,
                'compare_price' => null,
                'badge' => null,
                'description' => 'Hoodie bahan tebal dengan potongan longgar dan kangaroo pocket. Hangat, nyaman, dan tetap rapi untuk dipakai berulang.',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'chart' => 'top',
                'model_info' => [
                    'height' => '177 cm',
                    'size_worn' => 'L',
                    'summary' => 'Tinggi model 177 cm, mengenakan ukuran L',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak belakang & siluet', 'caption' => 'Siluet longgar dengan tudung penuh · Tinggi model 177 cm, mengenakan ukuran L.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail konstruksi tudung', 'caption' => 'Tudung dua lapis yang tebal dan tetap berstruktur saat dikenakan.', 'origin' => '47% 18%', 'scale' => 1.75],
                    ['key' => 'stitching', 'label' => 'Detail bahu & lengan', 'caption' => 'Potongan bahu longgar untuk kenyamanan bergerak dan layering.', 'origin' => '72% 48%', 'scale' => 1.85],
                    ['key' => 'fabric', 'label' => 'Tekstur fleece & rib', 'caption' => 'Bahan heavyweight fleece hangat dengan rib pinggang elastis yang rapat.', 'origin' => '50% 76%', 'scale' => 2.05],
                ],
                'variants' => [
                    ['color' => 'Heather Grey', 'hex' => '#9a9a98', 'sku' => 'BV-HOD-HGR', 'image' => 'images/products/heavyweight-hoodie', 'stock' => 12],
                    ['color' => 'Black', 'hex' => '#1c1b1a', 'sku' => 'BV-HOD-BLK', 'image' => 'images/products/heavyweight-hoodie-black', 'stock' => 10],
                ],
            ],
            [
                'slug' => 'straight-leg-jeans',
                'keywords' => 'celana jeans denim wanita',
                'name' => 'Straight Leg Jeans',
                'category' => 'wanita',
                'category_label' => 'Wanita',
                'price' => 399000,
                'compare_price' => null,
                'badge' => 'Baru',
                'description' => 'Jeans straight leg dengan warna mid blue yang klasik. Potongan lurus yang membersihkan siluet dan nyaman untuk aktivitas seharian.',
                'sizes' => ['28', '30', '32', '34'],
                'chart' => 'pants',
                'model_info' => [
                    'height' => '167 cm',
                    'size_worn' => '30',
                    'summary' => 'Tinggi model 167 cm, mengenakan ukuran 30',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak penuh', 'caption' => 'Potongan lurus dari paha hingga mata kaki · Tinggi model 167 cm, mengenakan ukuran 30.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail pinggang & saku', 'caption' => 'Potongan pinggang mid-high dengan jahitan saku depan yang kokoh.', 'origin' => '48% 14%', 'scale' => 1.85],
                    ['key' => 'stitching', 'label' => 'Tekstur & wash denim', 'caption' => 'Karakter washed denim pilihan dengan detail jahitan kontras yang rapi.', 'origin' => '46% 36%', 'scale' => 1.95],
                    ['key' => 'fabric', 'label' => 'Detail kelim bawah', 'caption' => 'Bukaan kaki straight-cut dengan finishing kelim bawah klasik.', 'origin' => '46% 84%', 'scale' => 1.9],
                ],
                'variants' => [
                    ['color' => 'Mid Blue', 'hex' => '#4f6b8a', 'sku' => 'BV-JNS-MBL', 'image' => 'images/products/straight-leg-jeans', 'stock' => 9, 'size_stock' => ['28' => 2, '30' => 4, '32' => 3, '34' => 0]],
                    ['color' => 'Ecru', 'hex' => '#d8c9b6', 'sku' => 'BV-JNS-ECR', 'image' => 'images/products/straight-leg-jeans-ecru', 'stock' => 7, 'size_stock' => ['28' => 2, '30' => 3, '32' => 2, '34' => 0]],
                ],
            ],
            [
                'slug' => 'kids-denim-jacket',
                'keywords' => 'jaket anak denim',
                'name' => 'Kids Denim Jacket',
                'category' => 'anak',
                'category_label' => 'Anak',
                'price' => 279000,
                'compare_price' => null,
                'badge' => 'Baru',
                'description' => 'Jaket denim anak dengan detail jahitan klasik. Bahan kuat namun tetap nyaman untuk bergerak dan bermain.',
                'sizes' => ['4-5 th', '6-7 th', '8-9 th', '10-11 th'],
                'chart' => 'kids',
                'model_info' => [
                    'height' => '118 cm',
                    'size_worn' => '6-7 th',
                    'summary' => 'Tinggi model anak 118 cm, mengenakan ukuran 6-7 th',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak depan', 'caption' => 'Potongan jaket nyaman untuk anak aktif · Tinggi model anak 118 cm, mengenakan ukuran 6-7 th.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail kerah & kancing', 'caption' => 'Kerah klasik dengan kancing logam kuat yang mudah dibuka-tutup.', 'origin' => '48% 58%', 'scale' => 1.75],
                    ['key' => 'stitching', 'label' => 'Detail saku dada & jahitan', 'caption' => 'Saku dada bertutup dengan jahitan ganda khas jaket denim.', 'origin' => '70% 68%', 'scale' => 1.95],
                    ['key' => 'fabric', 'label' => 'Tekstur denim lembut', 'caption' => 'Denim washed yang sudah dilembutkan agar ramah di kulit anak.', 'origin' => '34% 82%', 'scale' => 2.1],
                ],
                'variants' => [
                    ['color' => 'Blue', 'hex' => '#5b7a9d', 'sku' => 'BV-KDJ-BLU', 'image' => 'images/products/kids-denim-jacket', 'stock' => 7],
                    ['color' => 'Ecru', 'hex' => '#d8c9b6', 'sku' => 'BV-KDJ-ECR', 'image' => 'images/products/kids-denim-jacket-ecru', 'stock' => 5],
                ],
            ],
            [
                'slug' => 'minimalist-round-watch',
                'keywords' => 'jam tangan arloji aksesori',
                'name' => 'Minimalist Round Watch',
                'category' => 'aksesori',
                'category_label' => 'Aksesori',
                'price' => 549000,
                'compare_price' => null,
                'badge' => null,
                'description' => 'Jam tangan bulat minimalis dengan tali lembut dan tampilan bersih. Detail kecil yang menyempurnakan penampilan harian.',
                'sizes' => ['All Size'],
                'chart' => null,
                'model_info' => [
                    'height' => null,
                    'size_worn' => 'All Size',
                    'summary' => 'Diameter dial 38 mm · Strap dapat disesuaikan (All Size)',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak utama', 'caption' => 'Desain minimalis bersih · Diameter dial 38 mm (All Size).', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail dial & bezel', 'caption' => 'Bezel bulat tipis dengan tampilan dial polos yang modern.', 'origin' => '32% 46%', 'scale' => 1.9],
                    ['key' => 'stitching', 'label' => 'Detail buckle & pengunci', 'caption' => 'Pengunci pin buckle presisi dengan dua loop penahan tali.', 'origin' => '66% 18%', 'scale' => 1.95],
                    ['key' => 'fabric', 'label' => 'Tekstur strap', 'caption' => 'Permukaan strap matte lembut dengan lubang penyesuaian ukuran pergelangan.', 'origin' => '64% 64%', 'scale' => 2.0],
                ],
                'variants' => [
                    ['color' => 'Silver', 'hex' => '#c9c9c7', 'sku' => 'BV-WTC-SLV', 'image' => 'images/products/minimalist-round-watch', 'stock' => 5],
                    ['color' => 'Gold', 'hex' => '#c9a227', 'sku' => 'BV-WTC-GLD', 'image' => 'images/products/minimalist-round-watch-gold', 'stock' => 6],
                ],
            ],
            [
                'slug' => 'washed-denim-shirt',
                'keywords' => 'kemeja denim pria',
                'name' => 'Washed Denim Shirt',
                'category' => 'pria',
                'category_label' => 'Pria',
                'price' => 329000,
                'compare_price' => null,
                'badge' => 'Baru',
                'description' => 'Kemeja denim washed dengan warna biru lembut. Bisa dipakai sebagai kemeja tunggal atau layering di luar kaos.',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'chart' => 'top',
                'model_info' => [
                    'height' => '175 cm',
                    'size_worn' => 'L',
                    'summary' => 'Tinggi model 175 cm, mengenakan ukuran L',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak depan', 'caption' => 'Potongan regular-relaxed serbaguna · Tinggi model 175 cm, mengenakan ukuran L.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail kerah & kancing', 'caption' => 'Kerah kemeja rapi dengan deretan kancing depan bernuansa bersih.', 'origin' => '49% 28%', 'scale' => 1.9],
                    ['key' => 'stitching', 'label' => 'Detail saku dada & jahitan', 'caption' => 'Saku tempel di dada kiri dengan jahitan tepi yang halus.', 'origin' => '56% 46%', 'scale' => 2.05],
                    ['key' => 'fabric', 'label' => 'Detail manset & kelim', 'caption' => 'Manset lengan berkancing yang mudah digulung untuk tampilan santai.', 'origin' => '84% 58%', 'scale' => 1.95],
                ],
                'variants' => [
                    ['color' => 'Light Blue', 'hex' => '#9db4c9', 'sku' => 'BV-DNM-LBL', 'image' => 'images/products/washed-denim-shirt', 'stock' => 11],
                    ['color' => 'Ecru', 'hex' => '#d8c9b6', 'sku' => 'BV-DNM-ECR', 'image' => 'images/products/washed-denim-shirt-ecru', 'stock' => 8],
                ],
            ],
            [
                'slug' => 'pleated-wide-pants',
                'keywords' => 'celana kulot wide pants wanita',
                'name' => 'Pleated Wide Pants',
                'category' => 'wanita',
                'category_label' => 'Wanita',
                'price' => 329000,
                'compare_price' => null,
                'badge' => null,
                'description' => 'Celana kulot lebar dengan lipatan depan yang rapi. Potongan flowy dan nyaman untuk kegiatan seharian.',
                'sizes' => ['S', 'M', 'L', 'XL'],
                'chart' => 'pants',
                'model_info' => [
                    'height' => '166 cm',
                    'size_worn' => 'M',
                    'summary' => 'Tinggi model 166 cm, mengenakan ukuran M',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak penuh', 'caption' => 'Siluet santai yang jatuh memanjang · Tinggi model 166 cm, mengenakan ukuran M.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail pinggang & saku', 'caption' => 'Pinggang elastis nyaman dengan detail saku bertutup di bagian depan.', 'origin' => '44% 16%', 'scale' => 1.85],
                    ['key' => 'stitching', 'label' => 'Tekstur kain flowy', 'caption' => 'Permukaan kain ringan bertekstur lembut yang tidak mudah kusut.', 'origin' => '52% 48%', 'scale' => 2.05],
                    ['key' => 'fabric', 'label' => 'Detail potongan bawah', 'caption' => 'Finishing pergelangan kaki rapi yang nyaman untuk berbagai alas kaki.', 'origin' => '66% 84%', 'scale' => 1.9],
                ],
                'variants' => [
                    ['color' => 'Dusty Rose', 'hex' => '#c99a94', 'sku' => 'BV-PNT-DRS', 'image' => 'images/products/pleated-wide-pants', 'stock' => 10],
                    ['color' => 'Black', 'hex' => '#1c1b1a', 'sku' => 'BV-PNT-BLK', 'image' => 'images/products/pleated-wide-pants-black', 'stock' => 9],
                ],
            ],
            [
                'slug' => 'classic-baseball-cap',
                'keywords' => 'topi cap aksesori',
                'name' => 'Classic Baseball Cap',
                'category' => 'aksesori',
                'category_label' => 'Aksesori',
                'price' => 129000,
                'compare_price' => null,
                'badge' => null,
                'description' => 'Topi baseball klasik dengan bentuk simpul, nyaman dipakai seharian. Warna ivory yang netral untuk melengkapi gaya santai.',
                'sizes' => ['All Size'],
                'chart' => null,
                'model_info' => [
                    'height' => null,
                    'size_worn' => 'All Size',
                    'summary' => 'Lingkar kepala 55–60 cm · Strap belakang dapat disesuaikan (All Size)',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak utama', 'caption' => 'Siluet baseball cap klasik · Lingkar kepala 55–60 cm (All Size).', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail panel depan', 'caption' => 'Panel depan berstruktur lembut yang menjaga bentuk topi tetap rapi.', 'origin' => '48% 42%', 'scale' => 1.85],
                    ['key' => 'stitching', 'label' => 'Detail jahitan visor', 'caption' => 'Visor melengkung dengan barisan jahitan sejajar yang kokoh.', 'origin' => '34% 66%', 'scale' => 1.95],
                    ['key' => 'fabric', 'label' => 'Tekstur panel sirkulasi', 'caption' => 'Panel berpori di bagian belakang agar kepala tetap sejuk seharian.', 'origin' => '78% 42%', 'scale' => 2.05],
                ],
                'variants' => [
                    ['color' => 'Ivory', 'hex' => '#efece7', 'sku' => 'BV-CAP-IVY', 'image' => 'images/products/classic-baseball-cap', 'stock' => 15],
                    ['color' => 'Sand', 'hex' => '#d8c9b6', 'sku' => 'BV-CAP-SND', 'image' => 'images/products/classic-baseball-cap-sand', 'stock' => 12],
                ],
            ],
            [
                'slug' => 'kids-rain-jacket',
                'keywords' => 'jaket hujan anak',
                'name' => 'Kids Rain Jacket',
                'category' => 'anak',
                'category_label' => 'Anak',
                'price' => 259000,
                'compare_price' => null,
                'badge' => null,
                'description' => 'Jaket hujan anak berwarna mustard dengan hood dan bahan tahan air. Siap menemani hari-hari aktif di luar rumah.',
                'sizes' => ['4-5 th', '6-7 th', '8-9 th', '10-11 th'],
                'chart' => 'kids',
                'model_info' => [
                    'height' => '112 cm',
                    'size_worn' => '4-5 th',
                    'summary' => 'Tinggi model anak 112 cm, mengenakan ukuran 4-5 th',
                ],
                'angles' => [
                    ['key' => 'front', 'label' => 'Tampak belakang & siluet', 'caption' => 'Potongan parka pelindung hujan · Tinggi model anak 112 cm, mengenakan ukuran 4-5 th.', 'origin' => '50% 50%', 'scale' => 1.0],
                    ['key' => 'collar', 'label' => 'Detail tudung pelindung', 'caption' => 'Tudung ergonomis dengan kancing samping untuk melindungi kepala dari angin.', 'origin' => '44% 38%', 'scale' => 1.9],
                    ['key' => 'stitching', 'label' => 'Tekstur bahan tahan air', 'caption' => 'Lapisan luar water-repellent yang menahan cipratan air hujan ringan.', 'origin' => '50% 58%', 'scale' => 2.05],
                    ['key' => 'fabric', 'label' => 'Detail kelim bawah', 'caption' => 'Potongan belakang sedikit memanjang agar pakaian dalam tetap kering.', 'origin' => '46% 74%', 'scale' => 1.95],
                ],
                'variants' => [
                    ['color' => 'Mustard', 'hex' => '#c9a227', 'sku' => 'BV-KRJ-MST', 'image' => 'images/products/kids-rain-jacket', 'stock' => 6],
                    ['color' => 'Blue', 'hex' => '#4f6b8a', 'sku' => 'BV-KRJ-BLU', 'image' => 'images/products/kids-rain-jacket-blue', 'stock' => 7],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        foreach (self::products() as $product) {
            if ($product['slug'] === $slug) {
                return $product;
            }
        }

        return null;
    }

    /**
     * Resolve a colorway variant by SKU. A null/empty SKU returns the default (first) variant.
     *
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>|null
     */
    public static function variant(array $product, ?string $sku): ?array
    {
        $variants = $product['variants'] ?? [];

        if ($sku === null || $sku === '') {
            return $variants[0] ?? null;
        }

        foreach ($variants as $variant) {
            if ($variant['sku'] === $sku) {
                return $variant;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function related(string $slug, int $limit = 4): array
    {
        $products = self::products();
        $current = self::find($slug);

        if ($current === null) {
            return [];
        }

        $sameCategory = array_values(array_filter(
            $products,
            fn (array $product): bool => $product['slug'] !== $slug && $product['category'] === $current['category'],
        ));

        $otherCategories = array_values(array_filter(
            $products,
            fn (array $product): bool => $product['slug'] !== $slug && $product['category'] !== $current['category'],
        ));

        return array_slice([...$sameCategory, ...$otherCategories], 0, $limit);
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function searchIndex(): array
    {
        return array_map(function (array $product): array {
            $colors = implode(' ', array_column($product['variants'], 'color'));

            return [
                'slug' => $product['slug'],
                'name' => $product['name'],
                'category_label' => $product['category_label'],
                'color' => $product['color'],
                'keywords' => trim($product['keywords'].' '.$colors),
                'price' => self::rupiah($product['price']),
                'compare_price' => $product['compare_price'] ? self::rupiah((int) $product['compare_price']) : '',
                'badge' => (string) ($product['badge'] ?? ''),
                'is_limited_offer' => ! empty($product['is_limited_offer']) ? '1' : '0',
                'image' => asset($product['image']),
                'url' => route('products.show', $product['slug']),
            ];
        }, self::products());
    }

    public static function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * Resolve a stored image path (uploaded storage path, public path, extensionless preset, or URL).
     */
    public static function resolveImagePath(?string $path, string $fallback = 'images/hero.jpg'): string
    {
        $normalized = ltrim(str_replace('\\', '/', trim((string) $path)), '/');

        if ($normalized === '') {
            return $fallback;
        }

        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return $normalized;
        }

        $existing = self::findExistingImage($normalized);

        if ($existing !== null) {
            return $existing;
        }

        if (str_starts_with($normalized, 'storage/') && preg_match('/\.(jpe?g|png|webp)$/i', $normalized) === 1) {
            return $normalized;
        }

        return $fallback;
    }

    /**
     * Build a public URL for a stored product or StyleHint image path.
     */
    public static function imageUrl(?string $path, string $fallback = 'images/hero.jpg'): string
    {
        $resolved = self::resolveImagePath($path, $fallback);

        if (str_starts_with($resolved, 'http://') || str_starts_with($resolved, 'https://')) {
            return $resolved;
        }

        return asset($resolved);
    }

    /**
     * Resolve available stock for a variant, optionally narrowed to a specific size.
     *
     * @param  array<string, mixed>  $product
     */
    public static function stockFor(array $product, ?string $sku, ?string $size = null): int
    {
        $variant = self::variant($product, $sku);

        if ($variant === null) {
            return 0;
        }

        if ($size === null || $size === '') {
            return (int) $variant['stock'];
        }

        return (int) ($variant['size_stock'][$size] ?? 0);
    }

    public static function overrideStock(string $slug, string $sku, string $size, int $stock): void
    {
        self::$stockOverrides["{$slug}|{$sku}|{$size}"] = max(0, $stock);
        self::$resolvedProducts = null;
    }

    public static function clearStockOverrides(): void
    {
        self::$stockOverrides = [];
        self::$resolvedProducts = null;
    }

    /**
     * @param  array<string, mixed>  $product
     * @return array<string, mixed>
     */
    private static function enrich(array $product): array
    {
        $variants = [];
        $defaultImage = '';
        $angles = $product['angles'] ?? [];

        foreach ($product['variants'] as $variant) {
            $image = self::resolveVariantImage($variant['image'], $defaultImage);

            if ($defaultImage === '') {
                $defaultImage = $image;
            }

            $gallery = self::buildVariantGallery($variant['image'], $image, $angles, $variant['images'] ?? []);
            $sizeStock = self::resolveSizeStock(
                slug: $product['slug'],
                sku: $variant['sku'],
                sizes: $product['sizes'],
                totalStock: (int) $variant['stock'],
                explicitSizeStock: $variant['size_stock'] ?? null,
            );

            $variants[] = [
                'color' => $variant['color'],
                'hex' => $variant['hex'],
                'sku' => $variant['sku'],
                'image' => $image,
                'image_url' => self::imageUrl($image),
                'gallery' => $gallery,
                'size_stock' => $sizeStock,
                'stock' => array_sum($sizeStock),
            ];
        }

        $product['variants'] = $variants;
        $product['color'] = $variants[0]['color'];
        $product['image'] = $variants[0]['image'];
        $product['gallery'] = $variants[0]['gallery'];
        $product['stock'] = array_sum(array_column($variants, 'stock'));
        $product['is_limited_offer'] = (bool) ($product['is_limited_offer'] ?? false);
        $product['limited_offer_ends_at'] = $product['limited_offer_ends_at'] ?? null;
        $product['model_info'] = $product['model_info'] ?? [
            'height' => null,
            'size_worn' => $product['sizes'][0] ?? 'All Size',
            'summary' => 'Mengenakan ukuran '.($product['sizes'][0] ?? 'All Size'),
        ];

        $product['details'] = match ($product['category']) {
            'aksesori' => [
                'Bahan pilihan dengan finishing rapi',
                'Cocok untuk penggunaan harian',
                'Dikirim dalam kemasan B&V',
            ],
            'anak' => [
                'Bahan lembut dan nyaman untuk kulit anak',
                'Potongan longgar untuk bergerak aktif',
                'Cuci mesin air dingin, hindari pemutih',
            ],
            default => [
                'Bahan pilihan yang nyaman seharian',
                'Potongan bersih dengan ruang gerak cukup',
                'Cuci mesin air dingin, hindari pemutih',
            ],
        };

        $product['size_chart'] = self::sizeChart($product['sizes'], $product['chart']);

        return $product;
    }

    /**
     * Resolve the first existing file for a variant image base path.
     */
    private static function resolveVariantImage(string $base, string $fallback): string
    {
        $existing = self::findExistingImage($base);

        if ($existing !== null) {
            return $existing;
        }

        return $fallback !== '' ? $fallback : $base.'.jpg';
    }

    private static function findExistingImage(string $base): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', trim($base)), '/');

        if ($normalized === '') {
            return null;
        }

        if (is_file(public_path($normalized))) {
            return $normalized;
        }

        if (str_starts_with($normalized, 'storage/') && Storage::disk('public')->exists(substr($normalized, 8))) {
            return $normalized;
        }

        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            $candidate = $normalized.'.'.$extension;

            if (is_file(public_path($candidate))) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $sizes
     * @param  array<string, int>|null  $explicitSizeStock
     * @return array<string, int>
     */
    private static function resolveSizeStock(
        string $slug,
        string $sku,
        array $sizes,
        int $totalStock,
        ?array $explicitSizeStock,
    ): array {
        $count = max(1, count($sizes));
        $basePerSize = intdiv($totalStock, $count);
        $remainder = $totalStock % $count;
        $resolved = [];

        foreach ($sizes as $index => $size) {
            $defaultStock = $basePerSize + ($index < $remainder ? 1 : 0);
            $stock = $explicitSizeStock !== null && array_key_exists($size, $explicitSizeStock)
                ? max(0, (int) $explicitSizeStock[$size])
                : max(0, $defaultStock);

            $overrideKey = "{$slug}|{$sku}|{$size}";

            if (array_key_exists($overrideKey, self::$stockOverrides)) {
                $stock = self::$stockOverrides[$overrideKey];
            }

            $resolved[$size] = $stock;
        }

        return $resolved;
    }

    /**
     * Build the multi-angle gallery for a variant, using dedicated angle files when present on disk
     * and falling back to curated focal framing on the variant's primary studio photo.
     *
     * @param  array<int, array{key: string, label: string, caption: string, origin?: string, scale?: float}>  $angles
     * @param  array<string, string>  $explicitImages
     * @return array<int, array{key: string, label: string, caption: string, image: string, image_url: string, origin: string, scale: float}>
     */
    private static function buildVariantGallery(
        string $variantImageBase,
        string $primaryImage,
        array $angles,
        array $explicitImages = [],
    ): array {
        if ($angles === []) {
            return [[
                'key' => 'front',
                'label' => 'Tampak depan',
                'caption' => '',
                'image' => $primaryImage,
                'image_url' => self::imageUrl($primaryImage),
                'origin' => '50% 50%',
                'scale' => 1.0,
            ]];
        }

        $gallery = [];

        foreach ($angles as $angle) {
            $key = $angle['key'];
            $dedicatedBase = $explicitImages[$key] ?? ($key !== 'front' ? $variantImageBase.'-'.$key : null);
            $dedicatedFile = $dedicatedBase !== null ? self::findExistingImage($dedicatedBase) : null;

            $resolvedImage = $dedicatedFile ?? $primaryImage;
            $hasDedicatedFile = $dedicatedFile !== null;

            $gallery[] = [
                'key' => $key,
                'label' => $angle['label'],
                'caption' => $angle['caption'],
                'image' => $resolvedImage,
                'image_url' => self::imageUrl($resolvedImage),
                'origin' => $hasDedicatedFile ? '50% 50%' : ($angle['origin'] ?? '50% 50%'),
                'scale' => $hasDedicatedFile ? 1.0 : (float) ($angle['scale'] ?? 1.0),
            ];
        }

        return $gallery;
    }

    /**
     * @param  array<int, string>  $sizes
     * @return array<int, array<string, string>>
     */
    private static function sizeChart(array $sizes, ?string $chart): array
    {
        if ($chart === null) {
            return [];
        }

        $topChest = ['S' => '86–90 cm', 'M' => '92–96 cm', 'L' => '98–102 cm', 'XL' => '104–108 cm'];
        $topLength = ['S' => '66 cm', 'M' => '68 cm', 'L' => '70 cm', 'XL' => '72 cm'];
        $waist = ['28' => '71 cm', '30' => '76 cm', '32' => '81 cm', '34' => '86 cm', 'S' => '66 cm', 'M' => '70 cm', 'L' => '74 cm', 'XL' => '78 cm'];
        $kidsHeight = ['4-5 th' => '105–115 cm', '6-7 th' => '115–125 cm', '8-9 th' => '125–135 cm', '10-11 th' => '135–145 cm'];
        $kidsChest = ['4-5 th' => '56 cm', '6-7 th' => '60 cm', '8-9 th' => '64 cm', '10-11 th' => '68 cm'];

        return match ($chart) {
            'top' => array_map(fn (string $size): array => [
                'size' => $size,
                'chest' => $topChest[$size] ?? '-',
                'length' => $topLength[$size] ?? '-',
            ], $sizes),
            'pants' => array_map(fn (string $size): array => [
                'size' => $size,
                'waist' => $waist[$size] ?? '-',
                'length' => '100 cm',
            ], $sizes),
            'kids' => array_map(fn (string $size): array => [
                'size' => $size,
                'height' => $kidsHeight[$size] ?? '-',
                'chest' => $kidsChest[$size] ?? '-',
            ], $sizes),
            default => [],
        };
    }
}
