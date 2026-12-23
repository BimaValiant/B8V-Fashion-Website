@extends('layouts.storefront')

@section('title', 'Admin · Pesanan — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('admin.partials.nav', ['active' => 'orders'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">Pesanan.</h1>

        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('admin.orders.index') }}" class="filter-chip border border-line bg-white {{ $activeStatus === null ? 'is-active' : '' }}">Semua</a>
            @foreach ($statusOptions as $key => $label)
                <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="filter-chip border border-line bg-white {{ $activeStatus === $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white">
            <table class="w-full text-left text-[13px]">
                <thead>
                    <tr class="border-b border-line text-[11px] uppercase tracking-label text-stone">
                        <th class="px-4 py-3">No. pesanan</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Pembayaran</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/70">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-wine hover:text-ink">{{ $order->order_number }}</a></td>
                            <td class="px-4 py-3">{{ $order->customer_name }}</td>
                            <td class="px-4 py-3">{{ \App\Models\Order::paymentLabel($order->payment_method) }}</td>
                            <td class="px-4 py-3">{{ $order->statusLabel() }}</td>
                            <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ \App\Support\Catalog::rupiah($order->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-stone">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $orders->links() }}</div>
    </section>
@endsection
