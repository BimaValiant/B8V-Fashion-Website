<div
    id="product-gallery-lightbox"
    data-gallery-lightbox
    class="fixed inset-0 z-[80] hidden"
    hidden
    role="dialog"
    aria-modal="true"
    aria-labelledby="gallery-lightbox-title"
>
    <button
        type="button"
        data-gallery-zoom-close
        class="absolute inset-0 h-full w-full cursor-default bg-ink/85 backdrop-blur-md"
        aria-label="Tutup tampilan perbesar"
        tabindex="-1"
    ></button>

    <div class="relative z-10 flex h-full flex-col justify-between p-4 sm:p-6 lg:p-8 pointer-events-none">
        <div class="mx-auto flex w-full max-w-4xl items-center justify-between gap-4 text-paper pointer-events-auto">
            <div>
                <p class="text-[10.5px] font-semibold uppercase tracking-label text-paper/70" data-lightbox-meta>
                    <span data-lightbox-counter>{{ $activeShotIndex + 1 }} / {{ count($activeGallery) }}</span>
                    ·
                    <span data-lightbox-angle>{{ $activeShot['label'] }}</span>
                </p>
                <h2 id="gallery-lightbox-title" class="mt-1 font-display text-lg text-paper sm:text-xl">
                    {{ $product['name'] }} · <span data-lightbox-color>{{ $activeVariant['color'] }}</span>
                </h2>
            </div>

            <button
                type="button"
                data-gallery-zoom-close
                class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-paper/15 text-paper transition hover:bg-paper/25"
                aria-label="Tutup tampilan perbesar"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <div class="mx-auto my-auto flex w-full max-w-4xl items-center justify-center gap-3 py-3 pointer-events-auto">
            @if (count($activeGallery) > 1)
                <button
                    type="button"
                    data-gallery-prev
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-paper/15 text-paper transition hover:bg-paper/25"
                    aria-label="Foto sebelumnya"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            @endif

            <div class="relative aspect-[4/5] max-h-[72svh] overflow-hidden rounded-2xl bg-mist shadow-2xl">
                <img
                    src="{{ $activeShot['image_url'] }}"
                    alt="{{ $product['name'] }} warna {{ $activeVariant['color'] }} — {{ $activeShot['label'] }}"
                    width="700"
                    height="900"
                    data-lightbox-image
                    style="transform-origin: {{ $activeShot['origin'] }}; transform: scale({{ $activeShot['scale'] }});"
                    class="h-full w-full object-cover transition-transform duration-300 ease-out"
                >
            </div>

            @if (count($activeGallery) > 1)
                <button
                    type="button"
                    data-gallery-next
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-paper/15 text-paper transition hover:bg-paper/25"
                    aria-label="Foto berikutnya"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            @endif
        </div>

        <div class="mx-auto w-full max-w-2xl text-center text-paper pointer-events-auto">
            <p class="text-[13px] leading-relaxed text-paper/90" data-lightbox-caption>
                {{ $activeShot['caption'] }}
            </p>
            <p class="mt-1 text-[11.5px] text-paper/65">
                {{ $product['model_info']['summary'] }}
            </p>
        </div>
    </div>
</div>
