@use('App\Support\Catalog')
@use('App\Support\LandingPage')
@extends('layouts.storefront')

@php
    $landingData = $landing ?? LandingPage::current();
    $hero = $landingData['hero'];
    $lookbook = $landingData['lookbook'];
    $palette = $landingData['palette'];
    $lookbookTiles = $landingData['lookbook_tiles'];
    $about = $landingData['about'];
    $storePoints = $about['points'];
    $highlights = $categoryHighlights ?? [];
@endphp

@section('content')
    {{-- 1. Hero Utama --}}
    <section class="pt-3 sm:pt-5" aria-labelledby="hero-heading">
        <div class="site-container">
            <div class="hero-stage relative h-[58svh] min-h-[440px] max-h-[580px] overflow-hidden rounded-xl bg-ecru lg:h-[min(66svh,590px)]">
                <img
                    src="{{ $hero['image_url'] }}"
                    alt="{{ $hero['image_alt'] }}"
                    width="1200"
                    height="1500"
                    fetchpriority="high"
                    class="hero-media-settle absolute inset-0 h-full w-full object-cover {{ $hero['image_position'] }}"
                >
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/20 to-ink/15" aria-hidden="true"></div>

                <div class="absolute inset-0 flex flex-col justify-between p-5 sm:p-8 lg:p-10">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="hero-stagger-1 text-[11px] font-semibold uppercase tracking-label text-paper/90">
                            {{ $hero['eyebrow'] }}
                        </p>
                        @if (count($saleProducts))
                            <a
                                href="#promo"
                                class="hero-stagger-1 inline-flex items-center gap-1.5 rounded-full bg-wine px-3 py-1 text-[10.5px] font-semibold uppercase tracking-label text-paper transition hover:bg-wine-dark"
                            >
                                <span>Promo &amp; Diskon Aktif</span>
                                <span aria-hidden="true">↓</span>
                            </a>
                        @endif
                    </div>

                    <div>
                        <div class="hero-stagger-2 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
                            <p class="max-w-sm text-[14px] leading-relaxed text-paper/90 sm:text-[15px]">
                                {{ $hero['description'] }}
                            </p>

                            <div class="flex flex-wrap items-center gap-3 self-start sm:self-auto">
                                <a href="{{ $hero['primary_cta_url'] }}" class="btn-light transition duration-200 hover:-translate-y-0.5">
                                    {{ $hero['primary_cta_label'] }}
                                </a>
                                @if ($hero['secondary_cta_label'] !== '' && $hero['secondary_cta_url'] !== '')
                                    <a href="{{ $hero['secondary_cta_url'] }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-paper/55 bg-ink/40 px-5 py-3 text-[13px] font-semibold text-paper backdrop-blur-xs transition duration-200 hover:-translate-y-0.5 hover:bg-paper hover:text-ink">
                                        {{ $hero['secondary_cta_label'] }}
                                    </a>
                                @endif
                            </div>
                        </div>

                        <h1
                            id="hero-heading"
                            class="hero-stagger-3 mt-5 font-display text-[clamp(3rem,14vw,4.5rem)] uppercase leading-[0.86] tracking-[-0.04em] text-paper sm:mt-6 sm:text-[clamp(4.2rem,9.5vw,7.5rem)]"
                        >
                            @foreach ($hero['title_lines'] as $line)
                                <span class="block sm:inline">{{ $line }}</span>
                            @endforeach
                        </h1>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Pemberitahuan Diskon / Limited Offer (ala Uniqlo) --}}
    @if (count($saleProducts))
        @php
            $sale = $saleProducts[0];
        @endphp

        <section id="promo" class="scroll-mt-24 pt-8 sm:pt-10" aria-labelledby="promo-heading">
            <div class="site-container">
                <div data-reveal-block class="overflow-hidden rounded-md border border-line bg-white">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-ecru/60 px-5 py-2.5 sm:px-7">
                        <span class="text-[11px] font-semibold uppercase tracking-label text-wine">
                            Limited Offer · Pemberitahuan Diskon
                        </span>
                        <a href="{{ route('catalog.index', ['koleksi' => 'diskon']) }}" class="text-[11.5px] font-semibold text-ink underline decoration-line underline-offset-4 hover:text-wine">
                            Lihat semua promo →
                        </a>
                    </div>

                    <div class="grid lg:grid-cols-12">
                        <a href="{{ route('products.show', $sale['slug']) }}" class="group relative block bg-mist lg:col-span-5">
                            <img
                                src="{{ asset($sale['image']) }}"
                                alt="{{ $sale['name'] }}"
                                width="700"
                                height="900"
                                loading="lazy"
                                class="aspect-[4/3] w-full object-cover transition duration-500 ease-out group-hover:scale-[1.02] lg:aspect-auto lg:h-full lg:max-h-[380px]"
                            >
                            @if ($sale['badge'])
                                <span class="pointer-events-none absolute left-3.5 top-3.5 rounded-sm bg-wine px-2.5 py-1 text-[10.5px] font-semibold uppercase tracking-label text-paper tabular-nums">
                                    {{ $sale['badge'] }}
                                </span>
                            @endif
                        </a>

                        <div class="flex flex-col justify-center p-6 sm:p-8 lg:col-span-7 lg:p-10">
                            <p class="eyebrow">Promo Minggu Ini</p>
                            <h2 id="promo-heading" class="mt-1.5 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.2rem]">
                                {{ $sale['name'] }}
                            </h2>

                            @if (! empty($sale['limited_offer_ends_at']))
                                <div class="mt-3">
                                    <x-limited-offer-countdown :ends-at="$sale['limited_offer_ends_at']" />
                                </div>
                            @endif

                            <p class="mt-3.5 max-w-lg text-sm leading-relaxed text-stone">
                                {{ $sale['description'] }}
                            </p>

                            <div class="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <span class="text-[1.45rem] font-semibold text-wine tabular-nums">
                                    {{ Catalog::rupiah($sale['price']) }}
                                </span>
                                @if ($sale['compare_price'])
                                    <span class="text-[13px] text-stone line-through tabular-nums">
                                        {{ Catalog::rupiah($sale['compare_price']) }}
                                    </span>
                                    <span class="rounded-sm bg-wine/10 px-2 py-0.5 text-[11px] font-semibold text-wine tabular-nums">
                                        Hemat {{ Catalog::rupiah($sale['compare_price'] - $sale['price']) }}
                                    </span>
                                @endif
                            </div>

                            <div class="mt-5 flex flex-wrap gap-3">
                                <a href="{{ route('products.show', $sale['slug']) }}" class="btn-dark">
                                    Beli Harga Promo
                                </a>
                                <a href="{{ route('catalog.index', ['koleksi' => 'diskon']) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-line px-5 py-3 text-[13px] font-semibold text-ink transition-colors duration-200 hover:border-ink">
                                    Semua Diskon
                                </a>
                            </div>

                            @if (count($saleProducts) > 1)
                                <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-4">
                                    @foreach (array_slice($saleProducts, 1) as $otherSale)
                                        <a href="{{ route('products.show', $otherSale['slug']) }}" class="rounded-md border border-line px-3 py-1.5 text-[12px] font-medium text-stone transition hover:border-ink hover:text-ink">
                                            {{ $otherSale['name'] }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- 3. Belanja per Kategori --}}
    <section id="kategori" class="scroll-mt-24 py-10 sm:py-14" aria-labelledby="kategori-heading">
        <div class="site-container">
            <div data-reveal-block class="flex items-end justify-between gap-6">
                <div>
                    <p class="eyebrow">Kategori</p>
                    <h2 id="kategori-heading" class="mt-1.5 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.15rem]">
                        Belanja per Kategori
                    </h2>
                </div>

                <a href="{{ route('catalog.index') }}" class="hidden shrink-0 items-center gap-1.5 text-[13px] font-semibold text-ink underline decoration-line underline-offset-4 transition-colors hover:text-wine sm:inline-flex">
                    Lihat semua →
                </a>
            </div>

            <div data-reveal-stagger class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:grid-cols-4 sm:gap-5 lg:gap-6">
                @foreach ($categories as $category)
                    <a
                        href="{{ route('catalog.index', ['kategori' => $category['filter']]) }}"
                        data-stagger-item
                        class="group block"
                    >
                        <div class="aspect-[4/5] overflow-hidden rounded-md bg-ecru">
                            <img
                                src="{{ asset($category['image']) }}"
                                alt="Koleksi {{ $category['name'] }} B&V"
                                width="720"
                                height="920"
                                loading="lazy"
                                class="h-full w-full object-cover {{ $category['position'] }} transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.035]"
                            >
                        </div>
                        <div class="mt-3 flex items-baseline justify-between gap-2">
                            <span class="font-display text-[16px] font-bold leading-none text-ink transition-colors group-hover:text-wine sm:text-lg">
                                {{ $category['name'] }}
                            </span>
                            <span class="text-[11.5px] text-stone tabular-nums">
                                {{ $filterCounts->get($category['filter'], 0) }} produk
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 4. Produk Baru --}}
    <section id="baru" class="scroll-mt-24 border-y border-line/80 bg-white py-10 sm:py-14" aria-labelledby="baru-heading">
        <div class="site-container">
            <div data-reveal-block class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow">Koleksi Baru</p>
                    <h2 id="baru-heading" class="mt-1.5 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.15rem]">
                        Baru Masuk
                    </h2>
                    <p class="mt-1.5 max-w-md text-sm leading-relaxed text-stone">
                        Potongan terbaru yang baru tiba di koleksi B&amp;V.
                    </p>
                </div>

                <a href="{{ route('catalog.index', ['koleksi' => 'baru']) }}" class="inline-flex shrink-0 items-center gap-1.5 self-start text-[13px] font-semibold text-ink underline decoration-line underline-offset-4 transition-colors hover:text-wine sm:self-auto">
                    Lihat semua produk baru →
                </a>
            </div>

            <div data-catalog-grid class="mt-6 grid grid-cols-2 gap-x-3 gap-y-8 sm:mt-8 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($newArrivals as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. Produk Unggulan dari Setiap Kategori (Tab Interaktif ala Uniqlo) --}}
    <section id="andalan" data-category-highlights class="scroll-mt-24 py-10 sm:py-14" aria-labelledby="andalan-heading">
        <div class="site-container">
            <div data-reveal-block class="flex flex-col gap-4 border-b border-line pb-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="eyebrow">Pilihan Unggulan</p>
                    <h2 id="andalan-heading" class="mt-1.5 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.15rem]">
                        Paling Banyak Dicari
                    </h2>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto" role="tablist" aria-label="Unggulan per kategori">
                        <button
                            type="button"
                            role="tab"
                            aria-selected="true"
                            data-highlight-tab="semua"
                            data-highlight-link="{{ route('catalog.index') }}"
                            data-highlight-link-label="Lihat semua produk →"
                            class="filter-chip is-active border border-ink bg-ink text-paper"
                        >
                            Semua Unggulan
                        </button>
                        @foreach ($highlights as $catSlug => $catGroup)
                            <button
                                type="button"
                                role="tab"
                                aria-selected="false"
                                data-highlight-tab="{{ $catSlug }}"
                                data-highlight-link="{{ $catGroup['url'] }}"
                                data-highlight-link-label="Lihat semua {{ $catGroup['name'] }} →"
                                class="filter-chip border border-line bg-white"
                            >
                                {{ $catGroup['name'] }}
                            </button>
                        @endforeach
                    </div>

                    <a
                        href="{{ route('catalog.index') }}"
                        data-highlight-more-link
                        class="hidden shrink-0 items-center gap-1.5 text-[13px] font-semibold text-ink underline decoration-line underline-offset-4 transition-colors hover:text-wine sm:inline-flex"
                    >
                        Lihat semua produk →
                    </a>
                </div>
            </div>

            {{-- Panel Default: Semua Unggulan --}}
            <div data-highlight-panel="semua" data-catalog-grid class="mt-7 grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($featuredProducts as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>

            {{-- Panel per Kategori (Wanita / Pria / Anak / Aksesori) --}}
            @foreach ($highlights as $catSlug => $catGroup)
                <div
                    data-highlight-panel="{{ $catSlug }}"
                    hidden
                    class="mt-7 hidden grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6"
                >
                    @foreach ($catGroup['products'] as $product)
                        @include('storefront.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    {{-- 6. Ringkasan Lookbook, Palet & Pintasan Studio Try the Look --}}
    @include('storefront.partials.recently-viewed', ['viewedProducts' => $recentlyViewedProducts])
    <section id="lookbook" class="scroll-mt-24 border-t border-line/80 bg-white py-10 sm:py-12" aria-labelledby="lookbook-heading">
        <div class="site-container">
            <div data-reveal-block class="grid items-center gap-8 lg:grid-cols-12 lg:gap-10">
                <div class="lg:col-span-5">
                    <p class="eyebrow">{{ $lookbook['eyebrow'] }}</p>
                    <h2 id="lookbook-heading" class="mt-1.5 font-display text-[1.65rem] leading-[1.06] tracking-[-0.025em] text-ink sm:text-[2rem]">
                        {{ $lookbook['title'] }}
                    </h2>
                    <p class="mt-2.5 max-w-md text-[13.5px] leading-relaxed text-stone">
                        {{ $lookbook['description'] }}
                    </p>

                    @if (count($palette))
                        <div class="mt-5 border-t border-line pt-4">
                            <p class="text-[10.5px] font-semibold uppercase tracking-label text-stone">{{ $lookbook['palette_label'] }}</p>
                            <ul class="mt-2 flex flex-wrap items-center gap-2">
                                @foreach ($palette as $color)
                                    <li class="inline-flex items-center gap-2 rounded-full border border-line bg-paper px-3 py-1">
                                        <span
                                            class="h-3 w-3 rounded-full ring-1 ring-ink/15"
                                            style="background-color: {{ $color['hex'] }}"
                                            aria-hidden="true"
                                        ></span>
                                        <span class="text-[12px] font-medium text-ink">{{ $color['name'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($lookbook['callout_eyebrow'] !== '' || $lookbook['callout_text'] !== '')
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-line bg-paper/70 px-4 py-3.5">
                            <div class="min-w-0 flex-1">
                                @if ($lookbook['callout_eyebrow'] !== '')
                                    <p class="text-[10.5px] font-semibold uppercase tracking-label text-wine">{{ $lookbook['callout_eyebrow'] }}</p>
                                @endif
                                @if ($lookbook['callout_text'] !== '')
                                    <p class="mt-0.5 text-[12.5px] leading-snug text-stone">
                                        {{ $lookbook['callout_text'] }}
                                    </p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($lookbook['callout_cta_label'] !== '' && $lookbook['callout_cta_url'] !== '')
                                    <a href="{{ $lookbook['callout_cta_url'] }}" class="btn-dark shrink-0 px-4 py-2 text-[12px]">
                                        {{ $lookbook['callout_cta_label'] }}
                                    </a>
                                @endif
                                <a href="{{ route('try-look') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-md border border-line bg-white px-3.5 py-2 text-[12px] font-semibold text-ink transition hover:border-ink">
                                    Try the Look →
                                </a>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:col-span-7 lg:grid-cols-2 xl:grid-cols-4">
                    @foreach ($lookbookTiles as $tile)
                        <a
                            href="{{ $tile['href'] }}"
                            class="group relative block h-40 overflow-hidden rounded-lg bg-ecru sm:h-48 lg:h-52"
                        >
                            <img
                                src="{{ $tile['image_url'] }}"
                                alt="Lookbook {{ $tile['name'] }} B&V"
                                width="480"
                                height="360"
                                loading="lazy"
                                class="absolute inset-0 h-full w-full object-cover {{ $tile['position'] }} transition duration-500 ease-out group-hover:scale-[1.04]"
                            >
                            <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/80 via-ink/15 to-transparent" aria-hidden="true"></span>

                            <span class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 p-3 text-paper">
                                <span class="min-w-0">
                                    <span class="block truncate text-[9.5px] font-semibold uppercase tracking-label text-paper/75">{{ $tile['eyebrow'] }}</span>
                                    <span class="mt-0.5 block truncate font-display text-base font-bold leading-tight">{{ $tile['name'] }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-semibold text-paper/90 transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true">→</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- 7. Tentang B&V --}}
    <section id="tentang" class="scroll-mt-24 border-t border-line/80 bg-ecru/45 py-10 sm:py-14" aria-labelledby="tentang-heading">
        <div class="site-container">
            <div data-reveal-block class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="lg:col-span-5">
                    <p class="eyebrow">{{ $about['eyebrow'] }}</p>
                    <h2 id="tentang-heading" class="mt-2 font-display text-[1.75rem] leading-[1.08] tracking-[-0.025em] text-ink sm:text-[2.25rem]">
                        {{ $about['title'] }}
                    </h2>
                    <p class="mt-4 max-w-md text-[15px] leading-relaxed text-stone">
                        {{ $about['description'] }}
                    </p>
                </div>

                <div class="lg:col-span-6 lg:col-start-7">
                    <dl class="divide-y divide-line border-y border-line">
                        @foreach ($storePoints as $point)
                            <div class="py-4 sm:py-5">
                                <dt class="text-sm font-semibold text-ink sm:text-[15px]">{{ $point['title'] }}</dt>
                                <dd class="mt-1.5 text-sm leading-relaxed text-stone">{{ $point['text'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </div>
    </section>
@endsection
