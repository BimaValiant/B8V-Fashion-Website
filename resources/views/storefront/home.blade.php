@use('App\Support\Catalog')
@extends('layouts.storefront')

@php
    $palette = [
        ['name' => 'Burgundy', 'class' => 'bg-wine'],
        ['name' => 'Ink', 'class' => 'bg-ink'],
        ['name' => 'Ecru', 'class' => 'bg-ecru'],
        ['name' => 'Sand', 'class' => 'bg-sand'],
    ];

    $lookbookTiles = [
        [
            'name' => 'Wanita',
            'image' => 'images/lookbook.jpg',
            'position' => 'object-[50%_20%]',
            'filter' => 'wanita',
        ],
        [
            'name' => 'Pria',
            'image' => 'images/categories/pria.jpg',
            'position' => 'object-[50%_18%]',
            'filter' => 'pria',
        ],
        [
            'name' => 'Anak',
            'image' => 'images/categories/anak.jpg',
            'position' => 'object-[50%_22%]',
            'filter' => 'anak',
        ],
        [
            'name' => 'Aksesori',
            'image' => 'images/categories/aksesori.jpg',
            'position' => 'object-[62%_52%]',
            'filter' => 'aksesori',
        ],
    ];

    $principles = [
        [
            'number' => '01',
            'title' => 'Bahan yang terasa lebih baik',
            'text' => 'Katun pilihan, linen blend, dan denim yang nyaman sejak pemakaian pertama.',
        ],
        [
            'number' => '02',
            'title' => 'Potongan yang membebaskan',
            'text' => 'Siluet bersih dengan ruang gerak cukup—tanpa terlihat kaku atau berlebihan.',
        ],
        [
            'number' => '03',
            'title' => 'Warna yang mudah dipadupadankan',
            'text' => 'Palet netral yang tenang, sesekali ditemani satu warna berani untuk penyeimbang.',
        ],
    ];
@endphp

