<?php

namespace App\Http\Controllers;

use App\Support\Catalog;
use App\Support\MySizeAssist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MySizeAssistController extends Controller
{
    public function store(Request $request, string $slug, MySizeAssist $mySizeAssist): JsonResponse|RedirectResponse
    {
        $product = Catalog::find($slug);

        abort_if($product === null, 404);

        $scope = $mySizeAssist->scopeForProduct($product);

        if ($scope === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Produk ini menggunakan satu ukuran (All Size) dan tidak memerlukan MySize Assist.',
                ], 422);
            }

            return redirect()
                ->route('products.show', $product['slug'])
                ->with('status', 'Produk ini menggunakan satu ukuran (All Size).');
        }

        $limits = $mySizeAssist->limits($scope);
        $bodyTypes = array_keys($mySizeAssist->bodyTypes());
        $fitPreferences = array_keys($mySizeAssist->fitPreferences($scope));

        $data = $request->validate([
            'height' => ['required', 'integer', "min:{$limits['height_min']}", "max:{$limits['height_max']}"],
            'weight' => ['required', 'integer', "min:{$limits['weight_min']}", "max:{$limits['weight_max']}"],
            'body_type' => [
                Rule::when($scope === 'adult', ['required'], ['nullable']),
                'string',
                Rule::in($bodyTypes),
            ],
            'fit_preference' => ['required', 'string', Rule::in($fitPreferences)],
        ], [
            'height.required' => 'Tinggi badan wajib diisi.',
            'height.integer' => 'Tinggi badan harus berupa angka bulat dalam cm.',
            'height.min' => "Tinggi badan minimal {$limits['height_min']} cm.",
            'height.max' => "Tinggi badan maksimal {$limits['height_max']} cm.",
            'weight.required' => 'Berat badan wajib diisi.',
            'weight.integer' => 'Berat badan harus berupa angka bulat dalam kg.',
            'weight.min' => "Berat badan minimal {$limits['weight_min']} kg.",
            'weight.max' => "Berat badan maksimal {$limits['weight_max']} kg.",
            'body_type.required' => 'Pilih bentuk tubuh terlebih dahulu.',
            'body_type.in' => 'Pilihan bentuk tubuh tidak valid.',
            'fit_preference.required' => 'Pilih preferensi potongan terlebih dahulu.',
            'fit_preference.in' => 'Pilihan preferensi potongan tidak valid.',
        ]);

        $profile = $mySizeAssist->saveProfile($scope, $data);
        $recommendation = $mySizeAssist->recommend($product, $profile);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Rekomendasi ukuran berhasil diperbarui.',
                'profile' => $profile,
                'recommendation' => $recommendation,
            ]);
        }

        $recommendedSize = $recommendation['size'] ?? null;

        return redirect()
            ->route('products.show', $product['slug'])
            ->with('status', $recommendedSize !== null
                ? "MySize Assist merekomendasikan ukuran {$recommendedSize} untukmu."
                : 'Profil MySize Assist berhasil disimpan.');
    }

    public function destroy(Request $request, MySizeAssist $mySizeAssist): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'scope' => ['nullable', 'string', Rule::in(['adult', 'kids'])],
        ]);

        $mySizeAssist->forgetProfile($data['scope'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'cleared' => true,
                'message' => 'Profil MySize Assist dihapus.',
            ]);
        }

        return back()->with('status', 'Profil MySize Assist dihapus.');
    }
}
