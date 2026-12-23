<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatusMail;
use App\Models\Order;
use App\Models\OrderReturnRequest;
use App\Models\ProductVariant;
use App\Models\RestockNotification;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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
                ->withCount([
                    'returnRequests as pending_returns_count' => fn ($query) => $query->where('status', OrderReturnRequest::STATUS_PENDING),
                ])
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
            'order' => $order->load(['items', 'returnRequests.item', 'returnRequests.reviewer']),
            'statusOptions' => Order::statusOptions(),
            'courierOptions' => Order::courierOptions(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(Order::statusOptions()))],
            'courier' => ['nullable', 'string', 'max:60', 'required_if:status,shipped'],
            'tracking_number' => ['nullable', 'string', 'max:100', 'required_if:status,shipped'],
        ], [
            'courier.required_if' => 'Pilih kurir pengiriman saat mengubah status ke Dalam pengiriman.',
            'tracking_number.required_if' => 'Masukkan nomor resi saat mengubah status ke Dalam pengiriman.',
        ]);

        $previous = $order->status;
        $wasPaid = $order->payment_status === 'paid';
        $next = $data['status'];
        $restockedSlugs = [];

        DB::transaction(function () use ($order, $previous, $next, $data, &$restockedSlugs): void {
            if ($next === 'cancelled' && $previous !== 'cancelled') {
                foreach ($order->items as $item) {
                    $variant = ProductVariant::query()->where('sku', $item->sku)->lockForUpdate()->first();

                    if ($variant !== null) {
                        $variant->incrementSizeStock($item->size, $item->quantity);

                        if ($item->quantity > 0) {
                            $restockedSlugs[] = $item->product_slug;
                        }
                    }
                }
            }

            $attributes = ['status' => $next];

            if ($next === 'paid' && $order->paid_at === null) {
                $attributes['payment_status'] = 'paid';
                $attributes['paid_at'] = now();
            }

            if ($next === 'shipped') {
                $attributes['courier'] = trim((string) $data['courier']);
                $attributes['tracking_number'] = strtoupper(trim((string) $data['tracking_number']));
                $attributes['shipped_at'] = $order->shipped_at ?? now();
            } elseif (! empty($data['courier']) || ! empty($data['tracking_number'])) {
                $attributes['courier'] = ! empty($data['courier']) ? trim((string) $data['courier']) : $order->courier;
                $attributes['tracking_number'] = ! empty($data['tracking_number']) ? strtoupper(trim((string) $data['tracking_number'])) : $order->tracking_number;
            }

            $order->update($attributes);
        });

        Catalog::flushCache();

        if ($restockedSlugs !== []) {
            RestockNotification::dispatchAvailableAlerts($restockedSlugs);
        }

        $order->refresh();

        if ($email = $order->notificationEmail()) {
            if ($next === 'paid' && ! $wasPaid) {
                Mail::to($email)->send(new OrderStatusMail($order, 'paid'));
            } elseif ($next === 'shipped' && $previous !== 'shipped') {
                Mail::to($email)->send(new OrderStatusMail($order, 'shipped'));
            }
        }

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', "Status pesanan {$order->order_number} diperbarui menjadi ".Order::statusOptions()[$next].'.');
    }
}
