<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCommerceTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_shows_details_and_add_to_cart_form(): void
    {
        $response = $this->get(route('products.show', 'button-down-midi-dress'));

        $response->assertOk();
        $response->assertSee('Button-Down Midi Dress');
        $response->assertSee('Rp 349.000');
        $response->assertSee('Rp 429.000');
        $response->assertSee('Tambah ke Keranjang');
        $response->assertSee('Panduan ukuran');
        $response->assertSee('Kamu mungkin juga suka.');
        $response->assertSee('Pilih warna');
        $response->assertSee('BV-DRS-RED');
        $response->assertSee('BV-DRS-BRG');
        $response->assertSee('data-product-image', false);
        $response->assertSee('data-sku-input', false);
        $response->assertSee('Warna Burgundy');

        foreach (['S', 'M', 'L'] as $size) {
            $response->assertSee('value="'.$size.'"', false);
        }
    }

    public function test_unknown_product_returns_not_found(): void
    {
        $this->get(route('products.show', 'tidak-ada'))->assertNotFound();
    }

    public function test_customer_can_add_product_to_cart(): void
    {
        $response = $this->from(route('products.show', 'oversized-cotton-tee'))
            ->post(route('cart.add'), [
                'slug' => 'oversized-cotton-tee',
                'size' => 'M',
                'quantity' => 2,
            ]);

        $response->assertRedirect(route('products.show', 'oversized-cotton-tee'));
        $response->assertSessionHas('status', 'Produk ditambahkan ke keranjang.');

        $this->assertSame(2, app(Cart::class)->count());
        $this->assertSame(298000, app(Cart::class)->subtotal());
    }

    public function test_customer_can_add_specific_color_variant_to_cart(): void
    {
        $response = $this->from(route('products.show', 'oversized-cotton-tee'))
            ->post(route('cart.add'), [
                'slug' => 'oversized-cotton-tee',
                'size' => 'M',
                'sku' => 'BV-TEE-BLK',
                'quantity' => 2,
            ]);

        $response->assertRedirect(route('products.show', 'oversized-cotton-tee'));

        $items = app(Cart::class)->items();

        $this->assertCount(1, $items);
        $this->assertSame('BV-TEE-BLK', $items[0]['sku']);
        $this->assertSame('Black', $items[0]['color']);
        $this->assertSame('images/products/oversized-cotton-tee-black.jpg', $items[0]['image']);
        $this->assertSame(2, $items[0]['quantity']);
    }

    public function test_same_product_in_different_colors_are_separate_cart_lines(): void
    {
        $cart = app(Cart::class);

        $this->assertTrue($cart->add('oversized-cotton-tee', 'M', 1, 'BV-TEE-WHT'));
        $this->assertTrue($cart->add('oversized-cotton-tee', 'M', 1, 'BV-TEE-BLK'));

        $this->assertCount(2, $cart->items());
        $this->assertSame(2, $cart->count());
        $this->assertNotSame(
            $cart->key('oversized-cotton-tee', 'M', 'BV-TEE-WHT'),
            $cart->key('oversized-cotton-tee', 'M', 'BV-TEE-BLK'),
        );
    }

    public function test_add_to_cart_rejects_unknown_color_variant(): void
    {
        $response = $this->from(route('products.show', 'oversized-cotton-tee'))
            ->post(route('cart.add'), [
                'slug' => 'oversized-cotton-tee',
                'size' => 'M',
                'sku' => 'BV-TEE-TIDAK-ADA',
                'quantity' => 1,
            ]);

        $response->assertRedirect(route('products.show', 'oversized-cotton-tee'));
        $response->assertSessionHasErrors('sku');
        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_add_to_cart_rejects_unavailable_size(): void
    {
        $response = $this->from(route('products.show', 'structured-mini-bag'))
            ->post(route('cart.add'), [
                'slug' => 'structured-mini-bag',
                'size' => 'XXL',
                'quantity' => 1,
            ]);

        $response->assertRedirect(route('products.show', 'structured-mini-bag'));
        $response->assertSessionHasErrors('size');
        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_cart_page_lists_items_and_totals(): void
    {
        app(Cart::class)->add('button-down-midi-dress', 'M', 1);

        $response = $this->get(route('cart.show'));

        $response->assertOk();
        $response->assertSee('Button-Down Midi Dress');
        $response->assertSee('Rp 349.000');
        $response->assertSee('Gratis');
        $response->assertSee('Lanjut ke Checkout');
    }

    public function test_cart_quantity_can_be_updated_and_item_removed(): void
    {
        $cart = app(Cart::class);
        $cart->add('oversized-cotton-tee', 'M', 1);
        $key = $cart->key('oversized-cotton-tee', 'M');

        $this->patch(route('cart.update'), ['key' => $key, 'quantity' => 3])
            ->assertRedirect(route('cart.show'));

        $this->assertSame(3, app(Cart::class)->count());

        $this->delete(route('cart.remove'), ['key' => $key])
            ->assertRedirect(route('cart.show'));

        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_checkout_requires_items_in_cart(): void
    {
        $this->get(route('checkout.create'))
            ->assertRedirect(route('cart.show'));
    }

    public function test_customer_can_place_order_and_cart_is_cleared(): void
    {
        app(Cart::class)->add('straight-leg-jeans', '30', 1);

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Rina Wijaya',
            'customer_phone' => '081234567890',
            'customer_email' => 'rina@example.com',
            'shipping_address' => 'Jl. Melati No. 10',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'transfer_bank',
            'notes' => 'Titip ke satpam',
        ]);

        $order = Order::firstOrFail();

        $response->assertRedirect(route('checkout.success', $order->order_number));

        $this->assertSame('Rina Wijaya', $order->customer_name);
        $this->assertSame(399000, $order->subtotal);
        $this->assertSame(0, $order->shipping_cost);
        $this->assertSame(399000, $order->total);
        $this->assertSame('pending', $order->status);
        $this->assertCount(1, $order->items);
        $this->assertSame('Straight Leg Jeans', $order->items->first()->product_name);
        $this->assertSame('Mid Blue', $order->items->first()->color);
        $this->assertSame('BV-JNS-MBL', $order->items->first()->sku);
        $this->assertSame(0, app(Cart::class)->count());

        $this->get(route('checkout.success', $order->order_number))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Terima kasih, Rina Wijaya.')
            ->assertSee('Straight Leg Jeans')
            ->assertSee('BV-JNS-MBL')
            ->assertSee('Mid Blue');
    }

    public function test_order_records_selected_color_variant(): void
    {
        app(Cart::class)->add('straight-leg-jeans', '30', 1, 'BV-JNS-ECR');

        $this->post(route('checkout.store'), [
            'customer_name' => 'Dimas Prakoso',
            'customer_phone' => '081298765432',
            'shipping_address' => 'Jl. Mawar No. 8',
            'city' => 'Yogyakarta',
            'postal_code' => '55281',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $item = Order::firstOrFail()->items->firstOrFail();

        $this->assertSame('Ecru', $item->color);
        $this->assertSame('BV-JNS-ECR', $item->sku);
        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_checkout_validates_customer_data(): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $response = $this->from(route('checkout.create'))
            ->post(route('checkout.store'), [
                'customer_name' => '',
                'customer_phone' => 'abc',
                'payment_method' => 'bitcoin',
            ]);

        $response->assertRedirect(route('checkout.create'));
        $response->assertSessionHasErrors([
            'customer_name',
            'customer_phone',
            'shipping_address',
            'city',
            'postal_code',
            'payment_method',
        ]);
        $this->assertSame(0, Order::count());
        $this->assertSame(1, app(Cart::class)->count());
    }

    public function test_shipping_cost_is_added_below_free_shipping_threshold(): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '+62 812-3456-7890',
            'shipping_address' => 'Jl. Kenanga No. 5',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12110',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertSame(129000, $order->subtotal);
        $this->assertSame(Catalog::SHIPPING_COST, $order->shipping_cost);
        $this->assertSame(154000, $order->total);
    }
}
