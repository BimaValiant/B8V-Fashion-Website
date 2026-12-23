<?php

namespace App\Support;

use App\Models\Order;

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
        $nextStatus = $order->status === 'pending' ? 'paid' : $order->status;

        $order->update([
            'payment_status' => 'paid',
            'status' => $nextStatus,
            'paid_at' => $order->paid_at ?? now(),
        ]);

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
