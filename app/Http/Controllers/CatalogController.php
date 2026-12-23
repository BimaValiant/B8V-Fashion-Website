<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = $request->query('q', '');

        $filters = [
            'q' => is_string($query) ? trim($query) : '',
            'kategori' => $this->option($request->query('kategori'), array_keys(Catalog::filters()), 'semua'),
            'koleksi' => $this->option($request->query('koleksi'), array_keys(Catalog::collections()), 'semua'),
            'ukuran' => $this->option($request->query('ukuran'), ['semua', ...Catalog::allSizes()], 'semua'),
            'harga' => $this->option($request->query('harga'), array_keys(Catalog::priceRanges()), 'semua'),
            'urutkan' => $this->option($request->query('urutkan'), array_keys(Catalog::sortOptions()), 'rekomendasi'),
        ];

        return view('storefront.catalog', [
            'products' => Catalog::filter($filters),
            'totalProducts' => count(Catalog::products()),
            'filters' => $filters,
            'categories' => Catalog::filters(),
            'collections' => Catalog::collections(),
            'sizes' => Catalog::allSizes(),
            'priceRanges' => Catalog::priceRanges(),
            'sortOptions' => Catalog::sortOptions(),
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
