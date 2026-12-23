@if (count($styleHintLooks) > 0)
    <section
        id="stylehint"
        class="scroll-mt-24 border-t border-line/70 bg-ecru/35 py-14 sm:py-20"
        aria-labelledby="stylehint-heading"
        data-product-stylehint
    >
        <div class="site-container">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow">StyleHint · Shop the Look</p>
                    <h2 id="stylehint-heading" class="mt-2.5 font-display text-[1.9rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.4rem]">
                        Inspirasi padu padan.
                    </h2>
                    <p class="mt-2.5 max-w-xl text-sm leading-relaxed text-stone">
                        Lihat bagaimana <strong class="font-semibold text-ink">{{ $product['name'] }}</strong> dikenakan dalam satu tampilan utuh—klik pin pada foto, sesuaikan ukuran tiap item, lalu beli sekaligus.
                    </p>
                </div>

                <a
                    href="{{ route('stylehint.index') }}"
                    class="group inline-flex shrink-0 items-center gap-3 self-start pb-1 text-[13px] font-medium text-stone transition-colors hover:text-ink sm:self-auto"
                >
                    Semua inspirasi StyleHint
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border border-line bg-white text-ink transition duration-300 group-hover:border-ink">
                        <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </a>
            </div>

            @if (count($styleHintLooks) > 1)
                <div class="mt-6 flex flex-wrap gap-2" role="tablist" aria-label="Pilihan tampilan StyleHint">
                    @foreach ($styleHintLooks as $index => $look)
                        <button
                            type="button"
                            role="tab"
                            data-stylehint-tab="{{ $index }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                            aria-controls="stylehint-panel-{{ $look['slug'] }}"
                            class="filter-chip border border-line bg-white {{ $loop->first ? 'is-active' : '' }}"
                        >
                            Look {{ $index + 1 }} · {{ $look['title'] }}
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="mt-6">
                @foreach ($styleHintLooks as $index => $look)
                    <div
                        id="stylehint-panel-{{ $look['slug'] }}"
                        data-stylehint-panel="{{ $index }}"
                        @unless ($loop->first) class="hidden" hidden @endunless
                    >
                        @include('storefront.partials.stylehint-shop-card', [
                            'look' => $look,
                            'currentProductSlug' => $product['slug'],
                            'freeShippingThreshold' => \App\Support\Catalog::FREE_SHIPPING_THRESHOLD,
                        ])
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
