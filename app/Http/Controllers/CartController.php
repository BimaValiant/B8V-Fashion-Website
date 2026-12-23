<?php

namespace App\Http\Controllers;

use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Cart $cart): View
    {
        return view('storefront.cart', [
            'items' => $cart->items(),
            'subtotal' => $cart->subtotal(),
            'shipping' => $cart->shipping(),
            'total' => $cart->total(),
            'freeShippingThreshold' => Catalog::FREE_SHIPPING_THRESHOLD,
        ]);
    }

    public function summary(Cart $cart): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'count' => $cart->count(),
            'cart' => self::cartSummaryPayload($cart),
        ]);
    }

    /**
     * Build a structured cart summary payload for JSON drawer responses.
     *
     * @return array<string, mixed>
     */
    public static function cartSummaryPayload(Cart $cart): array
    {
        $items = $cart->items();
        $subtotal = $cart->subtotal();
        $shipping = $cart->shipping();
        $total = $cart->total();
        $threshold = Catalog::FREE_SHIPPING_THRESHOLD;
        $remaining = max(0, $threshold - $subtotal);
        $progress = $threshold > 0 ? min(100, (int) round(($subtotal / $threshold) * 100)) : 100;

        return [
            'count' => $cart->count(),
            'subtotal' => $subtotal,
            'subtotal_formatted' => Catalog::rupiah($subtotal),
            'shipping' => $shipping,
            'shipping_formatted' => $subtotal > 0 && $shipping === 0 ? 'Gratis' : Catalog::rupiah($shipping),
            'total' => $total,
            'total_formatted' => Catalog::rupiah($total),
            'free_shipping_threshold' => $threshold,
            'free_shipping_threshold_formatted' => Catalog::rupiah($threshold),
            'free_shipping_remaining' => $remaining,
            'free_shipping_remaining_formatted' => Catalog::rupiah($remaining),
            'free_shipping_progress' => $progress,
            'items' => array_values(array_map(function (array $item): array {
                $product = $item['product'];
                $maxStock = Catalog::stockFor($product, $item['sku'], $item['size']);

                return [
                    'key' => $item['key'],
                    'slug' => $product['slug'],
                    'name' => $product['name'],
                    'category_label' => $product['category_label'],
                    'color' => $item['color'],
                    'sku' => $item['sku'],
                    'size' => $item['size'],
                    'quantity' => $item['quantity'],
                    'max_stock' => max($item['quantity'], $maxStock),
                    'unit_price_formatted' => Catalog::rupiah((int) $product['price']),
                    'line_total_formatted' => Catalog::rupiah((int) $item['line_total']),
                    'image_url' => Catalog::imageUrl($item['image']),
                    'url' => route('products.show', [
                        'slug' => $product['slug'],
                        'warna' => $item['sku'],
                    ]),
                ];
            }, $items)),
        ];
    }

    public function add(Request $request, Cart $cart): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:150'],
            'size' => ['required', 'string', 'max:50'],
            'sku' => ['nullable', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Catalog::find($data['slug']);

        abort_if($product === null, 404);

        $variant = Catalog::variant($product, $data['sku'] ?? null);

        if ($variant === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Warna yang dipilih tidak tersedia untuk produk ini.'], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['sku' => 'Warna yang dipilih tidak tersedia untuk produk ini.']);
        }

        if (! in_array($data['size'], $product['sizes'], true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.'], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['size' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.']);
        }

        if (Catalog::stockFor($product, $variant['sku'], $data['size']) <= 0) {
            $message = 'Stok untuk kombinasi warna dan ukuran ini sedang habis. Gunakan pengingat restock via email.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['size' => $message]);
        }

        if (! $cart->add($data['slug'], $data['size'], (int) $data['quantity'], $variant['sku'])) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.'], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['size' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'count' => $cart->count(),
                'message' => "{$product['name']} ({$variant['color']} · {$data['size']}) ditambahkan ke keranjang.",
                'cart_url' => route('cart.show'),
                'cart' => self::cartSummaryPayload($cart),
            ]);
        }

        return redirect()
            ->route('products.show', $product['slug'])
            ->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, Cart $cart): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cart->update($data['key'], (int) $data['quantity']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'count' => $cart->count(),
                'cart' => self::cartSummaryPayload($cart),
            ]);
        }

        return redirect()->route('cart.show');
    }

    public function remove(Request $request, Cart $cart): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:255'],
        ]);

        $cart->remove($data['key']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'count' => $cart->count(),
                'message' => 'Produk dihapus dari keranjang.',
                'cart' => self::cartSummaryPayload($cart),
            ]);
        }

        return redirect()
            ->route('cart.show')
            ->with('status', 'Produk dihapus dari keranjang.');
    }
}
