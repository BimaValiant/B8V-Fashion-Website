<?php

namespace App\Http\Controllers;

use App\Support\Cart;
use App\Support\Catalog;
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

    public function add(Request $request, Cart $cart): RedirectResponse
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
            return back()
                ->withInput()
                ->withErrors(['sku' => 'Warna yang dipilih tidak tersedia untuk produk ini.']);
        }

        if (! in_array($data['size'], $product['sizes'], true)) {
            return back()
                ->withInput()
                ->withErrors(['size' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.']);
        }

        if (Catalog::stockFor($product, $variant['sku'], $data['size']) <= 0) {
            return back()
                ->withInput()
                ->withErrors(['size' => 'Stok untuk kombinasi warna dan ukuran ini sedang habis. Gunakan pengingat restock via email.']);
        }

        if (! $cart->add($data['slug'], $data['size'], (int) $data['quantity'], $variant['sku'])) {
            return back()
                ->withInput()
                ->withErrors(['size' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.']);
        }

        return redirect()
            ->route('products.show', $product['slug'])
            ->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $cart->update($data['key'], (int) $data['quantity']);

        return redirect()->route('cart.show');
    }

    public function remove(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:255'],
        ]);

        $cart->remove($data['key']);

        return redirect()
            ->route('cart.show')
            ->with('status', 'Produk dihapus dari keranjang.');
    }
}
