<?php

namespace Tests\Feature;

use App\Support\Catalog;
use Tests\TestCase;

class ProductGalleryTest extends TestCase
{
    public function test_all_catalog_products_provide_multi_angle_galleries_and_model_info(): void
    {
        $products = Catalog::products();

        $this->assertNotEmpty($products);

        foreach ($products as $product) {
            $this->assertArrayHasKey('model_info', $product);
            $this->assertNotEmpty($product['model_info']['summary']);
            $this->assertContains($product['model_info']['size_worn'], $product['sizes']);

            if ($product['chart'] !== null) {
                $this->assertNotNull($product['model_info']['height']);
            } else {
                $this->assertNull($product['model_info']['height']);
                $this->assertSame('All Size', $product['model_info']['size_worn']);
            }

            foreach ($product['variants'] as $variant) {
                $this->assertArrayHasKey('gallery', $variant);
                $this->assertCount(4, $variant['gallery']);
                $this->assertSame(
                    ['front', 'collar', 'stitching', 'fabric'],
                    array_column($variant['gallery'], 'key'),
                );
            }
        }
    }

    public function test_product_page_renders_multi_photo_thumbnails_model_info_and_lightbox(): void
    {
        $response = $this->get(route('products.show', 'oversized-cotton-tee'));

        $response->assertOk();
        $response->assertSee('Info Model');
        $response->assertSee('Tinggi model 178 cm, mengenakan ukuran L');
        $response->assertSee('Bandingkan denganmu');
        $response->assertSee('1 / 4');
        $response->assertSee('Tampak depan');
        $response->assertSee('Foto 2 dari 4: Detail kerah &amp; bahu', false);
        $response->assertSee('Foto 3 dari 4: Detail lengan &amp; jahitan', false);
        $response->assertSee('Foto 4 dari 4: Tekstur katun &amp; kelim', false);
        $response->assertSee('id="product-gallery-lightbox"', false);
        $response->assertSee('data-product-galleries', false);
        $response->assertSee('BV-TEE-WHT');
        $response->assertSee('BV-TEE-BLK');
    }

    public function test_kids_and_accessory_pages_render_contextual_model_or_dimension_info(): void
    {
        $this->get(route('products.show', 'kids-denim-jacket'))
            ->assertOk()
            ->assertSee('Info Model')
            ->assertSee('Tinggi model anak 118 cm, mengenakan ukuran 6-7 th')
            ->assertSee('Bandingkan denganmu');

        $this->get(route('products.show', 'structured-mini-bag'))
            ->assertOk()
            ->assertSee('Spesifikasi Ukuran')
            ->assertSee('Dimensi 22 × 16 × 9 cm · Ukuran All Size')
            ->assertDontSee('Bandingkan denganmu');
    }

    public function test_query_parameters_preselect_color_and_angle_with_safe_fallbacks(): void
    {
        $this->get(route('products.show', [
            'slug' => 'button-down-midi-dress',
            'warna' => 'BV-DRS-BRG',
            'foto' => 3,
        ]))
            ->assertOk()
            ->assertSee('data-active-index="2"', false)
            ->assertSee('3 / 4')
            ->assertSee('Detail pinggang &amp; sabuk', false)
            ->assertSee('Aksen sabuk anyam di pinggang dengan jahitan lipit yang presisi.')
            ->assertSee('button-down-midi-dress-burgundy.jpg', false);

        $this->get(route('products.show', [
            'slug' => 'button-down-midi-dress',
            'warna' => ['BV-DRS-BRG'],
            'foto' => 99,
        ]))
            ->assertOk()
            ->assertSee('data-active-index="0"', false)
            ->assertSee('1 / 4')
            ->assertSee('Tampak penuh');
    }
}
