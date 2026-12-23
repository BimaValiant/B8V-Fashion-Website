<nav
    class="mobile-bottom-nav fixed inset-x-0 bottom-0 z-30 border-t border-line/80 bg-paper/95 backdrop-blur-md lg:hidden"
    aria-label="Navigasi cepat"
>
    <div class="pb-safe mx-auto grid max-w-md grid-cols-4 px-2 pt-1">
        <a href="#top" data-nav-link="top" class="mobile-nav-link is-active" aria-current="location">
            <span class="mobile-nav-indicator" aria-hidden="true"></span>
            <svg class="h-[21px] w-[21px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="m4 10.5 8-6.5 8 6.5V20a1 1 0 0 1-1 1h-4.5v-6h-5v6H5a1 1 0 0 1-1-1v-9.5Z" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>Beranda</span>
        </a>

        <a href="{{ route('catalog.index') }}" class="mobile-nav-link">
            <span class="mobile-nav-indicator" aria-hidden="true"></span>
            <svg class="h-[21px] w-[21px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <rect x="4" y="4" width="6.5" height="6.5" rx="1" />
                <rect x="13.5" y="4" width="6.5" height="6.5" rx="1" />
                <rect x="4" y="13.5" width="6.5" height="6.5" rx="1" />
                <rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1" />
            </svg>
            <span>Katalog</span>
        </a>

        <a href="#baru" data-nav-link="baru" class="mobile-nav-link">
            <span class="mobile-nav-indicator" aria-hidden="true"></span>
            <svg class="h-[21px] w-[21px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M5 8h14l1 12H4L5 8Z" stroke-linejoin="round" />
                <path d="M9 10V7a3 3 0 0 1 6 0v3" stroke-linecap="round" />
            </svg>
            <span>Koleksi</span>
        </a>

        <a href="#tentang" data-nav-link="tentang" class="mobile-nav-link">
            <span class="mobile-nav-indicator" aria-hidden="true"></span>
            <svg class="h-[21px] w-[21px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <circle cx="12" cy="12" r="8.5" />
                <path d="M12 11v5.5M12 7.75v.1" stroke-linecap="round" />
            </svg>
            <span>Cerita</span>
        </a>
    </div>
</nav>
