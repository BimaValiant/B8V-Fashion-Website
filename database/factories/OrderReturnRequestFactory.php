<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderReturnRequest>
 */
class OrderReturnRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'order_item_id' => OrderItem::factory(),
            'user_id' => null,
            'type' => OrderReturnRequest::TYPE_EXCHANGE,
            'requested_size' => 'L',
            'quantity' => 1,
            'reason' => 'size_too_small',
            'notes' => 'Ingin tukar ukuran yang lebih nyaman.',
            'status' => OrderReturnRequest::STATUS_PENDING,
            'admin_notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
