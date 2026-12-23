@extends('layouts.storefront')

@section('title', 'Admin · Dashboard — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('admin.partials.nav', ['active' => 'dashboard'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">Dashboard.</h1>

        <dl class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                'Produk aktif' => $activeProductCount.' / '.$productCount,
                'Total pesanan' => $orderCount,
                'Perlu diproses' => $pendingOrderCount,
                'Pendapatan' => \App\Support\Catalog::rupiah($revenue),
            ] as $label => $value)
                <div class="rounded-2xl border border-line bg-white p-4">
                    <dt class="text-[10.5px] font-semibold uppercase tracking-label text-stone">{{ $label }}</dt>
                    <dd class="mt-1.5 font-display text-xl text-ink tabular-nums">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-line bg-white p-5">
                <h2 class="font-display text-lg text-ink">Pesanan terbaru</h2>
                <ul class="mt-3 divide-y divide-line/70 text-[13px]">
                    @forelse ($recentOrders as $order)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-ink hover:text-wine">{{ $order->order_number }}</a>
                            <span class="text-stone">{{ $order->statusLabel() }}</span>
                            <span class="font-semibold tabular-nums">{{ \App\Support\Catalog::rupiah($order->total) }}</span>
                        </li>
                    @empty
                        <li class="py-3 text-stone">Belum ada pesanan.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-2xl border border-line bg-white p-5">
                <h2 class="font-display text-lg text-ink">Stok menipis</h2>
                <ul class="mt-3 divide-y divide-line/70 text-[13px]">
                    @forelse ($lowStockVariants as $variant)
                        <li class="flex items-center justify-between gap-3 py-2.5">
                            <span>{{ $variant->product?->name }} · {{ $variant->color }}</span>
                            <span class="font-semibold tabular-nums {{ $variant->stock === 0 ? 'text-wine' : 'text-ink' }}">{{ $variant->stock }} pcs</span>
                        </li>
                    @empty
                        <li class="py-3 text-stone">Semua stok aman.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>
@endsection
