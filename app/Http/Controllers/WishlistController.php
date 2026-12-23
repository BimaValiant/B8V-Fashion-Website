<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use App\Support\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Wishlist $wishlist): View
    {
        return view('storefront.wishlist', [
            'products' => $wishlist->products(),
        ]);
    }

    public function toggle(Request $request, Wishlist $wishlist): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:150'],
        ]);

        $product = Catalog::find($data['slug']);

        abort_if($product === null, 404);

        $added = $wishlist->toggle($product['slug']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'slug' => $product['slug'],
                'added' => $added,
                'count' => $wishlist->count(),
                'message' => $added
                    ? 'Produk ditambahkan ke favorit.'
                    : 'Produk dihapus dari favorit.',
            ]);
        }

        return back()->with('status', $added
            ? 'Produk ditambahkan ke favorit.'
            : 'Produk dihapus dari favorit.');
    }
}
