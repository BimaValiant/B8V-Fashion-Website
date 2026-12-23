<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_reads_products_from_database_once_seeded(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        $this->assertSame(12, Product::count());
        $this->assertSame(24, ProductVariant::count());

        Product::where('slug', 'classic-baseball-cap')->update(['name' => 'Cap Edisi Database']);
        Catalog::flushCache();

        $this->assertSame('Cap Edisi Database', Catalog::find('classic-baseball-cap')['name']);
        $this->assertSame(0, Catalog::stockFor(Catalog::find('structured-mini-bag'), 'BV-BAG-BLK', 'All Size'));
    }

    public function test_inactive_products_are_hidden_from_storefront(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();
        Product::where('slug', 'classic-baseball-cap')->update(['is_active' => false]);
        Catalog::flushCache();

        $this->assertNull(Catalog::find('classic-baseball-cap'));
        $this->get(route('products.show', 'classic-baseball-cap'))->assertNotFound();
    }

    public function test_checkout_decrements_stock_for_the_exact_color_and_size(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        app(Cart::class)->add('oversized-cotton-tee', 'M', 2, 'BV-TEE-WHT');

        $this->post(route('checkout.store'), [
            'customer_name' => 'Rina Wijaya',
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Melati No. 10',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $variant = ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail();

        $this->assertSame(5, $variant->stockForSize('M'));
        $this->assertSame(4, $variant->stockForSize('S'));
        $this->assertSame(16, $variant->stock);

        $black = ProductVariant::where('sku', 'BV-TEE-BLK')->firstOrFail();
        $this->assertSame(6, $black->stockForSize('M'));
    }

    public function test_checkout_rejects_order_when_stock_was_taken_by_someone_else(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        app(Cart::class)->add('oversized-cotton-tee', 'XL', 2, 'BV-TEE-WHT');

        ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail()->decrementSizeStock('XL', 2);
        Catalog::flushCache();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Rina Wijaya',
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Melati No. 10',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'cod',
        ])->assertRedirect(route('cart.show'));

        $this->assertSame(0, Order::count());
    }

    public function test_limited_offer_applies_price_countdown_and_expires(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        Product::where('slug', 'heavyweight-hoodie')->update([
            'limited_offer_price' => 299000,
            'limited_offer_ends_at' => now()->addDays(2),
        ]);
        Catalog::flushCache();

        $product = Catalog::find('heavyweight-hoodie');

        $this->assertSame(299000, $product['price']);
        $this->assertSame(379000, $product['compare_price']);
        $this->assertTrue($product['is_limited_offer']);

        $this->get(route('products.show', 'heavyweight-hoodie'))
            ->assertOk()
            ->assertSee('data-countdown-until', false)
            ->assertSee('Rp 299.000');

        Product::where('slug', 'heavyweight-hoodie')->update(['limited_offer_ends_at' => now()->subMinute()]);
        Catalog::flushCache();

        $expired = Catalog::find('heavyweight-hoodie');

        $this->assertSame(379000, $expired['price']);
        $this->assertFalse($expired['is_limited_offer']);
    }
}
