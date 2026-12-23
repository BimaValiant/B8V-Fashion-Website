@extends('layouts.storefront')

@section('title', 'Katalog — B&V')
@section('meta_description', 'Lihat semua produk B&V. Filter berdasarkan kategori, koleksi, ukuran, dan rentang harga untuk menemukan produk yang kamu cari.')

@php
    $filterDefaults = [
        'kategori' => 'semua',
        'koleksi' => 'semua',
        'ukuran' => 'semua',
        'harga' => 'semua',
        'urutkan' => 'rekomendasi',
    ];

    $activeQuery = array_filter([
        'q' => $filters['q'],
        'kategori' => $filters['kategori'] !== 'semua' ? $filters['kategori'] : null,
        'koleksi' => $filters['koleksi'] !== 'semua' ? $filters['koleksi'] : null,
        'ukuran' => $filters['ukuran'] !== 'semua' ? $filters['ukuran'] : null,
        'harga' => $filters['harga'] !== 'semua' ? $filters['harga'] : null,
    ], fn (?string $value): bool => $value !== null && $value !== '');

    $activeFilterCount = collect(['kategori', 'koleksi', 'ukuran', 'harga'])
        ->filter(fn (string $key): bool => $filters[$key] !== $filterDefaults[$key])
        ->count();

    $hasActiveFilters = $filters['q'] !== ''
        || collect($filterDefaults)->contains(fn (string $default, string $key): bool => $filters[$key] !== $default);

    $headingTitle = match (true) {
        $filters['koleksi'] !== 'semua' => $collections[$filters['koleksi']] ?? 'Semua Produk',
        $filters['kategori'] !== 'semua' => 'Koleksi '.($categories[$filters['kategori']] ?? ''),
        default => 'Semua Produk',
    };
@endphp

