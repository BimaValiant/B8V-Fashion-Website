@php
    $hasMySizeErrors = $errors->hasAny(['height', 'weight', 'body_type', 'fit_preference']);
    $currentHeight = old('height', $mySizeProfile['height'] ?? '');
    $currentWeight = old('weight', $mySizeProfile['weight'] ?? '');
    $currentBodyType = old('body_type', $mySizeProfile['body_type'] ?? 'proporsional');
    $currentFitPreference = old('fit_preference', $mySizeProfile['fit_preference'] ?? 'standar');
@endphp

<div
    id="mysize-assist-modal"
    data-mysize-modal
    data-mysize-auto-open="{{ $hasMySizeErrors ? 'true' : 'false' }}"
    class="fixed inset-0 z-[75] {{ $hasMySizeErrors ? '' : 'hidden' }}"
    @unless ($hasMySizeErrors) hidden @endunless
    role="dialog"
    aria-modal="true"
    aria-labelledby="mysize-modal-title"
>
    <button
        type="button"
        data-mysize-close
        class="absolute inset-0 h-full w-full cursor-default bg-ink/55 backdrop-blur-sm"
        aria-label="Tutup MySize Assist"
        tabindex="-1"
    ></button>

    <div class="absolute inset-0 flex items-end justify-center sm:items-center sm:p-6">
        <div class="mysize-modal-panel relative max-h-[90svh] w-full overflow-y-auto rounded-t-3xl bg-paper p-5 shadow-2xl sm:max-h-[88svh] sm:max-w-xl sm:rounded-3xl sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="eyebrow">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M3 8.5 8.5 3 21 15.5 15.5 21 3 8.5Z" stroke-linejoin="round" />
                            <path d="m7 6.5 2 2m2.5.5 1.5 1.5m2.5 1 2 2" stroke-linecap="round" />
                        </svg>
                        MySize Assist
                    </p>
                    <h2 id="mysize-modal-title" class="mt-2 font-display text-[1.6rem] leading-none tracking-[-0.02em] text-ink">
                        Temukan ukuran yang pas.
                    </h2>
                    <p class="mt-2 text-[13px] leading-relaxed text-stone">
                        @if ($mySizeScope === 'kids')
                            Masukkan tinggi dan berat badan anak untuk melihat rekomendasi ukuran {{ $product['name'] }}.
                        @else
                            Masukkan tinggi, berat badan, dan preferensi potonganmu. Profilmu tersimpan otomatis untuk produk B&V lainnya.
                        @endif
                    </p>
                </div>

                <button type="button" data-mysize-close class="icon-btn -mr-2" aria-label="Tutup MySize Assist">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            {{-- Recommendation Result Card --}}
            <div
                data-mysize-result
                @class([
                    'mt-5 rounded-2xl border border-wine/20 bg-white p-4 sm:p-5',
                    'hidden' => $mySizeRecommendation === null,
                ])
                @if ($mySizeRecommendation === null) hidden @endif
                aria-live="polite"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span
                            data-mysize-result-badge
                            class="inline-flex items-center rounded-full bg-wine/10 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-label text-wine"
                        >
                            {{ $mySizeRecommendation['badge_label'] ?? 'Cocok untuk profilmu' }}
                        </span>
                        <p class="mt-2 text-[12px] text-stone tabular-nums" data-mysize-result-measurement>
                            @if ($mySizeRecommendation)
                                {{ $mySizeRecommendation['measurement_label'] }}: {{ $mySizeRecommendation['measurement_value'] }} · Panduan: {{ $mySizeRecommendation['chart_reference'] }}
                            @endif
                        </p>
                    </div>

                    <div class="flex items-baseline gap-2 rounded-2xl bg-ecru px-4 py-2.5 text-right">
                        <span class="text-[10.5px] font-semibold uppercase tracking-label text-stone">Ukuran</span>
                        <span class="font-display text-[1.9rem] leading-none text-ink tabular-nums" data-mysize-result-size>
                            {{ $mySizeRecommendation['size'] ?? '' }}
                        </span>
                    </div>
                </div>

                <p class="mt-3 text-[13px] leading-relaxed text-ink" data-mysize-result-summary>
                    {{ $mySizeRecommendation['summary'] ?? '' }}
                </p>

                <p
                    data-mysize-result-alternative
                    @class([
                        'mt-1.5 text-[12px] leading-relaxed text-stone',
                        'hidden' => empty($mySizeRecommendation['alternative']),
                    ])
                    @if (empty($mySizeRecommendation['alternative'])) hidden @endif
                >
                    {{ $mySizeRecommendation['alternative'] ?? '' }}
                </p>

                <button
                    type="button"
                    data-mysize-apply
                    data-recommended-size="{{ $mySizeRecommendation['size'] ?? '' }}"
                    class="btn-dark mt-4 w-full"
                >
                    Gunakan Ukuran <span data-mysize-apply-label>{{ $mySizeRecommendation['size'] ?? '' }}</span>
                </button>
            </div>

            <div
                data-mysize-error
                class="mt-4 hidden rounded-xl border border-wine/25 bg-wine/10 px-4 py-3 text-[12.5px] font-medium text-wine"
                hidden
                role="alert"
            ></div>

            <form
                action="{{ route('mysize.store', $product['slug']) }}"
                method="POST"
                data-mysize-form
                class="mt-5 space-y-5"
            >
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="mysize-height" class="form-label">
                            {{ $mySizeScope === 'kids' ? 'Tinggi anak (cm)' : 'Tinggi badan (cm)' }}
                        </label>
                        <div class="relative">
                            <input
                                id="mysize-height"
                                type="number"
                                name="height"
                                min="{{ $mySizeLimits['height_min'] }}"
                                max="{{ $mySizeLimits['height_max'] }}"
                                value="{{ $currentHeight }}"
                                placeholder="{{ $mySizeScope === 'kids' ? '120' : '170' }}"
                                inputmode="numeric"
                                class="form-input pr-12 tabular-nums {{ $errors->has('height') ? 'border-wine' : '' }}"
                                required
                            >
                            <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[12px] font-medium text-stone">cm</span>
                        </div>
                        <p class="mt-1 text-[11px] text-stone tabular-nums">
                            Rentang {{ $mySizeLimits['height_min'] }}–{{ $mySizeLimits['height_max'] }} cm
                        </p>
                        <p
                            data-mysize-field-error="height"
                            @class([
                                'mt-1.5 text-[12px] font-medium text-wine',
                                'hidden' => ! $errors->has('height'),
                            ])
                        >{{ $errors->first('height') }}</p>
                    </div>

                    <div>
                        <label for="mysize-weight" class="form-label">
                            {{ $mySizeScope === 'kids' ? 'Berat anak (kg)' : 'Berat badan (kg)' }}
                        </label>
                        <div class="relative">
                            <input
                                id="mysize-weight"
                                type="number"
                                name="weight"
                                min="{{ $mySizeLimits['weight_min'] }}"
                                max="{{ $mySizeLimits['weight_max'] }}"
                                value="{{ $currentWeight }}"
                                placeholder="{{ $mySizeScope === 'kids' ? '23' : '64' }}"
                                inputmode="numeric"
                                class="form-input pr-12 tabular-nums {{ $errors->has('weight') ? 'border-wine' : '' }}"
                                required
                            >
                            <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[12px] font-medium text-stone">kg</span>
                        </div>
                        <p class="mt-1 text-[11px] text-stone tabular-nums">
                            Rentang {{ $mySizeLimits['weight_min'] }}–{{ $mySizeLimits['weight_max'] }} kg
                        </p>
                        <p
                            data-mysize-field-error="weight"
                            @class([
                                'mt-1.5 text-[12px] font-medium text-wine',
                                'hidden' => ! $errors->has('weight'),
                            ])
                        >{{ $errors->first('weight') }}</p>
                    </div>
                </div>

                @if ($mySizeScope === 'adult')
                    <fieldset>
                        <legend class="form-label">Bentuk tubuh</legend>
                        <div class="grid gap-2 sm:grid-cols-3">
                            @foreach ($mySizeBodyTypes as $key => $option)
                                <div>
                                    <input
                                        id="mysize-body-{{ $key }}"
                                        type="radio"
                                        name="body_type"
                                        value="{{ $key }}"
                                        class="mysize-choice-radio sr-only"
                                        @checked($currentBodyType === $key)
                                    >
                                    <label for="mysize-body-{{ $key }}" class="mysize-choice-card">
                                        <span class="block text-[13px] font-semibold text-ink">{{ $option['label'] }}</span>
                                        <span class="mt-0.5 block text-[11px] leading-snug text-stone">{{ $option['description'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <p
                            data-mysize-field-error="body_type"
                            @class([
                                'mt-1.5 text-[12px] font-medium text-wine',
                                'hidden' => ! $errors->has('body_type'),
                            ])
                        >{{ $errors->first('body_type') }}</p>
                    </fieldset>
                @endif

                <fieldset>
                    <legend class="form-label">Preferensi potongan</legend>
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach ($mySizeFitPreferences as $key => $option)
                            <div>
                                <input
                                    id="mysize-fit-{{ $key }}"
                                    type="radio"
                                    name="fit_preference"
                                    value="{{ $key }}"
                                    class="mysize-choice-radio sr-only"
                                    @checked($currentFitPreference === $key)
                                >
                                <label for="mysize-fit-{{ $key }}" class="mysize-choice-card">
                                    <span class="block text-[13px] font-semibold text-ink">{{ $option['label'] }}</span>
                                    <span class="mt-0.5 block text-[11px] leading-snug text-stone">{{ $option['description'] }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                    <p
                        data-mysize-field-error="fit_preference"
                        @class([
                            'mt-1.5 text-[12px] font-medium text-wine',
                            'hidden' => ! $errors->has('fit_preference'),
                        ])
                    >{{ $errors->first('fit_preference') }}</p>
                </fieldset>

                <div class="flex items-center gap-2 border-t border-line pt-5">
                    <button
                        type="submit"
                        data-mysize-submit
                        class="btn-dark flex-1"
                    >
                        <span data-mysize-submit-label>
                            {{ $mySizeRecommendation ? 'Hitung Ulang Ukuran' : 'Lihat Rekomendasi Ukuran' }}
                        </span>
                    </button>
                </div>
            </form>

            <form
                action="{{ route('mysize.destroy') }}"
                method="POST"
                data-mysize-reset-form
                @class(['mt-3 text-center', 'hidden' => $mySizeProfile === null])
                @if ($mySizeProfile === null) hidden @endif
            >
                @csrf
                @method('DELETE')
                <input type="hidden" name="scope" value="{{ $mySizeScope }}">
                <button
                    type="submit"
                    class="text-[12px] font-medium text-stone underline decoration-stone/40 underline-offset-4 transition hover:text-wine"
                >
                    Hapus profil ukuran tersimpan
                </button>
            </form>
        </div>
    </div>
</div>
