@php
    $arcItems = array_values($spotlightProducts ?? []);
    $arcInitial = min(2, max(0, count($arcItems) - 1));
    $arcId = $arcId ?? 'arc-piece-showcase';
@endphp

@if (count($arcItems) > 0)
    <section
        id="{{ $arcId }}"
        data-arc-showcase
        data-initial-index="{{ $arcInitial }}"
        data-cart-add-url="{{ route('cart.add') }}"
        data-cart-show-url="{{ route('cart.show') }}"
        class="arc-showcase relative overflow-hidden bg-[#f7f6f3] py-10 sm:py-14 lg:py-16"
        aria-labelledby="{{ $arcId }}-heading"
    >
        <script type="application/json" data-arc-data>@json($arcItems)</script>

        <div class="site-container">
            {{-- Top Numbered Strip + Shop CTA --}}
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line pb-4">
                <div class="flex flex-wrap items-center gap-1 sm:gap-1.5">
                    @foreach ($arcItems as $idx => $item)
                        @php $num = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT); @endphp
                        <button
                            type="button"
                            data-arc-tab="{{ $idx }}"
                            class="arc-tab inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-semibold tabular-nums transition {{ $idx === $arcInitial ? 'bg-ink text-paper' : 'text-stone hover:bg-white hover:text-ink' }}"
                        >
                            <span>{{ $num }}</span>
                            <span class="arc-tab-name hidden max-w-[150px] truncate {{ $idx === $arcInitial ? 'sm:inline' : '' }}">
                                {{ $item['name'] }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        data-arc-mode-toggle
                        class="inline-flex min-h-9 items-center justify-center rounded-full border border-line bg-white px-4 py-1.5 text-[11.5px] font-semibold text-ink transition hover:border-ink"
                    >
                        <span data-arc-mode-label>Quick-Buy View</span>
                    </button>
                    <a
                        href="{{ route('catalog.index') }}"
                        class="btn-dark min-h-9 rounded-full px-4 py-1.5 text-[11.5px]"
                    >
                        SHOP COLLECTION →
                    </a>
                </div>
            </div>

            {{-- MODE A: Full-Width Open Diagonal 3D Arc Canvas --}}
            <div data-arc-stage class="relative mt-4">
                <div class="relative overflow-hidden rounded-2xl border border-ink/8 bg-[radial-gradient(ellipse_75%_72%_at_52%_44%,#ffffff_0%,#f4f3ef_58%,#e7e3dc_100%)] shadow-[0_26px_70px_-38px_rgba(20,19,18,0.22)]">
                    {{-- Subtle 3D Studio Orbital Pedestal & Ambient Depth --}}
                    <div
                        class="arc-orbit-ring pointer-events-none absolute left-1/2 top-[68%] h-[340px] w-[340px] sm:h-[460px] sm:w-[460px] lg:h-[540px] lg:w-[540px]"
                        aria-hidden="true"
                    >
                        <div class="arc-orbit-ring-spin h-full w-full rounded-full border border-dashed border-ink/12"></div>
                    </div>
                    <div
                        class="pointer-events-none absolute left-1/2 top-[44%] h-64 w-64 -translate-x-1/2 -translate-y-1/2 rounded-full bg-[radial-gradient(circle,rgba(255,255,255,0.95)_0%,rgba(255,255,255,0)_72%)] blur-xl sm:h-80 sm:w-80"
                        aria-hidden="true"
                    ></div>

                    <div class="pointer-events-none absolute right-4 top-4 z-20 hidden items-center gap-2 rounded-full border border-ink/10 bg-white/80 px-3 py-1.5 text-[10.5px] font-semibold uppercase tracking-label text-stone backdrop-blur-md sm:inline-flex">
                        <span class="h-1.5 w-1.5 rounded-full bg-wine" aria-hidden="true"></span>
                        <span>3D Studio · Geser atau arahkan kursor</span>
                    </div>

                    {{-- Diagonal Floating 3D Cutout Track (no overflow-hidden here so CSS 3D depth stays intact) --}}
                    <div
                        data-arc-track
                        class="arc-track-3d relative h-[430px] w-full sm:h-[510px] lg:h-[560px]"
                    >
                        @foreach ($arcItems as $idx => $item)
                            @php $isCutout = ! empty($item['is_cutout']); @endphp
                            <button
                                type="button"
                                data-arc-card="{{ $idx }}"
                                aria-label="Pilih {{ $item['name'] }}"
                                class="arc-card group absolute left-1/2 top-1/2 cursor-pointer select-none border-0 bg-transparent p-0 focus:outline-none {{ $idx === $arcInitial ? 'is-center' : '' }}"
                            >
                                @if ($isCutout)
                                    <div data-arc-3d-inner class="arc-card-3d-inner relative flex h-[220px] w-[185px] items-center justify-center sm:h-[285px] sm:w-[240px] lg:h-[330px] lg:w-[275px]">
                                        <span
                                            class="arc-card-3d-backdrop pointer-events-none absolute inset-4 rounded-3xl border border-ink/8 bg-white/45 shadow-[0_28px_50px_-24px_rgba(20,19,18,0.18)] backdrop-blur-xs transition-opacity duration-300 group-[.is-center]:opacity-100 opacity-55"
                                            aria-hidden="true"
                                        ></span>
                                        <span
                                            data-arc-shadow
                                            class="arc-floor-shadow pointer-events-none absolute -bottom-2 left-1/2 h-6 w-[62%] rounded-full bg-ink/25 blur-lg"
                                            aria-hidden="true"
                                        ></span>
                                        <div class="arc-card-3d-media arc-card-3d-float h-full w-full">
                                            <img
                                                src="{{ $item['image_url'] }}"
                                                alt="{{ $item['name'] }}"
                                                width="840"
                                                height="1000"
                                                loading="lazy"
                                                class="relative z-10 h-full w-full object-contain drop-shadow-[0_28px_32px_rgba(20,19,18,0.3)] transition duration-500 group-hover:scale-[1.04]"
                                            >
                                        </div>
                                    </div>
                                @else
                                    <div data-arc-3d-inner class="arc-card-3d-inner relative h-[210px] w-[165px] rounded-2xl border border-white/90 bg-white p-2 shadow-[0_24px_55px_-22px_rgba(20,19,18,0.35)] sm:h-[260px] sm:w-[205px] lg:h-[300px] lg:w-[235px]">
                                        <div class="arc-card-3d-media arc-card-3d-float h-full w-full">
                                            <img
                                                src="{{ $item['image_url'] }}"
                                                alt="{{ $item['name'] }}"
                                                width="480"
                                                height="620"
                                                loading="lazy"
                                                class="h-full w-full rounded-xl object-cover transition duration-500 group-hover:scale-[1.03]"
                                            >
                                        </div>
                                    </div>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    {{-- Bottom-Left Floating Editorial Typography --}}
                    <div class="pointer-events-none relative z-30 flex flex-col justify-between gap-5 px-5 pb-5 sm:px-8 sm:pb-8 lg:pointer-events-none lg:absolute lg:inset-x-0 lg:bottom-0 lg:flex-row lg:items-end">
                        <div class="pointer-events-auto max-w-sm">
                            <p class="eyebrow" data-arc-category>{{ $arcItems[$arcInitial]['category_label'] }}</p>
                            <h2
                                id="{{ $arcId }}-heading"
                                data-arc-title
                                class="mt-1 font-display text-[1.75rem] uppercase leading-[0.96] tracking-[-0.03em] text-ink sm:text-[2.45rem]"
                            >
                                {{ $arcItems[$arcInitial]['name'] }}
                            </h2>
                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                <span class="text-[15px] font-semibold text-ink tabular-nums" data-arc-price>
                                    {{ $arcItems[$arcInitial]['price_formatted'] }}
                                </span>
                                <span class="text-line" aria-hidden="true">·</span>
                                <button
                                    type="button"
                                    data-arc-open-detail
                                    class="text-[12.5px] font-semibold text-ink underline decoration-line underline-offset-4 transition hover:text-wine"
                                >
                                    View details →
                                </button>
                            </div>
                        </div>

                        {{-- Bottom-Right Floating Quick-Buy Size Pill Matrix --}}
                        <div class="pointer-events-auto w-full rounded-xl border border-ink/10 bg-white/90 p-3.5 shadow-[0_18px_45px_-22px_rgba(20,19,18,0.28)] backdrop-blur-md sm:w-[300px]">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-semibold uppercase tracking-label text-stone">Quick Size</span>
                                <div class="flex items-center gap-1.5" data-arc-swatches></div>
                            </div>

                            <div class="mt-2.5 grid grid-cols-4 gap-1.5" data-arc-sizes></div>

                            <div data-arc-feedback class="mt-2.5 hidden rounded-lg border px-3 py-2 text-[11.5px] font-medium" role="status"></div>

                            <button
                                type="button"
                                data-arc-add-btn
                                class="btn-dark mt-2.5 min-h-10 w-full rounded-full py-2 text-[12px]"
                            >
                                Select a size
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- MODE B: Centered Split Quick-Buy Detail View --}}
            <div data-arc-detail-stage hidden class="arc-detail-stage mt-4 hidden rounded-2xl border border-line bg-white p-5 sm:p-8 lg:p-10">
                <div class="grid items-center gap-8 lg:grid-cols-12 lg:gap-12">
                    <div class="lg:col-span-6">
                        @php $initialIsCutout = ! empty($arcItems[$arcInitial]['is_cutout']); @endphp
                        <div
                            data-arc-detail-3d-stage
                            class="arc-detail-3d-stage relative mx-auto flex aspect-[4/5] max-w-[430px] items-center justify-center overflow-hidden rounded-2xl bg-[radial-gradient(circle_at_50%_42%,#ffffff_0%,#f4f3ef_65%,#eae7e1_100%)] p-6"
                        >
                            <span
                                data-arc-detail-shadow
                                class="arc-floor-shadow pointer-events-none absolute bottom-6 left-1/2 h-6 w-[56%] rounded-full bg-ink/18 blur-lg"
                                aria-hidden="true"
                            ></span>
                            <div data-arc-detail-3d-card class="arc-detail-3d-card relative z-10 flex h-full w-full items-center justify-center">
                                <img
                                    src="{{ $arcItems[$arcInitial]['image_url'] }}"
                                    alt="{{ $arcItems[$arcInitial]['name'] }}"
                                    data-arc-detail-img
                                    class="{{ $initialIsCutout ? 'h-full w-full object-contain drop-shadow-[0_26px_28px_rgba(20,19,18,0.22)] transition duration-500' : 'h-full w-full rounded-xl object-cover transition duration-500' }}"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6">
                        <p class="eyebrow" data-arc-detail-category>{{ $arcItems[$arcInitial]['category_label'] }}</p>
                        <h3 data-arc-detail-title class="mt-2 font-display text-[2.1rem] uppercase leading-[0.95] tracking-[-0.03em] text-ink sm:text-[2.85rem]">
                            {{ $arcItems[$arcInitial]['name'] }}
                        </h3>
                        <p class="mt-3 text-xl font-semibold text-ink tabular-nums" data-arc-detail-price>
                            {{ $arcItems[$arcInitial]['price_formatted'] }}
                        </p>
                        <p class="mt-3 max-w-md text-sm leading-relaxed text-stone" data-arc-detail-desc>
                            {{ $arcItems[$arcInitial]['description'] }}
                        </p>

                        <div class="mt-6">
                            <p class="text-[11px] font-semibold uppercase tracking-label text-stone">
                                Warna: <span class="text-ink" data-arc-detail-color-label></span>
                            </p>
                            <div class="mt-2.5 flex flex-wrap gap-2" data-arc-detail-swatches></div>
                        </div>

                        <div class="mt-6">
                            <p class="text-[11px] font-semibold uppercase tracking-label text-stone">Pilih Ukuran</p>
                            <div class="mt-2.5 grid max-w-md grid-cols-3 gap-2 sm:grid-cols-4" data-arc-detail-sizes></div>
                        </div>

                        <div data-arc-detail-feedback class="mt-4 hidden max-w-md rounded-lg border px-3.5 py-2.5 text-[12.5px] font-medium" role="status"></div>

                        <div class="mt-6 flex max-w-md flex-wrap items-center gap-3">
                            <button
                                type="button"
                                data-arc-detail-add-btn
                                class="btn-dark flex-1 rounded-full py-3.5 text-[13px]"
                            >
                                Select a size
                            </button>
                            <a
                                href="{{ $arcItems[$arcInitial]['url'] }}"
                                data-arc-detail-link
                                class="inline-flex min-h-11 items-center justify-center rounded-full border border-line bg-white px-5 py-3 text-[12.5px] font-semibold text-ink transition hover:border-ink"
                            >
                                Detail Produk →
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Shared Bottom Thumbnail Switcher + Counter --}}
            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-4">
                <div class="flex flex-wrap items-center gap-2" data-arc-thumbs>
                    @foreach ($arcItems as $idx => $item)
                        @php $thumbCutout = ! empty($item['is_cutout']); @endphp
                        <button
                            type="button"
                            data-arc-thumb="{{ $idx }}"
                            aria-label="Lihat {{ $item['name'] }}"
                            class="arc-thumb h-12 w-12 overflow-hidden rounded-lg border bg-white p-1 transition {{ $idx === $arcInitial ? 'border-ink ring-2 ring-ink ring-offset-2 ring-offset-[#f7f6f3]' : 'border-line opacity-65 hover:opacity-100' }}"
                        >
                            <img src="{{ $item['image_url'] }}" alt="" class="h-full w-full {{ $thumbCutout ? 'object-contain' : 'rounded-md object-cover' }}">
                        </button>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        data-arc-prev
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-line bg-white text-ink transition hover:border-ink hover:bg-ecru"
                        aria-label="Produk sebelumnya"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M15 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                    <span class="min-w-[52px] text-center text-[12px] font-semibold text-ink tabular-nums" data-arc-counter>
                        {{ str_pad((string) ($arcInitial + 1), 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) count($arcItems), 2, '0', STR_PAD_LEFT) }}
                    </span>
                    <button
                        type="button"
                        data-arc-next
                        class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-line bg-white text-ink transition hover:border-ink hover:bg-ecru"
                        aria-label="Produk berikutnya"
                    >
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M9 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </section>
@endif
