@extends('layouts.storefront')

@section('title', 'StyleHint · Inspirasi Gaya & Shop the Look — B&V')
@section('meta_description', 'Temukan inspirasi OOTD B&V ala StyleHint. Lihat setiap item yang dikenakan model, pilih ukuranmu, dan tambahkan satu outfit lengkap ke keranjang.')

@section('content')
    <div class="relative overflow-hidden border-b border-line/70 bg-gradient-to-b from-ecru/55 via-paper to-paper">
        <div
            class="pointer-events-none absolute -top-24 right-0 h-80 w-80 rounded-full bg-[radial-gradient(circle,rgba(142,31,47,0.09)_0%,rgba(142,31,47,0)_70%)]"
            aria-hidden="true"
        ></div>
        <div
            class="pointer-events-none absolute -bottom-24 left-0 h-72 w-72 rounded-full bg-[radial-gradient(circle,rgba(216,201,182,0.35)_0%,rgba(216,201,182,0)_70%)]"
            aria-hidden="true"
        ></div>

        <section class="site-container relative py-8 sm:py-12" aria-labelledby="stylehint-page-heading">
            <nav aria-label="Breadcrumb" class="inline-flex flex-wrap items-center gap-2 rounded-full border border-line/80 bg-white/80 px-3.5 py-1.5 text-[11.5px] text-stone backdrop-blur-sm">
                <a href="{{ route('home') }}" class="transition-colors hover:text-ink">Beranda</a>
                <span aria-hidden="true" class="text-line">/</span>
                <span class="font-medium text-ink" aria-current="page">StyleHint</span>
            </nav>

            <div class="stylehint-enter mt-6 grid gap-6 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-full border border-wine/20 bg-wine/8 px-3 py-1 text-[11px] font-semibold uppercase tracking-label text-wine">
                        <span class="stylehint-live-dot h-1.5 w-1.5 rounded-full bg-wine" aria-hidden="true"></span>
                        StyleHint · Editorial Lookbook
                    </div>

                    <h1 id="stylehint-page-heading" class="mt-3 font-display text-[2.2rem] leading-[0.98] tracking-[-0.035em] text-ink sm:text-[3.1rem]">
                        Inspirasi Gaya Siap Pakai
                    </h1>

                    <p class="mt-3.5 max-w-xl text-[14px] leading-relaxed text-stone">
                        Setiap foto OOTD menampilkan tag atasan, bawahan, hingga aksesori yang dipakai model. Arahkan kursor ke item atau pin untuk melihat detailnya, lalu pilih ukuran dan beli sekaligus.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 lg:col-span-5 lg:justify-end">
                    <div class="inline-flex items-center gap-3 rounded-2xl border border-line/85 bg-white/85 px-4 py-3 shadow-xs backdrop-blur-sm">
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-ink text-paper font-display text-sm tabular-nums" data-stylehint-count="{{ count($looks) }}">
                            {{ count($looks) }}
                        </div>
                        <div class="text-[12px] leading-tight">
                            <span class="block font-semibold text-ink">Look Terkurasi</span>
                            <span class="text-stone">dari {{ $totalLooks }} inspirasi OOTD</span>
                        </div>
                    </div>

                    <a
                        href="{{ route('try-look') }}"
                        class="group inline-flex min-h-[54px] items-center gap-2.5 rounded-2xl bg-ink px-5 py-3 text-[12.5px] font-semibold text-paper shadow-[0_14px_30px_-16px_rgba(20,19,18,0.55)] transition-all duration-300 hover:-translate-y-0.5 hover:bg-wine"
                    >
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-paper/15 text-[11px]">✦</span>
                        <span>Buka Mode Studio Try the Look</span>
                        <span class="transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true">→</span>
                    </a>
                </div>
            </div>

            {{-- Floating Category Filter Bar with Sliding Active Pill --}}
            <div class="mt-7 flex flex-col gap-3 rounded-2xl border border-line/85 bg-white/85 p-2 shadow-[0_14px_36px_-26px_rgba(20,19,18,0.2)] backdrop-blur-md sm:flex-row sm:items-center sm:justify-between">
                <div
                    data-stylehint-filter-bar
                    class="relative flex flex-wrap items-center gap-1"
                    role="navigation"
                    aria-label="Filter kategori StyleHint"
                >
                    <span
                        data-stylehint-filter-slider
                        aria-hidden="true"
                        class="pointer-events-none absolute left-0 top-0 z-0 rounded-xl bg-ink opacity-0 transition-[transform,width,height,opacity] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                    ></span>
                    @foreach ($categories as $key => $label)
                        <a
                            href="{{ route('stylehint.index', $key !== 'semua' ? ['kategori' => $key] : []) }}"
                            data-stylehint-filter-tab
                            class="relative z-10 inline-flex shrink-0 items-center justify-center rounded-xl px-4 py-2 text-[12.5px] font-semibold transition-colors duration-200 {{ $activeCategory === $key ? 'is-active bg-ink text-paper' : 'text-stone hover:text-ink' }}"
                            @if ($activeCategory === $key) aria-current="page" @endif
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <p class="hidden items-center gap-2 px-3 text-[11.5px] text-stone lg:inline-flex">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-ecru text-[10px] font-bold text-ink">1</span>
                    Sorot pin atau item untuk pratinjau cepat
                </p>
            </div>
        </section>
    </div>

    <section class="site-container py-8 sm:py-12" aria-label="Daftar inspirasi outfit StyleHint">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3 lg:gap-7" data-reveal-stagger>
            @foreach ($looks as $look)
                @php
                    $firstItem = $look['items'][0] ?? null;
                @endphp
                <article
                    data-stylehint-look-card="{{ $look['slug'] }}"
                    data-stagger-item
                    class="stylehint-look-card group flex flex-col overflow-hidden rounded-2xl border border-line/85 bg-white"
                >
                    <div class="relative aspect-[4/5] overflow-hidden bg-ecru">
                        <a href="{{ route('stylehint.show', $look['slug']) }}" class="block h-full w-full">
                            <img
                                src="{{ $look['image_url'] }}"
                                alt="Outfit {{ $look['title'] }}"
                                width="720"
                                height="900"
                                loading="lazy"
                                class="h-full w-full object-cover {{ $look['image_position'] }} transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.05]"
                            >
                        </a>
                        <span class="stylehint-card-sheen" aria-hidden="true"></span>
                        <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/15 to-ink/20" aria-hidden="true"></span>

                        {{-- Top Glassmorphic Metadata Pills --}}
                        <div class="pointer-events-none absolute inset-x-3.5 top-3.5 z-10 flex items-center justify-between gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ink/75 px-3 py-1 text-[10px] font-semibold uppercase tracking-label text-paper backdrop-blur-md">
                                {{ $look['category_label'] }} · {{ $look['item_count'] }} item
                            </span>

                            <span class="inline-flex items-center rounded-full bg-paper/88 px-2.5 py-1 text-[10.5px] font-medium text-ink shadow-xs backdrop-blur-md">
                                {{ $look['stylist_name'] }} · {{ $look['model_height'] }}
                            </span>
                        </div>

                        {{-- Interactive Numbered Hotspot Pins --}}
                        @foreach ($look['items'] as $index => $item)
                            <button
                                type="button"
                                data-stylehint-index-pin="{{ $index }}"
                                data-pin-role="{{ $item['role'] }}"
                                data-pin-name="{{ $item['product']['name'] }}"
                                data-pin-price="{{ $item['price_formatted'] }}"
                                aria-label="Sorot item {{ $index + 1 }}: {{ $item['product']['name'] }}"
                                style="left: {{ $item['x'] }}%; top: {{ $item['y'] }}%; transition-delay: {{ $index * 45 }}ms;"
                                class="stylehint-index-pin {{ $loop->first ? 'is-active' : '' }}"
                            >
                                {{ $index + 1 }}
                            </button>
                        @endforeach

                        {{-- Bottom Editorial Caption & Quick Active Item Pill --}}
                        <div class="pointer-events-none absolute inset-x-4 bottom-4 z-10 flex flex-col gap-2 text-paper">
                            @if ($firstItem)
                                <div
                                    data-stylehint-index-preview
                                    class="inline-flex max-w-full items-center gap-2 self-start rounded-full border border-paper/20 bg-ink/65 px-2.5 py-1 text-[10.5px] text-paper/95 opacity-0 backdrop-blur-md transition-all duration-300 translate-y-1.5 group-hover:translate-y-0 group-hover:opacity-100"
                                >
                                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-wine text-[9px] font-bold text-paper tabular-nums" data-preview-num>1</span>
                                    <span class="truncate font-medium" data-preview-text>{{ $firstItem['product']['name'] }}</span>
                                    <span class="shrink-0 font-semibold text-paper/80 tabular-nums" data-preview-price>{{ $firstItem['price_formatted'] }}</span>
                                </div>
                            @endif

                            <a href="{{ route('stylehint.show', $look['slug']) }}" class="pointer-events-auto block transition-transform duration-300 group-hover:-translate-y-0.5">
                                <span class="block text-[10.5px] font-medium uppercase tracking-label text-paper/75">
                                    {{ $look['occasion'] }}
                                </span>
                                <span class="mt-0.5 block font-display text-[1.45rem] leading-tight tracking-[-0.02em]">
                                    {{ $look['title'] }}
                                </span>
                            </a>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col justify-between p-5">
                        <div>
                            <p class="text-[12.5px] leading-relaxed text-stone line-clamp-2">
                                {{ $look['description'] }}
                            </p>

                            <ul class="mt-4 space-y-1 border-y border-line/70 py-2.5">
                                @foreach ($look['items'] as $index => $item)
                                    <li
                                        data-stylehint-index-item="{{ $index }}"
                                        class="stylehint-index-item flex items-center justify-between gap-2.5 text-[12px] {{ $loop->first ? 'is-active' : '' }}"
                                    >
                                        <span class="flex min-w-0 items-center gap-2">
                                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-ink/90 text-[10px] font-semibold text-paper tabular-nums">
                                                {{ $index + 1 }}
                                            </span>
                                            <img
                                                src="{{ $item['default_image_url'] }}"
                                                alt=""
                                                width="32"
                                                height="40"
                                                loading="lazy"
                                                class="h-8 w-7 shrink-0 rounded-md bg-ecru object-cover"
                                            >
                                            <span class="min-w-0">
                                                <span class="block truncate font-semibold text-ink">{{ $item['product']['name'] }}</span>
                                                <span class="block truncate text-[10.5px] text-stone">{{ $item['role'] }} · {{ $item['default_color'] }}</span>
                                            </span>
                                        </span>
                                        <span class="shrink-0 font-semibold text-ink tabular-nums">{{ $item['price_formatted'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-ecru/45 px-3.5 py-3">
                            <div>
                                <span class="block text-[10px] font-semibold uppercase tracking-label text-stone">Total Outfit</span>
                                <span class="font-display text-[1.15rem] leading-tight text-ink tabular-nums">{{ $look['total_price_formatted'] }}</span>
                            </div>

                            <a
                                href="{{ route('stylehint.show', $look['slug']) }}"
                                class="group/btn inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-ink px-4 py-2 text-[12px] font-semibold text-paper transition-colors duration-200 hover:bg-wine"
                            >
                                <span>Pilih Ukuran & Beli</span>
                                <span class="transition-transform duration-200 group-hover/btn:translate-x-0.5" aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endsection
