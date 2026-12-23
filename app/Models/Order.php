<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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
    'refunded_amount',
    'status',
    'courier',
    'tracking_number',
    'paid_at',
    'refunded_at',
    'shipped_at',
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
     * @return HasMany<OrderReturnRequest, $this>
     */
    public function returnRequests(): HasMany
    {
        return $this->hasMany(OrderReturnRequest::class)->latest();
    }

    public function isEligibleForReturn(): bool
    {
        if ($this->status !== 'completed') {
            return false;
        }

        $referenceDate = $this->updated_at ?? $this->created_at;

        if ($referenceDate === null) {
            return false;
        }

        return $referenceDate->greaterThanOrEqualTo(
            now()->subDays(OrderReturnRequest::RETURN_WINDOW_DAYS),
        );
    }

    public function returnDeadline(): ?Carbon
    {
        $referenceDate = $this->updated_at ?? $this->created_at;

        return $referenceDate?->copy()->addDays(OrderReturnRequest::RETURN_WINDOW_DAYS);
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

    /**
     * @return array<string, string>
     */
    public static function courierOptions(): array
    {
        return [
            'JNE' => 'JNE Express',
            'J&T Express' => 'J&T Express',
            'SiCepat' => 'SiCepat',
            'Anteraja' => 'Anteraja',
            'Ninja Xpress' => 'Ninja Xpress',
            'Instant / Same Day' => 'Instant / Same Day',
        ];
    }

    public function notificationEmail(): ?string
    {
        if (is_string($this->customer_email) && trim($this->customer_email) !== '') {
            return trim($this->customer_email);
        }

        $userEmail = $this->user?->email;

        return is_string($userEmail) && trim($userEmail) !== '' ? trim($userEmail) : null;
    }

    public function statusLabel(): string
    {
        return self::statusOptions()[$this->status] ?? $this->status;
    }

    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'partially_refunded' => 'Refund Sebagian',
            'refunded' => 'Dana Dikembalikan',
            'cod_pending' => 'COD (Menunggu pembayaran)',
            'expired' => 'Kedaluwarsa',
            default => 'Belum dibayar',
        };
    }

    public function isPaid(): bool
    {
        return in_array($this->payment_status, ['paid', 'partially_refunded'], true);
    }

    public function canBeCancelledByCustomer(): bool
    {
        return $this->status === 'pending' && $this->payment_status !== 'paid';
    }

    public function canBeCompletedByCustomer(): bool
    {
        return $this->status === 'shipped';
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
            'refunded_amount' => 'integer',
            'payment_payload' => 'array',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'shipped_at' => 'datetime',
        ];
    }
}
