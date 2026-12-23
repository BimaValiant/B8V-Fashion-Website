<?php

namespace App\Http\Controllers;

use App\Support\PersonalStylist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StylistController extends Controller
{
    public function index(PersonalStylist $stylist): View
    {
        return view('storefront.stylist', [
            'quickPrompts' => $stylist->defaultPrompts(),
        ]);
    }

    public function ask(Request $request, PersonalStylist $stylist): JsonResponse
    {
        $data = $request->validate([
            'prompt' => ['required', 'string', 'min:2', 'max:400'],
        ], [
            'prompt.required' => 'Tulis kebutuhan outfit atau pertanyaan gaya kamu dulu.',
            'prompt.min' => 'Pertanyaan terlalu singkat, coba tulis minimal 2 karakter.',
        ]);

        return response()->json($stylist->respond($data['prompt']));
    }
}
