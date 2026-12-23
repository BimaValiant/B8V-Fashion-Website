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
                    <h2 id="stylehint-heading" class="mt-2 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.25rem]">
                        Inspirasi Padu Padan
                    </h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-stone">
                        Lihat bagaimana <strong class="font-semibold text-ink">{{ $product['name'] }}</strong> dipakai dalam satu tampilan. Klik pin pada foto untuk memilih ukuran tiap item.
                    </p>
                </div>

                <a
                    href="{{ route('stylehint.index') }}"
                    class="inline-flex shrink-0 items-center gap-1.5 self-start text-[13px] font-semibold text-ink underline decoration-line underline-offset-4 transition-colors hover:text-wine sm:self-auto"
                >
                    Semua inspirasi StyleHint →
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
