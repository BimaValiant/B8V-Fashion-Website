<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Support\Cart;
use App\Support\Catalog;
use App\Support\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function checkoutPayload(string $method): array
    {
        return [
            'customer_name' => 'Rina Wijaya',
            'customer_phone' => '081234567890',
            'shipping_address' => 'Jl. Melati No. 10',
            'city' => 'Bandung',
            'postal_code' => '40115',
            'payment_method' => $method,
        ];
    }

    public function test_checkout_page_lists_gateway_and_manual_payment_methods(): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('QRIS Instan')
            ->assertSee('BCA Virtual Account')
            ->assertSee('Mandiri Virtual Account')
            ->assertSee('BNI Virtual Account')
            ->assertSee('GoPay / E-Wallet')
            ->assertSee('Transfer Bank')
            ->assertSee('Bayar di Tempat (COD)');
    }

    #[TestWith(['qris', 'data-qris-code'])]
    #[TestWith(['va_bca', 'data-va-number'])]
    #[TestWith(['va_mandiri', 'data-va-number'])]
    #[TestWith(['ewallet_gopay', 'data-ewallet-code'])]
    public function test_gateway_order_shows_payment_instructions_until_paid(string $method, string $marker): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $this->post(route('checkout.store'), $this->checkoutPayload($method))->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('PAY-'.$order->order_number, $order->payment_reference);

        $this->get(route('checkout.success', $order->order_number))
            ->assertOk()
            ->assertSee('data-payment-gateway-panel', false)
            ->assertSee($marker, false)
            ->assertSee('Menunggu Pembayaran');
    }

    public function test_manual_methods_do_not_create_gateway_charge(): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $this->post(route('checkout.store'), $this->checkoutPayload('cod'))->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertNull($order->payment_reference);
        $this->assertSame('cod_pending', $order->payment_status);

        $this->get(route('checkout.success', $order->order_number))
            ->assertOk()
            ->assertDontSee('data-payment-gateway-panel', false);
    }

    public function test_checkout_rejects_unknown_payment_method(): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);

        $this->from(route('checkout.create'))
            ->post(route('checkout.store'), $this->checkoutPayload('bitcoin'))
            ->assertSessionHasErrors('payment_method');
    }

    public function test_signed_webhook_marks_order_paid_and_rejects_invalid_signature(): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);
        $this->post(route('checkout.store'), $this->checkoutPayload('qris'));

        $order = Order::firstOrFail();

        $this->postJson(route('payment.webhook'), [
            'payment_reference' => $order->payment_reference,
            'status' => 'paid',
            'signature' => 'palsu',
        ])->assertUnauthorized();

        $this->assertSame('unpaid', $order->fresh()->payment_status);

        $this->postJson(route('payment.webhook'), [
            'payment_reference' => $order->payment_reference,
            'status' => 'paid',
            'signature' => PaymentGateway::signWebhook($order->payment_reference, 'paid'),
        ])->assertOk()->assertJsonPath('status', 'paid');

        $fresh = $order->fresh();

        $this->assertSame('paid', $fresh->payment_status);
        $this->assertSame('paid', $fresh->status);
        $this->assertNotNull($fresh->paid_at);
    }

    public function test_customer_can_confirm_gateway_payment_from_success_page(): void
    {
        app(Cart::class)->add('classic-baseball-cap', 'All Size', 1);
        $this->post(route('checkout.store'), $this->checkoutPayload('va_bni'));

        $order = Order::firstOrFail();

        $this->post(route('payment.simulate', $order->order_number))
            ->assertRedirect(route('checkout.success', $order->order_number));

        $this->get(route('checkout.success', $order->order_number))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertSee('Sudah dibayar');

        $this->assertSame(Catalog::SHIPPING_COST + 129000, $order->fresh()->total);
    }
}
