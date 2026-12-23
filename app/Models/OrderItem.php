<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id',
    'product_slug',
    'product_name',
    'color',
    'sku',
    'size',
    'unit_price',
    'quantity',
    'line_total',
])]
class OrderItem extends Model
{
    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<OrderReturnRequest, $this>
     */
    public function returnRequests(): HasMany
    {
        return $this->hasMany(OrderReturnRequest::class);
    }

    public function hasActiveReturnRequest(): bool
    {
        if ($this->relationLoaded('returnRequests')) {
            return $this->returnRequests->contains(
                fn (OrderReturnRequest $request): bool => in_array($request->status, [
                    OrderReturnRequest::STATUS_PENDING,
                    OrderReturnRequest::STATUS_APPROVED,
                ], true),
            );
        }

        return $this->returnRequests()
            ->whereIn('status', [
                OrderReturnRequest::STATUS_PENDING,
                OrderReturnRequest::STATUS_APPROVED,
            ])
            ->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'line_total' => 'integer',
        ];
    }
}
