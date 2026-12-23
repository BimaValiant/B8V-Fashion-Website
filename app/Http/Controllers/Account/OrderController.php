<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturnRequest;
use App\Models\ProductVariant;
use App\Models\RestockNotification;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.orders.index', [
            'orders' => $request->user()
                ->orders()
                ->withCount('items')
                ->latest()
                ->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->ensureOwnedBy($request, $order);

        $order->load(['items.returnRequests', 'returnRequests.item']);

        $itemOptions = $order->items
            ->filter(fn (OrderItem $item): bool => ! $item->hasActiveReturnRequest())
            ->map(function (OrderItem $item): array {
                $product = Catalog::find($item->product_slug);
                $replacementSizes = [];

                if ($product !== null) {
                    foreach ($product['sizes'] as $size) {
                        if ($size === $item->size) {
                            continue;
                        }

                        $replacementSizes[] = [
                            'size' => $size,
                            'stock' => Catalog::stockFor($product, $item->sku, $size),
                        ];
                    }
                }

                return [
                    'id' => $item->id,
                    'label' => "{$item->product_name} ({$item->color} · {$item->size}) × {$item->quantity}",
                    'quantity' => $item->quantity,
                    'current_size' => $item->size,
                    'replacement_sizes' => $replacementSizes,
                ];
            })
            ->values()
            ->all();

        return view('account.orders.show', [
            'order' => $order,
            'isEligibleForReturn' => $order->isEligibleForReturn(),
            'returnDeadline' => $order->returnDeadline(),
            'returnItemOptions' => $itemOptions,
            'returnTypes' => OrderReturnRequest::typeOptions(),
            'returnReasons' => OrderReturnRequest::reasonOptions(),
        ]);
    }

    public function reorder(Request $request, Order $order, Cart $cart): RedirectResponse
    {
        $this->ensureOwnedBy($request, $order);

        $added = 0;
        $skipped = [];

        foreach ($order->load('items')->items as $item) {
            $product = Catalog::find($item->product_slug);

            if ($product !== null && Catalog::stockFor($product, $item->sku, $item->size) > 0) {
                $cart->add($item->product_slug, $item->size, $item->quantity, $item->sku);
                $added++;

                continue;
            }

            $skipped[] = $item->product_name;
        }

        if ($added === 0) {
            return back()->with('status', 'Semua produk dari pesanan ini sedang tidak tersedia.');
        }

        $message = "{$added} produk dari pesanan {$order->order_number} ditambahkan ke keranjang.";

        if ($skipped !== []) {
            $message .= ' Tidak tersedia: '.implode(', ', $skipped).'.';
        }

        return redirect()->route('cart.show')->with('status', $message);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnedBy($request, $order);

        if (! $order->canBeCancelledByCustomer()) {
            return back()->withErrors([
                'order_action' => 'Hanya pesanan berstatus Menunggu konfirmasi yang belum dibayar yang dapat dibatalkan.',
            ]);
        }

        $restockedSlugs = [];

        DB::transaction(function () use ($order, &$restockedSlugs): void {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->with('items')
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->canBeCancelledByCustomer()) {
                throw ValidationException::withMessages([
                    'order_action' => 'Pesanan ini tidak lagi dapat dibatalkan.',
                ]);
            }

            foreach ($lockedOrder->items as $item) {
                $variant = ProductVariant::query()
                    ->where('sku', $item->sku)
                    ->lockForUpdate()
                    ->first();

                if ($variant !== null) {
                    $variant->incrementSizeStock($item->size, $item->quantity);

                    if ($item->quantity > 0) {
                        $restockedSlugs[] = $item->product_slug;
                    }
                }
            }

            $lockedOrder->update(['status' => 'cancelled']);
        });

        Catalog::flushCache();

        if ($restockedSlugs !== []) {
            RestockNotification::dispatchAvailableAlerts($restockedSlugs);
        }

        return redirect()
            ->route('account.orders.show', $order->order_number)
            ->with('status', "Pesanan {$order->order_number} berhasil dibatalkan.");
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        $this->ensureOwnedBy($request, $order);

        if (! $order->canBeCompletedByCustomer()) {
            return back()->withErrors([
                'order_action' => 'Konfirmasi pesanan diterima hanya tersedia untuk pesanan yang sedang dalam pengiriman.',
            ]);
        }

        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->canBeCompletedByCustomer()) {
                throw ValidationException::withMessages([
                    'order_action' => 'Pesanan ini tidak dapat dikonfirmasi selesai.',
                ]);
            }

            $attributes = ['status' => 'completed'];

            if ($lockedOrder->payment_method === 'cod' && $lockedOrder->payment_status !== 'paid') {
                $attributes['payment_status'] = 'paid';
                $attributes['paid_at'] = $lockedOrder->paid_at ?? now();
            }

            $lockedOrder->update($attributes);
        });

        return redirect()
            ->route('account.orders.show', $order->order_number)
            ->with('status', "Terima kasih! Pesanan {$order->order_number} telah dikonfirmasi selesai.");
    }

    private function ensureOwnedBy(Request $request, Order $order): void
    {
        abort_unless($order->user_id !== null && $order->user_id === $request->user()->id, 404);
    }
}
