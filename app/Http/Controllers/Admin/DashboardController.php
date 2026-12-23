<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\RestockNotification;
use App\Support\Catalog;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        Catalog::ensureDatabaseSeeded();

        $activeProducts = Product::query()
            ->where('is_active', true)
            ->with('variants')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $reviewStats = ProductReview::tableAvailable()
            ? ProductReview::query()
                ->selectRaw('product_slug, AVG(rating) as avg_rating, COUNT(*) as review_count')
                ->groupBy('product_slug')
                ->get()
                ->keyBy('product_slug')
            : collect();

        $promoProduct = $activeProducts->first(fn (Product $product): bool => $product->hasActiveLimitedOffer())
            ?? $activeProducts->first(fn (Product $product): bool => $product->effectiveComparePrice() !== null)
            ?? $activeProducts->first();

        $trendingProducts = $activeProducts
            ->sortByDesc(fn (Product $product): int => match ($product->badge) {
                'Best Seller' => 4,
                'Edisi Terbatas' => 3,
                'Baru' => 2,
                default => $product->hasActiveLimitedOffer() ? 3 : 1,
            })
            ->take(3)
            ->values();

        $showcaseProducts = $activeProducts->take(8)->map(function (Product $product) use ($reviewStats): array {
            $stat = $reviewStats->get($product->slug);
            $variant = $product->variants->first();
            $image = $variant ? $variant->imagePath() : 'images/hero.jpg';

            return [
                'model' => $product,
                'image' => $image,
                'stock' => (int) $product->variants->sum('stock'),
                'avg_rating' => $stat ? round((float) $stat->avg_rating, 1) : 5.0,
                'review_count' => $stat ? (int) $stat->review_count : 0,
            ];
        });

        $categoryCounts = Product::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $lowStockVariants = ProductVariant::query()
            ->with('product:id,name,slug')
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'productCount' => Product::count(),
            'activeProductCount' => $activeProducts->count(),
            'orderCount' => Order::count(),
            'pendingOrderCount' => Order::whereIn('status', ['pending', 'paid'])->count(),
            'pendingReturnCount' => OrderReturnRequest::where('status', OrderReturnRequest::STATUS_PENDING)->count(),
            'pendingRestockCount' => RestockNotification::tableAvailable()
                ? RestockNotification::pending()->count()
                : 0,
            'revenue' => max(0, (int) Order::whereIn('status', ['paid', 'processing', 'shipped', 'completed'])->sum('total') - (int) Order::whereIn('status', ['paid', 'processing', 'shipped', 'completed'])->sum('refunded_amount')),
            'promoProduct' => $promoProduct,
            'trendingProducts' => $trendingProducts,
            'catalogCategories' => Catalog::categories(),
            'categoryCounts' => $categoryCounts,
            'showcaseProducts' => $showcaseProducts,
            'recentOrders' => Order::latest()->limit(5)->get(),
            'lowStockVariants' => $lowStockVariants,
        ]);
    }
}
