<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Catalog;
use Illuminate\Database\Seeder;

class RealBrandCatalogSeeder extends Seeder
{
    public function run(): void
    {
        Catalog::ensureDatabaseSeeded();

        $baselineSlugs = array_column(Catalog::defaultDefinitions(), 'slug');
        $entries = self::catalogEntries();
        $validSlugs = array_merge($baselineSlugs, array_column($entries, 'slug'));

        // Remove any legacy mismatched products before seeding exact-match catalog
        Product::query()->whereNotIn('slug', $validSlugs)->delete();

        $sortOffset = 100;

        foreach ($entries as $index => $entry) {
            $sizes = $entry['sizes'];

            $product = Product::updateOrCreate(
                ['slug' => $entry['slug']],
                [
                    'name' => $entry['name'],
                    'category' => $entry['category'],
                    'category_label' => $entry['category_label'],
                    'keywords' => $entry['keywords'],
                    'description' => $entry['description'],
                    'price' => $entry['price'],
                    'compare_price' => $entry['compare_price'],
                    'limited_offer_price' => null,
                    'limited_offer_ends_at' => null,
                    'badge' => $entry['badge'],
                    'sizes' => $sizes,
                    'chart' => $entry['chart'],
                    'model_info' => $entry['model_info'],
                    'angles' => self::defaultAngles(),
                    'is_active' => true,
                    'sort_order' => $sortOffset + $index,
                ],
            );

            $sizeStock = [];
            foreach ($sizes as $sIdx => $size) {
                $sizeStock[$size] = 5 + (($index + $sIdx) % 6);
            }

            // Keep exact 1:1 variant matching the verified product photo
            $sku = 'EX-'.strtoupper(substr($entry['category'], 0, 3)).'-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);
            ProductVariant::query()->where('product_id', $product->id)->where('sku', '!=', $sku)->delete();

            ProductVariant::updateOrCreate(
                ['sku' => $sku],
                [
                    'product_id' => $product->id,
                    'color' => $entry['color'],
                    'hex' => $entry['hex'],
                    'image' => $entry['image'],
                    'size_stock' => $sizeStock,
                    'stock' => array_sum($sizeStock),
                    'sort_order' => 0,
                ],
            );
        }

        Catalog::flushCache();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function catalogEntries(): array
    {
        $categoryLabels = [
            'pria' => 'Pria',
            'wanita' => 'Wanita',
            'anak' => 'Anak',
            'aksesori' => 'Aksesori',
        ];

        $entries = [];

        foreach (self::verifiedItems() as $raw) {
            [$slug, $name, $brand, $category, $type, $price, $comparePrice, $badge, $color, $hex, $image, $description] = $raw;

            $sizes = match ($type) {
                'shoes_men' => ['39', '40', '41', '42', '43'],
                'shoes_women' => ['36', '37', '38', '39', '40'],
                'kids_apparel' => ['4-5 th', '6-7 th', '8-9 th', '10-11 th'],
                'accessory' => ['All Size'],
                default => ['S', 'M', 'L', 'XL'],
            };

            $chart = match ($type) {
                'kids_apparel' => 'kids',
                'accessory', 'shoes_men', 'shoes_women' => null,
                default => 'top',
            };

            $entries[] = [
                'slug' => $slug,
                'name' => $name,
                'category' => $category,
                'category_label' => $categoryLabels[$category],
                'keywords' => mb_strtolower("{$name} {$brand} {$categoryLabels[$category]} {$color}"),
                'description' => $description,
                'price' => $price,
                'compare_price' => $comparePrice,
                'badge' => $badge,
                'sizes' => $sizes,
                'chart' => $chart,
                'color' => $color,
                'hex' => $hex,
                'image' => $image,
                'model_info' => [
                    'height' => $category === 'anak' ? '122 cm' : ($category === 'wanita' ? '167 cm' : '177 cm'),
                    'size_worn' => $sizes[min(1, count($sizes) - 1)],
                    'summary' => 'Produk resmi '.$brand,
                ],
            ];
        }

        return $entries;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function defaultAngles(): array
    {
        return [
            ['key' => 'front', 'label' => 'Tampak utama', 'caption' => 'Foto produk asli studio.', 'origin' => '50% 50%', 'scale' => 1.0],
            ['key' => 'detail', 'label' => 'Detail material', 'caption' => 'Perbesaran detail material produk.', 'origin' => '50% 45%', 'scale' => 1.6],
        ];
    }

    /**
     * 66 verified 1:1 product-to-image records.
     *
     * @return array<int, array<int, mixed>>
     */
    private static function verifiedItems(): array
    {
        return [
            // PRIA (12 exact-match items)
            ['nike-air-jordan-1-red-and-black', 'Nike Air Jordan 1 Red And Black', 'Nike', 'pria', 'shoes_men', 2400000, null, 'Best Seller', 'Red Black', '#b8252a', 'images/products/real/nike-air-jordan-1-red-and-black.webp', 'Sneaker basket ikonik Nike Air Jordan 1 berwarna merah, putih, dan hitam dengan bantalan Air klasik.'],
            ['nike-baseball-cleats', 'Nike Baseball Cleats', 'Nike', 'pria', 'shoes_men', 1280000, null, null, 'Black White', '#1c1b1a', 'images/products/real/nike-baseball-cleats.webp', 'Sepatu cleat olahraga Nike dengan pul traksi penuh untuk stabilitas dan kelincahan di lapangan.'],
            ['puma-future-rider-trainers', 'Puma Future Rider Trainers', 'Puma', 'pria', 'shoes_men', 1440000, 1650000, '-13%', 'Multi Retro', '#c43235', 'images/products/real/puma-future-rider-trainers.webp', 'Sneaker kasual Puma Future Rider bergaya retro dengan sol Federbein yang ringan dan empuk.'],
            ['sports-sneakers-off-white-red', 'Sports Sneakers Off White & Red', 'Off White', 'pria', 'shoes_men', 1920000, null, 'Baru', 'Off White Red', '#ebe7de', 'images/products/real/sports-sneakers-off-white-red.webp', 'Sneaker atletik warna off-white beraksen merah tegas dengan konstruksi kulit berpori.'],
            ['blue-black-check-shirt', 'Blue & Black Check Shirt', 'Fashion Trends', 'pria', 'top', 480000, null, null, 'Blue Black', '#2e4a6f', 'images/products/real/blue-black-check-shirt.webp', 'Kemeja lengan panjang motif kotak biru-hitam berbahan katun halus untuk gaya kasual maupun semi-formal.'],
            ['man-plaid-shirt', 'Man Plaid Shirt', 'Classic Wear', 'pria', 'top', 560000, null, null, 'Plaid', '#3b526b', 'images/products/real/man-plaid-shirt.webp', 'Kemeja flanel motif plaid klasik dengan potongan santai yang mudah dipadukan dengan denim.'],
            ['man-short-sleeve-shirt', 'Man Short Sleeve Shirt', 'Casual Comfort', 'pria', 'top', 320000, null, null, 'Blue', '#5c7fa8', 'images/products/real/man-short-sleeve-shirt.webp', 'Kemeja lengan pendek pria yang adem dan ringan untuk pemakaian harian di iklim tropis.'],
            ['men-check-shirt', 'Men Check Shirt', 'Urban Chic', 'pria', 'top', 448000, null, null, 'Checkered', '#4b5563', 'images/products/real/men-check-shirt.webp', 'Kemeja kotak-kotak pria berpotongan rapi dengan kerah kancing yang tetap terlihat neat sepanjang hari.'],
            ['mens-casual-premium-slim-fit-t-shirts', 'Mens Casual Premium Slim Fit Henley', 'Curated Import', 'pria', 'top', 357000, null, 'Best Seller', 'Black White', '#1c1b1a', 'images/products/real/mens-casual-premium-slim-fit-t-shirts.png', 'Kaos Henley lengan raglan tiga kancing berbahan katun-poly lembut yang nyaman dan breathable.'],
            ['mens-cotton-jacket', 'Mens Cotton Utility Jacket', 'Curated Import', 'pria', 'top', 896000, 1050000, '-15%', 'Tan Khaki', '#9c7c59', 'images/products/real/mens-cotton-jacket.png', 'Jaket katun kasual pria berwarna cokelat hangat dengan banyak saku fungsional untuk aktivitas luar ruang.'],
            ['mens-casual-slim-fit', 'Mens Casual Slim Fit Long Sleeve', 'Curated Import', 'pria', 'top', 256000, null, null, 'Navy Blue', '#24344d', 'images/products/real/mens-casual-slim-fit.png', 'Atasan lengan panjang slim fit berbahan katun ringan yang nyaman dipakai sebagai inner maupun atasan tunggal.'],

            // WANITA (16 exact-match items)
            ['calvin-klein-heel-shoes', 'Calvin Klein Heel Shoes', 'Calvin Klein', 'wanita', 'shoes_women', 1280000, null, 'Edisi Terbatas', 'Black Leather', '#171717', 'images/products/real/calvin-klein-heel-shoes.webp', 'Sepatu hak runcing Calvin Klein berbahan kulit hitam klasik untuk tampilan formal dan acara malam.'],
            ['black-brown-slipper', 'Black & Brown Slipper', 'Comfort Trends', 'wanita', 'shoes_women', 320000, null, null, 'Black Brown', '#4a372c', 'images/products/real/black-brown-slipper.webp', 'Sandal selop wanita kombinasi hitam dan cokelat yang ringan serta empuk untuk aktivitas santai.'],
            ['golden-shoes-woman', 'Golden Shoes Woman', 'Fashion Diva', 'wanita', 'shoes_women', 800000, null, null, 'Gold', '#c8a35c', 'images/products/real/golden-shoes-woman.webp', 'Sepatu wanita bernuansa emas berkilau untuk menyempurnakan busana pesta dan acara spesial.'],
            ['pampi-shoes', 'Pampi Casual Shoes', 'Pampi', 'wanita', 'shoes_women', 480000, null, null, 'White', '#f0eee9', 'images/products/real/pampi-shoes.webp', 'Sepatu kasual wanita dengan sol rata yang nyaman dipakai berjalan seharian.'],
            ['red-shoes', 'Red Block Heel Shoes', 'Fashion Express', 'wanita', 'shoes_women', 560000, 690000, '-19%', 'Red', '#c8202f', 'images/products/real/red-shoes.webp', 'Sepatu wanita berwarna merah menyala yang langsung menjadi statement pada outfit netral.'],
            ['black-women-s-gown', "Black Women's Gown", 'B&V Select', 'wanita', 'top', 2080000, null, 'Edisi Terbatas', 'Black', '#161616', 'images/products/real/black-women-s-gown.webp', 'Gaun malam wanita berwarna hitam elegan dengan siluet jatuh yang anggun untuk acara formal.'],
            ['corset-leather-with-skirt', 'Corset Leather With Skirt', 'B&V Select', 'wanita', 'top', 1440000, null, 'Baru', 'Black', '#1c1b1a', 'images/products/real/corset-leather-with-skirt.webp', 'Setelan korset kulit dan rok serasi dengan potongan tegas untuk tampilan statement modern.'],
            ['corset-with-black-skirt', 'Corset With Black Skirt', 'B&V Select', 'wanita', 'top', 1280000, null, null, 'Black White', '#262524', 'images/products/real/corset-with-black-skirt.webp', 'Paduan atasan korset dan rok hitam klasik yang rapi untuk acara malam maupun semi-formal.'],
            ['dress-pea', 'Polka Dot Summer Dress', 'B&V Select', 'wanita', 'top', 800000, null, null, 'Navy Dot', '#22334d', 'images/products/real/dress-pea.webp', 'Dress kasual bermotif polkadot ringan dengan potongan nyaman untuk jalan sore dan akhir pekan.'],
            ['marni-red-black-suit', 'Marni Red & Black Suit', 'B&V Select', 'wanita', 'top', 2880000, null, 'Edisi Terbatas', 'Red Black', '#8e1f2f', 'images/products/real/marni-red-black-suit.webp', 'Setelan blazer dan celana wanita bernuansa merah-hitam dengan siluet tailored yang tegas.'],
            ['biylaclesen-women-s-3-in-1-snowboard-jacket-winter-coats', "Women's 3-in-1 Winter Hooded Jacket", 'Curated Import', 'wanita', 'top', 912000, 1120000, '-19%', 'Purple Plum', '#5a325e', 'images/products/real/biylaclesen-women-s-3-in-1-snowboard-jacket-winter-coats.png', 'Jaket luar wanita 3-in-1 dengan lapisan fleece hangat yang bisa dilepas pasang untuk cuaca dingin.'],
            ['lock-and-love-women-s-removable-hooded-faux-leather-moto-biker-jacket', 'Faux Leather Moto Biker Jacket', 'Curated Import', 'wanita', 'top', 479000, null, 'Best Seller', 'Black', '#171717', 'images/products/real/lock-and-love-women-s-removable-hooded-faux-leather-moto-biker-jacket.png', 'Jaket biker kulit sintetis wanita dengan tudung yang dapat dilepas dan detail ritsleting asimetris.'],
            ['rain-jacket-women-windbreaker-striped-climbing-raincoats', 'Women Striped Windbreaker Raincoat', 'Curated Import', 'wanita', 'top', 640000, null, 'Baru', 'Navy', '#1e2c45', 'images/products/real/rain-jacket-women-windbreaker-striped-climbing-raincoats.png', 'Jaket hujan windbreaker wanita berlapis motif garis dengan tali serut pinggang yang praktis.'],
            ['mbj-women-s-solid-short-sleeve-boat-neck-v', 'Solid Boat Neck Short Sleeve Tee', 'Curated Import', 'wanita', 'top', 158000, null, null, 'White', '#f3f2ef', 'images/products/real/mbj-women-s-solid-short-sleeve-boat-neck-v.png', 'Kaos wanita kerah boat-neck berbahan rayon spandex yang lembut, lentur, dan jatuh rapi.'],
            ['opna-women-s-short-sleeve-moisture', 'Moisture-Wicking V-Neck Active Tee', 'Curated Import', 'wanita', 'top', 179000, null, null, 'Red', '#c2272f', 'images/products/real/opna-women-s-short-sleeve-moisture.png', 'Kaos olahraga wanita cepat kering dengan potongan V-neck ringan dan sirkulasi udara optimal.'],
            ['danvouy-womens-t-shirt-casual-cotton-short', 'Casual Cotton Print Tee', 'Curated Import', 'wanita', 'top', 208000, null, null, 'Burgundy', '#6f1523', 'images/products/real/danvouy-womens-t-shirt-casual-cotton-short.png', 'Kaos katun kasual wanita bermaterial lembut dan sedikit elastis untuk aktivitas sehari-hari.'],

            // ANAK (12 exact-match items)
            ['blue-frock', 'Blue Polka Kids Dress', 'B&V Kids', 'anak', 'kids_apparel', 480000, null, 'Baru', 'Sky Blue', '#6b94c9', 'images/products/real/blue-frock.webp', 'Gaun anak bernuansa biru polkadot ceria dengan potongan rok mengembang yang nyaman dipakai bergerak.'],
            ['girl-summer-dress', 'Girl Summer Floral Dress', 'B&V Kids', 'anak', 'kids_apparel', 320000, null, null, 'Yellow Print', '#e0c05a', 'images/products/real/girl-summer-dress.webp', 'Dress musim panas anak berbahan tipis adem dengan motif cerah untuk bermain di luar ruang.'],
            ['gray-dress', 'Gray Pleated Kids Dress', 'B&V Kids', 'anak', 'kids_apparel', 560000, null, null, 'Heather Grey', '#8d9093', 'images/products/real/gray-dress.webp', 'Dress anak warna abu-abu netral dengan potongan rapi untuk acara keluarga maupun harian.'],
            ['short-frock', 'Short Flare Kids Dress', 'B&V Kids', 'anak', 'kids_apparel', 400000, null, null, 'Pink', '#d998a7', 'images/products/real/short-frock.webp', 'Dress anak potongan pendek berbahan ringan yang lembut di kulit dan mudah dipadukan.'],
            ['tartan-dress', 'Tartan Plaid Kids Dress', 'B&V Kids', 'anak', 'kids_apparel', 640000, null, null, 'Tartan Red', '#9a292d', 'images/products/real/tartan-dress.webp', 'Dress anak motif kotak tartan klasik dengan kerah manis untuk suasana akhir pekan.'],
            ['scuderia-kids-zip-track-jacket', 'Scuderia Kids Zip Track Jacket', 'Motorsport Kids', 'anak', 'kids_apparel', 549000, null, 'Best Seller', 'Red Navy', '#b8252a', 'images/products/real/scuderia-kids-zip-track-jacket.jpg', 'Jaket track anak dengan kerah rib bergaris dan emblem bordir motorsport.'],
            ['floral-kids-hooded-puffer-jacket', 'Floral Kids Hooded Puffer Jacket', 'B&V Kids', 'anak', 'kids_apparel', 429000, null, 'Baru', 'Floral Multi', '#d67892', 'images/products/real/floral-kids-hooded-puffer-jacket.jpg', 'Jaket puffer anak bertudung dengan motif floral cerah dan lapisan hangat.'],
            ['armani-junior-navy-quilted-jacket', 'Armani Junior Navy Quilted Jacket', 'Armani Junior', 'anak', 'kids_apparel', 1299000, null, 'Edisi Terbatas', 'Navy', '#1f304d', 'images/products/real/armani-junior-navy-quilted-jacket.jpg', 'Jaket quilted anak berwarna navy dengan kancing snap depan dan kerah tinggi.'],
            ['scuderia-kids-quilted-bomber', 'Scuderia Kids Quilted Bomber', 'Motorsport Kids', 'anak', 'kids_apparel', 599000, 699000, '-14%', 'Navy Red', '#203252', 'images/products/real/scuderia-kids-quilted-bomber.jpg', 'Bomber quilted anak model colorblock dengan manset rib elastis.'],
            ['varsity-kids-burgundy-fleece-jacket', 'Varsity Kids Burgundy Fleece Jacket', 'B&V Kids', 'anak', 'kids_apparel', 399000, null, null, 'Burgundy', '#7a1f2d', 'images/products/real/varsity-kids-burgundy-fleece-jacket.jpg', 'Jaket varsity fleece anak warna burgundy dengan lengan abu-abu dan kancing snap.'],
            ['botanical-kids-navy-puffer-coat', 'Botanical Kids Navy Puffer Coat', 'B&V Kids', 'anak', 'kids_apparel', 469000, null, null, 'Navy Botanical', '#223354', 'images/products/real/botanical-kids-navy-puffer-coat.jpg', 'Mantel puffer anak bertudung dengan lengan motif botani dan saku ritsleting.'],
            ['ny-yankees-kids-varsity-jacket', 'NY Yankees Kids Varsity Jacket', 'MLB Kids', 'anak', 'kids_apparel', 699000, null, 'Best Seller', 'Navy Grey', '#1e283b', 'images/products/real/ny-yankees-kids-varsity-jacket.jpg', 'Jaket varsity anak resmi dengan patch logo NY bordir dan rib bergaris.'],

            // AKSESORI (27 exact-match items)
            ['prada-women-bag', 'Prada Women Bag', 'Prada', 'aksesori', 'accessory', 9600000, null, 'Edisi Terbatas', 'Black', '#161616', 'images/products/real/prada-women-bag.webp', 'Tas tangan ikonik Prada dengan desain terstruktur yang elegan dan emblem segitiga khas.'],
            ['heshe-women-s-leather-bag', "Heshe Women's Leather Bag", 'Heshe', 'aksesori', 'accessory', 2080000, null, null, 'Cognac Brown', '#8a5233', 'images/products/real/heshe-women-s-leather-bag.webp', 'Tas kulit asli Heshe berstruktur kokoh dengan kompartemen luas untuk kerja dan harian.'],
            ['blue-women-s-handbag', "Blue Women's Handbag", 'Fashionista', 'aksesori', 'accessory', 800000, null, null, 'Royal Blue', '#243e78', 'images/products/real/blue-women-s-handbag.webp', 'Handbag wanita berwarna biru cobalt dengan pegangan atas yang kokoh dan praktis.'],
            ['white-faux-leather-backpack', 'White Faux Leather Backpack', 'Urban Chic', 'aksesori', 'accessory', 640000, null, 'Baru', 'White', '#f0eee9', 'images/products/real/white-faux-leather-backpack.webp', 'Ransel minimalis berbahan kulit sintetis putih bersih dengan kapasitas harian yang lega.'],
            ['women-handbag-black', 'Women Handbag Black', 'Elegance Collection', 'aksesori', 'accessory', 960000, null, null, 'Black', '#181818', 'images/products/real/women-handbag-black.webp', 'Tas tangan wanita hitam klasik dengan siluet bersih yang serasi untuk gaya formal maupun santai.'],
            ['fjallraven-foldsack-no-1-backpack-fits-15-laptops', 'Fjällräven Foldsack No. 1 Backpack', 'Fjällräven', 'aksesori', 'accessory', 1759000, null, 'Best Seller', 'Navy Blue', '#243c63', 'images/products/real/fjallraven-foldsack-no-1-backpack-fits-15-laptops.png', 'Ransel harian Fjällräven dengan kompartemen empuk untuk laptop 15 inci dan bahan tahan cuaca.'],
            ['rolex-submariner-watch', 'Rolex Submariner Watch', 'Rolex', 'aksesori', 'accessory', 224000000, null, 'Edisi Terbatas', 'Black Steel', '#1c1b1a', 'images/products/real/rolex-submariner-watch.webp', 'Jam tangan selam legendaris Rolex Submariner dengan bezel keramik dan bodi baja tahan karat.'],
            ['rolex-datejust', 'Rolex Datejust', 'Rolex', 'aksesori', 'accessory', 176000000, null, null, 'Silver', '#c8cacd', 'images/products/real/rolex-datejust.webp', 'Jam tangan klasik Rolex Datejust dengan jendela tanggal ikonik dan rantai baja presisi.'],
            ['rolex-cellini-date-black-dial', 'Rolex Cellini Date Black Dial', 'Rolex', 'aksesori', 'accessory', 144000000, null, null, 'Black Rose Gold', '#242220', 'images/products/real/rolex-cellini-date-black-dial.webp', 'Jam tangan dress Rolex Cellini dengan dial hitam bertekstur, indikator tanggal, dan tali kulit.'],
            ['rolex-cellini-moonphase', 'Rolex Cellini Moonphase', 'Rolex', 'aksesori', 'accessory', 208000000, null, null, 'White Gold', '#d8d5ce', 'images/products/real/rolex-cellini-moonphase.webp', 'Jam tangan Rolex Cellini Moonphase dengan komplikasi fase bulan dan tali kulit elegan.'],
            ['longines-master-collection', 'Longines Master Collection', 'Longines', 'aksesori', 'accessory', 24000000, null, null, 'Silver Leather', '#4d3a2c', 'images/products/real/longines-master-collection.webp', 'Jam tangan otomatis Longines Master Collection dengan dial bersih dan tali kulit cokelat.'],
            ['brown-leather-belt-watch', 'Brown Leather Belt Watch', 'Fashion Timepieces', 'aksesori', 'accessory', 1440000, 1790000, '-20%', 'Brown', '#6d4c37', 'images/products/real/brown-leather-belt-watch.webp', 'Jam tangan kasual bertali kulit cokelat hangat dengan tampilan dial minimalis yang mudah dibaca.'],
            ['iwc-ingenieur-automatic-steel', 'IWC Ingenieur Automatic Steel', 'IWC', 'aksesori', 'accessory', 80000000, null, null, 'Steel', '#bfc2c6', 'images/products/real/iwc-ingenieur-automatic-steel.webp', 'Jam tangan otomatis IWC Ingenieur berbahan baja tahan karat dengan desain industrial modern.'],
            ['rolex-datejust-women', 'Rolex Datejust Women', 'Rolex', 'aksesori', 'accessory', 176000000, null, null, 'Two-Tone', '#d1b578', 'images/products/real/rolex-datejust-women.webp', 'Jam tangan wanita Rolex Datejust berukuran proporsional dengan kilau klasik yang timeless.'],
            ['watch-gold-for-women', 'Watch Gold for Women', 'Fashion Gold', 'aksesori', 'accessory', 12800000, null, null, 'Gold', '#c8a35c', 'images/products/real/watch-gold-for-women.webp', 'Jam tangan wanita bernuansa emas berkilau untuk melengkapi gaya formal maupun kasual rapi.'],
            ['women-s-wrist-watch', "Women's Wrist Watch", 'Fashion Co.', 'aksesori', 'accessory', 2080000, null, null, 'Brown Gold', '#7c5c43', 'images/products/real/women-s-wrist-watch.webp', 'Jam tangan wanita bergaya ringkas dengan tali nyaman untuk penggunaan sepanjang hari.'],
            ['black-sun-glasses', 'Black Sun Glasses', 'Fashion Shades', 'aksesori', 'accessory', 480000, null, 'Best Seller', 'Matte Black', '#161616', 'images/products/real/black-sun-glasses.webp', 'Kacamata hitam bingkai hitam klasik dengan lensa pelindung UV untuk aktivitas luar ruang.'],
            ['classic-sun-glasses', 'Classic Sun Glasses', 'Fashion Shades', 'aksesori', 'accessory', 400000, null, null, 'Black', '#222222', 'images/products/real/classic-sun-glasses.webp', 'Kacamata hitam bergaya klasik dengan bingkai ringan yang cocok untuk berbagai bentuk wajah.'],
            ['green-and-black-glasses', 'Green and Black Glasses', 'Fashion Shades', 'aksesori', 'accessory', 560000, null, null, 'Green Black', '#2c543d', 'images/products/real/green-and-black-glasses.webp', 'Kacamata gaya kombinasi hijau dan hitam dengan lensa pelindung UV yang modern.'],
            ['sunglasses', 'Classic Dark Sunglasses', 'Fashion Shades', 'aksesori', 'accessory', 368000, null, null, 'Black', '#1c1b1a', 'images/products/real/sunglasses.webp', 'Kacamata hitam fungsional berdesain sederhana dan ringan untuk perjalanan harian.'],
            ['green-crystal-earring', 'Green Crystal Earring', 'B&V Select', 'aksesori', 'accessory', 480000, null, null, 'Emerald', '#266d4e', 'images/products/real/green-crystal-earring.webp', 'Anting kristal hijau berkilau berpotongan rapi untuk acara malam dan pesta.'],
            ['green-oval-earring', 'Green Oval Earring', 'B&V Select', 'aksesori', 'accessory', 400000, null, null, 'Olive Green', '#5d8b58', 'images/products/real/green-oval-earring.webp', 'Anting bentuk oval hijau lembut dengan desain kontemporer yang ringan dipakai.'],
            ['tropical-earring', 'Tropical Leaf Earring', 'B&V Select', 'aksesori', 'accessory', 320000, null, null, 'Tropical', '#3a7a5c', 'images/products/real/tropical-earring.webp', 'Anting beraksen motif tropis ceria untuk melengkapi busana liburan dan musim panas.'],
            ['john-hardy-women-s-legends-naga-gold-silver-dragon-station-chain-bracelet', 'Legends Naga Gold & Silver Bracelet', 'John Hardy', 'aksesori', 'accessory', 11120000, null, null, 'Silver Gold', '#c5c7ca', 'images/products/real/john-hardy-women-s-legends-naga-gold-silver-dragon-station-chain-bracelet.png', 'Gelang rantai perak dan aksen emas bergaya ukiran Naga yang detail dan elegan.'],
            ['solid-gold-petite-micropave', 'Solid Gold Petite Micropave Ring', 'Curated Import', 'aksesori', 'accessory', 2688000, null, null, 'Gold', '#d2b472', 'images/products/real/solid-gold-petite-micropave.png', 'Cincin emas ramping beraksen pavé halus untuk tampilan minimalis sehari-hari.'],
            ['white-gold-plated-princess', 'White Gold Plated Princess Ring', 'Curated Import', 'aksesori', 'accessory', 160000, null, null, 'Silver', '#dfe2e6', 'images/products/real/white-gold-plated-princess.png', 'Cincin berlapis emas putih dengan mata kristal solitaire potongan princess.'],
            ['pierced-owl-rose-gold-plated-stainless-steel-double', 'Rose Gold Stainless Steel Earrings', 'Curated Import', 'aksesori', 'accessory', 176000, null, null, 'Rose Gold', '#c7937e', 'images/products/real/pierced-owl-rose-gold-plated-stainless-steel-double.png', 'Anting baja tahan karat 316L berlapis rose gold dengan kilau halus dan tahan lama.'],
        ];
    }
}
