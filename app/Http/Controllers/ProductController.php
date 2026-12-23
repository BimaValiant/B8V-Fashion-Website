<?php

namespace App\Http\Controllers;

use App\Models\ProductReview;
use App\Models\RestockNotification;
use App\Support\Catalog;
use App\Support\MySizeAssist;
use App\Support\RecentlyViewed;
use App\Support\StyleHint;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __invoke(Request $request, string $slug, MySizeAssist $mySizeAssist, RecentlyViewed $recentlyViewed): View
    {
        $product = Catalog::find($slug);

        abort_if($product === null, 404);

        $previouslyViewed = $recentlyViewed->products($slug);
        $recentlyViewed->record($slug);

        $mySizeScope = $mySizeAssist->scopeForProduct($product);
        $reviewRangeScope = $mySizeScope ?? 'adult';
        $heightRanges = ProductReview::heightRanges($reviewRangeScope);
        $weightRanges = ProductReview::weightRanges($reviewRangeScope);
        $fitOptions = ProductReview::fitFilterOptions();
        $sortOptions = ProductReview::sortOptions();

        $reviewFilters = [
            'size' => $this->option($request->query('ulasan_ukuran'), ['semua', ...$product['sizes']], 'semua'),
            'height' => $this->option($request->query('ulasan_tinggi'), array_keys($heightRanges), 'semua'),
            'weight' => $this->option($request->query('ulasan_berat'), array_keys($weightRanges), 'semua'),
            'fit' => $this->option($request->query('ulasan_fit'), array_keys($fitOptions), 'semua'),
            'sort' => $this->option($request->query('ulasan_urutkan'), array_keys($sortOptions), 'terbaru'),
        ];

        $reviewSummary = ProductReview::summaryForProduct($slug);

        $reviews = ProductReview::tableAvailable()
            ? ProductReview::query()
                ->forProduct($slug)
                ->applyFilters($reviewFilters, $reviewRangeScope)
                ->paginate(8)
                ->withQueryString()
                ->fragment('ulasan')
            : new LengthAwarePaginator([], 0, 8);

        return view('storefront.product', [
            'product' => $product,
            'relatedProducts' => Catalog::related($slug),
            'mySizeScope' => $mySizeScope,
            'mySizeProfile' => $mySizeScope !== null ? $mySizeAssist->profile($mySizeScope) : null,
            'mySizeRecommendation' => $mySizeScope !== null ? $mySizeAssist->recommend($product) : null,
            'mySizeLimits' => $mySizeScope !== null ? $mySizeAssist->limits($mySizeScope) : null,
            'mySizeBodyTypes' => $mySizeAssist->bodyTypes(),
            'mySizeFitPreferences' => $mySizeScope !== null ? $mySizeAssist->fitPreferences($mySizeScope) : [],
            'reviewRangeScope' => $reviewRangeScope,
            'reviewSummary' => $reviewSummary,
            'reviews' => $reviews,
            'reviewFilters' => $reviewFilters,
            'reviewHeightRanges' => $heightRanges,
            'reviewWeightRanges' => $weightRanges,
            'reviewFitOptions' => $fitOptions,
            'reviewSortOptions' => $sortOptions,
            'reviewFitLabels' => ProductReview::fitLabels(),
            'restockSubscribedKeys' => RestockNotification::activeKeysForProduct($slug, $request->user()),
            'styleHintLooks' => StyleHint::forProduct($slug, $mySizeAssist),
            'recentlyViewedProducts' => $previouslyViewed,
        ]);
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function option(mixed $value, array $allowed, string $default): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }
}
