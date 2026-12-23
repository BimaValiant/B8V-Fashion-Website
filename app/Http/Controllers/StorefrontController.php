<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use App\Support\LandingPage;
use App\Support\RecentlyViewed;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __invoke(RecentlyViewed $recentlyViewed): View
    {
        $products = Catalog::products();
        $categories = Catalog::categories();
        $landing = LandingPage::current();

        $categoryHighlights = [];
        foreach ($categories as $category) {
            $slug = $category['filter'];
            $categoryHighlights[$slug] = [
                'name' => $category['name'],
                'url' => route('catalog.index', ['kategori' => $slug]),
                'products' => array_slice(Catalog::filter(['kategori' => $slug]), 0, 4),
            ];
        }

        return view('storefront.home', [
            'landing' => $landing,
            'categories' => $categories,
            'filterCounts' => collect($products)->countBy('category'),
            'saleProducts' => Catalog::onSale(),
            'newArrivals' => Catalog::newArrivals(),
            'featuredProducts' => Catalog::featured(4),
            'categoryHighlights' => $categoryHighlights,
            'recentlyViewedProducts' => $recentlyViewed->products(null, 4),
        ]);
    }
}
