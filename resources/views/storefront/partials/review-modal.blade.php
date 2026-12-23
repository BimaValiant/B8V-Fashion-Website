@php
    $reviewErrorFields = [
        'reviewer_name',
        'rating',
        'fit_score',
        'purchased_size',
        'purchased_color',
        'reviewer_height',
        'reviewer_weight',
        'title',
        'comment',
    ];

    $hasReviewErrors = $errors->hasAny($reviewErrorFields);
    $selectedRating = (int) old('rating', 5);
    $selectedFitScore = (int) old('fit_score', 3);
    $selectedPurchasedSize = old('purchased_size', $mySizeRecommendation['size'] ?? ($product['sizes'][0] ?? ''));
    $selectedPurchasedColor = old('purchased_color', $product['variants'][0]['color'] ?? '');
    $defaultReviewerName = old('reviewer_name', auth()->user()?->name ?? '');
    $defaultReviewerHeight = old('reviewer_height', $mySizeProfile['height'] ?? '');
    $defaultReviewerWeight = old('reviewer_weight', $mySizeProfile['weight'] ?? '');
    $reviewMeasurementLimits = $mySizeLimits ?? ['height_min' => 140, 'height_max' => 210, 'weight_min' => 35, 'weight_max' => 150];

    $ratingDescriptions = [
        1 => '1/5 · Tidak puas',
        2 => '2/5 · Kurang pas',
        3 => '3/5 · Cukup baik',
        4 => '4/5 · Puas',
        5 => '5/5 · Sangat puas',
    ];
@endphp

<div
    id="product-review-modal"
    data-review-modal
    data-review-auto-open="{{ $hasReviewErrors ? 'true' : 'false' }}"
    class="fixed inset-0 z-[75] {{ $hasReviewErrors ? '' : 'hidden' }}"
    @unless ($hasReviewErrors) hidden @endunless
    role="dialog"
    aria-modal="true"
    aria-labelledby="review-modal-title"
