@php
    $isHome = request()->routeIs('home');
    $homeUrl = route('home');
    $anchor = fn (string $hash): string => $isHome ? $hash : $homeUrl.$hash;
@endphp

<footer class="bg-ink text-paper">
    <div class="site-container pt-12 lg:pt-16 {{ $isHome ? 'pb-24 lg:pb-8' : 'pb-8' }}">
        <div class="grid gap-10 border-b border-paper/10 pb-10 lg:grid-cols-12 lg:gap-8">
            <div class="lg:col-span-5">
                <x-logo accent="text-[#E7B7BE]" class="text-[1.8rem] text-paper" />
                <p class="mt-4 max-w-xs text-sm leading-relaxed text-paper/60">
                    Esensial untuk gaya sehari-hari. Dibuat untuk dipakai, dicuci, dan diulang—lagi dan lagi.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-7">
                <div>
                    <h3 class="font-sans text-[10px] font-semibold uppercase tracking-label text-paper/60">Jelajahi</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-paper/70">
                        <li><a href="{{ route('catalog.index') }}" class="footer-link">Katalog</a></li>
                        <li><a href="{{ $anchor('#kategori') }}" class="footer-link">Kategori</a></li>
                        <li><a href="{{ $anchor('#baru') }}" class="footer-link">Koleksi Baru</a></li>
                        <li><a href="{{ $anchor('#lookbook') }}" class="footer-link">Lookbook</a></li>
                        <li><a href="{{ $anchor('#tentang') }}" class="footer-link">Tentang B&amp;V</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="font-sans text-[10px] font-semibold uppercase tracking-label text-paper/60">Kategori</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-paper/70">
                        <li><a href="{{ $isHome ? '#baru' : route('home', ['kategori' => 'wanita']).'#baru' }}" data-category-link="wanita" class="footer-link">Wanita</a></li>
                        <li><a href="{{ $isHome ? '#baru' : route('home', ['kategori' => 'pria']).'#baru' }}" data-category-link="pria" class="footer-link">Pria</a></li>
                        <li><a href="{{ $isHome ? '#baru' : route('home', ['kategori' => 'anak']).'#baru' }}" data-category-link="anak" class="footer-link">Anak</a></li>
                        <li><a href="{{ $isHome ? '#baru' : route('home', ['kategori' => 'aksesori']).'#baru' }}" data-category-link="aksesori" class="footer-link">Aksesori</a></li>
                    </ul>
                </div>

                <div class="col-span-2 sm:col-span-1">
                    <h3 class="font-sans text-[10px] font-semibold uppercase tracking-label text-paper/60">Kontak</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-paper/70">
                        <li>
                            <a href="mailto:hello@bv.id" class="footer-link underline decoration-paper/25 underline-offset-4">hello@bv.id</a>
                        </li>
                        <li class="text-paper/65">Senin–Sabtu, 09.00–18.00 WIB</li>
                        <li class="text-paper/65">Jakarta, Indonesia</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-2 pt-5 text-[11.5px] text-paper/60 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} B&amp;V. Semua hak dilindungi.</p>
            <p class="flex items-center gap-3">
                <span>Jakarta, Indonesia</span>
                <span class="h-1 w-1 rounded-full bg-paper/25" aria-hidden="true"></span>
                <a href="{{ $anchor('#top') }}" class="transition-colors hover:text-paper">Kembali ke atas ↑</a>
            </p>
        </div>
    </div>
</footer>
