<?php

namespace Tests\Feature;

use App\Mail\OrderStatusMail;
use App\Mail\ProductRestockedMail;
use App\Mail\ReturnRequestReviewedMail;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\RestockNotification;
use App\Models\User;
use App\Models\UserSizeProfile;
use App\Models\WishlistItem;
use App\Support\Cart;
use App\Support\Catalog;
use App\Support\MySizeAssist;
use App\Support\PaymentGateway;
use App\Support\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderTrackingMailAndSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_shipping_order_requires_courier_and_tracking_number_and_displays_on_timelines(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['email' => 'rina@example.com']);
        $admin = User::factory()->admin()->create();
        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'BV-20261223-SHP01',
            'customer_name' => 'Rina',
            'customer_phone' => '081234567890',
            'customer_email' => 'rina@example.com',
            'shipping_address' => 'Jl. Melati No. 1',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'subtotal' => 149000,
            'shipping_cost' => 25000,
            'total' => 174000,
            'status' => 'processing',
        ]);

        // Missing courier & tracking_number fails validation when status = shipped.
        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.update', $order), [
                'status' => 'shipped',
            ])
            ->assertSessionHasErrors(['courier', 'tracking_number']);

        // Valid shipment stores courier, normalized tracking number, shipped_at, and queues email.
        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), [
                'status' => 'shipped',
                'courier' => 'JNE',
                'tracking_number' => ' jne9988776655 ',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $fresh = $order->fresh();

        $this->assertSame('shipped', $fresh->status);
        $this->assertSame('JNE', $fresh->courier);
        $this->assertSame('JNE9988776655', $fresh->tracking_number);
        $this->assertNotNull($fresh->shipped_at);

        Mail::assertQueued(
            OrderStatusMail::class,
            fn (OrderStatusMail $mail): bool => $mail->hasTo('rina@example.com')
                && $mail->event === 'shipped'
                && $mail->order->is($fresh),
        );

        // Visible on member order detail timeline.
        $this->actingAs($customer)
            ->get(route('account.orders.show', $fresh->order_number))
            ->assertOk()
            ->assertSee('data-shipping-tracking', false)
            ->assertSee('JNE')
            ->assertSee('JNE9988776655');

        // Visible on guest order tracking page.
        $this->post(route('tracking.lookup'), [
            'order_number' => $fresh->order_number,
            'phone' => '081234567890',
        ])
            ->assertOk()
            ->assertSee('JNE9988776655');
    }

    public function test_checkout_payment_and_return_review_queue_transactional_emails(): void
    {
        Mail::fake();
        Catalog::syncDefaultDefinitionsToDatabase();

        $customer = User::factory()->create(['email' => 'dimas@example.com']);
        $admin = User::factory()->admin()->create();

        app(Cart::class)->add('oversized-cotton-tee', 'M', 1, 'BV-TEE-WHT');

        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => 'Dimas',
            'customer_phone' => '081234567890',
            'customer_email' => 'dimas@example.com',
            'shipping_address' => 'Jl. Mawar No. 8',
            'city' => 'Jakarta',
            'postal_code' => '10110',
            'payment_method' => 'qris',
        ])->assertRedirect();

        $order = Order::firstOrFail();

        Mail::assertQueued(
            OrderStatusMail::class,
            fn (OrderStatusMail $mail): bool => $mail->hasTo('dimas@example.com') && $mail->event === 'placed',
        );

        // Payment confirmation queues 'paid' email once.
        PaymentGateway::markOrderPaid($order);
        PaymentGateway::markOrderPaid($order->fresh());

        Mail::assertQueued(
            OrderStatusMail::class,
            fn (OrderStatusMail $mail): bool => $mail->event === 'paid',
        );

        // Admin reviewing return request queues ReturnRequestReviewedMail.
        $item = $order->items()->firstOrFail();
        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 1,
            'reason' => 'size_too_small',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
            'decision' => OrderReturnRequest::STATUS_APPROVED,
            'admin_notes' => 'Disetujui dan segera dikirim.',
        ])->assertRedirect();

        Mail::assertQueued(
            ReturnRequestReviewedMail::class,
            fn (ReturnRequestReviewedMail $mail): bool => $mail->hasTo('dimas@example.com')
                && $mail->returnRequest->is($returnRequest),
        );
    }

    public function test_transactional_mailables_render_tracking_and_return_details(): void
    {
        $order = Order::create([
            'order_number' => 'BV-20261223-MAIL1',
            'customer_name' => 'Rina',
            'customer_phone' => '081234567890',
            'customer_email' => 'rina@example.com',
            'shipping_address' => 'Jl. Melati No. 1',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'subtotal' => 149000,
            'shipping_cost' => 25000,
            'total' => 174000,
            'status' => 'shipped',
            'courier' => 'SiCepat',
            'tracking_number' => 'SICEPAT001122',
        ]);
        $item = $order->items()->create([
            'product_slug' => 'oversized-cotton-tee',
            'product_name' => 'Oversized Cotton Tee',
            'color' => 'White',
            'sku' => 'BV-TEE-WHT',
            'size' => 'M',
            'unit_price' => 149000,
            'quantity' => 1,
            'line_total' => 149000,
        ]);

        $shippedMail = new OrderStatusMail($order, 'shipped');
        $shippedMail->assertHasSubject('Pesanan Dikirim: BV-20261223-MAIL1 (SiCepat) — B&V');
        $shippedMail->assertSeeInHtml('SICEPAT001122');
        $shippedMail->assertSeeInText('Oversized Cotton Tee');

        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 1,
            'reason' => 'size_too_small',
            'status' => OrderReturnRequest::STATUS_APPROVED,
            'admin_notes' => 'Ukuran L disiapkan.',
        ]);

        $returnMail = new ReturnRequestReviewedMail($returnRequest);
        $returnMail->assertHasSubject('Pengajuan Tukar Ukuran Disetujui: BV-20261223-MAIL1 — B&V');
        $returnMail->assertSeeInHtml('Ukuran L disiapkan.');

        $refundReturnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'type' => OrderReturnRequest::TYPE_RETURN,
            'quantity' => 1,
            'reason' => 'defect',
            'status' => OrderReturnRequest::STATUS_APPROVED,
            'refund_amount' => 149000,
            'refund_status' => OrderReturnRequest::REFUND_REFUNDED,
            'refund_method' => 'gateway',
            'refund_reference' => 'REF-BV-20261223-MAIL1-2',
            'refunded_at' => now(),
        ]);

        $refundMail = new ReturnRequestReviewedMail($refundReturnRequest);
        $refundMail->assertHasSubject('Pengajuan Retur / Pengembalian Disetujui: BV-20261223-MAIL1 — B&V');
        $refundMail->assertSeeInHtml('Rp 149.000');
        $refundMail->assertSeeInHtml('Dana Dikembalikan');
        $refundMail->assertSeeInHtml('REF-BV-20261223-MAIL1-2');
    }

    public function test_wishlist_and_mysize_profiles_sync_to_database_across_sessions(): void
    {
        $user = User::factory()->create([
            'email' => 'sync@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Guest adds a wishlist item and saves MySize Assist profile in session.
        $this->post(route('wishlist.toggle'), ['slug' => 'oversized-cotton-tee'])->assertRedirect();
        $this->postJson(route('mysize.store', 'oversized-cotton-tee'), [
            'height' => 172,
            'weight' => 65,
            'body_type' => 'proporsional',
            'fit_preference' => 'standar',
        ])->assertOk();

        // Login merges session data into DB.
        $this->post(route('login.attempt'), [
            'email' => 'sync@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('home'));

        $this->assertTrue(
            WishlistItem::where('user_id', $user->id)->where('product_slug', 'oversized-cotton-tee')->exists(),
        );
        $this->assertDatabaseHas('user_size_profiles', [
            'user_id' => $user->id,
            'scope' => 'adult',
            'height' => 172,
            'weight' => 65,
        ]);

        // Logout clears session, and logging back in on a clean session still loads DB data.
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertSame(0, app(Wishlist::class)->count());
        $this->assertNull(app(MySizeAssist::class)->profile('adult'));

        $this->actingAs($user);

        $this->assertSame(['oversized-cotton-tee'], app(Wishlist::class)->slugs());
        $this->assertSame(172, app(MySizeAssist::class)->profile('adult')['height']);
        $this->assertSame(65, app(MySizeAssist::class)->profile('adult')['weight']);

        // Removing profile via MySizeAssist deletes from DB.
        app(MySizeAssist::class)->forgetProfile('adult');
        $this->assertSame(0, UserSizeProfile::where('user_id', $user->id)->count());
    }

    public function test_queued_mailables_deliver_immediately_with_sync_queue_connection(): void
    {
        $this->assertSame('sync', config('queue.default'));

        /** @var ArrayTransport $transport */
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $transport->flush();

        Catalog::overrideStock('oversized-cotton-tee', 'BV-TEE-BLK', 'XL', 5);

        $order = Order::create([
            'order_number' => 'BV-20261226-SYNC1',
            'customer_name' => 'Rina',
            'customer_phone' => '081234567890',
            'customer_email' => 'rina@example.com',
            'shipping_address' => 'Jl. Melati No. 1',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'subtotal' => 149000,
            'shipping_cost' => 25000,
            'total' => 174000,
            'status' => 'processing',
        ]);

        $item = $order->items()->create([
            'product_slug' => 'oversized-cotton-tee',
            'product_name' => 'Oversized Cotton Tee',
            'color' => 'Black',
            'sku' => 'BV-TEE-BLK',
            'size' => 'XL',
            'unit_price' => 149000,
            'quantity' => 1,
            'line_total' => 149000,
        ]);

        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 1,
            'reason' => 'size_too_small',
            'status' => OrderReturnRequest::STATUS_APPROVED,
        ]);

        $alert = RestockNotification::factory()
            ->forVariant('oversized-cotton-tee', 'BV-TEE-BLK', 'Black', 'XL')
            ->create(['email' => 'rina@example.com']);

        $product = Catalog::find('oversized-cotton-tee');
        $this->assertNotNull($product);

        DB::transaction(function () use ($order, $returnRequest, $alert, $product): void {
            Mail::to('rina@example.com')->send(new OrderStatusMail($order, 'placed'));
            Mail::to('rina@example.com')->send(new ProductRestockedMail($alert, $product));
            Mail::to('rina@example.com')->send(new ReturnRequestReviewedMail($returnRequest));
        });

        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertCount(3, $transport->messages());
    }
}
