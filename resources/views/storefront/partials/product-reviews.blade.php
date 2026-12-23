@use('App\Models\ProductReview')

@php
    $reviewFilterDefaults = [
        'size' => 'semua',
        'height' => 'semua',
        'weight' => 'semua',
        'fit' => 'semua',
        'sort' => 'terbaru',
    ];

    $hasActiveReviewFilters = collect(['size', 'height', 'weight', 'fit'])
        ->contains(fn (string $key): bool => $reviewFilters[$key] !== $reviewFilterDefaults[$key]);

    $hasCustomReviewQuery = $hasActiveReviewFilters || $reviewFilters['sort'] !== 'terbaru';

    $showFitRating = $mySizeScope !== null || $reviewSummary['fit_count'] > 0;

    $mySizeFilterUrl = null;

    if ($mySizeRecommendation !== null) {
        $mySizeHeightKey = ProductReview::heightRangeKeyForValue($mySizeRecommendation['height'], $reviewRangeScope);
        $mySizeWeightKey = ProductReview::weightRangeKeyForValue($mySizeRecommendation['weight'], $reviewRangeScope);

        $mySizeFilterParams = array_filter([
            'ulasan_ukuran' => in_array($mySizeRecommendation['size'], $product['sizes'], true) ? $mySizeRecommendation['size'] : null,
            'ulasan_tinggi' => $mySizeHeightKey !== 'semua' ? $mySizeHeightKey : null,
            'ulasan_berat' => $mySizeWeightKey !== 'semua' ? $mySizeWeightKey : null,
        ]);

        if ($mySizeFilterParams !== []) {
            $mySizeFilterUrl = route('products.show', array_merge(['slug' => $product['slug']], $mySizeFilterParams)).'#ulasan';
        }
    }
@endphp

