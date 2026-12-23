@use('App\Support\Catalog')
@extends('layouts.storefront')

@section('title', 'Pesanan '.$order->order_number.' — B&V')
@section('meta_description', 'Terima kasih telah berbelanja di B&V. Berikut ringkasan pesananmu.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="success-heading">
        <div class="mx-auto max-w-2xl text-center">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-wine text-paper" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="m5 12 4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>

            <p class="eyebrow mt-5 justify-center">Pesanan diterima</p>
            <h1 id="success-heading" class="mt-2.5 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.6rem]">
                Terima kasih, {{ $order->customer_name }}.
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-stone">
                Pesananmu sudah kami catat. Simpan nomor pesanan ini untuk konfirmasi lebih lanjut.
            </p>

            <p class="mt-5 inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-2 text-[12.5px] font-medium text-stone">
                Nomor pesanan
                <span class="font-semibold text-ink tabular-nums" data-order-number>{{ $order->order_number }}</span>
            </p>
        </div>

        <div class="mx-auto mt-10 grid max-w-5xl gap-8 lg:grid-cols-12 lg:gap-10">
            <div class="space-y-6 lg:col-span-7">
                <div class="rounded-lg border border-line bg-white p-5 sm:p-6">
                    <h2 class="font-sans text-[10.5px] font-semibold uppercase tracking-label text-stone">Produk yang dipesan</h2>

                    <ul class="mt-4 divide-y divide-line/70">
                        @foreach ($order->items as $item)
                            @php
                                $itemProduct = Catalog::find($item->product_slug);
                                $itemUrl = $itemProduct ? route('products.show', $itemProduct['slug']) : route('home').'#baru';
                                $itemVariant = $itemProduct ? Catalog::variant($itemProduct, $item->sku) : null;
                                $itemImage = $itemVariant['image'] ?? ($itemProduct['image'] ?? null);
                                $itemColor = $item->color ?? ($itemVariant['color'] ?? null);
                            @endphp

                            <li class="flex gap-4 py-4 first:pt-1 last:pb-1">
                                @if ($itemProduct && $itemImage)
                                    <a href="{{ $itemUrl }}" class="block w-14 shrink-0 self-start overflow-hidden rounded-lg bg-mist" tabindex="-1" aria-hidden="true">
                                        <img
                                            src="{{ asset($itemImage) }}"
                                            alt=""
                                            width="700"
                                            height="900"
                                            loading="lazy"
                                            class="aspect-[4/5] w-full object-cover"
                                        >
                                    </a>
                                @endif

                                <div class="min-w-0 flex-1">
                                    <p class="text-[14px] font-medium leading-snug text-ink">
                                        @if ($itemProduct)
                                            <a href="{{ $itemUrl }}" class="transition-colors hover:text-wine">{{ $item->product_name }}</a>
                                        @else
                                            {{ $item->product_name }}
                                        @endif
                                    </p>
                                    <p class="mt-1 text-[12px] text-stone">
                                        @if ($itemColor)
                                            Warna: <span class="font-medium text-ink">{{ $itemColor }}</span>
                                            <span class="mx-1.5" aria-hidden="true">·</span>
                                        @endif
                                        Ukuran: <span class="font-medium text-ink">{{ $item->size }}</span>
                                        @if ($item->sku)
                                            <span class="mx-1.5" aria-hidden="true">·</span>
                                            SKU: <span class="font-medium text-ink tabular-nums">{{ $item->sku }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-1 text-[12px] text-stone">
                                        <span class="whitespace-nowrap">{{ $item->quantity }} × {{ Catalog::rupiah($item->unit_price) }}</span>
                                    </p>
                                </div>

                                <p class="shrink-0 text-[13.5px] font-semibold text-ink tabular-nums">
                                    {{ Catalog::rupiah($item->line_total) }}
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="rounded-lg border border-line bg-white p-5 sm:p-6">
                        <h2 class="font-sans text-[10.5px] font-semibold uppercase tracking-label text-stone">Dikirim ke</h2>
                        <p class="mt-3.5 text-[14px] font-semibold text-ink">{{ $order->customer_name }}</p>
                        <p class="mt-1 text-[13px] leading-relaxed text-stone">{{ $order->customer_phone }}</p>
                        @if ($order->customer_email)
                            <p class="mt-0.5 break-words text-[13px] text-stone">{{ $order->customer_email }}</p>
                        @endif
                        <p class="mt-3 text-[13px] leading-relaxed text-stone">
                            {{ $order->shipping_address }}<br>
                            {{ $order->city }}, {{ $order->postal_code }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-line bg-white p-5 sm:p-6">
                        <h2 class="font-sans text-[10.5px] font-semibold uppercase tracking-label text-stone">Pembayaran</h2>
                        <p class="mt-3.5 text-[14px] font-semibold text-ink">{{ \App\Models\Order::paymentLabel($order->payment_method) }}</p>

                        @if ($order->payment_reference)
                            <p class="mt-1 text-[11.5px] text-stone tabular-nums">
                                Ref: <span class="font-medium text-ink">{{ $order->payment_reference }}</span>
                            </p>
                        @endif

                        <p class="mt-1.5 text-[13px] leading-relaxed text-stone">
                            @if ($order->payment_status === 'paid')
                                Pembayaran sebesar <span class="font-semibold text-ink tabular-nums">{{ Catalog::rupiah($order->total) }}</span> telah diterima.
                            @elseif ($order->isGatewayPayment())
                                Selesaikan pembayaran sebesar <span class="font-semibold text-ink tabular-nums">{{ Catalog::rupiah($order->total) }}</span> melalui instruksi Payment Gateway di bawah.
                            @elseif ($order->payment_method === 'transfer_bank')
                                Detail rekening dan konfirmasi pembayaran akan dikirim ke nomor WhatsApp kamu.
                            @else
                                Siapkan pembayaran tunai sebesar
                                <span class="font-semibold text-ink tabular-nums">{{ Catalog::rupiah($order->total) }}</span>
                                saat kurir tiba.
                            @endif
                        </p>
                        <p class="mt-3 inline-flex items-center rounded-full px-3 py-1 text-[10.5px] font-semibold uppercase tracking-label {{ $order->payment_status === 'paid' ? 'bg-wine/10 text-wine' : 'bg-ecru text-ink' }}">
                            {{ $order->statusLabel() }}
                        </p>
                    </div>
                </div>

                @if ($order->isGatewayPayment() && is_array($order->payment_payload))
                    @php
                        $payload = $order->payment_payload;
                    @endphp
                    <div class="rounded-lg border border-line bg-white p-5 sm:p-6" data-payment-gateway-panel>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
                            <div>
                                <p class="eyebrow">Payment Gateway</p>
                                <h2 class="mt-1 font-display text-xl text-ink">
                                    {{ \App\Models\Order::paymentLabel($order->payment_method) }}
                                </h2>
                            </div>

                            @if ($order->payment_status === 'paid')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-ink px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-label text-paper">
                                    Lunas · Terverifikasi
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-wine/10 px-3.5 py-1.5 text-[11px] font-semibold uppercase tracking-label text-wine">
                                    Menunggu Pembayaran
                                </span>
                            @endif
                        </div>

                        @if ($order->payment_status !== 'paid')
                            @if (($payload['type'] ?? '') === 'qris' && ! empty($payload['qr_matrix']))
                                <div class="mt-5 flex flex-col items-center rounded-2xl bg-paper p-5 text-center">
                                    <p class="text-[11px] font-semibold uppercase tracking-label text-stone">
                                        {{ $payload['merchant_name'] ?? 'B&V OFFICIAL STORE' }} · NMID {{ $payload['nmid'] ?? '' }}
                                    </p>

                                    <div class="mt-3 rounded-2xl border border-line bg-white p-3.5 shadow-sm" data-qris-code>
                                        <svg class="h-44 w-44 text-ink" viewBox="0 0 21 21" shape-rendering="crispEdges" role="img" aria-label="Kode QRIS Pesanan {{ $order->order_number }}">
                                            @foreach ($payload['qr_matrix'] as $r => $row)
                                                @foreach ($row as $c => $bit)
                                                    @if ($bit === 1)
                                                        <rect x="{{ $c }}" y="{{ $r }}" width="1" height="1" fill="currentColor" />
                                                    @endif
                                                @endforeach
                                            @endforeach
                                        </svg>
                                    </div>

                                    <p class="mt-3 text-[13px] font-semibold text-ink tabular-nums">
                                        Nominal: {{ Catalog::rupiah($order->total) }}
                                    </p>
                                </div>
                            @elseif (($payload['type'] ?? '') === 'virtual_account')
                                <div class="mt-5 rounded-2xl bg-paper p-4 sm:p-5">
                                    <p class="text-[11px] font-semibold uppercase tracking-label text-stone">
                                        Nomor Virtual Account {{ $payload['bank'] ?? '' }}
                                    </p>
                                    <p class="mt-1.5 font-display text-2xl tracking-wider text-ink tabular-nums" data-va-number>
                                        {{ $payload['va_number_formatted'] ?? $payload['va_number'] ?? '' }}
                                    </p>
                                    <p class="mt-1 text-[12px] text-stone">
                                        Atas nama {{ $payload['account_holder'] ?? 'B&V Official Store' }} · Total {{ Catalog::rupiah($order->total) }}
                                    </p>
                                </div>
                            @elseif (($payload['type'] ?? '') === 'ewallet')
                                <div class="mt-5 rounded-2xl bg-paper p-4 sm:p-5">
                                    <p class="text-[11px] font-semibold uppercase tracking-label text-stone">
                                        Kode Pembayaran {{ $payload['channel'] ?? 'E-Wallet' }}
                                    </p>
                                    <p class="mt-1.5 font-display text-2xl text-ink tabular-nums" data-ewallet-code>
                                        {{ $payload['payment_code'] ?? '' }}
                                    </p>
                                    <p class="mt-1 text-[12px] text-stone">
                                        Terhubung ke {{ $payload['customer_phone'] ?? $order->customer_phone }} · Total {{ Catalog::rupiah($order->total) }}
                                    </p>
                                </div>
                            @endif

                            @if (! empty($payload['instructions']))
                                <ol class="mt-4 list-decimal space-y-1.5 pl-5 text-[12.5px] leading-relaxed text-stone">
                                    @foreach ($payload['instructions'] as $step)
                                        <li>{{ $step }}</li>
                                    @endforeach
                                </ol>
                            @endif

                            <form action="{{ route('payment.simulate', $order->order_number) }}" method="POST" class="mt-5 border-t border-line pt-4">
                                @csrf
                                <button type="submit" class="btn-dark w-full">
                                    Konfirmasi / Simulasikan Pembayaran Berhasil
                                </button>
                            </form>
                        @else
                            <p class="mt-4 text-[13px] leading-relaxed text-stone">
                                Pembayaran gateway telah berhasil diverifikasi pada
                                <span class="font-medium text-ink tabular-nums">{{ $order->paid_at?->format('d M Y, H:i') }}</span>.
                                Tim B&amp;V sedang menyiapkan pengiriman pesananmu.
                            </p>
                        @endif
                    </div>
                @endif

                @if ($order->notes)
                    <div class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                        <h2 class="font-sans text-[10.5px] font-semibold uppercase tracking-label text-stone">Catatan</h2>
                        <p class="mt-3 whitespace-pre-line text-[13px] leading-relaxed text-stone">{{ $order->notes }}</p>
                    </div>
                @endif
            </div>

                <aside class="lg:col-span-5">
                    <div class="rounded-lg border border-line bg-white p-6 lg:sticky lg:top-28">
                    <h2 class="font-display text-[1.35rem] leading-none text-ink">Ringkasan pembayaran</h2>

                    <dl class="mt-5 space-y-3 text-[13.5px]">
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-stone">Subtotal</dt>
                            <dd class="font-medium text-ink tabular-nums">{{ Catalog::rupiah($order->subtotal) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4">
                            <dt class="text-stone">Ongkir</dt>
                            <dd class="font-medium tabular-nums {{ $order->shipping_cost === 0 ? 'text-wine' : 'text-ink' }}">
                                {{ $order->shipping_cost === 0 ? 'Gratis' : Catalog::rupiah($order->shipping_cost) }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 border-t border-line pt-3.5">
                            <dt class="font-semibold text-ink">Total</dt>
                            <dd class="text-[1.15rem] font-semibold text-ink tabular-nums">{{ Catalog::rupiah($order->total) }}</dd>
                        </div>
                    </dl>

                    <a href="{{ route('home') }}#baru" class="btn-dark mt-6 w-full">
                        Kembali belanja
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>

                    <p class="mt-3.5 text-center text-[12px] leading-relaxed text-stone">
                        Ada pertanyaan? Hubungi kami di
                        <a href="mailto:hello@bv.id" class="font-medium text-ink underline decoration-line underline-offset-4">hello@bv.id</a>.
                    </p>
                </div>
            </aside>
        </div>
    </section>
@endsection
