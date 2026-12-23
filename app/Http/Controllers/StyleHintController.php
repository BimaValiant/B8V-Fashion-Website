<?php

namespace App\Http\Controllers;

use App\Support\Cart;
use App\Support\Catalog;
use App\Support\MySizeAssist;
use App\Support\StyleHint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StyleHintController extends Controller
{
    public function index(Request $request, MySizeAssist $mySizeAssist): View
    {
        $categories = StyleHint::categories();
        $requestedCategory = $request->query('kategori');
        $activeCategory = is_string($requestedCategory) && array_key_exists($requestedCategory, $categories)
            ? $requestedCategory
            : 'semua';

        return view('storefront.stylehint.index', [
            'looks' => StyleHint::filter($activeCategory, $mySizeAssist),
            'totalLooks' => count(StyleHint::looks($mySizeAssist)),
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'freeShippingThreshold' => Catalog::FREE_SHIPPING_THRESHOLD,
        ]);
    }

    public function show(string $slug, MySizeAssist $mySizeAssist): View
    {
        $look = StyleHint::find($slug, $mySizeAssist);

        abort_if($look === null, 404);

        return view('storefront.stylehint.show', [
            'look' => $look,
            'otherLooks' => StyleHint::others($slug, 3, $mySizeAssist),
            'freeShippingThreshold' => Catalog::FREE_SHIPPING_THRESHOLD,
        ]);
    }

    public function addToCart(Request $request, string $slug, Cart $cart): RedirectResponse|JsonResponse
    {
        $look = StyleHint::find($slug);

        abort_if($look === null, 404);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.slug' => ['required', 'string', 'max:150'],
            'items.*.sku' => ['required', 'string', 'max:50'],
            'items.*.size' => ['required', 'string', 'max:50'],
            'items.*.selected' => ['nullable'],
            'redirect_to' => ['nullable', 'string', 'in:cart,back'],
        ], [
            'items.required' => 'Pilih minimal satu produk dari tampilan ini.',
        ]);

        $selectedRows = array_values(array_filter(
            $data['items'],
            fn (array $row): bool => ! empty($row['selected']),
        ));

        if ($selectedRows === []) {
            $message = 'Pilih minimal satu produk dari tampilan ini untuk ditambahkan ke keranjang.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->withInput()
                ->withErrors([
                    'stylehint_items' => $message,
                ]);
        }

        $allowedSlugs = $look['product_slugs'];
        $validatedSelections = [];

        foreach ($selectedRows as $row) {
            $itemSlug = (string) $row['slug'];

            if (! in_array($itemSlug, $allowedSlugs, true)) {
                $message = 'Produk yang dipilih tidak termasuk dalam tampilan StyleHint ini.';

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 422);
                }

                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => $message,
                    ]);
            }

            $product = Catalog::find($itemSlug);

            if ($product === null) {
                continue;
            }

            $variant = Catalog::variant($product, $row['sku']);

            if ($variant === null || $variant['sku'] !== $row['sku']) {
                $message = "Warna yang dipilih untuk {$product['name']} tidak tersedia.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 422);
                }

                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => $message,
                    ]);
            }

            $size = (string) $row['size'];

            if (! in_array($size, $product['sizes'], true)) {
                $message = "Ukuran {$size} tidak tersedia untuk {$product['name']}.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 422);
                }

                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => $message,
                    ]);
            }

            if (Catalog::stockFor($product, $variant['sku'], $size) <= 0) {
                $message = "Stok {$product['name']} ({$variant['color']} · {$size}) sedang habis. Pilih ukuran/warna lain atau hapus centangnya.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 422);
                }

                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => $message,
                    ]);
            }

            $validatedSelections[] = [
                'slug' => $product['slug'],
                'sku' => $variant['sku'],
                'size' => $size,
            ];
        }

        foreach ($validatedSelections as $selection) {
            $cart->add($selection['slug'], $selection['size'], 1, $selection['sku']);
        }

        $addedCount = count($validatedSelections);
        $message = "{$addedCount} produk dari tampilan \"{$look['title']}\" ditambahkan ke keranjang.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'count' => $cart->count(),
                'added_count' => $addedCount,
                'message' => $message,
                'cart_url' => route('cart.show'),
                'cart' => CartController::cartSummaryPayload($cart),
            ]);
        }

        if (($data['redirect_to'] ?? 'cart') === 'back') {
            return back()->with('status', $message);
        }

        return redirect()
            ->route('cart.show')
            ->with('status', $message);
    }
}
