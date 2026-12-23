<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#141312">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>@yield('title', 'Admin CMS — B&V')</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-paper font-sans text-ink antialiased">
        @php
            $pendingOrderBadge = \App\Models\Order::query()->whereIn('status', ['pending', 'paid'])->count();
            $pendingReturnsBadge = \App\Models\OrderReturnRequest::query()
                ->where('status', \App\Models\OrderReturnRequest::STATUS_PENDING)
                ->count();
            $pendingRestockBadge = \App\Models\RestockNotification::tableAvailable()
                ? \App\Models\RestockNotification::pending()->count()
                : 0;
            $totalAlertBadge = $pendingReturnsBadge + $pendingRestockBadge;
            $isCollectionsActive = request()->routeIs('admin.products.*');
            $activeProductCategory = request()->query('kategori');
            $collectionCategories = collect(\App\Support\Catalog::filters())->except('semua')->all();
        @endphp

        <div class="min-h-screen lg:grid lg:grid-cols-[252px_minmax(0,1fr)]">
            {{-- Obsidian Ink Sidebar matching B&V Editorial Palette --}}
            <aside class="flex flex-col justify-between bg-ink text-paper lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
                <div>
                    <div class="flex items-center justify-between px-5 py-5 lg:px-6 lg:py-6">
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-baseline gap-2.5">
                            <span class="font-display text-2xl tracking-[-0.04em] text-paper">
                                B<span class="text-[#E7B7BE]">&amp;</span>V
                            </span>
                            <span class="rounded-md bg-paper/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-label text-paper/80">
                                Admin
                            </span>
                        </a>

                        <a
                            href="{{ route('home') }}"
                            class="inline-flex items-center gap-1 rounded-lg bg-paper/10 px-2.5 py-1.5 text-[11px] font-medium text-paper/85 transition hover:bg-paper/20 lg:hidden"
                        >
                            Toko ↗
                        </a>
                    </div>

                    <nav aria-label="Menu Admin" class="flex gap-1.5 overflow-x-auto px-3 pb-4 lg:flex-col lg:gap-1 lg:px-4 lg:pb-6">
                        {{-- Dashboard --}}
                        @php $isDashboard = request()->routeIs('admin.dashboard'); @endphp
                        <a
                            href="{{ route('admin.dashboard') }}"
                            @class([
                                'flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isDashboard,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isDashboard,
                            ])
                            @if ($isDashboard) aria-current="page" @endif
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3.5" y="3.5" width="7" height="7" rx="1.5" />
                                <rect x="13.5" y="3.5" width="7" height="7" rx="1.5" />
                                <rect x="3.5" y="13.5" width="7" height="7" rx="1.5" />
                                <rect x="13.5" y="13.5" width="7" height="7" rx="1.5" />
                            </svg>
                            <span>Dashboard</span>
                        </a>

                        {{-- Collections / Products with Tree Submenu --}}
                        <div class="shrink-0 lg:w-full">
                            <a
                                href="{{ route('admin.products.index') }}"
                                @class([
                                    'flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                    'bg-wine font-semibold text-paper shadow-sm' => $isCollectionsActive,
                                    'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isCollectionsActive,
                                ])
                                @if ($isCollectionsActive) aria-current="page" @endif
                            >
                                <span class="flex items-center gap-3">
                                    <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M5 8h14l1 12H4L5 8Z" stroke-linejoin="round" />
                                        <path d="M9 10V7a3 3 0 0 1 6 0v3" stroke-linecap="round" />
                                    </svg>
                                    <span>Koleksi</span>
                                </span>
                                <svg class="hidden h-3.5 w-3.5 lg:block {{ $isCollectionsActive ? 'rotate-180' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>

                            <ul class="mt-2 ml-6 hidden space-y-1 border-l border-paper/15 pl-5 lg:block">
                                <li>
                                    <a
                                        href="{{ route('admin.products.index') }}"
                                        @class([
                                            'relative block py-1.5 text-[12.5px] transition',
                                            'font-semibold text-[#E7B7BE]' => $isCollectionsActive && $activeProductCategory === null && ! request()->routeIs('admin.products.create'),
                                            'text-paper/65 hover:text-paper' => ! ($isCollectionsActive && $activeProductCategory === null && ! request()->routeIs('admin.products.create')),
                                        ])
                                    >
                                        <span class="absolute -left-[23px] top-1/2 h-1.5 w-1.5 -translate-y-1/2 rounded-full {{ $isCollectionsActive && $activeProductCategory === null && ! request()->routeIs('admin.products.create') ? 'bg-[#E7B7BE]' : 'bg-paper/30' }}" aria-hidden="true"></span>
                                        Semua Produk
                                    </a>
                                </li>
                                @foreach ($collectionCategories as $catKey => $catLabel)
                                    @php
                                        $isCatCurrent = $isCollectionsActive && $activeProductCategory === $catKey;
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ route('admin.products.index', ['kategori' => $catKey]) }}"
                                            @class([
                                                'relative block py-1.5 text-[12.5px] transition',
                                                'font-semibold text-[#E7B7BE]' => $isCatCurrent,
                                                'text-paper/65 hover:text-paper' => ! $isCatCurrent,
                                            ])
                                        >
                                            <span class="absolute -left-[23px] top-1/2 h-1.5 w-1.5 -translate-y-1/2 rounded-full {{ $isCatCurrent ? 'bg-[#E7B7BE]' : 'bg-paper/30' }}" aria-hidden="true"></span>
                                            {{ $catLabel }}
                                        </a>
                                    </li>
                                @endforeach
                                <li>
                                    <a
                                        href="{{ route('admin.products.create') }}"
                                        @class([
                                            'relative block py-1.5 text-[12.5px] transition',
                                            'font-semibold text-[#E7B7BE]' => request()->routeIs('admin.products.create'),
                                            'text-paper/65 hover:text-paper' => ! request()->routeIs('admin.products.create'),
                                        ])
                                    >
                                        <span class="absolute -left-[23px] top-1/2 h-1.5 w-1.5 -translate-y-1/2 rounded-full {{ request()->routeIs('admin.products.create') ? 'bg-[#E7B7BE]' : 'bg-paper/30' }}" aria-hidden="true"></span>
                                        + Tambah Produk
                                    </a>
                                </li>
                            </ul>
                        </div>

                        {{-- Orders --}}
                        @php $isOrders = request()->routeIs('admin.orders.*'); @endphp
                        <a
                            href="{{ route('admin.orders.index') }}"
                            @class([
                                'flex shrink-0 items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isOrders,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isOrders,
                            ])
                            @if ($isOrders) aria-current="page" @endif
                        >
                            <span class="flex items-center gap-3">
                                <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M4 7h16l-1.5 11.5a2 2 0 0 1-2 1.5h-9a2 2 0 0 1-2-1.5L4 7Z" stroke-linejoin="round" />
                                    <path d="M9 11v-1a3 3 0 0 1 6 0v1" stroke-linecap="round" />
                                </svg>
                                <span>Pesanan</span>
                            </span>
                            @if ($pendingOrderBadge > 0)
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums {{ $isOrders ? 'bg-paper text-ink' : 'bg-wine text-paper' }}">
                                    {{ $pendingOrderBadge }}
                                </span>
                            @endif
                        </a>

                        {{-- Returns & Size Exchange --}}
                        @php $isReturns = request()->routeIs('admin.returns.*'); @endphp
                        <a
                            href="{{ route('admin.returns.index') }}"
                            @class([
                                'flex shrink-0 items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isReturns,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isReturns,
                            ])
                            @if ($isReturns) aria-current="page" @endif
                        >
                            <span class="flex items-center gap-3">
                                <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 12a9 9 0 0 1 15.5-6.3L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.3L3 16M3 21v-5h5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span>Retur &amp; Tukar</span>
                            </span>
                            @if ($pendingReturnsBadge > 0)
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums {{ $isReturns ? 'bg-paper text-ink' : 'bg-wine text-paper' }}">
                                    {{ $pendingReturnsBadge }}
                                </span>
                            @endif
                        </a>

                        {{-- Restock Alerts --}}
                        @php $isRestock = request()->routeIs('admin.restock.*'); @endphp
                        <a
                            href="{{ route('admin.restock.index') }}"
                            @class([
                                'flex shrink-0 items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isRestock,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isRestock,
                            ])
                            @if ($isRestock) aria-current="page" @endif
                        >
                            <span class="flex items-center gap-3">
                                <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10.3 20a2 2 0 0 0 3.4 0" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span>Restock Email</span>
                            </span>
                            @if ($pendingRestockBadge > 0)
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold tabular-nums {{ $isRestock ? 'bg-paper text-ink' : 'bg-paper/15 text-paper' }}">
                                    {{ $pendingRestockBadge }}
                                </span>
                            @endif
                        </a>

                        {{-- Reviews & Fit --}}
                        @php $isReviews = request()->routeIs('admin.reviews.*'); @endphp
                        <a
                            href="{{ route('admin.reviews.index') }}"
                            @class([
                                'flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isReviews,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isReviews,
                            ])
                            @if ($isReviews) aria-current="page" @endif
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10Z" stroke-linejoin="round" />
                            </svg>
                            <span>Ulasan &amp; Fit</span>
                        </a>

                        {{-- StyleHint OOTD --}}
                        @php $isStyleHint = request()->routeIs('admin.stylehint.*'); @endphp
                        <a
                            href="{{ route('admin.stylehint.index') }}"
                            @class([
                                'flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isStyleHint,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isStyleHint,
                            ])
                            @if ($isStyleHint) aria-current="page" @endif
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="4" y="4" width="16" height="16" rx="3" />
                                <circle cx="9.5" cy="9.5" r="1.5" />
                                <path d="m20 15-4.5-4.5L6 20" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span>StyleHint</span>
                        </a>

                        {{-- Flash Sale / Limited Offer --}}
                        @php $isFlashSale = request()->routeIs('admin.flash-sale.*'); @endphp
                        <a
                            href="{{ route('admin.flash-sale.index') }}"
                            @class([
                                'flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isFlashSale,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isFlashSale,
                            ])
                            @if ($isFlashSale) aria-current="page" @endif
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z" stroke-linejoin="round" />
                            </svg>
                            <span>Flash Sale</span>
                        </a>

                        {{-- Landing Page CMS --}}
                        @php $isLandingPage = request()->routeIs('admin.landing-page.*'); @endphp
                        <a
                            href="{{ route('admin.landing-page.edit') }}"
                            @class([
                                'flex shrink-0 items-center gap-3 rounded-xl px-3.5 py-2.5 text-[13.5px] transition',
                                'bg-wine font-semibold text-paper shadow-sm' => $isLandingPage,
                                'font-medium text-paper/75 hover:bg-paper/10 hover:text-paper' => ! $isLandingPage,
                            ])
                            @if ($isLandingPage) aria-current="page" @endif
                        >
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="3.5" y="4.5" width="17" height="15" rx="2" />
                                <path d="M3.5 9.5h17M9.5 9.5v10" stroke-linecap="round" />
                            </svg>
                            <span>Landing Page</span>
                        </a>

                        {{-- Storefront Connections --}}
                        <div class="hidden pt-3 lg:block">
                            <p class="px-3.5 pb-1.5 text-[10px] font-semibold uppercase tracking-label text-paper/45">
                                Website Toko
                            </p>
                            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2 text-[13px] font-medium text-paper/70 transition hover:bg-paper/10 hover:text-paper">
                                <svg class="h-[17px] w-[17px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5Z" stroke-linejoin="round" />
                                </svg>
                                <span>Beranda Toko ↗</span>
                            </a>
                            <a href="{{ route('catalog.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2 text-[13px] font-medium text-paper/70 transition hover:bg-paper/10 hover:text-paper">
                                <svg class="h-[17px] w-[17px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M4 6h16M4 12h16M4 18h10" stroke-linecap="round" />
                                </svg>
                                <span>Katalog Live ↗</span>
                            </a>
                            <a href="{{ route('stylehint.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2 text-[13px] font-medium text-paper/70 transition hover:bg-paper/10 hover:text-paper">
                                <svg class="h-[17px] w-[17px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <rect x="4" y="4" width="16" height="16" rx="3" />
                                    <circle cx="9.5" cy="9.5" r="1.5" />
                                    <path d="m20 15-4.5-4.5L6 20" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span>StyleHint OOTD ↗</span>
                            </a>
                        </div>
                    </nav>
                </div>

                @auth
                    <div class="hidden border-t border-paper/10 px-5 py-4 lg:block">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-[12.5px] font-medium text-paper/70 transition hover:bg-paper/10 hover:text-paper">
                                <svg class="h-[17px] w-[17px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M10 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h4M15 8l4 4-4 4M19 12H9" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                Keluar dari Admin
                            </button>
                        </form>
                    </div>
                @endauth
            </aside>

            {{-- Right Workspace --}}
            <div class="flex min-w-0 flex-col">
                {{-- Top Header Bar --}}
                <header class="sticky top-0 z-20 flex flex-wrap items-center justify-between gap-4 border-b border-line bg-white px-5 py-3.5 sm:px-8">
                    <div class="flex items-center gap-3">
                        <p class="font-display text-xl font-bold tracking-[-0.02em] text-ink">
                            @yield('page_title', 'Dashboard')
                        </p>
                        <span class="hidden text-[12px] text-stone/50 sm:inline">·</span>
                        <p class="hidden text-[12px] font-medium text-stone sm:inline">
                            @yield('breadcrumb', 'Panel Pengelola B&V')
                        </p>
                    </div>

                    <form action="{{ route('admin.products.index') }}" method="GET" class="order-3 w-full sm:order-2 sm:max-w-xs md:max-w-sm">
                        <label for="admin-topbar-search" class="sr-only">Cari produk atau SKU</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-stone" aria-hidden="true">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <circle cx="11" cy="11" r="6.75" />
                                    <path d="m16 16 4.25 4.25" stroke-linecap="round" />
                                </svg>
                            </span>
                            <input
                                id="admin-topbar-search"
                                type="search"
                                name="q"
                                value="{{ request()->routeIs('admin.products.index') ? request()->query('q') : '' }}"
                                placeholder="Cari produk, warna, atau SKU..."
                                class="w-full rounded-xl border border-line bg-paper py-2 pl-10 pr-4 text-[13px] text-ink placeholder:text-stone/70 transition focus:border-ink focus:bg-white focus:outline-none"
                            >
                        </div>
                    </form>

                    <div class="order-2 flex items-center gap-2 sm:order-3 sm:gap-2.5">
                        <a
                            href="{{ route('admin.orders.index') }}"
                            aria-label="Pesanan masuk"
                            title="Pesanan"
                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl bg-ecru/70 text-ink transition hover:bg-ecru"
                        >
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M5 8h14l1 12H4L5 8Z" stroke-linejoin="round" />
                                <path d="M9 10V7a3 3 0 0 1 6 0v3" stroke-linecap="round" />
                            </svg>
                            @if ($pendingOrderBadge > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-wine px-1 text-[9.5px] font-bold text-paper tabular-nums">
                                    {{ $pendingOrderBadge }}
                                </span>
                            @endif
                        </a>

                        <a
                            href="{{ route('admin.reviews.index') }}"
                            aria-label="Ulasan pelanggan"
                            title="Ulasan & Fit Rating"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-ecru/70 text-ink transition hover:bg-ecru"
                        >
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10Z" stroke-linejoin="round" />
                            </svg>
                        </a>

                        <a
                            href="{{ route('admin.returns.index') }}"
                            aria-label="Notifikasi retur dan restock"
                            title="Retur & Pengingat Restock"
                            class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl bg-ecru/70 text-ink transition hover:bg-ecru"
                        >
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10.3 20a2 2 0 0 0 3.4 0" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            @if ($totalAlertBadge > 0)
                                <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-wine px-1 text-[9.5px] font-bold text-paper tabular-nums">
                                    {{ $totalAlertBadge }}
                                </span>
                            @endif
                        </a>

                        @auth
                            <details data-account-menu class="relative ml-1">
                                <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-xl px-2 py-1 transition hover:bg-ecru/60 [&::-webkit-details-marker]:hidden">
                                    <div class="hidden text-right md:block">
                                        <p class="text-[12.5px] font-semibold leading-tight text-ink">{{ auth()->user()->name }}</p>
                                        <p class="text-[11px] leading-tight text-stone">Administrator</p>
                                    </div>
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-ink font-display text-xs font-bold text-[#E7B7BE]">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                    </span>
                                </summary>

                                <div class="absolute right-0 top-full z-50 mt-2 w-56 rounded-2xl border border-line bg-white p-3 shadow-xl">
                                    <p class="px-2 text-[10px] font-semibold uppercase tracking-label text-stone">Terhubung ke Toko</p>
                                    <a href="{{ route('home') }}" class="mt-1 block rounded-xl px-2.5 py-2 text-[13px] font-medium text-ink hover:bg-ecru">
                                        Lihat Website ↗
                                    </a>
                                    <a href="{{ route('account.index') }}" class="block rounded-xl px-2.5 py-2 text-[13px] font-medium text-ink hover:bg-ecru">
                                        Akun Saya
                                    </a>
                                    <form action="{{ route('logout') }}" method="POST" class="mt-1.5 border-t border-line pt-1.5">
                                        @csrf
                                        <button type="submit" class="w-full rounded-xl px-2.5 py-2 text-left text-[13px] font-medium text-wine hover:bg-ecru">
                                            Keluar
                                        </button>
                                    </form>
                                </div>
                            </details>
                        @endauth
                    </div>
                </header>

                <main class="flex-1 p-5 sm:p-7 lg:p-8">
                    @include('storefront.partials.flash')
                    @yield('content')
                </main>
            </div>
        </div>
    </body>
</html>
