<?php

namespace Tests\Feature;

use Tests\TestCase;

class StorefrontHomeTest extends TestCase
{
    public function test_home_page_renders_brand_and_storefront_sections(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Koleksi Terbaru');
        $response->assertSee('Gaya sehari-hari,', false);
        $response->assertSee('tanpa banyak bicara.');
        $response->assertSee('Jelajahi Koleksi');
        $response->assertSee('Cari berdasarkan kategori.');
        $response->assertSee('Lagi diskon.');
        $response->assertSee('Baru diluncurkan.');
        $response->assertSee('Produk andalan.');
        $response->assertSee('Satu warna berani,');
        $response->assertSee('Tentang B&amp;V', false);
        $response->assertSee('Navigasi mobile');
        $response->assertSee('Navigasi cepat');
        $response->assertSee('href="'.route('catalog.index').'"', false);
    }

    public function test_home_page_renders_curated_landing_sections(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();

        // Promo spotlight.
        $response->assertSee('Promo Minggu Ini');
        $response->assertSee('Button-Down Midi Dress');
        $response->assertSee('Rp 349.000');
        $response->assertSee('Rp 429.000');
        $response->assertSee('Hemat Rp 80.000');
        $response->assertSee('href="'.route('catalog.index', ['koleksi' => 'diskon']).'"', false);

        // New arrivals.
        foreach (['Rust Bomber Jacket', 'Straight Leg Jeans', 'Kids Denim Jacket', 'Washed Denim Shirt'] as $newProduct) {
            $response->assertSee($newProduct);
        }
        $response->assertSee('href="'.route('catalog.index', ['koleksi' => 'baru']).'"', false);

        // Featured products.
        $response->assertSee('Oversized Cotton Tee');
        $response->assertSee('Structured Mini Bag');

        // Category links open the catalog pre-filtered by category.
        foreach (['wanita', 'pria', 'anak', 'aksesori'] as $category) {
            $response->assertSee('href="'.route('catalog.index', ['kategori' => $category]).'"', false);
        }
    }

    public function test_product_cards_expose_color_swatches_with_variant_data(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('data-swatch', false);
        $response->assertSee('data-sku="BV-DRS-RED"', false);
        $response->assertSee('data-sku="BV-DRS-BRG"', false);
        $response->assertSee('data-color="Burgundy"', false);
        $response->assertSee('images/products/button-down-midi-dress-burgundy.jpg', false);
        $response->assertSee('Warna Burgundy');
    }
}
