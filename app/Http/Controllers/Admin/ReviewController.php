<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        $reviews = ProductReview::query()
            ->latest()
            ->paginate(15)
            ->through(function (ProductReview $review): array {
                $product = Catalog::find($review->product_slug);

                return [
                    'review' => $review,
                    'product_name' => $product['name'] ?? $review->product_slug,
                ];
            });

        return view('admin.reviews.index', [
            'reviews' => $reviews,
        ]);
    }

    public function destroy(ProductReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('status', 'Ulasan berhasil dihapus.');
    }
}
