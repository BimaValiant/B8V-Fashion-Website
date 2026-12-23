<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\PaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentCallbackController extends Controller
{
    public function simulatePay(Order $order): RedirectResponse
    {
        if (! $order->isGatewayPayment()) {
            return redirect()
                ->route('checkout.success', $order->order_number)
                ->with('status', 'Metode pembayaran ini dikonfirmasi secara manual / COD.');
        }

        PaymentGateway::markOrderPaid($order);

        return redirect()
            ->route('checkout.success', $order->order_number)
            ->with('status', 'Pembayaran berhasil dikonfirmasi! Pesananmu kini berstatus Sudah Dibayar.');
    }

    public function webhook(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:80'],
            'status' => ['required', 'string', 'in:paid,expired'],
            'signature' => ['required', 'string', 'max:128'],
        ]);

        if (! PaymentGateway::verifyWebhook($data['payment_reference'], $data['status'], $data['signature'])) {
            return response()->json([
                'message' => 'Tanda tangan webhook tidak valid.',
            ], 401);
        }

        $order = Order::query()
            ->where('payment_reference', $data['payment_reference'])
            ->firstOrFail();

        if ($data['status'] === 'paid') {
            PaymentGateway::markOrderPaid($order);
        } else {
            PaymentGateway::markOrderExpired($order);
        }

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
            'payment_status' => $order->payment_status,
            'status' => $order->status,
        ]);
    }
}
