@extends('layouts.storefront')

@section('title', 'Pesanan '.$order->order_number.' — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('account.partials.nav', ['active' => 'orders'])

        <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Detail pesanan</p>
                <h1 class="mt-2 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">{{ $order->order_number }}</h1>
                <p class="mt-2 text-[13px] text-stone">{{ $order->created_at?->translatedFormat('d M Y, H:i') }} · {{ \App\Models\Order::paymentLabel($order->payment_method) }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($order->canBeCancelledByCustomer())
                    <form
                        action="{{ route('account.orders.cancel', $order->order_number) }}"
                        method="POST"
                        onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');"
                    >
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-md border border-wine/40 bg-white px-5 py-3 text-[13px] font-semibold text-wine transition-colors hover:border-wine hover:bg-wine/5" data-cancel-order-btn>
                            Batalkan Pesanan
                        </button>
                    </form>
                @endif

                @if ($order->canBeCompletedByCustomer())
                    <form action="{{ route('account.orders.complete', $order->order_number) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-md bg-wine px-5 py-3 text-[13px] font-semibold text-paper transition-colors hover:bg-wine-dark" data-complete-order-btn>
                            Pesanan Diterima
                        </button>
                    </form>
                @endif

                <form action="{{ route('account.orders.reorder', $order->order_number) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-dark">Beli Lagi</button>
                </form>
            </div>
        </div>

        @error('order_action')
            <div role="alert" class="mt-4 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
                {{ $message }}
            </div>
        @enderror

        <div class="mt-6 rounded-2xl border border-line bg-white p-5 sm:p-6">
            @include('account.partials.order-timeline', ['order' => $order])
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="rounded-2xl border border-line bg-white p-5 lg:col-span-7">
                <h2 class="font-display text-lg text-ink">Produk</h2>
                <ul class="mt-3 divide-y divide-line/70 text-[13px]">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 py-3">
                            <span>
                                <span class="font-medium text-ink">{{ $item->product_name }}</span><br>
                                <span class="text-stone">{{ $item->color }} · {{ $item->size }} · {{ $item->quantity }} × {{ \App\Support\Catalog::rupiah($item->unit_price) }}</span>
                            </span>
                            <span class="font-semibold tabular-nums">{{ \App\Support\Catalog::rupiah($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="space-y-4 lg:col-span-5">
                <div class="rounded-2xl border border-line bg-white p-5 text-[13px]">
                    <h2 class="font-display text-lg text-ink">Dikirim ke</h2>
                    <p class="mt-3 font-semibold text-ink">{{ $order->customer_name }}</p>
                    <p class="mt-1 leading-relaxed text-stone">{{ $order->shipping_address }}, {{ $order->city }} {{ $order->postal_code }}</p>
                </div>

                <dl class="space-y-2 rounded-2xl border border-line bg-white p-5 text-[13px]">
                    <div class="flex justify-between"><dt class="text-stone">Subtotal</dt><dd class="tabular-nums">{{ \App\Support\Catalog::rupiah($order->subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone">Ongkir</dt><dd class="tabular-nums">{{ $order->shipping_cost === 0 ? 'Gratis' : \App\Support\Catalog::rupiah($order->shipping_cost) }}</dd></div>
                    <div class="flex justify-between border-t border-line pt-2 font-semibold"><dt>Total</dt><dd class="tabular-nums">{{ \App\Support\Catalog::rupiah($order->total) }}</dd></div>
                    @if ($order->refunded_amount > 0)
                        <div class="flex justify-between text-wine font-medium"><dt>Dana dikembalikan</dt><dd class="tabular-nums">{{ \App\Support\Catalog::rupiah($order->refunded_amount) }}</dd></div>
                    @endif
                </dl>

                @if ($order->isGatewayPayment() && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
                    <a href="{{ route('checkout.success', $order->order_number) }}" class="btn-dark w-full">Lanjutkan Pembayaran</a>
                @endif
            </div>
        </div>

        {{-- Self-Service Exchange & Return Section --}}
        <div id="pengajuan" class="mt-8 scroll-mt-24 rounded-2xl border border-line bg-white p-5 sm:p-6" data-return-section>
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                <div>
                    <p class="eyebrow">Layanan Mandiri</p>
                    <h2 class="mt-1.5 font-display text-[1.45rem] leading-none text-ink">
                        Tukar ukuran &amp; retur.
                    </h2>
                    <p class="mt-2 text-[13px] text-stone">
                        Ajukan penukaran ukuran atau retur dalam {{ \App\Models\OrderReturnRequest::RETURN_WINDOW_DAYS }} hari setelah pesanan selesai.
                        @if ($isEligibleForReturn && $returnDeadline)
                            Batas pengajuan hingga <span class="font-medium text-ink">{{ $returnDeadline->translatedFormat('d M Y') }}</span>.
                        @endif
                    </p>
                </div>
            </div>

            @if ($order->returnRequests->isNotEmpty())
                <div class="mt-5 space-y-3" data-return-history>
                    @foreach ($order->returnRequests as $returnRequest)
                        @php
                            $badgeStyle = match ($returnRequest->status) {
                                \App\Models\OrderReturnRequest::STATUS_APPROVED => 'bg-ink text-paper',
                                \App\Models\OrderReturnRequest::STATUS_REJECTED => 'bg-wine/10 text-wine',
                                default => 'bg-ecru text-ink',
                            };
                        @endphp
                        <article class="rounded-2xl border border-line bg-paper/50 p-4" data-return-request="{{ $returnRequest->id }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[13.5px] text-ink">{{ $returnRequest->typeLabel() }}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold uppercase tracking-label {{ $badgeStyle }}">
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
                                <p class="mt-1 text-[12px] text-stone">Catatanmu: “{{ $returnRequest->notes }}”</p>
                            @endif
                            @if ($returnRequest->admin_notes)
                                <p class="mt-2 rounded-xl bg-white px-3 py-2 text-[12px] text-ink">
                                    <strong class="font-semibold">Catatan Admin:</strong> {{ $returnRequest->admin_notes }}
                                </p>
                            @endif
                            @if ($returnRequest->refund_status !== null)
                                <div class="mt-2 rounded-xl bg-white px-3 py-2 text-[12px] text-ink" data-return-refund="{{ $returnRequest->id }}">
                                    <span class="font-semibold">Pengembalian Dana:</span>
                                    <span class="tabular-nums">{{ \App\Support\Catalog::rupiah((int) $returnRequest->refund_amount) }}</span>
                                    · <span class="font-medium text-wine">{{ $returnRequest->refundStatusLabel() }}</span>
                                    @if ($returnRequest->refundMethodLabel())
                                        <span class="text-stone">({{ $returnRequest->refundMethodLabel() }})</span>
                                    @endif
                                    @if ($returnRequest->refund_reference)
                                        <br><span class="text-stone">Referensi: <span class="font-medium text-ink tabular-nums">{{ $returnRequest->refund_reference }}</span></span>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($isEligibleForReturn && count($returnItemOptions) > 0)
                @php
                    $selectedReturnType = old('type', \App\Models\OrderReturnRequest::TYPE_EXCHANGE);
                    $selectedItemId = (int) old('order_item_id', $returnItemOptions[0]['id']);
                    $selectedItemData = collect($returnItemOptions)->firstWhere('id', $selectedItemId) ?? $returnItemOptions[0];
                @endphp

                <form
                    action="{{ route('account.orders.returns.store', $order->order_number) }}"
                    method="POST"
                    data-return-form
                    class="mt-6 border-t border-line pt-6"
                >
                    @csrf
                    <script type="application/json" data-return-items-map>@json($returnItemOptions)</script>

                    <h3 class="font-display text-lg text-ink">Ajukan penukaran atau retur</h3>

                    @if ($errors->hasAny(['return_request', 'order_item_id', 'type', 'requested_size', 'quantity', 'reason', 'notes']))
                        <div role="alert" class="mt-4 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[12.5px] font-medium text-wine">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="return-item" class="form-label">Pilih produk</label>
                            <select id="return-item" name="order_item_id" data-return-item-select class="form-input" required>
                                @foreach ($returnItemOptions as $option)
                                    <option value="{{ $option['id'] }}" @selected($selectedItemId === $option['id'])>
                                        {{ $option['label'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="return-type" class="form-label">Jenis pengajuan</label>
                            <select id="return-type" name="type" data-return-type-select class="form-input" required>
                                @foreach ($returnTypes as $typeKey => $typeLabel)
                                    <option value="{{ $typeKey }}" @selected($selectedReturnType === $typeKey)>{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div data-return-size-wrap @class(['hidden' => $selectedReturnType !== \App\Models\OrderReturnRequest::TYPE_EXCHANGE])>
                            <label for="return-requested-size" class="form-label">Ukuran pengganti</label>
                            <select id="return-requested-size" name="requested_size" data-return-size-select class="form-input">
                                @foreach ($selectedItemData['replacement_sizes'] as $sizeOption)
                                    <option
                                        value="{{ $sizeOption['size'] }}"
                                        @selected(old('requested_size') === $sizeOption['size'])
                                        @disabled($sizeOption['stock'] <= 0)
                                    >
                                        {{ $sizeOption['size'] }}{{ $sizeOption['stock'] <= 0 ? ' (Habis)' : ' (Stok '.$sizeOption['stock'].')' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="return-quantity" class="form-label">Jumlah</label>
                            <input
                                id="return-quantity"
                                type="number"
                                name="quantity"
                                min="1"
                                max="{{ $selectedItemData['quantity'] }}"
                                value="{{ old('quantity', 1) }}"
                                data-return-quantity-input
                                class="form-input tabular-nums"
                                required
                            >
                        </div>

                        <div>
                            <label for="return-reason" class="form-label">Alasan</label>
                            <select id="return-reason" name="reason" class="form-input" required>
                                @foreach ($returnReasons as $reasonKey => $reasonLabel)
                                    <option value="{{ $reasonKey }}" @selected(old('reason') === $reasonKey)>{{ $reasonLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="return-notes" class="form-label">Catatan tambahan <span class="font-normal normal-case tracking-normal text-stone/80">(opsional)</span></label>
                            <textarea id="return-notes" name="notes" rows="2" class="form-input" placeholder="Jelaskan detail kondisi atau preferensi penukaranmu...">{{ old('notes') }}</textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn-dark mt-5">Kirim Pengajuan</button>
                </form>
            @elseif (! $isEligibleForReturn)
                <p class="mt-4 text-[13px] text-stone" data-return-ineligible>
                    @if ($order->status !== 'completed')
                        Pengajuan tukar ukuran atau retur tersedia setelah pesanan berstatus <strong>Selesai</strong>.
                    @else
                        Masa pengajuan {{ \App\Models\OrderReturnRequest::RETURN_WINDOW_DAYS }} hari untuk pesanan ini telah berakhir.
                    @endif
                </p>
            @else
                <p class="mt-4 text-[13px] text-stone">
                    Semua produk pada pesanan ini sudah memiliki pengajuan yang tercatat.
                </p>
            @endif
        </div>
    </section>
@endsection
