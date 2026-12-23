@extends('layouts.admin')

@section('title', 'Admin · Dashboard — B&V')
@section('page_title', 'Dashboard')
@section('breadcrumb', 'Ringkasan Toko & Sinkronisasi Website')

@section('content')
    {{-- Row 1: Hero Promo Card (8 cols) + Trending Products Card (4 cols) --}}
    <div class="grid gap-6 xl:grid-cols-12">
        @if ($promoProduct !== null)
            @php
                $promoVariant = $promoProduct->variants->first();
                $promoImage = $promoVariant ? $promoVariant->imagePath() : 'images/hero.jpg';
                $promoPrice = $promoProduct->effectivePrice();
                $promoCompare = $promoProduct->effectiveComparePrice();
                $promoPercent = $promoCompare && $promoCompare > $promoPrice
                    ? (int) round((($promoCompare - $promoPrice) / $promoCompare) * 100)
                    : null;
            @endphp

            <div class="grid overflow-hidden rounded-lg border border-line bg-white sm:grid-cols-12 xl:col-span-8">
                <div class="flex flex-col justify-between p-6 sm:col-span-7 sm:p-7">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-label text-wine">
                            @if ($promoPercent)
                                Promo · Diskon hingga {{ $promoPercent }}%
                            @else
                                Sorotan Toko B&amp;V
                            @endif
                        </p>

                        <h1 class="mt-5 font-display text-[1.6rem] leading-[1.15] tracking-[-0.02em] text-ink sm:text-[1.95rem]">
                            {{ $promoProduct->name }}
                        </h1>

                        <p class="mt-2.5 line-clamp-2 text-[13.5px] leading-relaxed text-stone">
                            {{ $promoProduct->description }}
                        </p>

                        <div class="mt-4 flex flex-wrap items-baseline gap-2.5">
                            <span class="font-display text-xl font-bold text-ink tabular-nums">
                                {{ \App\Support\Catalog::rupiah($promoPrice) }}
                            </span>
                            @if ($promoCompare)
                                <span class="text-[13px] font-medium text-wine line-through tabular-nums">
                                    {{ \App\Support\Catalog::rupiah($promoCompare) }}
                                </span>
                            @endif
                            @if ($promoProduct->hasActiveLimitedOffer())
                                <span class="rounded-full bg-ecru px-2.5 py-0.5 text-[11px] font-semibold text-ink">
                                    Limited Offer Aktif
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('admin.products.edit', $promoProduct) }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-md bg-ink px-5 py-2.5 text-[13px] font-semibold text-paper transition hover:bg-wine"
                        >
                            Kelola Promo
                        </a>
                        <a
                            href="{{ route('products.show', $promoProduct->slug) }}"
                            class="inline-flex min-h-10 items-center justify-center rounded-md border border-line bg-paper px-4 py-2.5 text-[12.5px] font-semibold text-ink transition hover:border-ink"
                        >
                            Lihat di Website ↗
                        </a>
                    </div>
                </div>

                <div class="relative min-h-[220px] bg-mist sm:col-span-5">
                    <img
                        src="{{ asset($promoImage) }}"
                        alt="{{ $promoProduct->name }}"
                        width="700"
                        height="900"
                        class="h-full w-full object-cover object-top"
                    >
                </div>
            </div>
        @endif

        {{-- Trending Card --}}
        <div class="rounded-lg border border-line bg-white p-5 sm:p-6 xl:col-span-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg font-bold text-ink">Trending di Toko</h2>
                <a href="{{ route('admin.products.index') }}" class="text-[12px] font-semibold text-wine hover:text-ink">
                    Semua →
                </a>
            </div>

            <div class="mt-4 space-y-3">
                @foreach ($trendingProducts as $item)
                    @php
                        $itemVariant = $item->variants->first();
                        $itemImage = $itemVariant ? $itemVariant->imagePath() : 'images/hero.jpg';
                        $itemPrice = $item->effectivePrice();
                        $itemCompare = $item->effectiveComparePrice();
                    @endphp
                    <a
                        href="{{ route('admin.products.edit', $item) }}"
                        class="flex items-center gap-3.5 rounded-xl border border-line/80 bg-paper/70 p-2.5 transition hover:border-ink/30 hover:bg-white"
                    >
                        <img
                            src="{{ asset($itemImage) }}"
                            alt=""
                            width="112"
                            height="140"
                            class="h-14 w-14 shrink-0 rounded-xl bg-mist object-cover"
                        >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[13.5px] font-semibold text-ink">{{ $item->name }}</p>
                            <p class="truncate text-[11.5px] text-stone">
                                {{ $item->category_label }} · {{ $item->variants->sum('stock') }} pcs tersisa
                            </p>
                        </div>
                        <div class="shrink-0 text-right tabular-nums">
                            <p class="text-[13px] font-bold text-ink">{{ \App\Support\Catalog::rupiah($itemPrice) }}</p>
                            @if ($itemCompare)
                                <p class="text-[11px] font-medium text-wine line-through">{{ \App\Support\Catalog::rupiah($itemCompare) }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Row 2: Live Category Strip --}}
    <div class="mt-6 rounded-lg border border-line bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display text-lg font-bold text-ink">Kategori Website</h2>
                <p class="text-[12px] text-stone">Klik kategori untuk mengelola produk di admin atau buka langsung di toko.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="text-[12px] font-semibold text-wine hover:text-ink">
                Buka Katalog Website ↗
            </a>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3.5 sm:grid-cols-4">
            @foreach ($catalogCategories as $category)
                @php
                    $catCount = (int) ($categoryCounts[$category['filter']] ?? 0);
                @endphp
                <div class="group rounded-2xl border border-line/80 bg-paper/65 p-3 transition hover:border-ink/30 hover:bg-white">
                    <a href="{{ route('admin.products.index', ['kategori' => $category['filter']]) }}" class="block overflow-hidden rounded-xl bg-ecru">
                        <img
                            src="{{ asset($category['image']) }}"
                            alt="{{ $category['name'] }}"
                            width="400"
                            height="480"
                            loading="lazy"
                            class="aspect-[4/4.2] w-full object-cover {{ $category['position'] }} transition duration-500 group-hover:scale-[1.03]"
                        >
                    </a>
                    <div class="mt-3 flex items-center justify-between gap-2 px-1">
                        <a href="{{ route('admin.products.index', ['kategori' => $category['filter']]) }}" class="font-display text-[14.5px] font-bold text-ink hover:text-wine">
                            {{ $category['name'] }}
                        </a>
                        <a
                            href="{{ route('catalog.index', ['kategori' => $category['filter']]) }}"
                            class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-semibold text-stone ring-1 ring-line transition hover:text-ink tabular-nums"
                            title="Lihat kategori {{ $category['name'] }} di website"
                        >
                            {{ $catCount }} item ↗
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Row 3: Live Storefront Products Grid --}}
    <div class="mt-6 rounded-lg border border-line bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-lg font-bold text-ink">Katalog Produk Live</h2>
                <p class="text-[12px] text-stone">Perubahan harga, stok, atau status di sini langsung berubah di website B&amp;V.</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.products.index') }}" class="rounded-md border border-line px-4 py-2 text-[12px] font-semibold text-ink hover:border-ink">
                    Lihat Tabel
                </a>
                <a href="{{ route('admin.products.create') }}" class="rounded-md bg-ink px-4 py-2 text-[12px] font-semibold text-paper transition hover:bg-wine">
                    + Tambah Produk
                </a>
            </div>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($showcaseProducts as $card)
                @php
                    $p = $card['model'];
                @endphp
                <article class="group flex flex-col justify-between rounded-2xl border border-line/80 bg-paper/60 p-3 transition hover:border-ink/30 hover:bg-white">
                    <div>
                        <a href="{{ route('admin.products.edit', $p) }}" class="relative block aspect-[4/4.6] overflow-hidden rounded-xl bg-mist">
                            <img
                                src="{{ asset($card['image']) }}"
                                alt="{{ $p->name }}"
                                width="500"
                                height="600"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]"
                            >
                            <span class="absolute left-2.5 top-2.5 rounded-full bg-paper/95 px-2.5 py-0.5 text-[10.5px] font-semibold text-ink shadow-xs tabular-nums">
                                {{ $card['stock'] }} pcs
                            </span>
                        </a>

                        <h3 class="mt-3 truncate text-[13.5px] font-semibold text-ink">
                            <a href="{{ route('admin.products.edit', $p) }}" class="hover:text-wine">{{ $p->name }}</a>
                        </h3>

                        <div class="mt-1 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-0.5 text-wine" aria-label="Rating {{ $card['avg_rating'] }}">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg class="h-3.5 w-3.5 {{ $s <= round($card['avg_rating']) ? 'text-wine' : 'text-line' }} fill-current" viewBox="0 0 20 20">
                                        <path d="m9.05 2.93c.3-.92 1.6-.92 1.9 0l1.28 3.95a1 1 0 0 0 .95.69h4.16c.97 0 1.37 1.24.59 1.81l-3.37 2.45a1 1 0 0 0-.36 1.12l1.28 3.95c.3.92-.75 1.68-1.54 1.12l-3.37-2.45a1 1 0 0 0-1.18 0l-3.37 2.45c-.79.56-1.84-.2-1.54-1.12l1.28-3.95a1 1 0 0 0-.36-1.12L2.07 9.38c-.78-.57-.38-1.81.59-1.81h4.16a1 1 0 0 0 .95-.69l1.28-3.95Z" />
                                    </svg>
                                @endfor
                                <span class="ml-1 text-[11px] font-medium text-stone tabular-nums">({{ $card['review_count'] }})</span>
                            </div>

                            <span class="text-[12.5px] font-bold text-ink tabular-nums">
                                {{ \App\Support\Catalog::rupiah($p->effectivePrice()) }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3 flex items-center gap-2 border-t border-line pt-2.5 text-[11.5px] font-semibold">
                        <a href="{{ route('admin.products.edit', $p) }}" class="flex-1 rounded-lg bg-ink py-1.5 text-center text-paper transition hover:bg-wine">
                            Edit Stok
                        </a>
                        <a href="{{ route('products.show', $p->slug) }}" class="rounded-lg border border-line bg-white px-2.5 py-1.5 text-stone transition hover:text-ink">
                            Toko ↗
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>

    {{-- Row 4: Operational Metrics, Recent Orders & Low Stock --}}
    <dl class="mt-6 grid grid-cols-2 gap-3.5 lg:grid-cols-4">
        @foreach ([
            ['label' => 'Produk aktif', 'value' => $activeProductCount.' / '.$productCount, 'hint' => 'Tampil di website'],
            ['label' => 'Total pesanan', 'value' => $orderCount, 'hint' => $pendingOrderCount.' perlu diproses'],
            ['label' => 'Retur & Restock', 'value' => $pendingReturnCount.' / '.$pendingRestockCount, 'hint' => 'Retur pending · Email restock'],
            ['label' => 'Pendapatan', 'value' => \App\Support\Catalog::rupiah($revenue), 'hint' => 'Pesanan terbayar'],
        ] as $stat)
            <div class="rounded-lg border border-line bg-white p-4 sm:p-5">
                <dt class="text-[10.5px] font-semibold uppercase tracking-label text-stone">{{ $stat['label'] }}</dt>
                <dd class="mt-1.5 font-display text-xl font-bold text-ink tabular-nums sm:text-2xl">{{ $stat['value'] }}</dd>
                <p class="mt-1 text-[11.5px] text-stone">{{ $stat['hint'] }}</p>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-lg border border-line bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between border-b border-line/70 pb-3.5">
                <h2 class="font-display text-lg font-bold text-ink">Pesanan terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-[12px] font-semibold text-wine hover:text-ink">Lihat semua →</a>
            </div>
            <ul class="mt-2 divide-y divide-line/70 text-[13px]">
                @forelse ($recentOrders as $order)
                    @php
                        $pillClass = match ($order->status) {
                            'completed', 'paid' => 'bg-ink text-paper',
                            'shipped', 'processing' => 'bg-ecru text-ink',
                            'cancelled' => 'bg-wine/10 text-wine',
                            default => 'bg-paper text-stone ring-1 ring-line',
                        };
                    @endphp
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-ink hover:text-wine">{{ $order->order_number }}</a>
                            <p class="truncate text-[11.5px] text-stone">{{ $order->customer_name }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold {{ $pillClass }}">
                            {{ $order->statusLabel() }}
                        </span>
                        <span class="shrink-0 font-bold tabular-nums text-ink">{{ \App\Support\Catalog::rupiah($order->total) }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-stone">Belum ada pesanan.</li>
                @endforelse
            </ul>
        </div>

        <div class="rounded-lg border border-line bg-white p-5 sm:p-6">
            <div class="flex items-center justify-between border-b border-line/70 pb-3.5">
                <h2 class="font-display text-lg font-bold text-ink">Stok menipis</h2>
                <a href="{{ route('admin.restock.index') }}" class="text-[12px] font-semibold text-wine hover:text-ink">Cek Restock →</a>
            </div>
            <ul class="mt-2 divide-y divide-line/70 text-[13px]">
                @forelse ($lowStockVariants as $variant)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-ink">{{ $variant->product?->name }}</p>
                            <p class="text-[11.5px] text-stone">{{ $variant->color }} · {{ $variant->sku }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11.5px] font-semibold tabular-nums {{ $variant->stock === 0 ? 'bg-wine/10 text-wine' : 'bg-ecru text-ink' }}">
                            {{ $variant->stock }} pcs
                        </span>
                    </li>
                @empty
                    <li class="py-6 text-center text-stone">Semua stok aman.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
