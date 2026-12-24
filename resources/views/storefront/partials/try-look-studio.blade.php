@php
    $looksCollection = array_values($looks ?? []);
    $looksPayload = array_map(function (array $look, int $idx): array {
        return [
            'index' => $idx,
            'number' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
            'slug' => $look['slug'],
            'title' => $look['title'],
            'category_label' => $look['category_label'],
            'stylist_name' => $look['stylist_name'],
            'model_height' => $look['model_height'],
            'occasion' => $look['occasion'],
            'description' => $look['description'],
            'image_url' => $look['image_url'],
            'image_position' => $look['image_position'],
            'total_price' => $look['total_price'],
            'total_price_formatted' => $look['total_price_formatted'],
            'show_url' => route('stylehint.show', $look['slug']),
            'cart_url' => route('stylehint.cart', $look['slug']),
            'items' => array_map(function (array $item): array {
                return [
                    'role' => $item['role'],
                    'slug' => $item['slug'],
                    'name' => $item['product']['name'],
                    'price' => $item['price'],
                    'price_formatted' => $item['price_formatted'],
                    'default_sku' => $item['default_sku'],
                    'default_color' => $item['default_color'],
                    'default_image_url' => $item['default_image_url'],
                    'default_size' => $item['default_size'],
                    'sizes' => $item['product']['sizes'],
                    'is_available' => $item['is_available'],
                    'x' => $item['x'],
                    'y' => $item['y'],
                    'product_url' => route('products.show', ['slug' => $item['slug'], 'warna' => $item['default_sku']]),
                    'variant_map' => $item['variant_map'],
                ];
            }, $look['items']),
        ];
    }, $looksCollection, array_keys($looksCollection));

    $studioId = $studioId ?? 'try-look-studio';
    $initialIndex = min(2, max(0, count($looksPayload) - 1));
@endphp

