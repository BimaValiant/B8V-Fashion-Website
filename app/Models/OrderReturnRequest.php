<?php

namespace App\Models;

use Database\Factories\OrderReturnRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'order_item_id',
    'user_id',
    'type',
    'requested_size',
    'quantity',
    'reason',
    'notes',
    'status',
    'refund_amount',
    'refund_status',
    'refund_method',
    'refund_reference',
    'refund_payload',
    'refunded_at',
    'admin_notes',
    'reviewed_by',
    'reviewed_at',
])]
class OrderReturnRequest extends Model
{
    /** @use HasFactory<OrderReturnRequestFactory> */
    use HasFactory;

    public const RETURN_WINDOW_DAYS = 14;

    public const TYPE_EXCHANGE = 'exchange';

    public const TYPE_RETURN = 'return';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const REFUND_PENDING = 'pending';

    public const REFUND_REFUNDED = 'refunded';

    public const REFUND_NOT_APPLICABLE = 'not_applicable';

    public const REFUND_FAILED = 'failed';

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            self::TYPE_EXCHANGE => 'Tukar Ukuran',
            self::TYPE_RETURN => 'Retur / Pengembalian',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function reasonOptions(): array
    {
        return [
            'size_too_small' => 'Ukuran terasa terlalu kecil',
            'size_too_large' => 'Ukuran terasa terlalu besar',
            'defect' => 'Produk cacat / jahitan kurang rapi',
            'wrong_item' => 'Item atau warna tidak sesuai pesanan',
            'changed_mind' => 'Berubah pikiran',
            'other' => 'Lainnya',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu Persetujuan',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function refundStatusOptions(): array
    {
        return [
            self::REFUND_PENDING => 'Menunggu Transfer Refund',
            self::REFUND_REFUNDED => 'Dana Dikembalikan',
            self::REFUND_NOT_APPLICABLE => 'Tidak Ada Pembayaran',
            self::REFUND_FAILED => 'Gagal Diproses',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->type] ?? $this->type;
    }

    public function reasonLabel(): string
    {
        return self::reasonOptions()[$this->reason] ?? $this->reason;
    }

    public function statusLabel(): string
    {
        return self::statusOptions()[$this->status] ?? $this->status;
    }

    public function refundStatusLabel(): ?string
    {
        if ($this->refund_status === null) {
            return null;
        }

        return self::refundStatusOptions()[$this->refund_status] ?? $this->refund_status;
    }

    public function refundMethodLabel(): ?string
    {
        return match ($this->refund_method) {
            'gateway' => 'Payment Gateway',
            'bank_transfer' => 'Transfer Bank Manual',
            default => $this->refund_method,
        };
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isReturn(): bool
    {
        return $this->type === self::TYPE_RETURN;
    }

    public function hasPendingRefund(): bool
    {
        return $this->refund_status === self::REFUND_PENDING;
    }

    public function isRefunded(): bool
    {
        return $this->refund_status === self::REFUND_REFUNDED;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'refund_amount' => 'integer',
            'refund_payload' => 'array',
            'refunded_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }
}
