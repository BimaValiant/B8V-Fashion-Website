<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlashSaleController extends Controller
{
    public function index(): View
    {
        Catalog::ensureDatabaseSeeded();

        $allProducts = Product::query()
            ->with('variants')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $activeOffers = $allProducts
            ->filter(fn (Product $product): bool => $product->hasActiveLimitedOffer())
            ->values();

        $expiredOffers = $allProducts
            ->filter(fn (Product $product): bool => $product->limited_offer_price !== null
                && $product->limited_offer_ends_at !== null
                && $product->limited_offer_ends_at->isPast())
            ->values();

        return view('admin.flash-sale.index', [
            'allProducts' => $allProducts,
            'activeOffers' => $activeOffers,
            'expiredOffers' => $expiredOffers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'limited_offer_price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'limited_offer_ends_at' => ['required', 'date', 'after:now'],
        ], [
            'limited_offer_ends_at.after' => 'Waktu berakhir promo harus di masa mendatang.',
        ]);

        $product = Product::query()->findOrFail($data['product_id']);

        if ((int) $data['limited_offer_price'] >= (int) $product->price) {
            return back()->withInput()->withErrors([
                'limited_offer_price' => "Harga promo harus lebih rendah dari harga normal {$product->name} (Rp ".number_format($product->price, 0, ',', '.').').',
            ]);
        }

        $product->update([
            'limited_offer_price' => (int) $data['limited_offer_price'],
            'limited_offer_ends_at' => $data['limited_offer_ends_at'],
        ]);

        Catalog::flushCache();

        return redirect()
            ->route('admin.flash-sale.index')
            ->with('status', "Flash Sale / Limited Offer untuk {$product->name} berhasil diaktifkan.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->update([
            'limited_offer_price' => null,
            'limited_offer_ends_at' => null,
        ]);

        Catalog::flushCache();

        return redirect()
            ->route('admin.flash-sale.index')
            ->with('status', "Promo Limited Offer untuk {$product->name} telah dihentikan.");
    }
}
