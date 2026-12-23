<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_reject_guests_and_non_admin_users(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        Catalog::syncDefaultDefinitionsToDatabase();

        $product = Product::with('variants')->firstOrFail();
        $variant = $product->variants->firstOrFail();
        $nonAdmin = User::factory()->create();

        $this->actingAs($nonAdmin)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($nonAdmin)
            ->put(route('admin.products.update', $product), [])
            ->assertForbidden();

        $this->actingAs($nonAdmin)
            ->delete(route('admin.products.destroy', $product))
            ->assertForbidden();

        $this->actingAs($nonAdmin)
            ->post(route('admin.products.variants.store', $product), [])
            ->assertForbidden();

        $this->actingAs($nonAdmin)
            ->delete(route('admin.products.variants.destroy', [$product, $variant]))
            ->assertForbidden();
    }

    public function test_admin_can_view_dashboard_products_and_orders(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Stok menipis');

        $this->actingAs($admin)->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Oversized Cotton Tee');

        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Belum ada pesanan.');
    }

    public function test_admin_can_update_price_limited_offer_and_size_stock(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        $admin = User::factory()->admin()->create();
        $product = Product::where('slug', 'oversized-cotton-tee')->with('variants')->firstOrFail();
        $white = $product->variants->firstWhere('sku', 'BV-TEE-WHT');
        $black = $product->variants->firstWhere('sku', 'BV-TEE-BLK');

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Oversized Cotton Tee',
            'description' => $product->description,
            'price' => 159000,
            'limited_offer_price' => 119000,
            'limited_offer_ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'is_active' => '1',
            'variants' => [
                $white->id => ['size_stock' => ['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 4]],
                $black->id => ['size_stock' => ['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 9]],
            ],
        ])->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame(10, ProductVariant::where('sku', 'BV-TEE-WHT')->value('stock'));
        $this->assertSame(9, ProductVariant::where('sku', 'BV-TEE-BLK')->value('stock'));

        $fresh = Catalog::find('oversized-cotton-tee');

        $this->assertSame(119000, $fresh['price']);
        $this->assertSame(0, Catalog::stockFor($fresh, 'BV-TEE-BLK', 'M'));
        $this->assertSame(9, Catalog::stockFor($fresh, 'BV-TEE-BLK', 'XL'));
    }

    public function test_admin_rejects_limited_offer_price_not_lower_than_normal_price(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        $admin = User::factory()->admin()->create();
        $product = Product::where('slug', 'oversized-cotton-tee')->with('variants')->firstOrFail();
        $variant = $product->variants->first();

        $this->actingAs($admin)->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'description' => $product->description,
                'price' => 100000,
                'limited_offer_price' => 120000,
                'limited_offer_ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
                'variants' => [$variant->id => ['size_stock' => ['S' => 1, 'M' => 1, 'L' => 1, 'XL' => 1]]],
            ])
            ->assertSessionHasErrors('limited_offer_price');
    }

    public function test_admin_cancelling_order_restores_stock_and_updates_status(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        $variant = ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail();
        $variant->decrementSizeStock('M', 3);

        $order = Order::create([
            'order_number' => 'BV-20261223-ADM01',
            'customer_name' => 'Rina',
            'customer_phone' => '0812',
            'shipping_address' => 'Jl. Melati',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'cod',
            'subtotal' => 447000,
            'shipping_cost' => 0,
            'total' => 447000,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_slug' => 'oversized-cotton-tee',
            'product_name' => 'Oversized Cotton Tee',
            'color' => 'White',
            'sku' => 'BV-TEE-WHT',
            'size' => 'M',
            'unit_price' => 149000,
            'quantity' => 3,
            'line_total' => 447000,
        ]);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
            'status' => 'shipped',
            'courier' => 'JNE',
            'tracking_number' => 'JNE123456',
        ])
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame('shipped', $order->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'cancelled']);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(7, $variant->fresh()->stockForSize('M'));

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'bogus'])
            ->assertSessionHasErrors('status');
    }
}
