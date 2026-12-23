@extends('layouts.admin')

@section('title', 'Admin · Produk & Stok — B&V')
@section('page_title', $activeCategory ? 'Koleksi · '.($categories[$activeCategory] ?? 'Produk') : 'Produk & Stok')
@section('breadcrumb', 'Terhubung ke Katalog Website')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-[1.9rem] leading-none text-ink sm:text-[2.25rem]">Produk &amp; stok.</h1>
            <p class="mt-2 text-[13px] text-stone">
                @if ($search !== '')
                    Hasil pencarian “<strong class="text-ink">{{ $search }}</strong>” ·
                @endif
                Menampilkan {{ $products->count() }} produk yang sinkron dengan website B&amp;V.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <a
                href="{{ route('catalog.index', $activeCategory ? ['kategori' => $activeCategory] : []) }}"
                class="inline-flex min-h-10 items-center rounded-full border border-line bg-white px-4 text-[12.5px] font-semibold text-ink transition hover:border-ink"
            >
                Lihat di Website ↗
            </a>
            <a href="{{ route('admin.products.create') }}" class="btn-dark px-5 py-2.5 text-[12.5px]">
                + Tambah Produk
            </a>
        </div>
    </div>

    <div class="mt-5 flex flex-wrap gap-2">
        <a
            href="{{ route('admin.products.index', $search !== '' ? ['q' => $search] : []) }}"
            class="filter-chip border border-line bg-white {{ $activeCategory === null ? 'is-active' : '' }}"
        >
            Semua
        </a>
        @foreach ($categories as $catKey => $catLabel)
            <a
                href="{{ route('admin.products.index', array_filter(['kategori' => $catKey, 'q' => $search !== '' ? $search : null])) }}"
                class="filter-chip border border-line bg-white {{ $activeCategory === $catKey ? 'is-active' : '' }}"
            >
                {{ $catLabel }}
            </a>
        @endforeach
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-[0_2px_10px_-4px_rgba(20,19,18,0.05)]">
        <table class="w-full text-left text-[13px]">
            <thead>
                <tr class="border-b border-line bg-paper/60 text-[11px] uppercase tracking-label text-stone">
                    <th class="px-5 py-3.5">Produk</th>
                    <th class="px-5 py-3.5">Varian</th>
                    <th class="px-5 py-3.5">Harga</th>
                    <th class="px-5 py-3.5">Total Stok</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line/70">
                @forelse ($products as $product)
                    @php
                        $totalStock = $product->variants->sum('stock');
                        $thumbVariant = $product->variants->first();
                        $thumbImage = $thumbVariant ? $thumbVariant->imagePath() : 'images/hero.jpg';
                    @endphp
                    <tr class="transition hover:bg-paper/45" data-admin-product="{{ $product->slug }}">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <img
                                    src="{{ asset($thumbImage) }}"
                                    alt=""
                                    width="80"
                                    height="100"
                                    class="h-12 w-10 shrink-0 rounded-lg bg-mist object-cover"
                                >
                                <div>
                                    <p class="font-semibold text-ink">{{ $product->name }}</p>
                                    <p class="text-[11.5px] text-stone">{{ $product->category_label }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-1.5">
                                @foreach ($product->variants as $variant)
                                    <span
                                        class="h-4 w-4 rounded-full border border-ink/15"
                                        style="background-color: {{ $variant->hex }}"
                                        title="{{ $variant->color }} ({{ $variant->stock }} pcs)"
                                    ></span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-5 py-3.5 tabular-nums">
                            <span class="font-semibold text-ink">{{ \App\Support\Catalog::rupiah($product->effectivePrice()) }}</span>
                            @if ($product->hasActiveLimitedOffer())
                                <span class="ml-1.5 rounded-full bg-wine/10 px-2 py-0.5 text-[10px] font-semibold text-wine">Limited Offer</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 tabular-nums">
                            <span class="rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold {{ $totalStock <= 5 ? 'bg-wine/10 text-wine' : 'bg-ecru text-ink' }}">
                                {{ $totalStock }} pcs
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $product->is_active ? 'bg-ink text-paper' : 'bg-line text-stone' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <a href="{{ route('products.show', $product->slug) }}" class="mr-3 text-[12px] font-medium text-stone hover:text-ink">
                                Toko ↗
                            </a>
                            <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-wine hover:text-ink">
                                Kelola →
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-stone">Tidak ada produk yang cocok dengan pencarianmu.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
