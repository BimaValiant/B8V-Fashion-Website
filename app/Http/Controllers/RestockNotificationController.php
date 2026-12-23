<?php

namespace App\Http\Controllers;

use App\Models\RestockNotification;
use App\Support\Catalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RestockNotificationController extends Controller
{
    public function store(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $product = Catalog::find($slug);

        abort_if($product === null, 404);

        $rawEmail = $request->input('email');

        if (is_string($rawEmail)) {
            $request->merge(['email' => mb_strtolower(trim($rawEmail))]);
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:150'],
            'sku' => ['required', 'string', 'max:50'],
            'size' => ['required', 'string', Rule::in($product['sizes'])],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.max' => 'Alamat email maksimal 150 karakter.',
            'sku.required' => 'Pilih warna produk terlebih dahulu.',
            'size.required' => 'Pilih ukuran yang ingin diingatkan terlebih dahulu.',
            'size.in' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.',
        ]);

        $variant = Catalog::variant($product, $data['sku']);

        if ($variant === null || $variant['sku'] !== $data['sku']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Warna yang dipilih tidak tersedia untuk produk ini.',
                    'errors' => ['sku' => ['Warna yang dipilih tidak tersedia untuk produk ini.']],
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['restock_sku' => 'Warna yang dipilih tidak tersedia untuk produk ini.']);
        }

        if (Catalog::stockFor($product, $variant['sku'], $data['size']) > 0) {
            $availableMessage = 'Kombinasi warna dan ukuran ini masih tersedia dan dapat langsung ditambahkan ke keranjang.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $availableMessage,
                ], 422);
            }

            return redirect()
                ->route('products.show', ['slug' => $product['slug'], 'warna' => $variant['sku']])
                ->with('status', $availableMessage);
        }

        $existing = RestockNotification::query()
            ->pending()
            ->where('product_slug', $product['slug'])
            ->where('sku', $variant['sku'])
            ->where('size', $data['size'])
            ->where('email', $data['email'])
            ->first();

        $user = $request->user();
        $alreadySubscribed = $existing !== null;

        if ($existing === null) {
            RestockNotification::create([
                'user_id' => $user?->id,
                'product_slug' => $product['slug'],
                'sku' => $variant['sku'],
                'color' => $variant['color'],
                'size' => $data['size'],
                'email' => $data['email'],
            ]);
        } elseif ($existing->user_id === null && $user !== null) {
            $existing->update(['user_id' => $user->id]);
        }

        RestockNotification::rememberInSession($product['slug'], $variant['sku'], $data['size']);
        $subscriptionKey = RestockNotification::subscriptionKey($product['slug'], $variant['sku'], $data['size']);

        $message = $alreadySubscribed
            ? "Email {$data['email']} sudah terdaftar untuk pengingat {$product['name']} ({$variant['color']} · {$data['size']})."
            : "Pengingat aktif! Kami akan mengirim email ke {$data['email']} saat {$product['name']} ({$variant['color']} · {$data['size']}) tersedia kembali.";

        if ($request->expectsJson()) {
            return response()->json([
                'subscribed' => true,
                'already_subscribed' => $alreadySubscribed,
                'key' => $subscriptionKey,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('products.show', ['slug' => $product['slug'], 'warna' => $variant['sku']])
            ->with('status', $message);
    }
}
