<?php

namespace App\Support;

use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class PaymentGateway
{
    public static function attachCharge(Order $order): Order
    {
        if (! $order->isGatewayPayment()) {
            return $order;
        }

        $reference = 'PAY-'.$order->order_number;
        $payload = self::buildPayload($order, $reference);

        $order->update([
            'payment_reference' => $reference,
            'payment_status' => 'unpaid',
            'payment_payload' => $payload,
        ]);

        return $order;
    }

    public static function markOrderPaid(Order $order): Order
    {
        $wasPaid = $order->payment_status === 'paid';
        $nextStatus = $order->status === 'pending' ? 'paid' : $order->status;

        $order->update([
            'payment_status' => 'paid',
            'status' => $nextStatus,
            'paid_at' => $order->paid_at ?? now(),
        ]);

        if (! $wasPaid && ($email = $order->notificationEmail())) {
            Mail::to($email)->send(new OrderStatusMail($order, 'paid'));
        }

        return $order;
    }

    public static function markOrderExpired(Order $order): Order
    {
        if ($order->payment_status === 'paid') {
            return $order;
        }

        $order->update([
            'payment_status' => 'expired',
            'status' => $order->status === 'pending' ? 'cancelled' : $order->status,
        ]);

        return $order;
    }

    public static function processReturnRefund(Order $order, OrderReturnRequest $returnRequest, int $amount): OrderReturnRequest
    {
        if (! $returnRequest->isReturn() || $returnRequest->isRefunded() || $amount <= 0) {
            return $returnRequest;
        }

        $pendingOtherRefunds = (int) $order->returnRequests()
            ->whereKeyNot($returnRequest->id)
            ->where('refund_status', OrderReturnRequest::REFUND_PENDING)
            ->sum('refund_amount');

        $remainingRefundable = max(0, $order->total - (int) $order->refunded_amount - $pendingOtherRefunds);

        if ($order->isGatewayPayment()) {
            if (! $order->isPaid()) {
                $returnRequest->update([
                    'refund_amount' => 0,
                    'refund_status' => OrderReturnRequest::REFUND_NOT_APPLICABLE,
                    'refund_method' => null,
                    'refund_reference' => null,
                    'refund_payload' => [
                        'reason' => 'Pesanan belum dibayar melalui payment gateway.',
                        'status' => OrderReturnRequest::REFUND_NOT_APPLICABLE,
                    ],
                    'refunded_at' => null,
                ]);

                return $returnRequest;
            }

            if ($remainingRefundable <= 0) {
                throw ValidationException::withMessages([
                    'return_decision' => 'Total pengembalian dana melebihi nilai pembayaran pesanan ini.',
                ]);
            }

            $refundAmount = min($amount, $remainingRefundable);
            $reference = self::refundReference($order, $returnRequest);
            $processedAt = now();

            $returnRequest->update([
                'refund_amount' => $refundAmount,
                'refund_status' => OrderReturnRequest::REFUND_REFUNDED,
                'refund_method' => 'gateway',
                'refund_reference' => $reference,
                'refund_payload' => [
                    'channel' => Order::paymentLabel($order->payment_method),
                    'payment_reference' => $order->payment_reference,
                    'refund_reference' => $reference,
                    'amount' => $refundAmount,
                    'status' => OrderReturnRequest::REFUND_REFUNDED,
                    'processed_at' => $processedAt->toIso8601String(),
                ],
                'refunded_at' => $processedAt,
            ]);

            self::recordOrderRefund($order, $refundAmount, $processedAt);

            return $returnRequest;
        }

        if (! ($order->isPaid() || $order->status === 'completed')) {
            $returnRequest->update([
                'refund_amount' => 0,
                'refund_status' => OrderReturnRequest::REFUND_NOT_APPLICABLE,
                'refund_method' => null,
                'refund_reference' => null,
                'refund_payload' => [
                    'reason' => 'Pesanan belum memiliki pembayaran yang perlu dikembalikan.',
                    'status' => OrderReturnRequest::REFUND_NOT_APPLICABLE,
                ],
                'refunded_at' => null,
            ]);

            return $returnRequest;
        }

        if ($remainingRefundable <= 0) {
            throw ValidationException::withMessages([
                'return_decision' => 'Total pengembalian dana melebihi nilai pembayaran pesanan ini.',
            ]);
        }

        $refundAmount = min($amount, $remainingRefundable);
        $reference = self::refundReference($order, $returnRequest);

        $returnRequest->update([
            'refund_amount' => $refundAmount,
            'refund_status' => OrderReturnRequest::REFUND_PENDING,
            'refund_method' => 'bank_transfer',
            'refund_reference' => $reference,
            'refund_payload' => [
                'channel' => 'Transfer Bank Manual',
                'original_payment_method' => $order->payment_method,
                'refund_reference' => $reference,
                'amount' => $refundAmount,
                'status' => OrderReturnRequest::REFUND_PENDING,
                'recorded_at' => now()->toIso8601String(),
            ],
            'refunded_at' => null,
        ]);

        return $returnRequest;
    }

    public static function completeManualRefund(
        Order $order,
        OrderReturnRequest $returnRequest,
        ?string $refundReference = null,
        ?int $actorId = null,
    ): OrderReturnRequest {
        if (! $returnRequest->isReturn() || ! $returnRequest->hasPendingRefund()) {
            throw ValidationException::withMessages([
                'return_decision' => 'Pengajuan ini tidak memiliki refund yang menunggu konfirmasi.',
            ]);
        }

        $remainingRefundable = max(0, $order->total - (int) $order->refunded_amount);
        $refundAmount = min((int) $returnRequest->refund_amount, $remainingRefundable);

        if ($refundAmount <= 0) {
            throw ValidationException::withMessages([
                'return_decision' => 'Nominal pengembalian dana tidak valid atau melebihi total pembayaran pesanan.',
            ]);
        }

        $reference = $refundReference !== null && trim($refundReference) !== ''
            ? trim($refundReference)
            : ($returnRequest->refund_reference ?? self::refundReference($order, $returnRequest));
        $processedAt = now();

        $returnRequest->update([
            'refund_amount' => $refundAmount,
            'refund_status' => OrderReturnRequest::REFUND_REFUNDED,
            'refund_reference' => $reference,
            'refund_payload' => array_merge($returnRequest->refund_payload ?? [], [
                'refund_reference' => $reference,
                'amount' => $refundAmount,
                'status' => OrderReturnRequest::REFUND_REFUNDED,
                'confirmed_by' => $actorId,
                'processed_at' => $processedAt->toIso8601String(),
            ]),
            'refunded_at' => $processedAt,
        ]);

        self::recordOrderRefund($order, $refundAmount, $processedAt);

        return $returnRequest;
    }

    private static function recordOrderRefund(Order $order, int $refundAmount, Carbon $processedAt): void
    {
        $newRefundedAmount = (int) $order->refunded_amount + $refundAmount;

        $order->update([
            'refunded_amount' => $newRefundedAmount,
            'refunded_at' => $processedAt,
            'payment_status' => $newRefundedAmount >= $order->total ? 'refunded' : 'partially_refunded',
        ]);
    }

    private static function refundReference(Order $order, OrderReturnRequest $returnRequest): string
    {
        return 'REF-'.$order->order_number.'-'.$returnRequest->id;
    }

    public static function signWebhook(string $paymentReference, string $status): string
    {
        $secret = (string) config('services.payment_gateway.webhook_secret', 'bv-payment-webhook-secret');

        return hash_hmac('sha256', "{$paymentReference}|{$status}", $secret);
    }

    public static function verifyWebhook(string $paymentReference, string $status, string $signature): bool
    {
        return hash_equals(self::signWebhook($paymentReference, $status), $signature);
    }

    /**
     * @return array<string, mixed>
     */
    private static function buildPayload(Order $order, string $reference): array
    {
        $method = $order->payment_method;

        if ($method === 'qris') {
            return [
                'type' => 'qris',
                'channel' => 'QRIS Nasional',
                'merchant_name' => 'B&V OFFICIAL STORE',
                'nmid' => 'ID1026008899123',
                'qr_string' => '00020101021226580016ID.CO.QRIS.WWW01189360091431234567895204569153033605802ID5918BV OFFICIAL STORE62190515'.$order->order_number.'6304E1F9',
                'qr_matrix' => self::buildQrMatrix($reference),
                'expires_at' => now()->addMinutes(30)->toIso8601String(),
                'instructions' => [
                    'Buka aplikasi mobile banking atau e-wallet pendukung QRIS.',
                    'Pilih menu Scan / Bayar QRIS lalu pindai kode QR di atas.',
                    'Periksa nama merchant B&V OFFICIAL STORE dan konfirmasi pembayaran.',
                ],
            ];
        }

        if (str_starts_with($method, 'va_')) {
            $banks = [
                'va_bca' => ['bank' => 'BCA', 'prefix' => '8277'],
                'va_mandiri' => ['bank' => 'Mandiri', 'prefix' => '8870'],
                'va_bni' => ['bank' => 'BNI', 'prefix' => '8808'],
            ];

            $bankConfig = $banks[$method] ?? ['bank' => 'Bank', 'prefix' => '8899'];
            $digits = preg_replace('/\D+/', '', $order->customer_phone) ?: '0812000000';
            $suffix = str_pad(substr($digits, -10), 10, '0', STR_PAD_LEFT);
            $rawVa = $bankConfig['prefix'].$suffix;
            $formattedVa = trim(chunk_split($rawVa, 4, ' '));

            return [
                'type' => 'virtual_account',
                'bank' => $bankConfig['bank'],
                'account_holder' => 'B&V Official Store',
                'va_number' => $rawVa,
                'va_number_formatted' => $formattedVa,
                'expires_at' => now()->addHours(24)->toIso8601String(),
                'instructions' => [
                    "Buka aplikasi mobile banking atau ATM {$bankConfig['bank']}.",
                    "Pilih menu Pembayaran / Transfer Virtual Account dan masukkan nomor {$formattedVa}.",
                    'Pastikan nominal tagihan sesuai total pesanan lalu selesaikan transaksi.',
                ],
            ];
        }

        return [
            'type' => 'ewallet',
            'channel' => 'GoPay / E-Wallet',
            'payment_code' => 'GP-'.strtoupper(substr(md5($reference), 0, 10)),
            'customer_phone' => $order->customer_phone,
            'expires_at' => now()->addMinutes(15)->toIso8601String(),
            'instructions' => [
                'Buka aplikasi GoPay / Gojek atau e-wallet pilihanmu.',
                'Setujui permintaan pembayaran B&V Official Store yang muncul atau gunakan kode referensi di atas.',
                'Status pesanan akan diperbarui otomatis segera setelah saldo terpotong.',
            ],
        ];
    }

    /**
     * Build a deterministic 21x21 QR-style matrix with standard finder patterns for visual QRIS rendering.
     *
     * @return array<int, array<int, int>>
     */
    private static function buildQrMatrix(string $seed): array
    {
        $size = 21;
        $matrix = array_fill(0, $size, array_fill(0, $size, 0));
        $hash = sha1($seed).md5($seed);
        $bits = '';

        for ($i = 0; $i < strlen($hash); $i++) {
            $bits .= str_pad(decbin(hexdec($hash[$i])), 4, '0', STR_PAD_LEFT);
        }

        $bitLength = strlen($bits);
        $bitCursor = 0;

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                $inTopLeft = $r < 8 && $c < 8;
                $inTopRight = $r < 8 && $c >= $size - 8;
                $inBottomLeft = $r >= $size - 8 && $c < 8;

                if ($inTopLeft || $inTopRight || $inBottomLeft) {
                    continue;
                }

                $matrix[$r][$c] = $bits[$bitCursor % $bitLength] === '1' ? 1 : 0;
                $bitCursor++;
            }
        }

        foreach ([[0, 0], [0, $size - 7], [$size - 7, 0]] as [$offsetRow, $offsetCol]) {
            for ($r = 0; $r < 7; $r++) {
                for ($c = 0; $c < 7; $c++) {
                    $isBorder = $r === 0 || $r === 6 || $c === 0 || $c === 6;
                    $isCenter = $r >= 2 && $r <= 4 && $c >= 2 && $c <= 4;
                    $matrix[$offsetRow + $r][$offsetCol + $c] = ($isBorder || $isCenter) ? 1 : 0;
                }
            }
        }

        return $matrix;
    }
}
