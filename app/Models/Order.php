<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'order_number',
    'customer_name',
    'customer_phone',
    'customer_email',
    'shipping_address',
    'city',
    'postal_code',
    'payment_method',
    'payment_reference',
    'payment_status',
    'payment_payload',
    'notes',
    'subtotal',
    'shipping_cost',
    'total',
    'status',
    'paid_at',
])]
class Order extends Model
{
    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return array<string, array{label: string, badge: string|null, description: string, is_gateway: bool}>
     */
    public static function paymentOptions(): array
    {
        return [
            'qris' => [
                'label' => 'QRIS Instan',
                'badge' => 'Instan',
                'description' => 'Scan kode QRIS melalui BCA mobile, Livin’, GoPay, OVO, DANA, atau ShopeePay.',
                'is_gateway' => true,
            ],
            'va_bca' => [
                'label' => 'BCA Virtual Account',
                'badge' => 'Otomatis',
                'description' => 'Verifikasi otomatis 24 jam via m-BCA, KlikBCA, atau ATM BCA.',
                'is_gateway' => true,
            ],
            'va_mandiri' => [
                'label' => 'Mandiri Virtual Account',
                'badge' => 'Otomatis',
                'description' => 'Bayar praktis dengan nomor VA melalui Livin’ by Mandiri atau ATM.',
                'is_gateway' => true,
            ],
            'va_bni' => [
                'label' => 'BNI Virtual Account',
                'badge' => 'Otomatis',
                'description' => 'Pembayaran terverifikasi otomatis via BNI Mobile Banking atau ATM.',
                'is_gateway' => true,
            ],
            'ewallet_gopay' => [
                'label' => 'GoPay / E-Wallet',
                'badge' => 'Instan',
                'description' => 'Bayar langsung secara instan melalui aplikasi GoPay atau E-Wallet.',
                'is_gateway' => true,
            ],
            'transfer_bank' => [
                'label' => 'Transfer Bank',
                'badge' => null,
                'description' => 'Detail rekening dikirim via WhatsApp setelah pesanan dibuat.',
                'is_gateway' => false,
            ],
            'cod' => [
                'label' => 'Bayar di Tempat (COD)',
                'badge' => null,
                'description' => 'Bayar tunai ke kurir saat pesanan tiba di alamatmu.',
                'is_gateway' => false,
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function paymentMethods(): array
    {
        return array_keys(self::paymentOptions());
    }

    public static function paymentLabel(string $method): string
    {
        return self::paymentOptions()[$method]['label'] ?? $method;
    }

    public function isGatewayPayment(): bool
    {
        return (bool) (self::paymentOptions()[$this->payment_method]['is_gateway'] ?? false);
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'pending' => 'Menunggu konfirmasi',
            'paid' => 'Sudah dibayar',
            'processing' => 'Sedang dikemas',
            'shipped' => 'Dalam pengiriman',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    public function statusLabel(): string
    {
        return self::statusOptions()[$this->status] ?? $this->status;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'payment_payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }
}
