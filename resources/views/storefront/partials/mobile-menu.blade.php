@php
    $isHome = request()->routeIs('home');
    $homeUrl = route('home');
    $menuLinks = [
        ['href' => route('catalog.index'), 'label' => 'Katalog', 'number' => '01'],
        ['href' => route('catalog.index', ['koleksi' => 'baru']), 'label' => 'Koleksi Baru', 'number' => '02'],
        ['href' => route('try-look'), 'label' => 'Try the Look', 'number' => '03'],
        ['href' => route('stylehint.index'), 'label' => 'StyleHint', 'number' => '04'],
        ['href' => route('stylist.index'), 'label' => 'Tanya Stylist', 'number' => '05'],
        ['href' => $isHome ? '#tentang' : $homeUrl.'#tentang', 'label' => 'Tentang B&V', 'number' => '06'],
    ];
@endphp

<div
    id="mobile-menu"
    class="fixed inset-0 z-[80] hidden lg:hidden"
    hidden
    role="dialog"
    aria-modal="true"
    aria-labelledby="mobile-menu-title"
>
    <button
        type="button"
        data-menu-close
        class="absolute inset-0 h-full w-full cursor-default bg-ink/50"
        aria-label="Tutup menu"
        tabindex="-1"
    ></button>

    <div class="mobile-menu-panel absolute inset-y-0 right-0 flex w-[min(23rem,90vw)] flex-col bg-paper shadow-2xl">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <x-logo class="text-[1.65rem]" />

            <button type="button" data-menu-close class="icon-btn -mr-2" aria-label="Tutup menu">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-5 py-6" aria-label="Navigasi mobile">
            <p id="mobile-menu-title" class="eyebrow">Menu</p>

            <ul class="mt-4 flex flex-col">
                @foreach ($menuLinks as $link)
                    <li>
                        <a href="{{ $link['href'] }}" data-menu-link class="flex items-baseline gap-3.5 border-b border-line py-4 font-display text-[1.55rem] leading-none tracking-[-0.02em] text-ink transition-colors hover:text-wine">
                            <span class="font-sans text-[10px] font-semibold tracking-label text-wine tabular-nums">{{ $link['number'] }}</span>
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('catalog.index') }}" data-menu-link class="btn-dark mt-6 w-full">
                Belanja Semua Produk
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </a>

            <div class="mt-6 border-t border-line pt-5">
                <p class="text-[10px] font-semibold uppercase tracking-label text-stone">Akun</p>

                @auth
                    <p class="mt-2 truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                    <p class="truncate text-[12px] text-stone">{{ auth()->user()->email }}</p>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-[12.5px] font-semibold">
                        <a href="{{ route('account.index') }}" data-menu-link class="inline-flex min-h-10 items-center justify-center rounded-md border border-line px-3 text-ink transition hover:border-ink">Akun Saya</a>
                        <a href="{{ route('account.orders.index') }}" data-menu-link class="inline-flex min-h-10 items-center justify-center rounded-md border border-line px-3 text-ink transition hover:border-ink">Pesanan</a>
                        <a href="{{ route('account.addresses.index') }}" data-menu-link class="inline-flex min-h-10 items-center justify-center rounded-md border border-line px-3 text-ink transition hover:border-ink">Alamat</a>
                        @can('access-admin')
                            <a href="{{ route('admin.dashboard') }}" data-menu-link class="inline-flex min-h-10 items-center justify-center rounded-md bg-wine/10 px-3 text-wine transition hover:bg-wine/20">Admin</a>
                        @endcan
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="mt-3">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md border border-line px-5 text-[13px] font-semibold text-ink transition duration-200 hover:border-ink">
                            Keluar
                        </button>
                    </form>
                @else
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <a href="{{ route('login') }}" data-menu-link class="inline-flex min-h-11 items-center justify-center rounded-md border border-line px-4 text-[13px] font-semibold text-ink transition duration-200 hover:border-ink">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" data-menu-link class="inline-flex min-h-11 items-center justify-center rounded-md bg-ink px-4 text-[13px] font-semibold text-paper transition duration-200 hover:bg-wine">
                            Daftar
                        </a>
                    </div>
                    <a href="{{ route('tracking.form') }}" data-menu-link class="mt-2 inline-flex min-h-10 w-full items-center justify-center rounded-md border border-line px-4 text-[12.5px] font-medium text-stone transition hover:border-ink hover:text-ink">
                        Lacak Pesanan
                    </a>
                @endauth
            </div>

            <p class="mt-6 text-[13px] leading-relaxed text-stone">
                Pertanyaan atau bantuan pesanan:
                <a href="mailto:hello@bv.id" class="font-medium text-ink underline decoration-line underline-offset-4">hello@bv.id</a>.
            </p>
        </nav>

        <div class="border-t border-line px-5 py-4 text-[10px] font-semibold uppercase tracking-label text-stone">
            B&amp;V · Jakarta
        </div>
    </div>
</div>
