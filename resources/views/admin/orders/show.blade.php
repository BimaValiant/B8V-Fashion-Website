@extends('layouts.admin')

@section('title', 'Admin · '.$order->order_number.' — B&V')
@section('page_title', $order->order_number)
@section('breadcrumb', 'Admin / Pesanan / '.$order->order_number)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">{{ $order->order_number }}</h1>
        <a href="{{ route('admin.orders.index') }}" class="text-[13px] font-medium text-stone hover:text-ink">← Semua pesanan</a>
    </div>
        <p class="mt-2 text-[13px] text-stone">
            {{ $order->customer_name }} · {{ $order->customer_phone }} · {{ \App\Models\Order::paymentLabel($order->payment_method) }}
            ({{ $order->paymentStatusLabel() }})
            @if ($order->refunded_amount > 0)
                · Refund {{ \App\Support\Catalog::rupiah($order->refunded_amount) }}
            @endif
        </p>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="rounded-2xl border border-line bg-white p-5 lg:col-span-7">
                <h2 class="font-display text-lg text-ink">Item</h2>
                <ul class="mt-3 divide-y divide-line/70 text-[13px]">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 py-2.5">
                            <span>{{ $item->product_name }} · {{ $item->color }} · {{ $item->size }} × {{ $item->quantity }}</span>
                            <span class="font-semibold tabular-nums">{{ \App\Support\Catalog::rupiah($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-right text-[14px] font-semibold tabular-nums">Total {{ \App\Support\Catalog::rupiah($order->total) }}</p>
                @if ($order->refunded_amount > 0)
                    <p class="mt-1 text-right text-[13px] font-medium text-wine tabular-nums">
                        Dana dikembalikan: {{ \App\Support\Catalog::rupiah($order->refunded_amount) }}
                    </p>
                @endif
                <p class="mt-4 text-[13px] text-stone">{{ $order->shipping_address }}, {{ $order->city }} {{ $order->postal_code }}</p>
            </div>

            <form action="{{ route('admin.orders.update', $order) }}" method="POST" class="space-y-4 rounded-2xl border border-line bg-white p-5 lg:col-span-5">
                @csrf
                @method('PATCH')

                @if ($errors->hasAny(['status', 'courier', 'tracking_number']))
                    <div role="alert" class="rounded-xl border border-wine/25 bg-wine/5 px-3.5 py-2.5 text-[12.5px] font-medium text-wine">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div>
                    <label for="status" class="form-label">Status pesanan</label>
                    <select id="status" name="status" class="form-input">
                        @foreach ($statusOptions as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $order->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="courier" class="form-label">Kurir pengiriman</label>
                    <select id="courier" name="courier" class="form-input">
                        <option value="">Pilih kurir (wajib saat dikirim)</option>
                        @foreach ($courierOptions as $key => $label)
                            <option value="{{ $key }}" @selected(old('courier', $order->courier) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tracking_number" class="form-label">Nomor resi</label>
                    <input
                        id="tracking_number"
                        name="tracking_number"
                        value="{{ old('tracking_number', $order->tracking_number) }}"
                        placeholder="Contoh: JNE1234567890"
                        class="form-input uppercase tabular-nums"
                    >
                </div>

                <p class="text-[12px] text-stone">Membatalkan pesanan otomatis mengembalikan stok per warna &amp; ukuran.</p>
                <button type="submit" class="btn-dark w-full">Perbarui Status</button>
            </form>
        </div>

        <div class="mt-8 rounded-2xl border border-line bg-white p-5 sm:p-6" data-admin-return-requests>
            <h2 class="font-display text-lg text-ink">Pengajuan Tukar Ukuran &amp; Retur</h2>

            @if ($errors->has('return_decision'))
                <div role="alert" class="mt-4 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
                    {{ $errors->first('return_decision') }}
                </div>
            @endif

            @if ($order->returnRequests->isEmpty())
                <p class="mt-3 text-[13px] text-stone">Belum ada pengajuan tukar ukuran atau retur untuk pesanan ini.</p>
            @else
                <div class="mt-4 space-y-4">
                    @foreach ($order->returnRequests as $returnRequest)
                        <article class="rounded-2xl border border-line bg-paper/45 p-4" data-admin-return-card="{{ $returnRequest->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[13.5px] text-ink">{{ $returnRequest->typeLabel() }}</span>
                                    <span class="rounded-full bg-ecru px-2.5 py-0.5 text-[10.5px] font-semibold uppercase tracking-label text-ink">
                                        {{ $returnRequest->statusLabel() }}
                                    </span>
                                </div>
                                <span class="text-[12px] text-stone tabular-nums">{{ $returnRequest->created_at?->translatedFormat('d M Y, H:i') }}</span>
                            </div>

                            <p class="mt-2 text-[13px] text-ink">
                                {{ $returnRequest->item?->product_name }}
                                ({{ $returnRequest->item?->color }} · {{ $returnRequest->item?->size }})
                                × {{ $returnRequest->quantity }}
                                @if ($returnRequest->type === \App\Models\OrderReturnRequest::TYPE_EXCHANGE && $returnRequest->requested_size)
                                    → <strong class="text-wine">Tukar ke {{ $returnRequest->requested_size }}</strong>
                                @endif
                            </p>
                            <p class="mt-1 text-[12px] text-stone">Alasan: {{ $returnRequest->reasonLabel() }}</p>
                            @if ($returnRequest->notes)
                                <p class="mt-1 text-[12px] text-stone">Catatan pelanggan: “{{ $returnRequest->notes }}”</p>
                            @endif

                            @if ($returnRequest->isPending())
                                <form action="{{ route('admin.orders.returns.update', [$order, $returnRequest]) }}" method="POST" class="mt-4 space-y-3 border-t border-line/70 pt-3">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label for="admin-notes-{{ $returnRequest->id }}" class="form-label">Catatan admin (opsional)</label>
                                        <input id="admin-notes-{{ $returnRequest->id }}" name="admin_notes" class="form-input" placeholder="Contoh: Stok ukuran L disiapkan untuk pengiriman balik.">
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="submit" name="decision" value="approved" class="btn-dark px-5 py-2 text-[12.5px]">
                                            Setujui
                                        </button>
                                        <button type="submit" name="decision" value="rejected" class="inline-flex min-h-10 items-center justify-center rounded-full border border-wine/30 px-5 text-[12.5px] font-semibold text-wine transition hover:bg-wine hover:text-paper">
                                            Tolak
                                        </button>
                                    </div>
                                </form>
                            @elseif ($returnRequest->admin_notes)
                                <p class="mt-2 text-[12px] text-stone">Catatan admin: {{ $returnRequest->admin_notes }}</p>
                            @endif

                            @if ($returnRequest->refund_status !== null)
                                <div class="mt-3 rounded-xl border border-line bg-white px-3.5 py-3 text-[12px]" data-admin-refund-info="{{ $returnRequest->id }}">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-ink">
                                            Pengembalian Dana: {{ \App\Support\Catalog::rupiah((int) $returnRequest->refund_amount) }}
                                        </span>
                                        <span @class([
                                            'rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold uppercase tracking-label',
                                            'bg-ink text-paper' => $returnRequest->isRefunded(),
                                            'bg-ecru text-ink' => $returnRequest->hasPendingRefund(),
                                            'bg-paper text-stone' => ! $returnRequest->isRefunded() && ! $returnRequest->hasPendingRefund(),
                                        ])>
                                            {{ $returnRequest->refundStatusLabel() }}
                                        </span>
                                    </div>
                                    @if ($returnRequest->refundMethodLabel() || $returnRequest->refund_reference)
                                        <p class="mt-1 text-stone">
                                            {{ $returnRequest->refundMethodLabel() ?? 'Refund' }}
                                            @if ($returnRequest->refund_reference)
                                                · Ref: <span class="font-medium text-ink tabular-nums">{{ $returnRequest->refund_reference }}</span>
                                            @endif
                                            @if ($returnRequest->refunded_at)
                                                · {{ $returnRequest->refunded_at->translatedFormat('d M Y, H:i') }}
                                            @endif
                                        </p>
                                    @endif

                                    @if ($returnRequest->hasPendingRefund())
                                        <form action="{{ route('admin.orders.returns.refund', [$order, $returnRequest]) }}" method="POST" class="mt-3 flex flex-wrap items-end gap-2 border-t border-line/70 pt-3">
                                            @csrf
                                            @method('PATCH')
                                            <div class="min-w-[200px] flex-1">
                                                <label for="refund-ref-{{ $returnRequest->id }}" class="form-label">Nomor referensi transfer (opsional)</label>
                                                <input
                                                    id="refund-ref-{{ $returnRequest->id }}"
                                                    name="refund_reference"
                                                    value="{{ $returnRequest->refund_reference }}"
                                                    class="form-input"
                                                    placeholder="Contoh: TRF-BCA-998811"
                                                >
                                            </div>
                                            <button type="submit" class="btn-dark px-4 py-2 text-[12px]">
                                                Konfirmasi Refund Selesai
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
@endsection
