@extends('layouts.storefront')

@section('title', 'Riwayat Pesanan — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('account.partials.nav', ['active' => 'orders'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">Riwayat pesanan.</h1>

        <div class="mt-6 space-y-3">
            @forelse ($orders as $order)
                <article class="rounded-2xl border border-line bg-white p-4 sm:p-5" data-account-order="{{ $order->order_number }}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <a href="{{ route('account.orders.show', $order->order_number) }}" class="font-display text-lg text-ink hover:text-wine">{{ $order->order_number }}</a>
                            <p class="mt-0.5 text-[12px] text-stone">{{ $order->created_at?->translatedFormat('d M Y, H:i') }} · {{ $order->items_count }} item</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold tabular-nums">{{ \App\Support\Catalog::rupiah($order->total) }}</p>
                            <p class="mt-0.5 text-[12px] font-medium text-wine">{{ $order->statusLabel() }}</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2 border-t border-line/70 pt-3">
                        <a href="{{ route('account.orders.show', $order->order_number) }}" class="inline-flex min-h-9 items-center rounded-full border border-line px-4 text-[12px] font-semibold text-ink transition hover:border-ink">Lacak &amp; Detail</a>
                        @if ($order->canBeCancelledByCustomer())
                            <form
                                action="{{ route('account.orders.cancel', $order->order_number) }}"
                                method="POST"
                                onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');"
                            >
                                @csrf
                                <button type="submit" class="inline-flex min-h-9 items-center rounded-full border border-wine/40 px-4 text-[12px] font-semibold text-wine transition hover:border-wine hover:bg-wine/5">Batalkan Pesanan</button>
                            </form>
                        @endif
                        @if ($order->canBeCompletedByCustomer())
                            <form action="{{ route('account.orders.complete', $order->order_number) }}" method="POST">
                                @csrf
                                <button type="submit" class="inline-flex min-h-9 items-center rounded-full bg-wine px-4 text-[12px] font-semibold text-paper transition hover:bg-wine-dark">Pesanan Diterima</button>
                            </form>
                        @endif
                        <form action="{{ route('account.orders.reorder', $order->order_number) }}" method="POST">
                            @csrf
                            <button type="submit" class="inline-flex min-h-9 items-center rounded-full bg-ink px-4 text-[12px] font-semibold text-paper transition hover:bg-wine">Beli Lagi</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center">
                    <p class="font-display text-2xl text-ink">Belum ada pesanan.</p>
                    <a href="{{ route('catalog.index') }}" class="btn-dark mt-5">Mulai Belanja</a>
                </div>
            @endforelse
        </div>

        <div class="mt-6">{{ $orders->links() }}</div>
    </section>
@endsection
