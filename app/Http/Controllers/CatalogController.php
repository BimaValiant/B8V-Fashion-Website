<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public const PER_PAGE = 24;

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

        $matchingProducts = Catalog::filter($filters);
        $totalMatching = count($matchingProducts);
        $page = max(1, (int) $request->query('page', 1));

        $paginator = new LengthAwarePaginator(
            items: array_slice($matchingProducts, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            total: $totalMatching,
            perPage: self::PER_PAGE,
            currentPage: $page,
            options: [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );

        return view('storefront.catalog', [
            'products' => $paginator->items(),
            'paginator' => $paginator,
            'totalMatching' => $totalMatching,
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
