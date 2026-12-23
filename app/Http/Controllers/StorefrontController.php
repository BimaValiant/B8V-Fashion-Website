<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use App\Support\RecentlyViewed;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __invoke(RecentlyViewed $recentlyViewed): View
    {
        $products = Catalog::products();

        return view('storefront.home', [
            'categories' => Catalog::categories(),
            'filterCounts' => collect($products)->countBy('category'),
            'saleProducts' => Catalog::onSale(),
            'newArrivals' => Catalog::newArrivals(),
            'featuredProducts' => Catalog::featured(4),
            'recentlyViewedProducts' => $recentlyViewed->products(null, 4),
        ]);
    }
}
