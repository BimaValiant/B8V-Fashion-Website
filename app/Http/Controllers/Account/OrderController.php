<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        return view('account.orders.show', [
            'order' => $order->load('items'),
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

    private function ensureOwnedBy(Request $request, Order $order): void
    {
        abort_unless($order->user_id !== null && $order->user_id === $request->user()->id, 404);
    }
}
