@extends('layouts.admin')

@section('title', 'Ulasan & Fit Rating — Admin B&V')
@section('page_title', 'Ulasan & Fit Rating')
@section('breadcrumb', 'Feedback Pelanggan Website')

@section('content')
    <h1 class="font-display text-[1.9rem] leading-none text-ink sm:text-[2.25rem]">Ulasan &amp; Fit Rating.</h1>
    <p class="mt-2 text-[13px] text-stone">Moderasi ulasan dan pantau kesesuaian ukuran yang dilaporkan pembeli di website.</p>

    <div class="mt-6 space-y-3">
        @forelse ($reviews as $entry)
            @php
                $review = $entry['review'];
                $fitLabel = \App\Models\ProductReview::fitLabel($review->fit_score);
            @endphp
            <article class="rounded-2xl border border-line bg-white p-5 shadow-[0_2px_10px_-4px_rgba(20,19,18,0.05)]">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-ink">{{ $entry['product_name'] }}</span>
                            <span class="text-[13px] font-bold text-wine">{{ $review->rating }} ★</span>
                            @if ($fitLabel)
                                <span class="rounded-full bg-ecru px-2.5 py-0.5 text-[11px] font-semibold text-ink">
                                    Fit: {{ $fitLabel }}
                                </span>
                            @endif
                            @if ($review->is_verified_purchase)
                                <span class="rounded-full bg-wine/10 px-2.5 py-0.5 text-[10.5px] font-semibold text-wine">
                                    Terverifikasi
                                </span>
                            @endif
                        </div>
                        <p class="mt-1.5 text-[14px] font-semibold text-ink">{{ $review->title }}</p>
                        <p class="mt-1 text-[13px] leading-relaxed text-stone">{{ $review->comment }}</p>
                        <p class="mt-2 text-[12px] text-stone tabular-nums">
                            Oleh {{ $review->reviewer_name }} · Ukuran {{ $review->purchased_size }}
                            @if ($review->reviewer_height) · {{ $review->reviewer_height }} cm @endif
                            @if ($review->reviewer_weight) · {{ $review->reviewer_weight }} kg @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('products.show', $review->product_slug) }}#ulasan" class="rounded-full border border-line px-3.5 py-1.5 text-[12px] font-semibold text-ink hover:border-ink">
                            Lihat ↗
                        </a>
                        <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full border border-wine/30 px-3.5 py-1.5 text-[12px] font-semibold text-wine transition hover:bg-wine hover:text-paper">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-line bg-white px-6 py-12 text-center text-[13px] text-stone">
                Belum ada ulasan produk.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $reviews->links() }}</div>
@endsection