<section id="ulasan" class="scroll-mt-24 border-t border-line/70 bg-paper py-14 sm:py-20" aria-labelledby="reviews-heading">
    <div class="site-container">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Ulasan & Fit Rating</p>
                <h2 id="reviews-heading" class="mt-2.5 font-display text-[1.9rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.4rem]">
                    Penilaian & kesesuaian ukuran.
                </h2>
                <p class="mt-2.5 max-w-xl text-sm leading-relaxed text-stone">
                    Lihat bagaimana produk ini jatuh di berbagai tinggi dan berat badan pembeli sebelum memilih ukuranmu.
                </p>
            </div>

            <button
                type="button"
                data-review-open
                aria-haspopup="dialog"
                aria-expanded="false"
                aria-controls="product-review-modal"
                class="btn-dark self-start sm:self-auto"
            >
                Tulis Ulasan
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        {{-- Summary & Fit Rating Dashboard --}}
        <div class="mt-8 grid gap-5 {{ $showFitRating ? 'lg:grid-cols-12' : 'max-w-2xl' }}">
            {{-- Star Rating Breakdown --}}
            <div class="{{ $showFitRating ? 'lg:col-span-5' : '' }} rounded-2xl border border-line bg-white p-5 sm:p-6">
                <div class="flex items-center gap-4">
                    <div>
                        <p class="font-display text-[2.75rem] leading-none text-ink tabular-nums" data-review-average>
                            {{ $reviewSummary['total_count'] > 0 ? number_format($reviewSummary['average_rating'], 1) : '0.0' }}
                        </p>
                        <p class="mt-1 text-[11px] font-semibold uppercase tracking-label text-stone">dari 5 bintang</p>
                    </div>

                    <div class="border-l border-line pl-4">
                        <div class="flex items-center gap-1 text-wine" aria-hidden="true">
                            @for ($star = 1; $star <= 5; $star++)
                                <svg
                                    class="h-4 w-4 {{ $reviewSummary['total_count'] > 0 && $star <= round($reviewSummary['average_rating']) ? 'text-wine' : 'text-line' }} fill-current"
                                    viewBox="0 0 20 20"
                                >
                                    <path d="m9.05 2.93c.3-.92 1.6-.92 1.9 0l1.28 3.95a1 1 0 0 0 .95.69h4.16c.97 0 1.37 1.24.59 1.81l-3.37 2.45a1 1 0 0 0-.36 1.12l1.28 3.95c.3.92-.75 1.68-1.54 1.12l-3.37-2.45a1 1 0 0 0-1.18 0l-3.37 2.45c-.79.56-1.84-.2-1.54-1.12l1.28-3.95a1 1 0 0 0-.36-1.12L2.07 9.38c-.78-.57-.38-1.81.59-1.81h4.16a1 1 0 0 0 .95-.69l1.28-3.95Z" />
                                </svg>
                            @endfor
                        </div>
                        <p class="mt-1.5 text-[12.5px] text-stone tabular-nums" data-review-total>
                            Berdasarkan <span class="font-semibold text-ink">{{ $reviewSummary['total_count'] }}</span> ulasan
                        </p>
                    </div>
                </div>

                <div class="mt-5 space-y-2">
                    @foreach ([5, 4, 3, 2, 1] as $star)
                        <div class="flex items-center gap-3 text-[12px] tabular-nums">
                            <span class="w-8 shrink-0 font-medium text-ink">{{ $star }} ★</span>
                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-ecru">
                                <div
                                    class="h-full rounded-full bg-ink transition-all duration-300"
                                    style="width: {{ $reviewSummary['rating_percentages'][$star] }}%"
                                ></div>
                            </div>
                            <span class="w-7 shrink-0 text-right text-stone">{{ $reviewSummary['rating_counts'][$star] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- UNIQLO-style Fit Rating Indicator --}}
            @if ($showFitRating)
                <div class="flex flex-col justify-between rounded-2xl border border-line bg-white p-5 sm:p-6 lg:col-span-7" data-fit-rating-card>
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="font-sans text-[11px] font-semibold uppercase tracking-label text-stone">
                                    Indikator Kesesuaian Ukuran
                                </h3>
                                <p class="mt-1 text-[13px] text-stone">
                                    Penilaian pembeli terhadap ukuran yang mereka beli
                                </p>
                            </div>

                            @if ($reviewSummary['fit_count'] > 0 && $reviewSummary['fit_label'])
                                <span
                                    data-fit-verdict
                                    class="inline-flex items-center gap-1.5 rounded-full bg-wine/10 px-3 py-1 text-[11.5px] font-semibold text-wine"
                                >
                                    Rata-rata: {{ $reviewSummary['fit_label'] }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-ecru px-3 py-1 text-[11.5px] font-medium text-stone">
                                    Belum ada feedback ukuran
                                </span>
                            @endif
                        </div>

                        <div class="mt-7 px-2" data-fit-meter>
                            <div class="relative h-2.5 rounded-full bg-ecru">
                                @foreach ([0, 25, 50, 75, 100] as $tick)
                                    <span
                                        class="absolute top-1/2 h-3.5 w-0.5 -translate-x-1/2 -translate-y-1/2 rounded-full {{ $tick === 50 ? 'bg-ink/45' : 'bg-stone/30' }}"
                                        style="left: {{ $tick }}%"
                                        aria-hidden="true"
                                    ></span>
                                @endforeach

                                @if ($reviewSummary['fit_count'] > 0)
                                    <span
                                        data-fit-marker
                                        class="absolute top-1/2 h-5 w-5 -translate-x-1/2 -translate-y-1/2 rounded-full border-[3px] border-white bg-wine shadow-md"
                                        style="left: {{ $reviewSummary['fit_marker_percent'] }}%"
                                        role="img"
                                        aria-label="Indikator kesesuaian ukuran rata-rata: {{ $reviewSummary['fit_label'] }}"
                                    ></span>
                                @endif
                            </div>

                            <div class="mt-3 grid grid-cols-3 text-[12px] text-stone">
                                <span class="font-medium">Terlalu Kecil</span>
                                <span class="text-center font-semibold text-ink">Pas</span>
                                <span class="text-right font-medium">Terlalu Besar</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-3 gap-2 border-t border-line/80 pt-4 text-center tabular-nums">
                        @foreach ([
                            'kecil' => 'Terasa Kecil',
                            'pas' => 'Pas di Badan',
                            'besar' => 'Terasa Besar',
                        ] as $bucketKey => $bucketLabel)
                            @php
                                $bucket = $reviewSummary['fit_breakdown'][$bucketKey];
                                $isBucketActive = $reviewFilters['fit'] === $bucketKey;
                                $bucketQuery = array_filter([
                                    'ulasan_ukuran' => $reviewFilters['size'] !== 'semua' ? $reviewFilters['size'] : null,
                                    'ulasan_tinggi' => $reviewFilters['height'] !== 'semua' ? $reviewFilters['height'] : null,
                                    'ulasan_berat' => $reviewFilters['weight'] !== 'semua' ? $reviewFilters['weight'] : null,
                                    'ulasan_fit' => $isBucketActive ? null : $bucketKey,
                                    'ulasan_urutkan' => $reviewFilters['sort'] !== 'terbaru' ? $reviewFilters['sort'] : null,
                                ]);
                            @endphp
                            <a
                                href="{{ route('products.show', array_merge(['slug' => $product['slug']], $bucketQuery)).'#ulasan' }}"
                                class="rounded-xl border px-2.5 py-2 transition {{ $isBucketActive ? 'border-ink bg-ink text-paper' : 'border-line bg-paper/60 text-ink hover:border-ink/40' }}"
                            >
                                <span class="block text-[14px] font-semibold">{{ $bucket['percent'] }}%</span>
                                <span class="mt-0.5 block text-[11px] {{ $isBucketActive ? 'text-paper/80' : 'text-stone' }}">
                                    {{ $bucketLabel }} ({{ $bucket['count'] }})
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Review Filter Bar --}}
        <div class="mt-6 rounded-2xl border border-line bg-white p-4 sm:p-5">
            @if ($mySizeFilterUrl !== null)
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-ecru/60 px-3.5 py-2.5 text-[12px]">
                    <span class="text-stone">
                        Punya profil <span class="font-semibold text-ink">MySize ({{ $mySizeRecommendation['height'] }} cm · {{ $mySizeRecommendation['weight'] }} kg)</span>? Lihat ulasan dari pembeli dengan postur serupa.
                    </span>
                    <a
                        href="{{ $mySizeFilterUrl }}"
                        data-mysize-review-filter
                        class="font-semibold text-wine underline decoration-wine/40 underline-offset-4 transition hover:text-ink"
                    >
                        Filter sesuai MySize ({{ $mySizeRecommendation['size'] }})
                    </a>
                </div>
            @endif

            <form
                method="GET"
                action="{{ route('products.show', $product['slug']).'#ulasan' }}"
                data-review-filter-form
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end"
            >
                <div class="lg:col-span-2">
                    <label for="review-filter-size" class="form-label">Ukuran dibeli</label>
                    <select id="review-filter-size" name="ulasan_ukuran" class="form-input py-2.5 text-[13px]">
                        <option value="semua" @selected($reviewFilters['size'] === 'semua')>Semua ukuran</option>
                        @foreach ($product['sizes'] as $size)
                            <option value="{{ $size }}" @selected($reviewFilters['size'] === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="review-filter-height" class="form-label">Tinggi reviewer</label>
                    <select id="review-filter-height" name="ulasan_tinggi" class="form-input py-2.5 text-[13px]">
                        @foreach ($reviewHeightRanges as $key => $range)
                            <option value="{{ $key }}" @selected($reviewFilters['height'] === $key)>{{ $range['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="review-filter-weight" class="form-label">Berat reviewer</label>
                    <select id="review-filter-weight" name="ulasan_berat" class="form-input py-2.5 text-[13px]">
                        @foreach ($reviewWeightRanges as $key => $range)
                            <option value="{{ $key }}" @selected($reviewFilters['weight'] === $key)>{{ $range['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($showFitRating)
                    <div class="lg:col-span-2">
                        <label for="review-filter-fit" class="form-label">Kesesuaian</label>
                        <select id="review-filter-fit" name="ulasan_fit" class="form-input py-2.5 text-[13px]">
                            @foreach ($reviewFitOptions as $key => $label)
                                <option value="{{ $key }}" @selected($reviewFilters['fit'] === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="{{ $showFitRating ? 'lg:col-span-2' : 'lg:col-span-4' }}">
                    <label for="review-filter-sort" class="form-label">Urutkan</label>
                    <select id="review-filter-sort" name="ulasan_urutkan" class="form-input py-2.5 text-[13px]">
                        @foreach ($reviewSortOptions as $key => $label)
                            <option value="{{ $key }}" @selected($reviewFilters['sort'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-3 sm:col-span-2 lg:col-span-12">
                    <p class="text-[12.5px] text-stone">
                        Menampilkan <span class="font-semibold text-ink tabular-nums" data-filtered-review-count="{{ $reviews->total() }}">{{ $reviews->total() }}</span> dari {{ $reviewSummary['total_count'] }} ulasan
                    </p>

                    <div class="flex items-center gap-3">
                        @if ($hasCustomReviewQuery)
                            <a
                                href="{{ route('products.show', $product['slug']).'#ulasan' }}"
                                class="text-[12.5px] font-medium text-wine underline decoration-wine/40 underline-offset-4 transition hover:text-ink"
                            >
                                Reset filter ulasan
                            </a>
                        @endif

                        <button
                            type="submit"
                            class="inline-flex min-h-9 items-center justify-center rounded-full border border-line bg-paper px-4 text-[12px] font-semibold text-ink transition hover:border-ink"
                        >
                            Terapkan
                        </button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Review Cards --}}
        @if ($reviews->count() > 0)
            <div class="mt-6 space-y-4" data-review-list>
                @foreach ($reviews as $review)
                    @php
                        $fitBadgeText = ProductReview::fitLabel($review->fit_score);
                    @endphp
                    <article data-review-card class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="flex items-center gap-0.5 text-wine" aria-label="Rating {{ $review->rating }} dari 5 bintang">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <svg class="h-3.5 w-3.5 {{ $star <= $review->rating ? 'text-wine' : 'text-line' }} fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                            <path d="m9.05 2.93c.3-.92 1.6-.92 1.9 0l1.28 3.95a1 1 0 0 0 .95.69h4.16c.97 0 1.37 1.24.59 1.81l-3.37 2.45a1 1 0 0 0-.36 1.12l1.28 3.95c.3.92-.75 1.68-1.54 1.12l-3.37-2.45a1 1 0 0 0-1.18 0l-3.37 2.45c-.79.56-1.84-.2-1.54-1.12l1.28-3.95a1 1 0 0 0-.36-1.12L2.07 9.38c-.78-.57-.38-1.81.59-1.81h4.16a1 1 0 0 0 .95-.69l1.28-3.95Z" />
                                        </svg>
                                    @endfor
                                </div>
                                <span class="text-[12px] text-stone tabular-nums">
                                    {{ $review->created_at?->format('d M Y') }}
                                </span>
                            </div>

                            @if ($fitBadgeText)
                                <span class="inline-flex items-center rounded-full bg-ecru px-3 py-1 text-[11px] font-semibold text-ink">
                                    Ukuran terasa: {{ $fitBadgeText }}
                                </span>
                            @endif
                        </div>

                        <h3 class="mt-3 font-sans text-[15.5px] font-semibold leading-snug text-ink">
                            {{ $review->title }}
                        </h3>

                        <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[12px] text-stone tabular-nums">
                            <span>Ukuran dibeli: <strong class="font-semibold text-ink">{{ $review->purchased_size }}</strong></span>

                            @if ($review->purchased_color)
                                <span class="text-line" aria-hidden="true">·</span>
                                <span>Warna: <strong class="font-medium text-ink">{{ $review->purchased_color }}</strong></span>
                            @endif

                            @if ($review->reviewer_height)
                                <span class="text-line" aria-hidden="true">·</span>
                                <span>Tinggi: <strong class="font-medium text-ink">{{ $review->reviewer_height }} cm</strong></span>
                            @endif

                            @if ($review->reviewer_weight)
                                <span class="text-line" aria-hidden="true">·</span>
                                <span>Berat: <strong class="font-medium text-ink">{{ $review->reviewer_weight }} kg</strong></span>
                            @endif
                        </div>

                        <p class="mt-3 text-[14px] leading-relaxed text-stone">
                            {{ $review->comment }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-center gap-2.5 border-t border-line/70 pt-3 text-[12px]">
                            <span class="font-semibold text-ink">{{ $review->reviewer_name }}</span>

                            @if ($review->is_verified_purchase)
                                <span class="inline-flex items-center gap-1 rounded-full bg-wine/10 px-2.5 py-0.5 text-[10.5px] font-semibold text-wine">
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                        <path d="m5 12 4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    Pembelian Terverifikasi
                                </span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if ($reviews->hasPages())
                <div class="mt-8">
                    {{ $reviews->links() }}
                </div>
            @endif
        @elseif ($reviewSummary['total_count'] > 0)
            <div class="mt-6 rounded-2xl border border-dashed border-line bg-white px-6 py-12 text-center">
                <p class="font-display text-2xl text-ink">Tidak ada ulasan yang cocok.</p>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-stone">
                    Belum ada ulasan dengan kombinasi filter ukuran, tinggi, atau berat badan tersebut.
                </p>
                <a href="{{ route('products.show', $product['slug']).'#ulasan' }}" class="btn-dark mt-5">
                    Tampilkan Semua Ulasan
                </a>
            </div>
        @else
            <div class="mt-6 rounded-2xl border border-dashed border-line bg-white px-6 py-12 text-center">
                <p class="font-display text-2xl text-ink">Belum ada ulasan.</p>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-stone">
                    Jadilah yang pertama membagikan pengalamanmu memakai {{ $product['name'] }} untuk membantu pembeli lain memilih ukuran.
                </p>
                <button type="button" data-review-open class="btn-dark mt-5">
                    Tulis Ulasan Pertama
                </button>
            </div>
        @endif
    </div>
</section>
