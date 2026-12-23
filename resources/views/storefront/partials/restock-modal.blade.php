@php
    $hasRestockErrors = $errors->hasAny(['email', 'restock_sku']);
    $defaultRestockEmail = old('email', auth()->user()?->email ?? '');
    $defaultRestockSize = $selectedSize ?? ($product['sizes'][0] ?? '');
@endphp

<div
    id="restock-notify-modal"
    data-restock-modal
    data-restock-auto-open="{{ $hasRestockErrors ? 'true' : 'false' }}"
    class="fixed inset-0 z-[75] {{ $hasRestockErrors ? '' : 'hidden' }}"
    @unless ($hasRestockErrors) hidden @endunless
    role="dialog"
    aria-modal="true"
    aria-labelledby="restock-modal-title"
>
    <button
        type="button"
        data-restock-close
        class="absolute inset-0 h-full w-full cursor-default bg-ink/55 backdrop-blur-sm"
        aria-label="Tutup pengingat restock"
        tabindex="-1"
    ></button>

    <div class="absolute inset-0 flex items-end justify-center sm:items-center sm:p-6">
        <div class="restock-modal-panel relative max-h-[90svh] w-full overflow-y-auto rounded-t-3xl bg-paper p-5 shadow-2xl sm:max-h-[85svh] sm:max-w-md sm:rounded-3xl sm:p-7">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="eyebrow">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10.3 20a2 2 0 0 0 3.4 0" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        Notifikasi Restock
                    </p>
                    <h2 id="restock-modal-title" class="mt-2 font-display text-[1.55rem] leading-none tracking-[-0.02em] text-ink">
                        Ingatkan saat tersedia.
                    </h2>
                    <p class="mt-2 text-[13px] leading-relaxed text-stone">
                        Masukkan emailmu dan kami akan langsung mengabari begitu kombinasi warna & ukuran ini kembali memiliki stok.
                    </p>
                </div>

                <button type="button" data-restock-close class="icon-btn -mr-2" aria-label="Tutup pengingat restock">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                    </svg>
                </button>
            </div>

            <div class="mt-5 rounded-2xl border border-line bg-white px-4 py-3.5 text-[13px]">
                <p class="font-semibold text-ink">{{ $product['name'] }}</p>
                <p class="mt-1 text-[12px] text-stone tabular-nums">
                    Warna: <strong class="font-semibold text-ink" data-restock-modal-color>{{ $activeVariant['color'] }}</strong>
                    <span aria-hidden="true">·</span>
                    Ukuran: <strong class="font-semibold text-ink" data-restock-modal-size>{{ $defaultRestockSize }}</strong>
                </p>
            </div>

            <div
                data-restock-feedback
                class="mt-4 hidden rounded-xl border px-4 py-3 text-[12.5px] leading-relaxed"
                hidden
                role="status"
            ></div>

            <form
                action="{{ route('restock.store', $product['slug']) }}"
                method="POST"
                data-restock-form
                class="mt-5 space-y-4"
            >
                @csrf
                <input type="hidden" name="sku" value="{{ $activeVariant['sku'] }}" data-restock-sku-input>
                <input type="hidden" name="size" value="{{ $defaultRestockSize }}" data-restock-size-input>

                <div>
                    <label for="restock-email" class="form-label">Alamat email</label>
                    <input
                        id="restock-email"
                        type="email"
                        name="email"
                        maxlength="150"
                        value="{{ $defaultRestockEmail }}"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        class="form-input {{ $errors->has('email') ? 'border-wine' : '' }}"
                        required
                    >
                    <p
                        data-restock-field-error="email"
                        @class([
                            'mt-1.5 text-[12px] font-medium text-wine',
                            'hidden' => ! $errors->has('email'),
                        ])
                    >{{ $errors->first('email') }}</p>
                </div>

                <div class="flex items-center gap-2.5 border-t border-line pt-4">
                    <button
                        type="button"
                        data-restock-close
                        class="inline-flex min-h-11 items-center justify-center rounded-full border border-line px-5 text-[13px] font-medium text-ink transition hover:border-ink"
                    >
                        Tutup
                    </button>
                    <button type="submit" data-restock-submit class="btn-dark flex-1">
                        <span data-restock-submit-label>Aktifkan Pengingat</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