@if (count($looksPayload) > 0)
    <section
        id="{{ $studioId }}"
        data-try-look-studio
        data-initial-index="{{ $initialIndex }}"
        data-cart-show-url="{{ route('cart.show') }}"
        class="try-look-studio relative overflow-hidden border-y border-line/70 bg-[#ebebea] py-8 sm:py-12"
        aria-labelledby="{{ $studioId }}-heading"
    >
        <script type="application/json" data-try-look-data>@json($looksPayload)</script>

        {{-- Seamless Studio Lighting Wash --}}
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_75%_65%_at_50%_48%,rgba(255,255,255,0.55)_0%,rgba(235,235,234,0.1)_65%,rgba(218,217,214,0.45)_100%)]" aria-hidden="true"></div>

        <div class="site-container relative z-10">
            {{-- Top Studio Header (Carousel Mode) --}}
            <div data-tl-carousel-header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="{{ $studioId }}-heading" class="font-display text-[2rem] leading-[0.98] tracking-[-0.035em] text-ink sm:text-[2.85rem]">
                        Try the Look.
                    </h2>
                    <p class="mt-1.5 text-[13px] leading-relaxed text-stone">
                        {{ count($looksPayload) }} gaya terkurasi dari kepala hingga kaki. Klik model atau geser untuk melihat detail item.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        data-tl-open-active
                        class="btn-dark px-5 py-2.5 text-[12px]"
                    >
                        Lihat Look <span data-tl-active-number>{{ str_pad((string) ($initialIndex + 1), 2, '0', STR_PAD_LEFT) }}</span> →
                    </button>
                    @if (! request()->routeIs('try-look'))
                        <a
                            href="{{ route('try-look') }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-md border border-ink/15 bg-white/80 px-4 py-2 text-[12px] font-semibold text-ink backdrop-blur-sm transition hover:border-ink hover:bg-white"
                        >
                            Full Studio
                        </a>
                    @endif
                </div>
            </div>

            {{-- MODE 1: Seamless 3D Runway Studio Carousel --}}
            <div data-tl-carousel-stage class="relative mt-4 sm:mt-6">
                <div
                    class="arc-orbit-ring pointer-events-none absolute left-1/2 top-[76%] h-[320px] w-[320px] sm:h-[440px] sm:w-[440px] lg:h-[520px] lg:w-[520px]"
                    aria-hidden="true"
                >
                    <div class="arc-orbit-ring-spin h-full w-full rounded-full border border-dashed border-ink/12"></div>
                </div>

                <div
                    data-tl-track
                    class="tl-track-3d relative mx-auto h-[400px] w-full sm:h-[490px] lg:h-[540px]"
                    role="region"
                    aria-roledescription="carousel"
                    aria-label="Try the Look interactive carousel"
                >
                    @foreach ($looksPayload as $idx => $look)
                        <button
                            type="button"
                            data-tl-slide="{{ $idx }}"
                            aria-label="Look {{ $look['number'] }}: {{ $look['title'] }}"
                            class="tl-slide group absolute left-1/2 top-1/2 cursor-pointer select-none border-0 bg-transparent p-0 focus:outline-none {{ $idx === $initialIndex ? 'is-center' : '' }}"
                        >
                            <div data-tl-3d-inner class="tl-slide-3d-inner tl-slide-frame relative h-[380px] w-[260px] sm:h-[465px] sm:w-[325px] lg:h-[515px] lg:w-[365px]">
                                <span
                                    data-tl-shadow
                                    class="tl-floor-shadow pointer-events-none absolute bottom-1 left-1/2 h-7 w-[58%] rounded-full bg-ink/20 blur-xl"
                                    aria-hidden="true"
                                ></span>
                                <div class="tl-slide-3d-media tl-slide-3d-float h-full w-full">
                                    <img
                                        src="{{ $look['image_url'] }}"
                                        alt="{{ $look['title'] }}"
                                        width="720"
                                        height="900"
                                        loading="lazy"
                                        class="h-full w-full object-contain object-center drop-shadow-[0_24px_30px_rgba(20,19,18,0.18)] [mask-image:radial-gradient(ellipse_78%_92%_at_50%_50%,#000_72%,transparent_100%)]"
                                    >
                                </div>
                            </div>
                        </button>
                    @endforeach

                    {{-- Floating Circular VIEW Badge (centered over active model) --}}
                    <div
                        data-tl-view-cursor
                        class="tl-view-pill pointer-events-none absolute left-1/2 top-1/2 z-30 flex h-14 w-14 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border border-ink/10 bg-white/95 text-[10px] font-bold uppercase tracking-[0.16em] text-ink shadow-[0_14px_35px_-10px_rgba(20,19,18,0.28)] backdrop-blur-sm transition-[left,top,opacity,transform] duration-200 ease-out sm:h-16 sm:w-16"
                        aria-hidden="true"
                    >
                        VIEW
                    </div>
                </div>
            </div>

            {{-- MODE 2: Focused Detail + Hotspot Pins + "In this look" Sidebar --}}
            <div
                data-tl-detail-stage
                hidden
                class="tl-detail-stage mt-2 hidden rounded-2xl border border-ink/10 bg-white/95 p-4 shadow-[0_32px_90px_-38px_rgba(20,19,18,0.25)] backdrop-blur sm:p-6 lg:p-8"
            >
                <div class="grid gap-6 lg:grid-cols-12 lg:gap-8">
                    {{-- Left/Center: Full-Body Studio Stage + Hotspot Dots --}}
                    <div class="flex flex-col lg:col-span-7">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-[10.5px] font-semibold uppercase tracking-label text-stone" data-tl-detail-eyebrow>
                                    LOOK 03
                                </p>
                                <h3 class="mt-1 font-display text-[1.45rem] leading-tight tracking-[-0.025em] text-ink sm:text-[1.85rem]" data-tl-detail-title>
                                    Effortless Denim Day
                                </h3>
                            </div>

                            <button
                                type="button"
                                data-tl-close-detail
                                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-line bg-paper text-ink transition hover:border-ink hover:bg-ecru"
                                aria-label="Kembali ke tampilan carousel Try the Look"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                                </svg>
                            </button>
                        </div>

                        <div
                            data-tl-detail-3d-stage
                            class="tl-detail-3d-stage relative mx-auto mt-3 aspect-[4/5] w-full max-w-[430px] rounded-xl bg-[#ebebea]"
                        >
                            <div data-tl-detail-3d-card class="tl-detail-3d-card relative h-full w-full overflow-visible rounded-xl">
                                <img
                                    src="{{ $looksPayload[$initialIndex]['image_url'] }}"
                                    alt="{{ $looksPayload[$initialIndex]['title'] }}"
                                    data-tl-detail-img
                                    class="h-full w-full rounded-xl object-contain object-center shadow-[0_22px_50px_-24px_rgba(20,19,18,0.28)] transition duration-500"
                                >

                                {{-- Dynamic 3D Floating Hotspot Pins Container --}}
                                <div data-tl-pins class="tl-detail-pins-3d absolute inset-0"></div>

                                <div class="pointer-events-none absolute inset-x-4 bottom-3 flex items-center justify-between gap-3" style="transform: translateZ(32px);">
                                    <span class="rounded-full bg-ink/80 px-3 py-1 text-[9.5px] font-semibold uppercase tracking-[0.14em] text-paper backdrop-blur-sm">
                                        Tap a dot to shop the piece
                                    </span>
                                    <span class="rounded-full bg-white/90 px-2.5 py-1 text-[10.5px] font-medium text-ink shadow-xs" data-tl-detail-model>
                                        Model · 166 cm
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Right: "In this look" Sidebar --}}
                    <div class="flex flex-col justify-between border-t border-line pt-5 lg:col-span-5 lg:border-l lg:border-t-0 lg:pl-8 lg:pt-0">
                        <div>
                            <div class="flex items-baseline justify-between gap-3 border-b border-line pb-3.5">
                                <h4 class="font-display text-lg text-ink">In this look</h4>
                                <span class="text-[12px] font-medium text-stone tabular-nums" data-tl-detail-count>3 items</span>
                            </div>

                            <p class="mt-3 text-[12.5px] leading-relaxed text-stone" data-tl-detail-desc></p>

                            <div data-tl-items-list class="mt-4 space-y-2.5"></div>
                        </div>

                        <div class="mt-5 border-t border-line pt-4">
                            <div class="flex items-baseline justify-between gap-3">
                                <div>
                                    <span class="block text-[10.5px] font-semibold uppercase tracking-label text-stone">Complete the look</span>
                                    <span class="mt-0.5 block font-display text-xl text-ink tabular-nums" data-tl-detail-total>Rp 0</span>
                                </div>
                                <a href="#" data-tl-detail-page-link class="text-[12px] font-semibold text-stone underline decoration-line underline-offset-4 transition hover:text-ink">
                                    Halaman Look →
                                </a>
                            </div>

                            <div data-tl-feedback class="mt-3 hidden rounded-lg border px-3.5 py-2.5 text-[12.5px] font-medium" role="status"></div>

                            <button
                                type="button"
                                data-tl-add-all
                                class="btn-dark mt-3.5 w-full justify-between px-5 py-3.5 text-[13px]"
                            >
                                <span>Add All to Bag</span>
                                <span data-tl-add-all-price class="tabular-nums">Rp 0</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Bottom Minimalist Pagination Bar --}}
            <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-ink/10 pt-4">
                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        data-tl-prev
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-ink/15 bg-white/80 text-ink transition hover:border-ink hover:bg-white"
                        aria-label="Look sebelumnya"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M15 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        data-tl-next
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-ink/15 bg-white/80 text-ink transition hover:border-ink hover:bg-white"
                        aria-label="Look berikutnya"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div class="ml-2 flex flex-wrap items-center gap-1" role="tablist" aria-label="Pilih Look">
                        @foreach ($looksPayload as $idx => $look)
                            <button
                                type="button"
                                data-tl-dot="{{ $idx }}"
                                role="tab"
                                aria-selected="{{ $idx === $initialIndex ? 'true' : 'false' }}"
                                class="tl-dot inline-flex h-8 min-w-8 items-center justify-center rounded-full px-2 text-[11px] font-semibold tabular-nums transition {{ $idx === $initialIndex ? 'bg-ink text-paper' : 'text-stone hover:bg-white/80 hover:text-ink' }}"
                            >
                                {{ $look['number'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center gap-3 text-[12.5px]">
                    <span class="font-semibold text-ink" data-tl-footer-title>
                        {{ $looksPayload[$initialIndex]['number'] }} · {{ $looksPayload[$initialIndex]['title'] }}
                    </span>
                    <span class="hidden text-stone sm:inline" data-tl-footer-meta>
                        {{ $looksPayload[$initialIndex]['stylist_name'] }} · {{ $looksPayload[$initialIndex]['total_price_formatted'] }}
                    </span>
                </div>
            </div>
        </div>
    </section>
@endif
