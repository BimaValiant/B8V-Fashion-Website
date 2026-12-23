<?php

namespace Tests\Feature;

use App\Mail\ReturnRequestReviewedMail;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderReturnRequestTest extends TestCase
{
    use RefreshDatabase;

    private function createCompletedOrderWithItem(
        User $user,
        string $status = 'completed',
        ?int $daysAgo = null,
    ): array {
        Catalog::syncDefaultDefinitionsToDatabase();

        $order = Order::create([
            'user_id' => $user->id,
            'order_number' => 'BV-20261223-'.fake()->unique()->lexify('?????'),
            'customer_name' => $user->name,
            'customer_phone' => '081234567890',
            'customer_email' => $user->email,
            'shipping_address' => 'Jl. Melati No. 10',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => 'qris',
            'payment_status' => 'paid',
            'subtotal' => 298000,
            'shipping_cost' => 25000,
            'total' => 323000,
            'status' => $status,
        ]);

        if ($daysAgo !== null) {
            Order::whereKey($order->id)->update([
                'created_at' => now()->subDays($daysAgo),
                'updated_at' => now()->subDays($daysAgo),
            ]);
            $order->refresh();
        }

        $item = $order->items()->create([
            'product_slug' => 'oversized-cotton-tee',
            'product_name' => 'Oversized Cotton Tee',
            'color' => 'White',
            'sku' => 'BV-TEE-WHT',
            'size' => 'M',
            'unit_price' => 149000,
            'quantity' => 2,
            'line_total' => 298000,
        ]);

        return [$order, $item];
    }

    public function test_member_can_submit_size_exchange_and_return_requests_within_window(): void
    {
        $user = User::factory()->create();
        [$order, $item] = $this->createCompletedOrderWithItem($user);

        $this->actingAs($user)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Tukar ukuran &amp; retur.', false)
            ->assertSee('Ajukan penukaran atau retur');

        $this->actingAs($user)
            ->post(route('account.orders.returns.store', $order->order_number), [
                'order_item_id' => $item->id,
                'type' => OrderReturnRequest::TYPE_EXCHANGE,
                'requested_size' => 'L',
                'quantity' => 1,
                'reason' => 'size_too_small',
                'notes' => 'Bahu agak sempit di ukuran M.',
            ])
            ->assertRedirect(route('account.orders.show', $order->order_number).'#pengajuan')
            ->assertSessionHas('status');

        $returnRequest = OrderReturnRequest::firstOrFail();

        $this->assertSame($order->id, $returnRequest->order_id);
        $this->assertSame($item->id, $returnRequest->order_item_id);
        $this->assertSame(OrderReturnRequest::TYPE_EXCHANGE, $returnRequest->type);
        $this->assertSame('L', $returnRequest->requested_size);
        $this->assertSame(1, $returnRequest->quantity);
        $this->assertSame(OrderReturnRequest::STATUS_PENDING, $returnRequest->status);

        $this->actingAs($user)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('Tukar Ukuran')
            ->assertSee('Menunggu Persetujuan')
            ->assertSee('Tukar ke L');
    }

    public function test_member_cannot_submit_duplicate_out_of_stock_or_expired_return_request(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        [$pendingOrder, $pendingItem] = $this->createCompletedOrderWithItem($user, 'processing');
        $this->actingAs($user)
            ->post(route('account.orders.returns.store', $pendingOrder->order_number), [
                'order_item_id' => $pendingItem->id,
                'type' => OrderReturnRequest::TYPE_RETURN,
                'quantity' => 1,
                'reason' => 'changed_mind',
            ])
            ->assertSessionHasErrors('return_request');

        [$expiredOrder, $expiredItem] = $this->createCompletedOrderWithItem($user, 'completed', 20);
        $this->actingAs($user)
            ->post(route('account.orders.returns.store', $expiredOrder->order_number), [
                'order_item_id' => $expiredItem->id,
                'type' => OrderReturnRequest::TYPE_RETURN,
                'quantity' => 1,
                'reason' => 'changed_mind',
            ])
            ->assertSessionHasErrors('return_request');

        [$validOrder, $validItem] = $this->createCompletedOrderWithItem($user);

        // Cross-user access is isolated with 404.
        $this->actingAs($other)
            ->post(route('account.orders.returns.store', $validOrder->order_number), [
                'order_item_id' => $validItem->id,
                'type' => OrderReturnRequest::TYPE_RETURN,
                'quantity' => 1,
                'reason' => 'changed_mind',
            ])
            ->assertNotFound();

        // Cannot exchange to the same size or out-of-stock size.
        $this->actingAs($user)
            ->post(route('account.orders.returns.store', $validOrder->order_number), [
                'order_item_id' => $validItem->id,
                'type' => OrderReturnRequest::TYPE_EXCHANGE,
                'requested_size' => 'M',
                'quantity' => 1,
                'reason' => 'size_too_small',
            ])
            ->assertSessionHasErrors('requested_size');

        ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail()->decrementSizeStock('L', 5);
        Catalog::flushCache();

        $this->actingAs($user)
            ->post(route('account.orders.returns.store', $validOrder->order_number), [
                'order_item_id' => $validItem->id,
                'type' => OrderReturnRequest::TYPE_EXCHANGE,
                'requested_size' => 'L',
                'quantity' => 1,
                'reason' => 'size_too_small',
            ])
            ->assertSessionHasErrors('requested_size');

        // Submit valid return, then verify duplicate is blocked.
        $this->actingAs($user)
            ->post(route('account.orders.returns.store', $validOrder->order_number), [
                'order_item_id' => $validItem->id,
                'type' => OrderReturnRequest::TYPE_RETURN,
                'quantity' => 1,
                'reason' => 'defect',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('account.orders.returns.store', $validOrder->order_number), [
                'order_item_id' => $validItem->id,
                'type' => OrderReturnRequest::TYPE_RETURN,
                'quantity' => 1,
                'reason' => 'defect',
            ])
            ->assertSessionHasErrors('order_item_id');

        $this->assertSame(1, OrderReturnRequest::count());
    }

    public function test_admin_can_approve_exchange_and_adjust_size_stock_atomically(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        [$order, $item] = $this->createCompletedOrderWithItem($customer);

        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 2,
            'reason' => 'size_too_small',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        // Admin index shows pending badge.
        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('1 Pengajuan');

        // Non-admin cannot approve.
        $this->actingAs($customer)
            ->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
            ])
            ->assertForbidden();

        // Approve exchange: M (7 -> 9), L (5 -> 3).
        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
                'admin_notes' => 'Stok ukuran L sudah kami siapkan.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $freshRequest = $returnRequest->fresh();
        $variant = ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail();

        $this->assertSame(OrderReturnRequest::STATUS_APPROVED, $freshRequest->status);
        $this->assertSame($admin->id, $freshRequest->reviewed_by);
        $this->assertNotNull($freshRequest->reviewed_at);
        $this->assertSame('Stok ukuran L sudah kami siapkan.', $freshRequest->admin_notes);
        $this->assertSame(9, $variant->stockForSize('M'));
        $this->assertSame(3, $variant->stockForSize('L'));
    }

    public function test_admin_can_reject_request_without_changing_stock_and_cannot_approve_when_stock_runs_out(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        [$order, $item] = $this->createCompletedOrderWithItem($customer);

        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 2,
            'reason' => 'size_too_small',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        // Deplete L stock below requested quantity (2).
        ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail()->decrementSizeStock('L', 4);

        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
            ])
            ->assertSessionHasErrors('return_decision');

        $this->assertSame(OrderReturnRequest::STATUS_PENDING, $returnRequest->fresh()->status);

        // Rejecting succeeds and keeps stock unchanged.
        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
                'decision' => OrderReturnRequest::STATUS_REJECTED,
                'admin_notes' => 'Stok ukuran pengganti habis, silakan ajukan retur.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $variant = ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail();

        $this->assertSame(OrderReturnRequest::STATUS_REJECTED, $returnRequest->fresh()->status);
        $this->assertSame(7, $variant->stockForSize('M'));
        $this->assertSame(1, $variant->stockForSize('L'));
    }

    public function test_admin_approving_gateway_return_processes_refund_and_updates_order_payment_status(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['email' => 'sari@example.com']);
        $admin = User::factory()->admin()->create();
        [$order, $item] = $this->createCompletedOrderWithItem($customer);
        $order->update([
            'payment_reference' => 'PAY-'.$order->order_number,
            'shipping_cost' => 0,
            'total' => 298000,
        ]);

        // Partial quantity return (1 of 2 items => Rp 149.000).
        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_RETURN,
            'quantity' => 1,
            'reason' => 'defect',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
                'admin_notes' => 'Barang cacat diterima, dana dikembalikan.',
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('status');

        $freshRequest = $returnRequest->fresh();
        $freshOrder = $order->fresh();
        $variant = ProductVariant::where('sku', 'BV-TEE-WHT')->firstOrFail();

        $this->assertSame(OrderReturnRequest::STATUS_APPROVED, $freshRequest->status);
        $this->assertSame(8, $variant->stockForSize('M'));
        $this->assertSame(149000, $freshRequest->refund_amount);
        $this->assertSame(OrderReturnRequest::REFUND_REFUNDED, $freshRequest->refund_status);
        $this->assertSame('gateway', $freshRequest->refund_method);
        $this->assertSame('REF-'.$order->order_number.'-'.$returnRequest->id, $freshRequest->refund_reference);
        $this->assertNotNull($freshRequest->refunded_at);
        $this->assertSame('QRIS Instan', $freshRequest->refund_payload['channel'] ?? null);

        $this->assertSame(149000, $freshOrder->refunded_amount);
        $this->assertSame('partially_refunded', $freshOrder->payment_status);
        $this->assertNotNull($freshOrder->refunded_at);

        Mail::assertQueued(ReturnRequestReviewedMail::class, function (ReturnRequestReviewedMail $mail) use ($returnRequest): bool {
            return $mail->hasTo('sari@example.com')
                && $mail->returnRequest->is($returnRequest)
                && $mail->returnRequest->refund_status === OrderReturnRequest::REFUND_REFUNDED;
        });

        // Visible in admin order detail, admin returns index, and customer order detail.
        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('data-admin-refund-info="'.$returnRequest->id.'"', false)
            ->assertSee('Dana Dikembalikan')
            ->assertSee('Rp 149.000');

        $this->actingAs($admin)
            ->get(route('admin.returns.index'))
            ->assertOk()
            ->assertSee('Dana Dikembalikan')
            ->assertSee('Rp 149.000');

        $this->actingAs($customer)
            ->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('data-return-refund="'.$returnRequest->id.'"', false)
            ->assertSee('Dana Dikembalikan')
            ->assertSee($freshRequest->refund_reference);
    }

    public function test_admin_approving_full_return_marks_order_fully_refunded_and_adjusts_revenue(): void
    {
        Mail::fake();

        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        [$order, $item] = $this->createCompletedOrderWithItem($customer);
        $order->update([
            'shipping_cost' => 0,
            'total' => 298000,
            'payment_reference' => 'PAY-'.$order->order_number,
        ]);

        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_RETURN,
            'quantity' => 2,
            'reason' => 'wrong_item',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $freshOrder = $order->fresh();
        $this->assertSame(298000, $freshOrder->refunded_amount);
        $this->assertSame('refunded', $freshOrder->payment_status);

        // Net revenue on dashboard and member totalSpend should deduct refunded_amount.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('revenue', 0);

        $this->actingAs($customer)
            ->get(route('account.index'))
            ->assertOk()
            ->assertViewHas('totalSpend', 0);
    }

    public function test_admin_approving_manual_return_records_pending_refund_until_confirmed(): void
    {
        Mail::fake();

        $customer = User::factory()->create(['email' => 'budi@example.com']);
        $admin = User::factory()->admin()->create();
        [$order, $item] = $this->createCompletedOrderWithItem($customer);
        $order->update([
            'payment_method' => 'transfer_bank',
            'payment_status' => 'paid',
            'shipping_cost' => 0,
            'total' => 298000,
        ]);

        $returnRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_RETURN,
            'quantity' => 1,
            'reason' => 'changed_mind',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$order, $returnRequest]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $freshRequest = $returnRequest->fresh();
        $this->assertSame(149000, $freshRequest->refund_amount);
        $this->assertSame(OrderReturnRequest::REFUND_PENDING, $freshRequest->refund_status);
        $this->assertSame('bank_transfer', $freshRequest->refund_method);
        $this->assertNull($freshRequest->refunded_at);
        $this->assertSame(0, $order->fresh()->refunded_amount);
        $this->assertSame('paid', $order->fresh()->payment_status);

        // Non-admin cannot confirm manual refund.
        $this->actingAs($customer)
            ->patch(route('admin.orders.returns.refund', [$order, $returnRequest]), [])
            ->assertForbidden();

        // Admin confirms manual bank transfer refund.
        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.refund', [$order, $returnRequest]), [
                'refund_reference' => 'TRF-BCA-778899',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $confirmedRequest = $returnRequest->fresh();
        $confirmedOrder = $order->fresh();

        $this->assertSame(OrderReturnRequest::REFUND_REFUNDED, $confirmedRequest->refund_status);
        $this->assertSame('TRF-BCA-778899', $confirmedRequest->refund_reference);
        $this->assertNotNull($confirmedRequest->refunded_at);
        $this->assertSame(149000, $confirmedOrder->refunded_amount);
        $this->assertSame('partially_refunded', $confirmedOrder->payment_status);

        // Re-confirming an already completed refund fails validation.
        $this->actingAs($admin)
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.returns.refund', [$order, $returnRequest]), [])
            ->assertSessionHasErrors('return_decision');
    }

    public function test_rejecting_return_or_approving_exchange_does_not_create_refund_and_unpaid_gateway_is_not_refunded(): void
    {
        Mail::fake();

        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();
        [$order, $item] = $this->createCompletedOrderWithItem($customer);

        $rejectedReturn = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_RETURN,
            'quantity' => 1,
            'reason' => 'changed_mind',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$order, $rejectedReturn]), [
                'decision' => OrderReturnRequest::STATUS_REJECTED,
            ])
            ->assertRedirect();

        $this->assertNull($rejectedReturn->fresh()->refund_status);
        $this->assertNull($rejectedReturn->fresh()->refund_amount);
        $this->assertSame(0, $order->fresh()->refunded_amount);

        // Exchange approval does not trigger refund.
        $exchangeRequest = OrderReturnRequest::create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 1,
            'reason' => 'size_too_small',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$order, $exchangeRequest]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
            ])
            ->assertRedirect();

        $this->assertNull($exchangeRequest->fresh()->refund_status);
        $this->assertNull($exchangeRequest->fresh()->refund_amount);
        $this->assertSame(0, $order->fresh()->refunded_amount);

        // Unpaid gateway order marks refund as not_applicable without faking refunded money.
        [$unpaidOrder, $unpaidItem] = $this->createCompletedOrderWithItem($customer);
        $unpaidOrder->update(['payment_status' => 'unpaid']);

        $unpaidReturn = OrderReturnRequest::create([
            'order_id' => $unpaidOrder->id,
            'order_item_id' => $unpaidItem->id,
            'user_id' => $customer->id,
            'type' => OrderReturnRequest::TYPE_RETURN,
            'quantity' => 1,
            'reason' => 'defect',
            'status' => OrderReturnRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.returns.update', [$unpaidOrder, $unpaidReturn]), [
                'decision' => OrderReturnRequest::STATUS_APPROVED,
            ])
            ->assertRedirect();

        $this->assertSame(OrderReturnRequest::REFUND_NOT_APPLICABLE, $unpaidReturn->fresh()->refund_status);
        $this->assertSame(0, $unpaidReturn->fresh()->refund_amount);
        $this->assertSame(0, $unpaidOrder->fresh()->refunded_amount);
    }
}
