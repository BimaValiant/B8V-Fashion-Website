<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use App\Support\LandingPage;
use App\Support\MySizeAssist;
use App\Support\StyleHint;
use Illuminate\View\View;

class TryLookController extends Controller
{
    public function __invoke(MySizeAssist $mySizeAssist): View
    {
        $landing = LandingPage::current();
        $looks = StyleHint::looks($mySizeAssist);
        $spotlightProducts = self::buildSpotlightProducts($landing['arc_product_slugs'] ?? null);

        return view('storefront.try-look', [
            'looks' => $looks,
            'spotlightProducts' => $spotlightProducts,
            'editorialSlides' => self::editorialSlides($landing),
            'freeShippingThreshold' => Catalog::FREE_SHIPPING_THRESHOLD,
        ]);
    }

    /**
     * Build the curated pieces used by the curved arc product showcase.
     *
     * @param  array<int, string>|null  $curatedSlugs
     * @return array<int, array<string, mixed>>
     */
    public static function buildSpotlightProducts(?array $curatedSlugs = null, int $limit = 7): array
    {
        $slugs = is_array($curatedSlugs) && $curatedSlugs !== []
            ? $curatedSlugs
            : (LandingPage::current()['arc_product_slugs'] ?? []);

        $products = [];

        foreach ($slugs as $slug) {
            $found = Catalog::find((string) $slug);
            if ($found !== null) {
                $products[] = $found;
            }
        }

        if ($products === []) {
            $products = array_slice(Catalog::products(), 0, $limit);
        }

        return array_values(array_map(function (array $product): array {
            $variants = array_values(array_map(function (array $variant): array {
                $cutout = self::resolveCutout((string) ($variant['image'] ?? ''));

                return [
                    'sku' => $variant['sku'],
                    'color' => $variant['color'],
                    'hex' => $variant['hex'],
                    'image_url' => $cutout['url'] ?? $variant['image_url'],
                    'is_cutout' => $cutout['exists'],
                    'size_stock' => $variant['size_stock'],
                ];
            }, $product['variants']));

            return [
                'slug' => $product['slug'],
                'name' => $product['name'],
                'category' => $product['category'],
                'category_label' => $product['category_label'],
                'badge' => $product['badge'] ?? null,
                'description' => $product['description'],
                'price' => (int) $product['price'],
                'price_formatted' => Catalog::rupiah((int) $product['price']),
                'compare_price_formatted' => $product['compare_price'] ? Catalog::rupiah((int) $product['compare_price']) : null,
                'sizes' => $product['sizes'],
                'image_url' => $variants[0]['image_url'] ?? Catalog::imageUrl($product['image']),
                'is_cutout' => $variants[0]['is_cutout'] ?? false,
                'url' => route('products.show', $product['slug']),
                'variants' => $variants,
            ];
        }, $products));
    }

    /**
     * Resolve a transparent PNG cutout counterpart for a product image when available.
     *
     * @return array{exists: bool, url: ?string}
     */
    private static function resolveCutout(string $imagePath): array
    {
        $filename = pathinfo(str_replace('\\', '/', $imagePath), PATHINFO_FILENAME);

        if ($filename === '') {
            return ['exists' => false, 'url' => null];
        }

        $relative = "images/products/cutouts/{$filename}.png";

        if (is_file(public_path($relative))) {
            return ['exists' => true, 'url' => asset($relative)];
        }

        return ['exists' => false, 'url' => null];
    }

    /**
     * Curated dark editorial slides for the Lumina-inspired bottom showcase.
     *
     * @param  array<string, mixed>|null  $landingData
     * @return array<int, array<string, string>>
     */
    public static function editorialSlides(?array $landingData = null): array
    {
        $landing = $landingData ?? LandingPage::current();
        $slides = $landing['lumina_slides'] ?? [];

        return array_values(array_map(function (array $slide): array {
            return [
                'eyebrow' => $slide['eyebrow'],
                'title' => $slide['title'],
                'subtitle' => $slide['subtitle'],
                'image' => $slide['image_url'],
                'position' => $slide['position'],
                'cta_label' => $slide['cta_label'],
                'cta_url' => $slide['cta_href'],
            ];
        }, $slides));
    }
}
