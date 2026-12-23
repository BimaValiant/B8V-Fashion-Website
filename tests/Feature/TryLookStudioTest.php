<?php

namespace Tests\Feature;

use App\Http\Controllers\TryLookController;
use App\Support\Cart;
use App\Support\StyleHint;
use Tests\TestCase;

class TryLookStudioTest extends TestCase
{
    public function test_try_the_look_studio_page_renders_all_three_interactive_experiences(): void
    {
        $response = $this->get(route('try-look'));

        $response->assertOk();
        $response->assertSee('Try the Look.');
        $response->assertSee('data-try-look-studio', false);
        $response->assertSee('data-arc-showcase', false);
        $response->assertSee('data-lumina-slider', false);
        $response->assertSee('Lumina Silhouette');
        $response->assertSee('SHOP COLLECTION');
        $response->assertSee('In this look');
        $response->assertSee('images/products/cutouts/button-down-midi-dress.png', false);
        $response->assertSee('images/stylehint/city-burgundy-statement.jpg', false);
    }

    public function test_spotlight_products_use_transparent_cutouts_and_stylehint_uses_uniform_studio_photos(): void
    {
        $spotlight = TryLookController::buildSpotlightProducts();
        $this->assertCount(7, $spotlight);

        foreach ($spotlight as $item) {
            $this->assertTrue($item['is_cutout']);
            $this->assertStringContainsString('/images/products/cutouts/', $item['image_url']);

            foreach ($item['variants'] as $variant) {
                $this->assertTrue($variant['is_cutout']);
                $relative = ltrim((string) parse_url($variant['image_url'], PHP_URL_PATH), '/');
                $this->assertFileExists(public_path($relative));
            }
        }

        $looks = StyleHint::looks();
        $this->assertCount(6, $looks);

        foreach ($looks as $look) {
            $this->assertStringStartsWith('images/stylehint/', $look['image']);
            $this->assertFileExists(public_path($look['image']));
        }
    }

    public function test_home_and_stylehint_pages_include_interactive_try_look_studio(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Limited Offer')
            ->assertSee('data-category-highlights', false)
            ->assertSee('href="'.route('try-look').'"', false);

        $this->get(route('stylehint.index'))
            ->assertOk()
            ->assertSee('href="'.route('try-look').'"', false)
            ->assertSee('Buka Mode Studio Try the Look');
    }

    public function test_arc_showcase_quick_buy_supports_json_cart_additions(): void
    {
        $response = $this->postJson(route('cart.add'), [
            'slug' => 'button-down-midi-dress',
            'sku' => 'BV-DRS-BRG',
            'size' => 'M',
            'quantity' => 1,
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'count' => 1,
                'cart' => [
                    'count' => 1,
                    'free_shipping_threshold' => 300000,
                    'free_shipping_remaining' => 0,
                    'free_shipping_progress' => 100,
                    'shipping_formatted' => 'Gratis',
                ],
            ]);

        $this->assertSame(1, app(Cart::class)->count());
    }

    public function test_slide_over_cart_drawer_renders_and_supports_json_summary_update_and_remove(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('data-cart-drawer', false)
            ->assertSee('Checkout Sekarang')
            ->assertSee('href="'.route('checkout.create').'"', false);

        // Add Rp 149.000 tee -> progress below Rp 300.000 threshold
        $addResponse = $this->postJson(route('cart.add'), [
            'slug' => 'oversized-cotton-tee',
            'sku' => 'BV-TEE-WHT',
            'size' => 'M',
            'quantity' => 1,
        ]);

        $addResponse->assertOk()
            ->assertJsonPath('cart.count', 1)
            ->assertJsonPath('cart.subtotal', 149000)
            ->assertJsonPath('cart.free_shipping_remaining', 151000);

        $itemKey = $addResponse->json('cart.items.0.key');

        // Increment qty to 3 -> Rp 447.000 unlocks free shipping
        $this->patchJson(route('cart.update'), [
            'key' => $itemKey,
            'quantity' => 3,
        ])
            ->assertOk()
            ->assertJsonPath('cart.count', 3)
            ->assertJsonPath('cart.subtotal', 447000)
            ->assertJsonPath('cart.free_shipping_remaining', 0)
            ->assertJsonPath('cart.free_shipping_progress', 100)
            ->assertJsonPath('cart.shipping_formatted', 'Gratis');

        // Summary endpoint reflects updated cart
        $this->getJson(route('cart.summary'))
            ->assertOk()
            ->assertJsonPath('cart.count', 3);

        // Delete item via drawer JSON endpoint
        $this->deleteJson(route('cart.remove'), [
            'key' => $itemKey,
        ])
            ->assertOk()
            ->assertJsonPath('cart.count', 0)
            ->assertJsonPath('cart.items', []);
    }

    public function test_try_the_look_add_all_supports_json_cart_additions(): void
    {
        $response = $this->postJson(route('stylehint.cart', 'weekend-street-layer'), [
            'redirect_to' => 'back',
            'items' => [
                [
                    'selected' => '1',
                    'slug' => 'rust-bomber-jacket',
                    'sku' => 'BV-BMB-BLK',
                    'size' => 'L',
                ],
                [
                    'selected' => '1',
                    'slug' => 'oversized-cotton-tee',
                    'sku' => 'BV-TEE-WHT',
                    'size' => 'M',
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'ok' => true,
                'count' => 2,
                'added_count' => 2,
            ]);

        $this->assertSame(2, app(Cart::class)->count());
    }

    public function test_product_breadcrumb_sticky_bar_and_checkout_steps_render_cleanly(): void
    {
        $this->get(route('products.show', 'button-down-midi-dress'))
            ->assertOk()
            ->assertSee('href="'.route('catalog.index', ['kategori' => 'wanita']).'"', false)
            ->assertSee('data-product-sticky-bar', false);

        app(Cart::class)->add('button-down-midi-dress', 'M', 1, 'BV-DRS-BRG');

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('01 · Keranjang')
            ->assertSee('02 · Pengiriman &amp; Pembayaran', false)
            ->assertSee('03 · Selesai');
    }
}
