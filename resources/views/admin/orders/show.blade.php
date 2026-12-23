@extends('layouts.storefront')

@section('title', 'Admin · '.$order->order_number.' — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('admin.partials.nav', ['active' => 'orders'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">{{ $order->order_number }}</h1>
        <p class="mt-2 text-[13px] text-stone">
            {{ $order->customer_name }} · {{ $order->customer_phone }} · {{ \App\Models\Order::paymentLabel($order->payment_method) }}
            ({{ $order->payment_status }})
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
                <p class="mt-4 text-[13px] text-stone">{{ $order->shipping_address }}, {{ $order->city }} {{ $order->postal_code }}</p>
            </div>

            <form action="{{ route('admin.orders.update', $order) }}" method="POST" class="rounded-2xl border border-line bg-white p-5 lg:col-span-5">
                @csrf
                @method('PATCH')
                <label for="status" class="form-label">Status pesanan</label>
                <select id="status" name="status" class="form-input">
                    @foreach ($statusOptions as $key => $label)
                        <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-2 text-[12px] text-stone">Membatalkan pesanan otomatis mengembalikan stok per warna &amp; ukuran.</p>
                <button type="submit" class="btn-dark mt-4 w-full">Perbarui Status</button>
            </form>
        </div>
    </section>
@endsection
