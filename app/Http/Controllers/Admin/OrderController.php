<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('status');
        $filter = is_string($filter) && array_key_exists($filter, Order::statusOptions()) ? $filter : null;

        return view('admin.orders.index', [
            'orders' => Order::query()
                ->when($filter, fn ($query) => $query->where('status', $filter))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'statusOptions' => Order::statusOptions(),
            'activeStatus' => $filter,
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load('items'),
            'statusOptions' => Order::statusOptions(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Order::statusOptions()))],
        ]);

        $previous = $order->status;
        $next = $data['status'];

        DB::transaction(function () use ($order, $previous, $next): void {
            if ($next === 'cancelled' && $previous !== 'cancelled') {
                foreach ($order->items as $item) {
                    $variant = ProductVariant::query()->where('sku', $item->sku)->lockForUpdate()->first();

                    if ($variant !== null) {
                        $map = is_array($variant->size_stock) ? $variant->size_stock : [];
                        $map[$item->size] = (int) ($map[$item->size] ?? 0) + $item->quantity;
                        $variant->syncSizeStock($map);
                    }
                }
            }

            $attributes = ['status' => $next];

            if ($next === 'paid' && $order->paid_at === null) {
                $attributes['payment_status'] = 'paid';
                $attributes['paid_at'] = now();
            }

            $order->update($attributes);
        });

        Catalog::flushCache();

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', "Status pesanan {$order->order_number} diperbarui menjadi ".Order::statusOptions()[$next].'.');
    }
}
