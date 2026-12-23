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
@endphp

@section('content')
    <section class="site-container py-8 sm:py-12" aria-labelledby="catalog-heading">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[12px] text-stone">
            <a href="{{ route('home') }}" class="transition-colors hover:text-ink">Beranda</a>
            <span aria-hidden="true">/</span>
            <span class="text-ink" aria-current="page">Katalog</span>
        </nav>

        <div class="mt-5 flex flex-col gap-4 border-b border-line pb-7 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Katalog</p>
                <h1 id="catalog-heading" class="mt-2.5 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.6rem]">
                    Semua produk.
                </h1>
                <p class="mt-3 max-w-md text-sm leading-relaxed text-stone">
                    Temukan potongan yang kamu cari dengan filter kategori, koleksi, ukuran, dan harga.
                </p>
            </div>
        </div>

        <form method="GET" action="{{ route('catalog.index') }}" class="mt-6 flex flex-col gap-2 sm:flex-row" role="search">
            @foreach ($activeQuery as $key => $value)
                @if ($key !== 'q')
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <div class="relative flex-1">
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-stone" aria-hidden="true">
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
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
                    class="form-input pl-11"
                >
            </div>

            <button type="submit" class="btn-dark sm:px-8">Cari</button>
        </form>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-y border-line py-3">
            <p class="text-[12.5px] text-stone">
                Menampilkan <span class="font-semibold text-ink tabular-nums" data-catalog-count="{{ count($products) }}">{{ count($products) }}</span> dari {{ $totalProducts }} produk
            </p>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    data-catalog-filter-open
                    class="inline-flex min-h-10 items-center gap-2 rounded-full border border-line bg-white px-4 text-[12.5px] font-medium text-ink transition duration-300 hover:border-ink"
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
                        class="inline-flex min-h-10 items-center gap-2 rounded-full border border-line bg-white px-4 text-[12.5px] font-medium text-ink transition duration-300 hover:border-ink"
                        aria-expanded="false"
                        aria-controls="sort-panel"
                        aria-label="Urutkan produk"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M7 4v16M7 20l-3-3M7 20l3-3M17 20V4M17 4l-3 3M17 4l3 3" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span class="hidden sm:inline">{{ $sortOptions[$filters['urutkan']] }}</span>
                        <span class="sm:hidden">Urutkan</span>
                        <svg class="h-3.5 w-3.5 text-stone" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div
                        id="sort-panel"
                        data-sort-panel
                        class="absolute right-0 top-full z-30 mt-2 hidden w-52 rounded-2xl border border-line bg-white p-2 shadow-xl"
                        hidden
                    >
                        <p class="px-3 pb-1 pt-1.5 text-[10px] font-semibold uppercase tracking-label text-stone">Urutkan</p>
                        @foreach ($sortOptions as $key => $label)
                            <a
                                href="{{ route('catalog.index', array_filter(array_merge($activeQuery, ['urutkan' => $key === 'rekomendasi' ? null : $key]))) }}"
                                class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-[13px] transition-colors {{ $filters['urutkan'] === $key ? 'bg-ink font-semibold text-paper' : 'font-medium text-ink hover:bg-ecru' }}"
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

        @if ($filters['q'] !== '')
            <p class="mt-4 text-[13px] text-stone">
                Hasil pencarian untuk <span class="font-semibold text-ink">“{{ $filters['q'] }}”</span>
            </p>
        @endif

        @if (count($products))
            <div class="mt-6 grid grid-cols-2 gap-x-3 gap-y-8 sm:grid-cols-3 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($products as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center">
                <p class="font-display text-2xl text-ink">Produk tidak ditemukan.</p>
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
            class="absolute inset-0 h-full w-full cursor-default bg-ink/55 backdrop-blur-sm"
            aria-label="Tutup filter"
            tabindex="-1"
        ></button>

        <div class="absolute inset-0 flex items-end justify-center sm:items-center sm:p-6">
            <div class="catalog-filter-panel relative max-h-[90svh] w-full overflow-y-auto rounded-t-3xl bg-paper p-5 shadow-2xl sm:max-h-[85svh] sm:max-w-xl sm:rounded-3xl sm:p-7">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="eyebrow">Filter Produk</p>
                        <h2 id="catalog-filter-title" class="mt-2 font-display text-[1.6rem] leading-none tracking-[-0.02em] text-ink">
                            Saring pilihanmu.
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
                            <a href="{{ route('catalog.index', $filters['urutkan'] !== 'rekomendasi' ? ['urutkan' => $filters['urutkan']] : []) }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-line px-5 text-[13px] font-medium text-ink transition duration-300 hover:border-ink">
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
