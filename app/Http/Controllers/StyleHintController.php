<?php

namespace App\Http\Controllers;

use App\Support\Cart;
use App\Support\Catalog;
use App\Support\MySizeAssist;
use App\Support\StyleHint;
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

    public function addToCart(Request $request, string $slug, Cart $cart): RedirectResponse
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
            return back()
                ->withInput()
                ->withErrors([
                    'stylehint_items' => 'Pilih minimal satu produk dari tampilan ini untuk ditambahkan ke keranjang.',
                ]);
        }

        $allowedSlugs = $look['product_slugs'];
        $validatedSelections = [];

        foreach ($selectedRows as $row) {
            $itemSlug = (string) $row['slug'];

            if (! in_array($itemSlug, $allowedSlugs, true)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => 'Produk yang dipilih tidak termasuk dalam tampilan StyleHint ini.',
                    ]);
            }

            $product = Catalog::find($itemSlug);

            if ($product === null) {
                continue;
            }

            $variant = Catalog::variant($product, $row['sku']);

            if ($variant === null || $variant['sku'] !== $row['sku']) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => "Warna yang dipilih untuk {$product['name']} tidak tersedia.",
                    ]);
            }

            $size = (string) $row['size'];

            if (! in_array($size, $product['sizes'], true)) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => "Ukuran {$size} tidak tersedia untuk {$product['name']}.",
                    ]);
            }

            if (Catalog::stockFor($product, $variant['sku'], $size) <= 0) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'stylehint_items' => "Stok {$product['name']} ({$variant['color']} · {$size}) sedang habis. Pilih ukuran/warna lain atau hapus centangnya.",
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

        if (($data['redirect_to'] ?? 'cart') === 'back') {
            return back()->with('status', $message);
        }

        return redirect()
            ->route('cart.show')
            ->with('status', $message);
    }
}
