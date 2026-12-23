@extends('layouts.storefront')

@section('title', 'Admin · Produk & Stok — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('admin.partials.nav', ['active' => 'products'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">Produk &amp; stok.</h1>

        <div class="mt-6 overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-left text-[13px]">
                <thead>
                    <tr class="border-b border-line text-[11px] uppercase tracking-label text-stone">
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @foreach ($products as $product)
                        <tr data-admin-product="{{ $product->slug }}">
                            <td class="px-4 py-3 font-medium text-ink">{{ $product->name }}</td>
                            <td class="px-4 py-3 tabular-nums">
                                {{ \App\Support\Catalog::rupiah($product->effectivePrice()) }}
                                @if ($product->hasActiveLimitedOffer())
                                    <span class="ml-1 rounded-full bg-wine/10 px-2 py-0.5 text-[10px] font-semibold text-wine">Limited Offer</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 tabular-nums">{{ $product->variants->sum('stock') }} pcs</td>
                            <td class="px-4 py-3">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-wine hover:text-ink">Kelola</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
