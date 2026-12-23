<?php

namespace Tests\Feature;

use App\Support\Cart;
use App\Support\Catalog;
use App\Support\MySizeAssist;
use App\Support\StyleHint;
use Tests\TestCase;

class StyleHintTest extends TestCase
{
    public function test_every_catalog_product_is_featured_in_stylehint_looks_with_valid_hotspot_tags(): void
    {
        $looks = StyleHint::looks();

        $this->assertCount(6, $looks);

        foreach ($looks as $look) {
            $this->assertCount(3, $look['items']);
            $this->assertGreaterThan(0, $look['total_price']);

            foreach ($look['items'] as $item) {
                $this->assertGreaterThanOrEqual(0, $item['x']);
                $this->assertLessThanOrEqual(100, $item['x']);
                $this->assertGreaterThanOrEqual(0, $item['y']);
                $this->assertLessThanOrEqual(100, $item['y']);
            }
        }

        foreach (Catalog::products() as $product) {
            $matchingLooks = StyleHint::forProduct($product['slug']);
            $this->assertNotEmpty(
                $matchingLooks,
                "Expected catalog product [{$product['slug']}] to appear in at least one StyleHint look.",
            );
        }
    }

    public function test_stylehint_index_lists_all_looks_and_filters_by_category(): void
    {
        $this->get(route('stylehint.index'))
            ->assertOk()
            ->assertSee('Inspirasi gaya siap pakai.')
            ->assertSee('data-stylehint-count="6"', false)
            ->assertSee('City Burgundy Statement')
            ->assertSee('Weekend Street Layer')
            ->assertSee('Active Kids Playday');

        $this->get(route('stylehint.index', ['kategori' => 'wanita']))
            ->assertOk()
            ->assertSee('data-stylehint-count="3"', false);

        $this->get(route('stylehint.index', ['kategori' => 'pria']))
            ->assertOk()
            ->assertSee('data-stylehint-count="2"', false);

        $this->get(route('stylehint.index', ['kategori' => 'anak']))
            ->assertOk()
            ->assertSee('data-stylehint-count="1"', false);

        $this->get(route('stylehint.index', ['kategori' => ['wanita']]))
            ->assertOk()
            ->assertSee('data-stylehint-count="6"', false);
    }

    public function test_stylehint_detail_page_renders_hotspot_pins_selectors_and_other_looks(): void
    {
        $response = $this->get(route('stylehint.show', 'city-burgundy-statement'));

        $response->assertOk();
        $response->assertSee('City Burgundy Statement');
        $response->assertSee('data-stylehint-pin="0"', false);
        $response->assertSee('data-stylehint-pin="1"', false);
        $response->assertSee('data-stylehint-pin="2"', false);
        $response->assertSee('Button-Down Midi Dress');
        $response->assertSee('Pleated Wide Pants');
        $response->assertSee('Structured Mini Bag');
        $response->assertSee('Rp 1.137.000');
        $response->assertSee('Beli Semua (3 Produk)');
        $response->assertSee('Inspirasi OOTD lainnya.');

        $this->get(route('stylehint.show', 'tidak-ada'))->assertNotFound();
    }

    public function test_product_detail_page_embeds_matching_stylehint_outfits_and_look_tabs(): void
    {
        $response = $this->get(route('products.show', 'oversized-cotton-tee'));

        $response->assertOk();
        $response->assertSee('Inspirasi padu padan.');
        $response->assertSee('Look 1 · Weekend Street Layer');
        $response->assertSee('Look 2 · Effortless Denim Day');
        $response->assertSee('Produk Ini');
        $response->assertSee('Beli Semua (3 Produk)');
    }

    public function test_mysize_profile_prefills_recommended_sizes_inside_stylehint_outfit(): void
    {
        app(MySizeAssist::class)->saveProfile('adult', [
            'height' => 170,
            'weight' => 70,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ]);

        $this->get(route('stylehint.show', 'effortless-denim-day'))
            ->assertOk()
            ->assertSee('MySize: L')
            ->assertSee('MySize: 32');
    }

    public function test_customer_can_buy_all_items_or_selected_subset_from_stylehint(): void
    {
        $response = $this->post(route('stylehint.cart', 'weekend-street-layer'), [
            'redirect_to' => 'cart',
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
                [
                    'selected' => '1',
                    'slug' => 'classic-baseball-cap',
                    'sku' => 'BV-CAP-IVY',
                    'size' => 'All Size',
                ],
            ],
        ]);

        $response->assertRedirect(route('cart.show'));
        $response->assertSessionHas(
            'status',
            '3 produk dari tampilan "Weekend Street Layer" ditambahkan ke keranjang.',
        );

        $cart = app(Cart::class);

        $this->assertSame(3, $cart->count());
        $this->assertSame(777000, $cart->subtotal());

        $cart->clear();

        $this->from(route('products.show', 'oversized-cotton-tee'))
            ->post(route('stylehint.cart', 'weekend-street-layer'), [
                'redirect_to' => 'back',
                'items' => [
                    [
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
                    [
                        'selected' => '1',
                        'slug' => 'classic-baseball-cap',
                        'sku' => 'BV-CAP-IVY',
                        'size' => 'All Size',
                    ],
                ],
            ])
            ->assertRedirect(route('products.show', 'oversized-cotton-tee'))
            ->assertSessionHas(
                'status',
                '2 produk dari tampilan "Weekend Street Layer" ditambahkan ke keranjang.',
            );

        $this->assertSame(2, app(Cart::class)->count());
        $this->assertSame(278000, app(Cart::class)->subtotal());
    }

    public function test_stylehint_cart_rejects_empty_selection_unrelated_product_or_out_of_stock_item_atomically(): void
    {
        $this->from(route('stylehint.show', 'city-burgundy-statement'))
            ->post(route('stylehint.cart', 'city-burgundy-statement'), [
                'items' => [
                    ['slug' => 'button-down-midi-dress', 'sku' => 'BV-DRS-BRG', 'size' => 'M'],
                ],
            ])
            ->assertRedirect(route('stylehint.show', 'city-burgundy-statement'))
            ->assertSessionHasErrors([
                'stylehint_items' => 'Pilih minimal satu produk dari tampilan ini untuk ditambahkan ke keranjang.',
            ]);

        $this->from(route('stylehint.show', 'city-burgundy-statement'))
            ->post(route('stylehint.cart', 'city-burgundy-statement'), [
                'items' => [
                    ['selected' => '1', 'slug' => 'button-down-midi-dress', 'sku' => 'BV-DRS-BRG', 'size' => 'M'],
                    ['selected' => '1', 'slug' => 'structured-mini-bag', 'sku' => 'BV-BAG-BLK', 'size' => 'All Size'],
                ],
            ])
            ->assertRedirect(route('stylehint.show', 'city-burgundy-statement'))
            ->assertSessionHasErrors('stylehint_items');

        $this->assertSame(0, app(Cart::class)->count());

        $this->from(route('stylehint.show', 'city-burgundy-statement'))
            ->post(route('stylehint.cart', 'city-burgundy-statement'), [
                'items' => [
                    ['selected' => '1', 'slug' => 'kids-rain-jacket', 'sku' => 'BV-KRJ-MST', 'size' => '6-7 th'],
                ],
            ])
            ->assertRedirect(route('stylehint.show', 'city-burgundy-statement'))
            ->assertSessionHasErrors([
                'stylehint_items' => 'Produk yang dipilih tidak termasuk dalam tampilan StyleHint ini.',
            ]);

        $this->assertSame(0, app(Cart::class)->count());
    }
}
