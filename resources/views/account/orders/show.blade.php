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

            <form action="{{ route('account.orders.reorder', $order->order_number) }}" method="POST">
                @csrf
                <button type="submit" class="btn-dark">Beli Lagi</button>
            </form>
        </div>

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
                </dl>

                @if ($order->isGatewayPayment() && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
                    <a href="{{ route('checkout.success', $order->order_number) }}" class="btn-dark w-full">Lanjutkan Pembayaran</a>
                @endif
            </div>
        </div>
    </section>
@endsection
