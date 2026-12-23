<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        Catalog::ensureDatabaseSeeded();

        return view('admin.products.index', [
            'products' => Product::query()->with('variants')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product->load('variants'),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'compare_price' => ['nullable', 'integer', 'min:1000', 'max:100000000'],
            'limited_offer_price' => ['nullable', 'integer', 'min:1000', 'lt:price'],
            'limited_offer_ends_at' => ['nullable', 'date', 'required_with:limited_offer_price'],
            'is_active' => ['nullable', 'boolean'],
            'variants' => ['required', 'array'],
            'variants.*.size_stock' => ['required', 'array'],
            'variants.*.size_stock.*' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'limited_offer_price.lt' => 'Harga Limited Offer harus lebih rendah dari harga normal.',
            'limited_offer_ends_at.required_with' => 'Tanggal berakhir wajib diisi bila harga Limited Offer ditentukan.',
        ]);

        $product->update([
            'name' => $data['name'],
            'description' => $data['description'],
            'price' => (int) $data['price'],
            'compare_price' => $data['compare_price'] ?? null,
            'limited_offer_price' => $data['limited_offer_price'] ?? null,
            'limited_offer_ends_at' => $data['limited_offer_ends_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        foreach ($product->variants as $variant) {
            $submitted = $data['variants'][$variant->id]['size_stock'] ?? null;

            if (is_array($submitted)) {
                $variant->syncSizeStock($submitted);
            }
        }

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "Produk {$product->name} berhasil diperbarui.");
    }
}
