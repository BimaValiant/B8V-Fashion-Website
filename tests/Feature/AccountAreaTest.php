<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountAreaTest extends TestCase
{
    use RefreshDatabase;

    private function createOrderFor(?User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'user_id' => $user?->id,
            'order_number' => 'BV-20261223-'.fake()->unique()->lexify('?????'),
            'customer_name' => $user?->name ?? 'Tamu',
            'customer_phone' => '081234567890',
            'customer_email' => $user?->email ?? 'tamu@example.com',
            'shipping_address' => 'Jl. Melati No. 10',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'qris',
            'payment_status' => 'unpaid',
            'subtotal' => 298000,
            'shipping_cost' => 25000,
            'total' => 323000,
            'status' => 'processing',
        ], $overrides));
    }

    public function test_account_routes_require_authentication(): void
    {
        $this->get(route('account.index'))->assertRedirect(route('login'));
        $this->get(route('account.orders.index'))->assertRedirect(route('login'));
        $this->get(route('account.addresses.index'))->assertRedirect(route('login'));
    }

    public function test_member_dashboard_shows_member_id_stats_and_recent_orders(): void
    {
        $user = User::factory()->create(['name' => 'Siti Aminah']);
        $this->createOrderFor($user, ['total' => 350000, 'status' => 'completed']);
        $this->createOrderFor($user, ['total' => 150000, 'status' => 'cancelled']);
        Address::factory()->for($user)->default()->create([
            'label' => 'Rumah',
            'city' => 'Jakarta Selatan',
        ]);

        $response = $this->actingAs($user)->get(route('account.index'));
        $response->assertOk()
            ->assertSee($user->memberId())
            ->assertSee('Siti Aminah')
            ->assertSee('data-order-count>2</dd>', false)
            ->assertSee('Rp 350.000')
            ->assertSee('Rumah')
            ->assertSee('Jakarta Selatan')
            ->assertDontSee('Buka Panel Admin');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('Buka Panel Admin');
    }

    public function test_member_can_view_order_timeline_and_cannot_access_other_users_order(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $order = $this->createOrderFor($owner, ['status' => 'processing']);

        $this->actingAs($owner)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('data-order-timeline', false)
            ->assertSee('data-step="processing"', false)
            ->assertSee('data-state="current"', false)
            ->assertSee('aria-current="step"', false);

        $this->actingAs($other)
            ->get(route('account.orders.show', $order->order_number))
            ->assertNotFound();

        $cancelled = $this->createOrderFor($owner, ['status' => 'cancelled']);
        $this->actingAs($owner)
            ->get(route('account.orders.show', $cancelled->order_number))
            ->assertOk()
            ->assertSee('data-order-cancelled', false);
    }

    public function test_member_can_reorder_available_items_and_skip_sold_out_items(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();

        $user = User::factory()->create();
        $order = $this->createOrderFor($user, ['status' => 'completed']);
        $order->items()->createMany([
            [
                'product_slug' => 'oversized-cotton-tee',
                'product_name' => 'Oversized Cotton Tee',
                'color' => 'White',
                'sku' => 'BV-TEE-WHT',
                'size' => 'M',
                'unit_price' => 149000,
                'quantity' => 1,
                'line_total' => 149000,
            ],
            [
                'product_slug' => 'structured-mini-bag',
                'product_name' => 'Structured Mini Bag',
                'color' => 'Black',
                'sku' => 'BV-BAG-BLK',
                'size' => 'All Size',
                'unit_price' => 459000,
                'quantity' => 1,
                'line_total' => 459000,
            ],
        ]);

        $this->actingAs($user)
            ->post(route('account.orders.reorder', $order->order_number))
            ->assertRedirect(route('cart.show'))
            ->assertSessionHas('status', "1 produk dari pesanan {$order->order_number} ditambahkan ke keranjang. Tidak tersedia: Structured Mini Bag.");

        $this->assertSame(1, app(Cart::class)->count());
    }

    public function test_member_can_manage_saved_addresses_with_isolation(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), [
            'label' => 'Rumah',
            'recipient_name' => 'Rina',
            'phone' => '081234567890',
            'address' => 'Jl. Melati No. 1',
            'city' => 'Bandung',
            'postal_code' => '40115',
        ])->assertRedirect(route('account.addresses.index'));

        $first = Address::firstOrFail();
        $this->assertTrue($first->is_default);

        $this->actingAs($user)->post(route('account.addresses.store'), [
            'label' => 'Kantor',
            'recipient_name' => 'Rina',
            'phone' => '081299998888',
            'address' => 'Jl. Sudirman Kav. 5',
            'city' => 'Jakarta',
            'postal_code' => '10220',
            'is_default' => '1',
        ])->assertRedirect(route('account.addresses.index'));

        $second = Address::where('label', 'Kantor')->firstOrFail();
        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);

        $this->actingAs($other)->delete(route('account.addresses.destroy', $second))->assertNotFound();

        $this->actingAs($user)->delete(route('account.addresses.destroy', $second));
        $this->assertTrue($first->fresh()->is_default);
    }

    public function test_checkout_prefills_default_address_and_lists_saved_addresses(): void
    {
        $user = User::factory()->create();
        Address::factory()->for($user)->default()->create([
            'label' => 'Rumah',
            'recipient_name' => 'Nadia Putri',
            'phone' => '081277776666',
            'address' => 'Jl. Anggrek No. 12',
            'city' => 'Surabaya',
            'postal_code' => '60111',
        ]);
        Address::factory()->for($user)->create(['label' => 'Kantor']);

        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $this->actingAs($user)
            ->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('value="Nadia Putri"', false)
            ->assertSee('value="081277776666"', false)
            ->assertSee('Jl. Anggrek No. 12')
            ->assertSee('value="Surabaya"', false)
            ->assertSee('Rumah · Utama')
            ->assertSee('Kantor');
    }

    public function test_guest_can_track_order_with_matching_phone_regardless_of_prefix(): void
    {
        $order = $this->createOrderFor(null, [
            'order_number' => 'BV-20261223-TRK01',
            'customer_phone' => '081234567890',
            'status' => 'shipped',
        ]);

        $this->get(route('tracking.form'))
            ->assertOk()
            ->assertSee('Cek Status Pesanan');

        $this->post(route('tracking.lookup'), [
            'order_number' => 'bv-20261223-trk01',
            'phone' => '+62 812-3456-7890',
        ])
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('data-step="shipped"', false)
            ->assertSee('data-state="current"', false)
            ->assertSee('aria-current="step"', false);

        $this->post(route('tracking.lookup'), [
            'order_number' => 'BV-20261223-TRK01',
            'phone' => '089999999999',
        ])
            ->assertOk()
            ->assertSee('Pesanan tidak ditemukan atau nomor telepon tidak cocok.');
    }

    public function test_member_can_edit_profile_and_email_change_triggers_reverification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'name' => 'Lama Name',
            'email' => 'lama@example.com',
        ]);
        $other = User::factory()->create(['email' => 'dipakai@example.com']);

        $this->actingAs($user)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('data-profile-form', false)
            ->assertSee('data-password-form', false)
            ->assertDontSee('data-email-verification-banner', false);

        // Reject duplicate email.
        $this->actingAs($user)
            ->from(route('account.index'))
            ->patch(route('account.profile.update'), [
                'name' => 'Nama Baru',
                'email' => $other->email,
            ])
            ->assertRedirect(route('account.index'))
            ->assertSessionHasErrors('email');

        // Updating name only preserves email verification.
        $this->actingAs($user)
            ->patch(route('account.profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'lama@example.com',
            ])
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Changing email resets verification and sends a new verification link.
        $this->actingAs($user)
            ->patch(route('account.profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'Baru@Example.com',
            ])
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('status', 'Profil diperbarui. Tautan verifikasi baru telah dikirim ke email kamu.');

        $fresh = $user->fresh();
        $this->assertSame('baru@example.com', $fresh->email);
        $this->assertFalse($fresh->hasVerifiedEmail());
        Notification::assertSentTo($fresh, VerifyEmail::class);

        $this->actingAs($fresh)
            ->get(route('account.index'))
            ->assertOk()
            ->assertSee('data-email-verification-banner', false);
    }

    public function test_member_can_change_password_with_current_password_check(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('sandilama1'),
        ]);

        $this->actingAs($user)
            ->from(route('account.index'))
            ->put(route('account.password.update'), [
                'current_password' => 'salah-banget',
                'password' => 'sandibaru1',
                'password_confirmation' => 'sandibaru1',
            ])
            ->assertRedirect(route('account.index'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('sandilama1', $user->fresh()->password));

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'sandilama1',
                'password' => 'sandibaru1',
                'password_confirmation' => 'sandibaru1',
            ])
            ->assertRedirect(route('account.index'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('sandibaru1', $user->fresh()->password));
    }

    public function test_member_can_cancel_pending_order_and_restores_stock(): void
    {
        Catalog::syncDefaultDefinitionsToDatabase();
        $variant = ProductVariant::query()->where('sku', 'BV-TEE-WHT')->firstOrFail();
        $initialStock = (int) ($variant->size_stock['M'] ?? 0);

        $owner = User::factory()->create();
        $other = User::factory()->create();

        $pendingOrder = $this->createOrderFor($owner, [
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);
        $pendingOrder->items()->create([
            'product_slug' => 'oversized-cotton-tee',
            'product_name' => 'Oversized Cotton Tee',
            'color' => 'White',
            'sku' => 'BV-TEE-WHT',
            'size' => 'M',
            'unit_price' => 149000,
            'quantity' => 2,
            'line_total' => 298000,
        ]);

        $this->actingAs($owner)
            ->get(route('account.orders.show', $pendingOrder->order_number))
            ->assertOk()
            ->assertSee('data-cancel-order-btn', false);

        // Another user cannot cancel.
        $this->actingAs($other)
            ->post(route('account.orders.cancel', $pendingOrder->order_number))
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('account.orders.cancel', $pendingOrder->order_number))
            ->assertRedirect(route('account.orders.show', $pendingOrder->order_number))
            ->assertSessionHas('status', "Pesanan {$pendingOrder->order_number} berhasil dibatalkan.");

        $this->assertSame('cancelled', $pendingOrder->fresh()->status);
        $this->assertSame($initialStock + 2, (int) $variant->fresh()->size_stock['M']);

        // Non-pending order cannot be cancelled by customer.
        $processingOrder = $this->createOrderFor($owner, [
            'status' => 'processing',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($owner)
            ->get(route('account.orders.show', $processingOrder->order_number))
            ->assertOk()
            ->assertDontSee('data-cancel-order-btn', false);

        $this->actingAs($owner)
            ->from(route('account.orders.show', $processingOrder->order_number))
            ->post(route('account.orders.cancel', $processingOrder->order_number))
            ->assertRedirect(route('account.orders.show', $processingOrder->order_number))
            ->assertSessionHasErrors('order_action');
    }

    public function test_member_can_confirm_shipped_order_received_to_complete(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $shippedCodOrder = $this->createOrderFor($owner, [
            'status' => 'shipped',
            'payment_method' => 'cod',
            'payment_status' => 'cod_pending',
            'courier' => 'JNE',
            'tracking_number' => 'JNE123456',
        ]);

        $this->actingAs($owner)
            ->get(route('account.orders.show', $shippedCodOrder->order_number))
            ->assertOk()
            ->assertSee('data-complete-order-btn', false)
            ->assertDontSee('data-cancel-order-btn', false);

        $this->actingAs($other)
            ->post(route('account.orders.complete', $shippedCodOrder->order_number))
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('account.orders.complete', $shippedCodOrder->order_number))
            ->assertRedirect(route('account.orders.show', $shippedCodOrder->order_number))
            ->assertSessionHas('status', "Terima kasih! Pesanan {$shippedCodOrder->order_number} telah dikonfirmasi selesai.");

        $fresh = $shippedCodOrder->fresh();
        $this->assertSame('completed', $fresh->status);
        $this->assertSame('paid', $fresh->payment_status);
        $this->assertNotNull($fresh->paid_at);

        // Non-shipped order cannot be confirmed as received.
        $pendingOrder = $this->createOrderFor($owner, ['status' => 'pending']);

        $this->actingAs($owner)
            ->from(route('account.orders.show', $pendingOrder->order_number))
            ->post(route('account.orders.complete', $pendingOrder->order_number))
            ->assertRedirect(route('account.orders.show', $pendingOrder->order_number))
            ->assertSessionHasErrors('order_action');
    }
}