@section('content')
    {{-- Hero --}}
    <section class="pt-3 sm:pt-5" aria-labelledby="hero-heading">
        <div class="site-container">
            <div class="relative h-[68svh] min-h-[520px] max-h-[720px] overflow-hidden rounded-2xl bg-ecru lg:h-[min(76svh,700px)]">
                <img
                    src="{{ asset('images/hero.jpg') }}"
                    alt="Model mengenakan coat burgundy dan kacamata hitam"
                    width="1200"
                    height="1500"
                    fetchpriority="high"
                    class="absolute inset-0 h-full w-full object-cover object-[50%_24%]"
                >
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/10 to-ink/25" aria-hidden="true"></div>

                <div class="absolute inset-0 flex flex-col justify-between p-5 sm:p-8 lg:p-10">
                    <div>
                        <p class="inline-flex items-center gap-2 rounded-full bg-ink/55 px-3.5 py-1.5 text-[10.5px] font-semibold uppercase tracking-label text-paper backdrop-blur">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#E7B7BE]" aria-hidden="true"></span>
                            Koleksi Terbaru · 2026
                        </p>
                    </div>

                    <div>
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between sm:gap-8">
                            <p class="max-w-sm text-[13.5px] leading-relaxed text-paper/90 sm:text-[15px]">
                                Gaya sehari-hari, tanpa banyak bicara. Potongan bersih, bahan yang nyaman, dan warna yang mudah dipadupadankan.
                            </p>

                            <a href="{{ route('catalog.index') }}" class="btn-light group self-start sm:self-auto">
                                Jelajahi Koleksi
                                <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>
                        </div>

                        <h1
                            id="hero-heading"
                            class="mt-5 font-display text-[clamp(3.4rem,17vw,5rem)] uppercase leading-[0.82] tracking-[-0.045em] text-paper sm:mt-6 sm:text-[clamp(4.5rem,11vw,9rem)]"
                        >
                            <span class="block sm:inline">Everyday</span>
                            <span class="block sm:inline">Edit</span>
                        </h1>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Kategori --}}
    <section id="kategori" class="scroll-mt-24 py-14 sm:py-20" aria-labelledby="kategori-heading">
        <div class="site-container">
            <div class="reveal flex items-end justify-between gap-6">
                <div>
                    <p class="eyebrow">Kategori</p>
                    <h2 id="kategori-heading" class="mt-2.5 font-display text-[1.9rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.5rem]">
                        Cari berdasarkan kategori.
                    </h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-stone">
                        Pilih kategori untuk langsung membuka katalog dengan filter yang sesuai.
                    </p>
                </div>

                <a href="{{ route('catalog.index') }}" class="group hidden shrink-0 items-center gap-3 pb-1 text-[13px] font-medium text-stone transition-colors hover:text-ink sm:inline-flex">
                    Lihat semua
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border border-line text-ink transition duration-300 group-hover:border-ink">
                        <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </a>
            </div>

            <div class="mx-auto mt-8 grid max-w-4xl grid-cols-4 gap-2.5 sm:mt-11 sm:gap-7 lg:gap-10">
                @foreach ($categories as $category)
                    <a
                        href="{{ route('catalog.index', ['kategori' => $category['filter']]) }}"
                        class="reveal group flex flex-col items-center text-center"
                        style="--reveal-delay: {{ $loop->index * 60 }}ms"
                    >
                        <span class="block aspect-square w-full max-w-[172px] overflow-hidden rounded-full bg-ecru ring-1 ring-ink/5 transition duration-500 group-hover:ring-ink/25">
                            <img
                                src="{{ asset($category['image']) }}"
                                alt="Koleksi {{ $category['name'] }} B&V"
                                width="720"
                                height="920"
                                loading="lazy"
                                class="h-full w-full object-cover {{ $category['position'] }} transition duration-700 ease-out group-hover:scale-[1.06]"
                            >
                        </span>
                        <span class="mt-3 block font-display text-[15px] font-bold leading-none text-ink transition-colors group-hover:text-wine sm:mt-4 sm:text-xl">
                            {{ $category['name'] }}
                        </span>
                        <span class="mt-1.5 block text-[11px] text-stone tabular-nums">
                            {{ $filterCounts->get($category['filter'], 0) }} produk
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Promo / diskon --}}
    @if (count($saleProducts))
        @php
            $sale = $saleProducts[0];
        @endphp

        <section id="promo" class="scroll-mt-24 border-y border-line/70 bg-ecru/40 py-14 sm:py-20" aria-labelledby="promo-heading">
            <div class="site-container">
                <div class="reveal grid overflow-hidden rounded-3xl border border-line bg-white lg:grid-cols-2">
                    <a href="{{ route('products.show', $sale['slug']) }}" class="group relative block bg-mist">
                        <img
                            src="{{ asset($sale['image']) }}"
                            alt="{{ $sale['name'] }}"
                            width="700"
                            height="900"
                            loading="lazy"
                            class="aspect-[4/5] w-full object-cover transition duration-700 ease-out group-hover:scale-[1.02] lg:h-full"
                        >
                        @if ($sale['badge'])
                            <span class="pointer-events-none absolute left-4 top-4 rounded-full bg-wine px-3 py-1.5 text-[10px] font-semibold uppercase tracking-label text-paper tabular-nums">
                                {{ $sale['badge'] }}
                            </span>
                        @endif
                    </a>

                    <div class="flex flex-col justify-center p-6 sm:p-10 lg:p-12">
                        <p class="eyebrow">Promo Minggu Ini</p>
                        <h2 id="promo-heading" class="mt-2.5 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.6rem]">
                            Lagi diskon.
                        </h2>

                        @if (! empty($sale['limited_offer_ends_at']))
                            <div class="mt-3">
                                <x-limited-offer-countdown :ends-at="$sale['limited_offer_ends_at']" />
                            </div>
                        @endif
                        <p class="mt-4 max-w-md text-sm leading-relaxed text-stone">
                            {{ $sale['description'] }}
                        </p>

                        <p class="mt-6 font-display text-xl font-bold leading-none text-ink sm:text-2xl">
                            {{ $sale['name'] }}
                        </p>

                        <div class="mt-3 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span class="text-[1.35rem] font-semibold text-wine tabular-nums">
                                {{ Catalog::rupiah($sale['price']) }}
                            </span>
                            @if ($sale['compare_price'])
                                <span class="text-[13px] text-stone line-through tabular-nums">
                                    {{ Catalog::rupiah($sale['compare_price']) }}
                                </span>
                                <span class="rounded-full bg-wine/10 px-2.5 py-1 text-[10.5px] font-semibold uppercase tracking-label text-wine tabular-nums">
                                    Hemat {{ Catalog::rupiah($sale['compare_price'] - $sale['price']) }}
                                </span>
                            @endif
                        </div>

                        <div class="mt-7 flex flex-wrap gap-3">
                            <a href="{{ route('products.show', $sale['slug']) }}" class="btn-dark group">
                                Lihat Produk
                                <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </a>
                            <a href="{{ route('catalog.index', ['koleksi' => 'diskon']) }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-line px-5 py-3 text-[13px] font-semibold text-ink transition duration-300 hover:border-ink">
                                Semua Diskon
                            </a>
                        </div>

                        @if (count($saleProducts) > 1)
                            <div class="mt-6 flex flex-wrap gap-2">
                                @foreach (array_slice($saleProducts, 1) as $otherSale)
                                    <a href="{{ route('products.show', $otherSale['slug']) }}" class="rounded-full border border-line px-3 py-1.5 text-[11.5px] font-medium text-stone transition hover:border-ink hover:text-ink">
                                        {{ $otherSale['name'] }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Koleksi baru --}}
    <section id="baru" class="scroll-mt-24 border-y border-line/70 bg-white py-14 sm:py-20" aria-labelledby="baru-heading">
        <div class="site-container">
            <div class="reveal flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow">New Arrivals</p>
                    <h2 id="baru-heading" class="mt-2.5 font-display text-[1.9rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.5rem]">
                        Baru diluncurkan.
                    </h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-stone">
                        Potongan esensial terbaru dengan detail yang dipikirkan matang. Baru masuk ke koleksi B&amp;V.
                    </p>
                </div>

                <a href="{{ route('catalog.index', ['koleksi' => 'baru']) }}" class="group inline-flex shrink-0 items-center gap-3 self-start pb-1 text-[13px] font-medium text-stone transition-colors hover:text-ink sm:self-auto">
                    Lihat semua produk baru
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border border-line text-ink transition duration-300 group-hover:border-ink">
                        <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </a>
            </div>

            <div class="reveal mt-8 grid grid-cols-2 gap-x-3 gap-y-8 sm:mt-10 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($newArrivals as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    {{-- Produk andalan --}}
    <section id="andalan" class="scroll-mt-24 py-14 sm:py-20" aria-labelledby="andalan-heading">
        <div class="site-container">
            <div class="reveal flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="eyebrow">Pilihan B&amp;V</p>
                    <h2 id="andalan-heading" class="mt-2.5 font-display text-[1.9rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.5rem]">
                        Produk andalan.
                    </h2>
                    <p class="mt-3 max-w-md text-sm leading-relaxed text-stone">
                        Best seller, edisi terbatas, dan potongan favorit yang paling sering dipilih pelanggan.
                    </p>
                </div>

                <a href="{{ route('catalog.index') }}" class="group inline-flex shrink-0 items-center gap-3 self-start pb-1 text-[13px] font-medium text-stone transition-colors hover:text-ink sm:self-auto">
                    Lihat semua produk
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border border-line text-ink transition duration-300 group-hover:border-ink">
                        <svg class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </a>
            </div>

            <div class="reveal mt-8 grid grid-cols-2 gap-x-3 gap-y-8 sm:mt-10 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($featuredProducts as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        </div>
    </section>

    {{-- Lookbook --}}
    @include('storefront.partials.recently-viewed', ['viewedProducts' => $recentlyViewedProducts])
    <section id="lookbook" class="scroll-mt-24 border-t border-line/70 py-14 sm:py-20" aria-labelledby="lookbook-heading">
        <div class="site-container">
            <div class="reveal flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between lg:gap-10">
                <div class="max-w-2xl">
                    <p class="eyebrow">Lookbook · Edisi 01</p>
                    <h2 id="lookbook-heading" class="mt-2.5 font-display text-[1.9rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.5rem]">
                        Satu warna berani, sisanya netral.
                    </h2>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-stone">
                        Kunci tampilan musim ini sederhana: pilih satu statement piece, lalu biarkan potongan netral bekerja untukmu. Cocok dari meeting pagi sampai kopi sore.
                    </p>
                </div>

                <div class="shrink-0">
                    <p class="text-[10px] font-semibold uppercase tracking-label text-stone">Palet musim ini</p>
                    <ul class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2.5">
                        @foreach ($palette as $color)
                            <li class="flex items-center gap-2">
                                <span class="h-4 w-4 rounded-full ring-1 ring-ink/10 {{ $color['class'] }}" aria-hidden="true"></span>
                                <span class="text-xs font-medium text-ink">{{ $color['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-3 sm:mt-10 sm:gap-4 lg:grid-cols-4 lg:gap-5">
                @foreach ($lookbookTiles as $tile)
                    <a
                        href="{{ route('catalog.index', ['kategori' => $tile['filter']]) }}"
                        class="reveal group relative block aspect-[3/4] overflow-hidden rounded-2xl bg-ecru"
                        style="--reveal-delay: {{ $loop->index * 60 }}ms"
                    >
                        <img
                            src="{{ asset($tile['image']) }}"
                            alt="Lookbook {{ $tile['name'] }} B&V"
                            width="720"
                            height="920"
                            loading="lazy"
                            class="absolute inset-0 h-full w-full object-cover {{ $tile['position'] }} transition duration-700 ease-out group-hover:scale-[1.04]"
                        >
                        <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/75 via-ink/5 to-transparent" aria-hidden="true"></span>

                        <span class="absolute inset-x-0 bottom-0 flex items-end justify-between gap-3 p-4 text-paper sm:p-5">
                            <span>
                                <span class="block text-[10px] font-semibold uppercase tracking-label text-paper/70">Koleksi</span>
                                <span class="mt-1 block font-display text-xl font-bold leading-none sm:text-2xl">{{ $tile['name'] }}</span>
                            </span>
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-paper/40 bg-paper/10 backdrop-blur transition duration-300 group-hover:bg-paper group-hover:text-ink">
                                <svg class="h-3.5 w-3.5 transition-transform duration-300 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="reveal mt-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-line bg-white px-5 py-4 sm:px-6">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-label text-wine">StyleHint · Shop the Look</p>
                    <p class="mt-1 text-[13.5px] text-stone">
                        Lihat tag produk di setiap foto OOTD, pilih ukuran masing-masing item, dan beli satu tampilan sekaligus.
                    </p>
                </div>
                <a href="{{ route('stylehint.index') }}" class="btn-dark">
                    Jelajahi StyleHint
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            </div>
        </div>
    </section>

    {{-- Tentang --}}
    <section id="tentang" class="scroll-mt-24 border-t border-line/70 bg-ecru/40 py-14 sm:py-20" aria-labelledby="tentang-heading">
        <div class="site-container">
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="reveal lg:col-span-5">
                    <p class="eyebrow">Tentang B&amp;V</p>
                    <h2 id="tentang-heading" class="mt-2.5 font-display text-[1.9rem] leading-[1.04] tracking-[-0.03em] text-ink sm:text-[2.4rem]">
                        Pakaian yang bekerja lebih keras, tanpa kamu harus memikirkannya.
                    </h2>
                    <p class="mt-5 max-w-md text-base leading-relaxed text-stone sm:text-[17px]">
                        Sedikit, tapi tepat. Itulah cara kami menyusun setiap koleksi.
                    </p>
                </div>

                <div class="flex flex-col justify-between gap-8 lg:col-span-6 lg:col-start-7">
                    <p class="reveal text-[15px] leading-relaxed text-stone sm:text-base">
                        B&amp;V lahir dari satu keyakinan: gaya yang baik tidak harus rumit. Kami merancang essentials yang mudah dipadupadankan, nyaman dipakai seharian, dan tetap terlihat rapi setelah berkali-kali dicuci.
                    </p>

                    <dl class="reveal border-t border-line">
                        @foreach ($principles as $principle)
                            <div class="border-b border-line py-5">
                                <dt class="flex items-baseline gap-4">
                                    <span class="font-display text-lg font-bold leading-none text-wine tabular-nums" aria-hidden="true">{{ $principle['number'] }}</span>
                                    <span class="text-sm font-semibold text-ink sm:text-[15px]">{{ $principle['title'] }}</span>
                                </dt>
                                <dd class="mt-2 max-w-lg pl-9 text-sm leading-relaxed text-stone">{{ $principle['text'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </div>
    </section>
@endsection
