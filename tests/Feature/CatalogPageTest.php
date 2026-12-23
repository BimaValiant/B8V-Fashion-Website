<?php

namespace Tests\Feature;

use App\Support\Catalog;
use Tests\TestCase;

class CatalogPageTest extends TestCase
{
    public function test_catalog_page_lists_all_products_with_filters(): void
    {
        $response = $this->get(route('catalog.index'));

        $response->assertOk();
        $response->assertSee('Semua Produk');
        $response->assertSee('Menampilkan');
        $response->assertSee('data-catalog-count="12"', false);
        $response->assertSee('dari 12 produk');
        $response->assertSee('Kategori');
        $response->assertSee('Koleksi');
        $response->assertSee('Ukuran');
        $response->assertSee('Rentang harga');
        $response->assertSee('Pilih berdasarkan');
        $response->assertSee('Urutkan');
        $response->assertSee('id="catalog-filter-popup"', false);
        $response->assertSee('Terapkan Filter');
        $response->assertSee('data-sort-panel', false);

        $this->assertCount(12, Catalog::filter([]));
    }

    public function test_catalog_filters_by_category(): void
    {
        $response = $this->get(route('catalog.index', ['kategori' => 'wanita']));

        $response->assertOk();
        $response->assertSee('data-catalog-count="3"', false);

        $slugs = array_column(Catalog::filter(['kategori' => 'wanita']), 'slug');

        $this->assertSame(['button-down-midi-dress', 'straight-leg-jeans', 'pleated-wide-pants'], $slugs);

        $this->get(route('catalog.index', ['kategori' => 'anak']))
            ->assertOk()
            ->assertSee('data-catalog-count="2"', false);

        $this->assertSame(
            ['kids-denim-jacket', 'kids-rain-jacket'],
            array_column(Catalog::filter(['kategori' => 'anak']), 'slug'),
        );
    }

    public function test_catalog_filters_by_collection(): void
    {
        $this->get(route('catalog.index', ['koleksi' => 'diskon']))
            ->assertOk()
            ->assertSee('data-catalog-count="1"', false);

        $this->assertSame(
            ['button-down-midi-dress'],
            array_column(Catalog::filter(['koleksi' => 'diskon']), 'slug'),
        );

        $this->assertSame(
            ['rust-bomber-jacket', 'straight-leg-jeans', 'kids-denim-jacket', 'washed-denim-shirt'],
            array_column(Catalog::filter(['koleksi' => 'baru']), 'slug'),
        );

        $this->assertSame(
            ['oversized-cotton-tee'],
            array_column(Catalog::filter(['koleksi' => 'terlaris']), 'slug'),
        );

        $this->assertSame(
            ['structured-mini-bag'],
            array_column(Catalog::filter(['koleksi' => 'terbatas']), 'slug'),
        );
    }

    public function test_catalog_filters_by_size_and_price_range(): void
    {
        $this->assertSame(
            ['oversized-cotton-tee', 'rust-bomber-jacket', 'heavyweight-hoodie', 'washed-denim-shirt', 'pleated-wide-pants'],
            array_column(Catalog::filter(['ukuran' => 'XL']), 'slug'),
        );

        $this->assertSame(
            ['structured-mini-bag', 'minimalist-round-watch', 'classic-baseball-cap'],
            array_column(Catalog::filter(['ukuran' => 'All Size']), 'slug'),
        );

        $this->assertSame(
            ['oversized-cotton-tee', 'classic-baseball-cap'],
            array_column(Catalog::filter(['harga' => 'under_150k']), 'slug'),
        );

        $this->assertSame(
            ['minimalist-round-watch'],
            array_column(Catalog::filter(['harga' => 'over_500k']), 'slug'),
        );

        $this->get(route('catalog.index', ['ukuran' => 'XL', 'harga' => '300k_500k']))
            ->assertOk()
            ->assertSee('data-catalog-count="4"', false);

        $this->assertSame(
            ['rust-bomber-jacket', 'heavyweight-hoodie', 'washed-denim-shirt', 'pleated-wide-pants'],
            array_column(Catalog::filter(['ukuran' => 'XL', 'harga' => '300k_500k']), 'slug'),
        );
    }

    public function test_catalog_searches_by_name_keywords_and_color(): void
    {
        $this->assertSame(
            ['straight-leg-jeans', 'kids-denim-jacket', 'washed-denim-shirt'],
            array_column(Catalog::filter(['q' => 'denim']), 'slug'),
        );

        $this->assertSame(
            ['heavyweight-hoodie'],
            array_column(Catalog::filter(['q' => 'hoodie']), 'slug'),
        );

        $this->assertSame(
            ['button-down-midi-dress'],
            array_column(Catalog::filter(['q' => 'burgundy']), 'slug'),
        );

        $this->assertSame(
            ['oversized-cotton-tee'],
            array_column(Catalog::filter(['q' => 'kaos putih']), 'slug'),
        );

        $this->get(route('catalog.index', ['q' => 'hoodie']))
            ->assertOk()
            ->assertSee('Hasil pencarian untuk')
            ->assertSee('data-catalog-count="1"', false);
    }

    public function test_catalog_sorts_products(): void
    {
        $this->assertSame(
            'classic-baseball-cap',
            Catalog::filter(['urutkan' => 'harga-terendah'])[0]['slug'],
        );

        $this->assertSame(
            'minimalist-round-watch',
            Catalog::filter(['urutkan' => 'harga-tertinggi'])[0]['slug'],
        );

        $this->assertSame(
            'button-down-midi-dress',
            Catalog::filter(['urutkan' => 'diskon'])[0]['slug'],
        );
    }

    public function test_catalog_combines_filters(): void
    {
        $slugs = array_column(Catalog::filter([
            'kategori' => 'pria',
            'koleksi' => 'baru',
        ]), 'slug');

        $this->assertSame(['rust-bomber-jacket', 'washed-denim-shirt'], $slugs);

        $this->get(route('catalog.index', ['kategori' => 'pria', 'koleksi' => 'baru']))
            ->assertOk()
            ->assertSee('data-catalog-count="2"', false);
    }

    public function test_catalog_shows_empty_state_when_no_products_match(): void
    {
        $this->get(route('catalog.index', ['q' => 'tidak-ada-produk']))
            ->assertOk()
            ->assertSee('data-catalog-count="0"', false)
            ->assertSee('Produk tidak ditemukan')
            ->assertSee('Reset Filter');
    }

    public function test_catalog_ignores_invalid_query_values(): void
    {
        $response = $this->get(route('catalog.index', [
            'kategori' => 'tidak-ada',
            'koleksi' => 'tidak-ada',
            'ukuran' => 'tidak-ada',
            'harga' => 'tidak-ada',
            'urutkan' => 'tidak-ada',
        ]));

        $response->assertOk();
        $response->assertSee('data-catalog-count="12"', false);

        $response = $this->get(route('catalog.index', ['kategori' => ['wanita']]));

        $response->assertOk();
        $response->assertSee('data-catalog-count="12"', false);
    }
}
