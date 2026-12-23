<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ProductReview;
use App\Support\Catalog;
use App\Support\MySizeAssist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductReviewController extends Controller
{
    public function store(Request $request, string $slug, MySizeAssist $mySizeAssist): RedirectResponse
    {
        $product = Catalog::find($slug);

        abort_if($product === null, 404);

        $scope = $mySizeAssist->scopeForProduct($product);
        $limits = $mySizeAssist->limits($scope ?? 'adult');
        $allowedColors = array_column($product['variants'], 'color');

        $data = $request->validate([
            'reviewer_name' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'fit_score' => [
                Rule::when($scope !== null, ['required'], ['nullable']),
                'integer',
                'min:1',
                'max:5',
            ],
            'purchased_size' => ['required', 'string', Rule::in($product['sizes'])],
            'purchased_color' => ['nullable', 'string', Rule::in($allowedColors)],
            'reviewer_height' => [
                'nullable',
                'integer',
                "min:{$limits['height_min']}",
                "max:{$limits['height_max']}",
            ],
            'reviewer_weight' => [
                'nullable',
                'integer',
                "min:{$limits['weight_min']}",
                "max:{$limits['weight_max']}",
            ],
            'title' => ['required', 'string', 'max:120'],
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'reviewer_name.required' => 'Nama tampilan wajib diisi.',
            'reviewer_name.max' => 'Nama tampilan maksimal 100 karakter.',
            'rating.required' => 'Pilih rating bintang terlebih dahulu.',
            'rating.min' => 'Rating minimal 1 bintang.',
            'rating.max' => 'Rating maksimal 5 bintang.',
            'fit_score.required' => 'Pilih penilaian kesesuaian ukuran.',
            'fit_score.min' => 'Penilaian ukuran tidak valid.',
            'fit_score.max' => 'Penilaian ukuran tidak valid.',
            'purchased_size.required' => 'Pilih ukuran yang dibeli.',
            'purchased_size.in' => 'Ukuran yang dipilih tidak tersedia untuk produk ini.',
            'purchased_color.in' => 'Warna yang dipilih tidak tersedia untuk produk ini.',
            'reviewer_height.integer' => 'Tinggi badan harus berupa angka bulat dalam cm.',
            'reviewer_height.min' => "Tinggi badan minimal {$limits['height_min']} cm.",
            'reviewer_height.max' => "Tinggi badan maksimal {$limits['height_max']} cm.",
            'reviewer_weight.integer' => 'Berat badan harus berupa angka bulat dalam kg.',
            'reviewer_weight.min' => "Berat badan minimal {$limits['weight_min']} kg.",
            'reviewer_weight.max' => "Berat badan maksimal {$limits['weight_max']} kg.",
            'title.required' => 'Judul ulasan wajib diisi.',
            'title.max' => 'Judul ulasan maksimal 120 karakter.',
            'comment.required' => 'Isi ulasan tidak boleh kosong.',
            'comment.min' => 'Ulasan minimal 10 karakter agar membantu pembeli lain.',
            'comment.max' => 'Ulasan maksimal 1000 karakter.',
        ]);

        $user = $request->user();
        $isVerifiedPurchase = false;

        if ($user !== null && $user->email !== '') {
            $isVerifiedPurchase = Order::query()
                ->where('customer_email', $user->email)
                ->whereHas('items', fn ($query) => $query->where('product_slug', $product['slug']))
                ->exists();
        }

        ProductReview::create([
            'user_id' => $user?->id,
            'product_slug' => $product['slug'],
            'reviewer_name' => trim($data['reviewer_name']),
            'rating' => (int) $data['rating'],
            'fit_score' => $scope !== null && isset($data['fit_score']) ? (int) $data['fit_score'] : null,
            'purchased_size' => $data['purchased_size'],
            'purchased_color' => ($data['purchased_color'] ?? '') !== '' ? $data['purchased_color'] : null,
            'reviewer_height' => isset($data['reviewer_height']) ? (int) $data['reviewer_height'] : null,
            'reviewer_weight' => isset($data['reviewer_weight']) ? (int) $data['reviewer_weight'] : null,
            'title' => trim($data['title']),
            'comment' => trim($data['comment']),
            'is_verified_purchase' => $isVerifiedPurchase,
        ]);

        return redirect()
            ->to(route('products.show', $product['slug']).'#ulasan')
            ->with('status', 'Terima kasih! Ulasanmu berhasil ditambahkan.');
    }
}
