@extends('layouts.admin')

@section('title', 'Admin · Pesanan — B&V')
@section('page_title', 'Pesanan')
@section('breadcrumb', 'Manajemen Transaksi & Resi')

@section('content')
    <h1 class="font-display text-[1.9rem] leading-none text-ink sm:text-[2.25rem]">Pesanan.</h1>

    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.index') }}" class="filter-chip border border-line bg-white {{ $activeStatus === null ? 'is-active' : '' }}">Semua</a>
        @foreach ($statusOptions as $key => $label)
            <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="filter-chip border border-line bg-white {{ $activeStatus === $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-[0_2px_10px_-4px_rgba(20,19,18,0.05)]">
        <table class="w-full text-left text-[13px]">
            <thead>
                <tr class="border-b border-line bg-paper/60 text-[11px] uppercase tracking-label text-stone">
                    <th class="px-5 py-3.5">No. pesanan</th>
                    <th class="px-5 py-3.5">Pelanggan</th>
                    <th class="px-5 py-3.5">Pembayaran</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line/70">
                @forelse ($orders as $order)
                    @php
                        $pillClass = match ($order->status) {
                            'completed', 'paid' => 'bg-ink text-paper',
                            'shipped', 'processing' => 'bg-ecru text-ink',
                            'cancelled' => 'bg-wine/10 text-wine',
                            default => 'bg-paper text-stone ring-1 ring-line',
                        };
                    @endphp
                    <tr class="transition hover:bg-paper/45">
                        <td class="px-5 py-3.5">
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-wine hover:text-ink">{{ $order->order_number }}</a>
                            <p class="text-[11px] text-stone tabular-nums">{{ $order->created_at?->translatedFormat('d M Y, H:i') }}</p>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-ink">{{ $order->customer_name }}</p>
                            <p class="text-[11.5px] text-stone">{{ $order->city }}</p>
                        </td>
                        <td class="px-5 py-3.5 text-stone">{{ \App\Models\Order::paymentLabel($order->payment_method) }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $pillClass }}">
                                {{ $order->statusLabel() }}
                            </span>
                            @if (($order->pending_returns_count ?? 0) > 0)
                                <span class="ml-1.5 rounded-full bg-wine/10 px-2 py-0.5 text-[10px] font-semibold text-wine">
                                    {{ $order->pending_returns_count }} Pengajuan
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right font-semibold tabular-nums">{{ \App\Support\Catalog::rupiah($order->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-stone">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $orders->links() }}</div>
@endsection
