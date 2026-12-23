@php
    $isHome = request()->routeIs('home');
    $isCatalog = request()->routeIs('catalog.index');
    $isStyleHint = request()->routeIs('stylehint.*');
    $homeUrl = route('home');
    $navLinks = [
        ['route' => 'catalog.index', 'label' => 'Katalog', 'active' => $isCatalog],
        ['route' => 'stylehint.index', 'label' => 'StyleHint', 'active' => $isStyleHint],
        ['href' => '#kategori', 'label' => 'Kategori'],
        ['href' => '#baru', 'label' => 'Koleksi Baru'],
        ['href' => '#lookbook', 'label' => 'Lookbook'],
        ['href' => '#tentang', 'label' => 'Tentang'],
    ];
    $cartCount = app(\App\Support\Cart::class)->count();
    $wishlistCount = app(\App\Support\Wishlist::class)->count();
@endphp

<div class="bg-ink text-paper">
    <div class="site-container flex h-8 items-center justify-center gap-2.5 text-center text-[10.5px] font-medium text-paper/85 sm:text-[11px]">
        <span class="hidden text-sand sm:inline" aria-hidden="true">✦</span>
        <span>Gratis ongkir untuk pembelian di atas Rp 300.000</span>
        <span class="hidden text-sand sm:inline" aria-hidden="true">✦</span>
    </div>
</div>

<header data-site-header class="sticky top-0 z-40 border-b border-line/70 bg-paper/95 backdrop-blur-md transition-shadow duration-300">
    <div class="site-container grid h-16 grid-cols-[1fr_auto_1fr] items-center gap-3 lg:h-[72px]">
        <div class="flex items-center justify-start">
            <button
                type="button"
                data-menu-open
                class="icon-btn -ml-2 lg:hidden"
                aria-label="Buka menu navigasi"
                aria-controls="mobile-menu"
                aria-expanded="false"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h10" stroke-linecap="round" />
                </svg>
            </button>

            <nav class="hidden items-center gap-5 lg:flex xl:gap-7" aria-label="Navigasi utama">
                @foreach ($navLinks as $link)
                    @if (isset($link['route']))
                        <a
                            href="{{ route($link['route']) }}"
                            class="nav-link {{ ! empty($link['active']) ? 'is-active' : '' }}"
                            @if (! empty($link['active'])) aria-current="page" @endif
                        >
                            {{ $link['label'] }}
                        </a>
                    @else
                        <a
                            href="{{ $isHome ? $link['href'] : $homeUrl.$link['href'] }}"
                            data-nav-link="{{ ltrim($link['href'], '#') }}"
                            class="nav-link"
                        >
                            {{ $link['label'] }}
                        </a>
                    @endif
                @endforeach
            </nav>
        </div>

        <x-logo class="justify-self-center text-[1.7rem] lg:text-[1.85rem]" />

        <div class="-mr-1 flex items-center justify-end gap-0 sm:mr-0 sm:gap-2">
            <button
                type="button"
                data-search-open
                class="icon-btn h-9 w-9 sm:h-10 sm:w-10"
                aria-label="Cari produk"
                aria-controls="search-panel"
                aria-expanded="false"
            >
                <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <circle cx="11" cy="11" r="6.75" />
                    <path d="m16 16 4.25 4.25" stroke-linecap="round" />
                </svg>
            </button>

            @guest
                <a
                    href="{{ route('login') }}"
                    class="icon-btn hidden h-9 w-9 sm:inline-flex sm:h-10 sm:w-10"
                    aria-label="Masuk atau daftar akun"
                    title="Masuk / Daftar"
                >
                    <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="12" cy="8.5" r="3.5" />
                        <path d="M5 20a7 7 0 0 1 14 0" stroke-linecap="round" />
                    </svg>
                </a>
            @endguest

            @auth
                <details data-account-menu class="relative hidden sm:block">
                    <summary
                        class="icon-btn h-9 w-9 cursor-pointer list-none sm:h-10 sm:w-10 [&::-webkit-details-marker]:hidden"
                        aria-label="Akun {{ auth()->user()->name }}"
                    >
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="8.5" r="3.5" />
                            <path d="M5 20a7 7 0 0 1 14 0" stroke-linecap="round" />
                        </svg>
                    </summary>

                    <div class="absolute right-0 top-full z-50 mt-2 w-60 rounded-2xl border border-line bg-white p-4 shadow-xl">
                        <p class="text-[10px] font-semibold uppercase tracking-label text-stone">Masuk sebagai</p>
                        <p class="mt-1 truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                        <p class="mt-0.5 truncate text-[12px] text-stone">{{ auth()->user()->email }}</p>

                        <form action="{{ route('logout') }}" method="POST" class="mt-3 border-t border-line pt-3">
                            @csrf
                            <button type="submit" class="inline-flex w-full items-center justify-between gap-2 rounded-xl px-2 py-2 text-left text-[13px] font-medium text-ink transition hover:bg-ecru">
                                Keluar
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path d="M10 5H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h4M15 8l4 4-4 4M19 12H9" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </details>
            @endauth

            <a
                href="{{ route('wishlist.show') }}"
                class="icon-btn relative h-9 w-9 sm:h-10 sm:w-10"
                aria-label="Daftar favorit{{ $wishlistCount > 0 ? ', '.$wishlistCount.' produk' : '' }}"
            >
                <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M12 20.25 4.6 13.2a4.7 4.7 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.6.6.6-.6a4.8 4.8 0 0 1 6.8 0 4.7 4.7 0 0 1 0 6.8L12 20.25Z" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                @if ($wishlistCount > 0)
                    <span data-wishlist-badge class="absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-wine px-1 text-[9px] font-semibold leading-none text-paper tabular-nums" aria-hidden="true">
                        {{ $wishlistCount > 9 ? '9+' : $wishlistCount }}
                    </span>
                @endif
            </a>

            <a
                href="{{ route('cart.show') }}"
                class="icon-btn relative h-9 w-9 sm:h-10 sm:w-10"
                aria-label="Keranjang belanja{{ $cartCount > 0 ? ', '.$cartCount.' item' : '' }}"
            >
                <svg class="h-[19px] w-[19px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="M5 8h14l1 12H4L5 8Z" stroke-linejoin="round" />
                    <path d="M9 10V7a3 3 0 0 1 6 0v3" stroke-linecap="round" />
                </svg>
                @if ($cartCount > 0)
                    <span class="absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-wine px-1 text-[9px] font-semibold leading-none text-paper tabular-nums" aria-hidden="true">
                        {{ $cartCount > 9 ? '9+' : $cartCount }}
                    </span>
                @endif
            </a>
        </div>
    </div>
</header>