@section('content')
    <section class="border-b border-line/80 bg-ecru/35 py-7 sm:py-10" aria-labelledby="catalog-heading">
        <div class="site-container">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[12px] text-stone">
                <a href="{{ route('home') }}" class="transition-colors hover:text-ink">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-ink" aria-current="page">Katalog</span>
            </nav>

            <div class="mt-4 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="eyebrow">Katalog B&amp;V</p>
                    <h1 id="catalog-heading" class="mt-1.5 font-display text-[2.1rem] leading-[0.98] tracking-[-0.03em] text-ink sm:text-[2.75rem]">
                        {{ $headingTitle }}
                    </h1>
                    <p class="mt-2 max-w-md text-[13.5px] leading-relaxed text-stone">
                        Saring koleksi berdasarkan kategori, ukuran, dan rentang harga. Arahkan kursor ke produk untuk tambah ukuran secara instan.
                    </p>
                </div>

                {{-- Integrated Pill Search + Collection Quick Pills --}}
                <div class="w-full max-w-lg space-y-3">
                    <form method="GET" action="{{ route('catalog.index') }}" class="flex items-center gap-2" role="search">
                        @foreach ($activeQuery as $key => $value)
                            @if ($key !== 'q')
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach

                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-stone" aria-hidden="true">
                                <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                    <circle cx="11" cy="11" r="6.75" />
                                    <path d="m16 16 4.25 4.25" stroke-linecap="round" />
                                </svg>
                            </span>
                            <label for="catalog-search" class="sr-only">Cari produk</label>
                            <input
                                id="catalog-search"
                                type="search"
                                name="q"
                                value="{{ $filters['q'] }}"
                                placeholder="Cari nama produk, warna, atau kategori..."
                                class="form-input rounded-full border-line/90 bg-white pl-11 pr-4 shadow-2xs"
                            >
                        </div>

                        <button type="submit" class="btn-dark rounded-full px-6">Cari</button>
                    </form>

                    <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto" role="navigation" aria-label="Filter koleksi">
                        @foreach ($collections as $colKey => $colLabel)
                            @php
                                $colQuery = array_filter(array_merge($activeQuery, [
                                    'koleksi' => $colKey === 'semua' ? null : $colKey,
                                    'urutkan' => $filters['urutkan'] === 'rekomendasi' ? null : $filters['urutkan'],
                                ]));
                            @endphp
                            <a
                                href="{{ route('catalog.index', $colQuery) }}"
                                class="inline-flex shrink-0 items-center rounded-full border px-3 py-1 text-[11.5px] font-medium transition {{ $filters['koleksi'] === $colKey ? 'border-ink bg-ink text-paper' : 'border-line bg-white/80 text-stone hover:border-ink hover:text-ink' }}"
                            >
                                {{ $colLabel }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="site-container py-6 sm:py-8">
        <div data-catalog-sticky-spacer>
            <div
                data-catalog-sticky-bar
                class="catalog-sticky-bar -mx-4 border-b border-line bg-paper/92 px-4 py-3 backdrop-blur-md transition-shadow duration-200 sm:-mx-6 sm:px-6 lg:-mx-10 lg:px-10"
            >
                <div data-catalog-sticky-inner class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <p class="shrink-0 text-[12.5px] text-stone">
                            Menampilkan <span class="font-semibold text-ink tabular-nums" data-catalog-count="{{ $totalMatching ?? count($products) }}">{{ $totalMatching ?? count($products) }}</span> dari {{ $totalProducts }} produk
                        </p>

                        <div class="no-scrollbar hidden items-center gap-1 overflow-x-auto border-l border-line pl-3 md:flex" role="navigation" aria-label="Filter cepat kategori">
                            @foreach ($categories as $key => $label)
                                @php
                                    $catQuery = array_filter(array_merge($activeQuery, [
                                        'kategori' => $key === 'semua' ? null : $key,
                                        'urutkan' => $filters['urutkan'] === 'rekomendasi' ? null : $filters['urutkan'],
                                    ]));
                                @endphp
                                <a
                                    href="{{ route('catalog.index', $catQuery) }}"
                                    class="filter-chip py-1.5 text-[12px] {{ $filters['kategori'] === $key ? 'is-active' : '' }}"
                                    @if ($filters['kategori'] === $key) aria-current="page" @endif
                                >
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            data-catalog-filter-open
                            class="inline-flex min-h-10 items-center gap-2 rounded-md border border-line bg-white px-4 text-[12.5px] font-medium text-ink transition-colors duration-200 hover:border-ink"
                            aria-expanded="false"
                            aria-controls="catalog-filter-popup"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path d="M4 7h16M7 12h10M10 17h4" stroke-linecap="round" />
                            </svg>
                            Filter
                            @if ($activeFilterCount > 0)
                                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-ink px-1.5 text-[10.5px] font-semibold text-paper tabular-nums">{{ $activeFilterCount }}</span>
                            @endif
                        </button>

                        <div class="relative" data-sort-menu>
                            <button
                                type="button"
                                data-sort-toggle
                                class="inline-flex min-h-10 items-center gap-2 rounded-md border border-line bg-white px-4 text-[12.5px] font-medium text-ink transition-colors duration-200 hover:border-ink"
                                aria-expanded="false"
                                aria-controls="sort-panel"
                                aria-label="Urutkan produk"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path d="M7 4v16M7 20l-3-3M7 20l3-3M17 20V4M17 4l-3 3M17 4l3 3" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span>
                                    {{ $filters['urutkan'] === 'rekomendasi' ? 'Pilih berdasarkan' : 'Pilih berdasarkan · '.$sortOptions[$filters['urutkan']] }}
                                </span>
                                <svg class="h-3.5 w-3.5 text-stone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>

                            <div
                                id="sort-panel"
                                data-sort-panel
                                class="absolute right-0 top-full z-30 mt-2 hidden w-52 rounded-lg border border-line bg-white p-2 shadow-lg"
                                hidden
                            >
                                <p class="px-3 pb-1 pt-1.5 text-[10px] font-semibold uppercase tracking-label text-stone">Urutkan</p>
                                @foreach ($sortOptions as $key => $label)
                                    <a
                                        href="{{ route('catalog.index', array_filter(array_merge($activeQuery, ['urutkan' => $key === 'rekomendasi' ? null : $key]))) }}"
                                        class="flex items-center justify-between gap-2 rounded-md px-3 py-2 text-[13px] transition-colors {{ $filters['urutkan'] === $key ? 'bg-ink font-semibold text-paper' : 'font-medium text-ink hover:bg-ecru' }}"
                                        @if ($filters['urutkan'] === $key) aria-current="true" @endif
                                    >
                                        {{ $label }}
                                        @if ($filters['urutkan'] === $key)
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path d="m5 12 4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($filters['q'] !== '')
            <p class="mt-4 text-[13px] text-stone">
                Hasil pencarian untuk <span class="font-semibold text-ink">“{{ $filters['q'] }}”</span>
            </p>
        @endif

        @if ($hasActiveFilters)
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-semibold uppercase tracking-label text-stone">Filter aktif:</span>

                @if ($filters['q'] !== '')
                    <a href="{{ route('catalog.index', array_filter(array_merge($activeQuery, ['q' => null]))) }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1 text-[11.5px] font-medium text-ink transition hover:border-ink">
                        “{{ $filters['q'] }}” <span aria-hidden="true">×</span>
                    </a>
                @endif

                @if ($filters['kategori'] !== 'semua')
                    <a href="{{ route('catalog.index', array_filter(array_merge($activeQuery, ['kategori' => null]))) }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1 text-[11.5px] font-medium text-ink transition hover:border-ink">
                        {{ $categories[$filters['kategori']] ?? $filters['kategori'] }} <span aria-hidden="true">×</span>
                    </a>
                @endif

                @if ($filters['koleksi'] !== 'semua')
                    <a href="{{ route('catalog.index', array_filter(array_merge($activeQuery, ['koleksi' => null]))) }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1 text-[11.5px] font-medium text-ink transition hover:border-ink">
                        {{ $collections[$filters['koleksi']] ?? $filters['koleksi'] }} <span aria-hidden="true">×</span>
                    </a>
                @endif

                @if ($filters['ukuran'] !== 'semua')
                    <a href="{{ route('catalog.index', array_filter(array_merge($activeQuery, ['ukuran' => null]))) }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1 text-[11.5px] font-medium text-ink transition hover:border-ink">
                        Size {{ $filters['ukuran'] }} <span aria-hidden="true">×</span>
                    </a>
                @endif

                @if ($filters['harga'] !== 'semua')
                    <a href="{{ route('catalog.index', array_filter(array_merge($activeQuery, ['harga' => null]))) }}" class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3 py-1 text-[11.5px] font-medium text-ink transition hover:border-ink">
                        {{ $priceRanges[$filters['harga']] ?? $filters['harga'] }} <span aria-hidden="true">×</span>
                    </a>
                @endif

                <a href="{{ route('catalog.index') }}" class="text-[11.5px] font-semibold text-wine underline decoration-wine/40 underline-offset-4 transition hover:text-ink">
                    Reset semua
                </a>
            </div>
        @endif

        @if (count($products))
            <div data-catalog-grid class="mt-6 grid grid-cols-2 gap-x-3 gap-y-8 sm:grid-cols-3 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($products as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>

            @if (isset($paginator) && $paginator->hasPages())
                <nav class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6" aria-label="Navigasi halaman katalog">
                    <p class="text-[12.5px] text-stone tabular-nums">
                        Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
                    </p>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($paginator->onFirstPage())
                            <span class="inline-flex h-9 items-center justify-center rounded-md border border-line/60 px-3 text-[12px] text-stone/50">← Sebelumnya</span>
                        @else
                            <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex h-9 items-center justify-center rounded-md border border-line bg-white px-3 text-[12px] font-medium text-ink transition hover:border-ink">← Sebelumnya</a>
                        @endif

                        @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $pageNum => $pageUrl)
                            <a
                                href="{{ $pageUrl }}"
                                class="inline-flex h-9 min-w-9 items-center justify-center rounded-md border px-2.5 text-[12px] font-semibold tabular-nums transition {{ $pageNum === $paginator->currentPage() ? 'border-ink bg-ink text-paper' : 'border-line bg-white text-ink hover:border-ink' }}"
                                @if ($pageNum === $paginator->currentPage()) aria-current="page" @endif
                            >
                                {{ $pageNum }}
                            </a>
                        @endforeach

                        @if ($paginator->hasMorePages())
                            <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex h-9 items-center justify-center rounded-md border border-line bg-white px-3 text-[12px] font-medium text-ink transition hover:border-ink">Berikutnya →</a>
                        @else
                            <span class="inline-flex h-9 items-center justify-center rounded-md border border-line/60 px-3 text-[12px] text-stone/50">Berikutnya →</span>
                        @endif
                    </div>
                </nav>
            @endif
        @else
            <div class="mt-8 rounded-lg border border-dashed border-line bg-white px-6 py-14 text-center">
                <p class="font-display text-2xl text-ink">Produk tidak ditemukan</p>
                <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-stone">
                    Coba ubah kata kunci atau reset filter untuk melihat semua produk yang tersedia.
                </p>
                <a href="{{ route('catalog.index') }}" class="btn-dark mt-5">Reset Filter</a>
            </div>
        @endif
    </section>

    {{-- Filter popup --}}
    <div
        id="catalog-filter-popup"
        class="fixed inset-0 z-[75] hidden"
        hidden
        role="dialog"
        aria-modal="true"
        aria-labelledby="catalog-filter-title"
    >
        <button
            type="button"
            data-filter-close
            class="absolute inset-0 h-full w-full cursor-default bg-ink/50"
            aria-label="Tutup filter"
            tabindex="-1"
        ></button>

        <div class="absolute inset-0 flex items-end justify-center sm:items-center sm:p-6">
            <div class="catalog-filter-panel relative max-h-[90svh] w-full overflow-y-auto rounded-t-lg bg-paper p-5 shadow-xl sm:max-h-[85svh] sm:max-w-xl sm:rounded-lg sm:p-7">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="eyebrow">Filter Produk</p>
                        <h2 id="catalog-filter-title" class="mt-1.5 font-display text-[1.55rem] leading-none tracking-[-0.02em] text-ink">
                            Saring Pilihan
                        </h2>
                    </div>

                    <button type="button" data-filter-close class="icon-btn -mr-2" aria-label="Tutup filter">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                <form
                    id="catalog-filter-form"
                    method="GET"
                    action="{{ route('catalog.index') }}"
                    data-catalog-form
                    class="mt-6 space-y-5"
                >
                    @if ($filters['q'] !== '')
                        <input type="hidden" name="q" value="{{ $filters['q'] }}">
                    @endif

                    @if ($filters['urutkan'] !== 'rekomendasi')
                        <input type="hidden" name="urutkan" value="{{ $filters['urutkan'] }}">
                    @endif

                    <fieldset>
                        <legend class="form-label">Kategori</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($categories as $key => $label)
                                <input
                                    id="filter-kategori-{{ $key }}"
                                    type="radio"
                                    name="kategori"
                                    value="{{ $key }}"
                                    class="filter-radio sr-only"
                                    @checked($filters['kategori'] === $key)
                                >
                                <label for="filter-kategori-{{ $key }}" class="filter-chip cursor-pointer">{{ $label }}</label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="form-label">Koleksi</legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($collections as $key => $label)
                                <input
                                    id="filter-koleksi-{{ $key }}"
                                    type="radio"
                                    name="koleksi"
                                    value="{{ $key }}"
                                    class="filter-radio sr-only"
                                    @checked($filters['koleksi'] === $key)
                                >
                                <label for="filter-koleksi-{{ $key }}" class="filter-chip cursor-pointer">{{ $label }}</label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="filter-ukuran" class="form-label">Ukuran</label>
                            <select id="filter-ukuran" name="ukuran" class="form-input">
                                <option value="semua" @selected($filters['ukuran'] === 'semua')>Semua ukuran</option>
                                @foreach ($sizes as $size)
                                    <option value="{{ $size }}" @selected($filters['ukuran'] === $size)>{{ $size }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter-harga" class="form-label">Rentang harga</label>
                            <select id="filter-harga" name="harga" class="form-input">
                                @foreach ($priceRanges as $key => $label)
                                    <option value="{{ $key }}" @selected($filters['harga'] === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 border-t border-line pt-5">
                        @if ($hasActiveFilters)
                            <a href="{{ route('catalog.index', $filters['urutkan'] !== 'rekomendasi' ? ['urutkan' => $filters['urutkan']] : []) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-line px-5 text-[13px] font-medium text-ink transition-colors duration-200 hover:border-ink">
                                Reset
                            </a>
                        @endif
                        <button type="submit" class="btn-dark flex-1">Terapkan Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
