@extends('layouts.admin')

@section('title', 'Retur & Tukar Ukuran — Admin B&V')
@section('page_title', 'Retur & Tukar Ukuran')
@section('breadcrumb', 'Layanan Purna Jual')

@section('content')
    <h1 class="font-display text-[1.9rem] leading-none text-ink sm:text-[2.25rem]">Retur &amp; tukar ukuran.</h1>

    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('admin.returns.index') }}" class="filter-chip border border-line bg-white {{ $activeStatus === null ? 'is-active' : '' }}">Semua</a>
        @foreach ($statusOptions as $key => $label)
            <a href="{{ route('admin.returns.index', ['status' => $key]) }}" class="filter-chip border border-line bg-white {{ $activeStatus === $key ? 'is-active' : '' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white shadow-[0_2px_10px_-4px_rgba(20,19,18,0.05)]">
        <table class="w-full text-left text-[13px]">
            <thead>
                <tr class="border-b border-line bg-paper/60 text-[11px] uppercase tracking-label text-stone">
                    <th class="px-5 py-3.5">Pesanan</th>
                    <th class="px-5 py-3.5">Produk</th>
                    <th class="px-5 py-3.5">Jenis</th>
                    <th class="px-5 py-3.5">Alasan</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Refund</th>
                    <th class="px-5 py-3.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line/70">
                @forelse ($returnRequests as $returnRequest)
                    @php
                        $badgeStyle = match ($returnRequest->status) {
                            \App\Models\OrderReturnRequest::STATUS_APPROVED => 'bg-ink text-paper',
                            \App\Models\OrderReturnRequest::STATUS_REJECTED => 'bg-wine/10 text-wine',
                            default => 'bg-ecru text-ink',
                        };
                    @endphp
                    <tr class="transition hover:bg-paper/45">
                        <td class="px-5 py-3.5 font-semibold text-ink">{{ $returnRequest->order?->order_number }}</td>
                        <td class="px-5 py-3.5">
                            {{ $returnRequest->item?->product_name }} ({{ $returnRequest->item?->size }}) × {{ $returnRequest->quantity }}
                            @if ($returnRequest->requested_size)
                                → <strong class="text-wine">{{ $returnRequest->requested_size }}</strong>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">{{ $returnRequest->typeLabel() }}</td>
                        <td class="px-5 py-3.5 text-stone">{{ $returnRequest->reasonLabel() }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeStyle }}">
                                {{ $returnRequest->statusLabel() }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-[12px]">
                            @if ($returnRequest->refund_status !== null)
                                <p class="font-semibold text-ink tabular-nums">{{ \App\Support\Catalog::rupiah((int) $returnRequest->refund_amount) }}</p>
                                <p class="text-[11px] text-stone">{{ $returnRequest->refundStatusLabel() }}</p>
                            @else
                                <span class="text-stone">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($returnRequest->order)
                                <a href="{{ route('admin.orders.show', $returnRequest->order) }}" class="font-semibold text-wine hover:text-ink">Proses →</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-stone">Belum ada pengajuan retur atau tukar ukuran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $returnRequests->links() }}</div>
@endsection