>
    <button
        type="button"
        data-review-close
        class="absolute inset-0 h-full w-full cursor-default bg-ink/55 backdrop-blur-sm"
        aria-label="Tutup form ulasan"
        tabindex="-1"
    ></button>

    <div class="absolute inset-0 flex items-end justify-center sm:items-center sm:p-6">
        <div class="review-modal-panel relative max-h-[92svh] w-full overflow-y-auto rounded-t-3xl bg-paper p-5 shadow-2xl sm:max-h-[88svh] sm:max-w-2xl sm:rounded-3xl sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="eyebrow">Tulis Ulasan</p>
                    <h2 id="review-modal-title" class="mt-2 font-display text-[1.6rem] leading-none tracking-[-0.02em] text-ink">
                        Bagikan pengalamanmu.
                    </h2>
                    <p class="mt-2 text-[13px] leading-relaxed text-stone">
                        Ulasan dan feedback ukuranmu untuk <strong class="font-semibold text-ink">{{ $product['name'] }}</strong> membantu pembeli lain menemukan ukuran yang tepat.
                    </p>
                </div>

                <button type="button" data-review-close class="icon-btn -mr-2" aria-label="Tutup form ulasan">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <form
                action="{{ route('reviews.store', $product['slug']) }}"
                method="POST"
                class="mt-6 space-y-5"
            >
                @csrf

                {{-- Star Rating Selector --}}
                <fieldset data-star-picker>
                    <legend class="form-label">Rating produk</legend>
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="inline-flex items-center gap-1 rounded-2xl border border-line bg-white px-3 py-2">
                            @for ($star = 1; $star <= 5; $star++)
                                <label
                                    for="review-rating-{{ $star }}"
                                    data-star-label="{{ $star }}"
                                    class="cursor-pointer p-1 transition-transform hover:scale-110"
                                >
                                    <input
                                        id="review-rating-{{ $star }}"
                                        type="radio"
                                        name="rating"
                                        value="{{ $star }}"
                                        data-star-input
                                        class="sr-only"
                                        @checked($selectedRating === $star)
                                        required
                                    >
                                    <svg
                                        data-star-icon
                                        class="h-6 w-6 {{ $star <= $selectedRating ? 'text-wine' : 'text-line' }} fill-current transition-colors"
                                        viewBox="0 0 20 20"
                                        aria-hidden="true"
                                    >
                                        <path d="m9.05 2.93c.3-.92 1.6-.92 1.9 0l1.28 3.95a1 1 0 0 0 .95.69h4.16c.97 0 1.37 1.24.59 1.81l-3.37 2.45a1 1 0 0 0-.36 1.12l1.28 3.95c.3.92-.75 1.68-1.54 1.12l-3.37-2.45a1 1 0 0 0-1.18 0l-3.37 2.45c-.79.56-1.84-.2-1.54-1.12l1.28-3.95a1 1 0 0 0-.36-1.12L2.07 9.38c-.78-.57-.38-1.81.59-1.81h4.16a1 1 0 0 0 .95-.69l1.28-3.95Z" />
                                    </svg>
                                    <span class="sr-only">{{ $star }} bintang</span>
                                </label>
                            @endfor
                        </div>

                        <span
                            data-star-caption
                            data-descriptions='@json($ratingDescriptions)'
                            class="text-[12.5px] font-medium text-ink"
                        >
                            {{ $ratingDescriptions[$selectedRating] ?? '' }}
                        </span>
                    </div>
                    @error('rating')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </fieldset>

                {{-- 5-Point UNIQLO Fit Rating --}}
                @if ($mySizeScope !== null)
                    <fieldset>
                        <legend class="form-label">Bagaimana kesesuaian ukurannya?</legend>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                            @foreach ($reviewFitLabels as $score => $label)
                                <div>
                                    <input
                                        id="review-fit-{{ $score }}"
                                        type="radio"
                                        name="fit_score"
                                        value="{{ $score }}"
                                        class="mysize-choice-radio sr-only"
                                        @checked($selectedFitScore === $score)
                                        required
                                    >
                                    <label for="review-fit-{{ $score }}" class="mysize-choice-card items-center text-center">
                                        <span class="block text-[12.5px] font-semibold text-ink">{{ $label }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('fit_score')
                            <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </fieldset>
                @endif

                {{-- Purchased Size & Color --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="review-purchased-size" class="form-label">Ukuran yang dibeli</label>
                        <select id="review-purchased-size" name="purchased_size" class="form-input" required>
                            @foreach ($product['sizes'] as $size)
                                <option value="{{ $size }}" @selected($selectedPurchasedSize === $size)>{{ $size }}</option>
                            @endforeach
                        </select>
                        @error('purchased_size')
                            <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="review-purchased-color" class="form-label">Warna yang dibeli (opsional)</label>
                        <select id="review-purchased-color" name="purchased_color" class="form-input">
                            <option value="">Pilih warna</option>
                            @foreach ($product['variants'] as $variant)
                                <option value="{{ $variant['color'] }}" @selected($selectedPurchasedColor === $variant['color'])>
                                    {{ $variant['color'] }}
                                </option>
                            @endforeach
                        </select>
                        @error('purchased_color')
                            <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Optional Reviewer Height & Weight --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="review-height" class="form-label">
                            {{ $mySizeScope === 'kids' ? 'Tinggi anak (cm, opsional)' : 'Tinggi badan (cm, opsional)' }}
                        </label>
                        <div class="relative">
                            <input
                                id="review-height"
                                type="number"
                                name="reviewer_height"
                                min="{{ $reviewMeasurementLimits['height_min'] }}"
                                max="{{ $reviewMeasurementLimits['height_max'] }}"
                                value="{{ $defaultReviewerHeight }}"
                                placeholder="{{ $mySizeScope === 'kids' ? '120' : '170' }}"
                                inputmode="numeric"
                                class="form-input pr-12 tabular-nums {{ $errors->has('reviewer_height') ? 'border-wine' : '' }}"
                            >
                            <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[12px] font-medium text-stone">cm</span>
                        </div>
                        @error('reviewer_height')
                            <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="review-weight" class="form-label">
                            {{ $mySizeScope === 'kids' ? 'Berat anak (kg, opsional)' : 'Berat badan (kg, opsional)' }}
                        </label>
                        <div class="relative">
                            <input
                                id="review-weight"
                                type="number"
                                name="reviewer_weight"
                                min="{{ $reviewMeasurementLimits['weight_min'] }}"
                                max="{{ $reviewMeasurementLimits['weight_max'] }}"
                                value="{{ $defaultReviewerWeight }}"
                                placeholder="{{ $mySizeScope === 'kids' ? '23' : '64' }}"
                                inputmode="numeric"
                                class="form-input pr-12 tabular-nums {{ $errors->has('reviewer_weight') ? 'border-wine' : '' }}"
                            >
                            <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[12px] font-medium text-stone">kg</span>
                        </div>
                        @error('reviewer_weight')
                            <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="review-name" class="form-label">Nama tampilan</label>
                    <input
                        id="review-name"
                        type="text"
                        name="reviewer_name"
                        maxlength="100"
                        value="{{ $defaultReviewerName }}"
                        placeholder="Contoh: Rina W."
                        class="form-input {{ $errors->has('reviewer_name') ? 'border-wine' : '' }}"
                        required
                    >
                    @error('reviewer_name')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="review-title" class="form-label">Judul ulasan</label>
                    <input
                        id="review-title"
                        type="text"
                        name="title"
                        maxlength="120"
                        value="{{ old('title') }}"
                        placeholder="Ringkasan singkat pengalamanmu"
                        class="form-input {{ $errors->has('title') ? 'border-wine' : '' }}"
                        required
                    >
                    @error('title')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="review-comment" class="form-label">Ulasan lengkap</label>
                    <textarea
                        id="review-comment"
                        name="comment"
                        rows="4"
                        maxlength="1000"
                        placeholder="Ceritakan kenyamanan bahan, potongan, dan apakah ukurannya terasa pas di badanmu..."
                        class="form-input {{ $errors->has('comment') ? 'border-wine' : '' }}"
                        required
                    >{{ old('comment') }}</textarea>
                    @error('comment')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-line pt-5">
                    <button
                        type="button"
                        data-review-close
                        class="inline-flex min-h-11 items-center justify-center rounded-full border border-line px-5 text-[13px] font-medium text-ink transition hover:border-ink"
                    >
                        Batal
                    </button>
                    <button type="submit" class="btn-dark">
                        Kirim Ulasan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
