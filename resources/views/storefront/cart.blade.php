@use('App\Support\Catalog')
@extends('layouts.storefront')

@section('title', 'Keranjang Belanja — B&V')
@section('meta_description', 'Tinjau produk pilihanmu di keranjang B&V sebelum melanjutkan ke checkout.')

@php
    $freeShippingRemaining = max(0, $freeShippingThreshold - $subtotal);
    $freeShippingProgress = min(100, (int) round(($subtotal / $freeShippingThreshold) * 100));
@endphp

@section('content')
    <section
        class="site-container py-10 sm:py-14"
        aria-labelledby="cart-heading"
        data-cart-page
        data-update-url="{{ route('cart.update') }}"
        data-remove-url="{{ route('cart.remove') }}"
    >
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Keranjang</p>
                <h1 id="cart-heading" class="mt-2 font-display text-[2rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.5rem]">
                    Keranjang Belanja
                </h1>
            </div>

            @if (count($items))
                <a href="{{ route('home') }}#baru" class="group inline-flex items-center gap-2 pb-1 text-[13px] font-medium text-stone transition-colors hover:text-ink">
                    <svg class="h-4 w-4 transition-transform duration-300 group-hover:-translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M19 12H5M11 6l-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    Lanjut belanja
                </a>
            @endif
        </div>

        @if (count($items) === 0)
            <div class="mx-auto mt-10 max-w-lg rounded-lg border border-dashed border-line bg-white px-6 py-16 text-center sm:mt-14">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-ecru text-ink" aria-hidden="true">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path d="M5 8h14l1 12H4L5 8Z" stroke-linejoin="round" />
                        <path d="M9 10V7a3 3 0 0 1 6 0v3" stroke-linecap="round" />
                    </svg>
                </span>
                <h2 class="mt-5 font-display text-[1.5rem] leading-none text-ink">Keranjangmu masih kosong</h2>
                <p class="mx-auto mt-3 max-w-sm text-sm leading-relaxed text-stone">
                    Pilih produk dari koleksi kami untuk mulai berbelanja.
                </p>
                <a href="{{ route('home') }}#baru" class="btn-dark mt-6">
                    Mulai belanja
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </a>
            </div>
        @else
            <div class="mt-8 grid gap-10 lg:grid-cols-12 lg:gap-12" data-cart-page-content>
                <div class="lg:col-span-8">
                    <div data-cart-page-shipping-box>
                        @if ($freeShippingRemaining > 0)
                            <div class="rounded-md border border-line bg-white p-4">
                                <p class="text-[13px] text-stone">
                                    Tambah <span class="font-semibold text-ink tabular-nums">{{ Catalog::rupiah($freeShippingRemaining) }}</span> lagi untuk mendapatkan gratis ongkir.
                                </p>
                                <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-ecru" aria-hidden="true">
                                    <div class="h-full rounded-full bg-ink transition-[width] duration-500" style="width: {{ $freeShippingProgress }}%"></div>
                                </div>
                            </div>
                        @else
                            <div class="flex items-center gap-2.5 rounded-md border border-line bg-white px-4 py-3.5 text-[13px] font-medium text-ink">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-wine text-paper" aria-hidden="true">
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <path d="m5 12 4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </span>
                                Pesanan ini sudah dapat gratis ongkir.
                            </div>
                        @endif
                    </div>

                    <div class="mt-2 divide-y divide-line" data-cart-page-list>
                        @foreach ($items as $item)
                            @php
                                $itemProduct = $item['product'];
                                $itemUrl = route('products.show', $itemProduct['slug']);
                                $itemStock = (int) $item['variant']['stock'];
                            @endphp

                            <article class="flex gap-4 py-5 sm:gap-5" data-cart-item="{{ $item['key'] }}">
                                <a href="{{ $itemUrl }}" class="block w-20 shrink-0 self-start overflow-hidden rounded-md bg-mist sm:w-24" tabindex="-1" aria-hidden="true">
                                    <img
                                        src="{{ asset($item['image']) }}"
                                        alt=""
                                        width="700"
                                        height="900"
                                        loading="lazy"
                                        class="aspect-[4/5] w-full object-cover"
                                    >
                                </a>

                                <div class="flex min-w-0 flex-1 flex-col gap-3">
                                    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1">
                                        <div class="min-w-0">
                                            <p class="text-[10px] font-semibold uppercase tracking-label text-stone">
                                                {{ $itemProduct['category_label'] }} · {{ $item['color'] }}
                                            </p>
                                            <h2 class="mt-1 font-sans text-[14.5px] font-medium leading-snug tracking-normal text-ink sm:text-[15.5px]">
                                                <a href="{{ $itemUrl }}" class="transition-colors hover:text-wine">{{ $itemProduct['name'] }}</a>
                                            </h2>
                                            <p class="mt-1.5 text-[12px] text-stone">
                                                Ukuran: <span class="font-medium text-ink">{{ $item['size'] }}</span>
                                                <span class="mx-1.5" aria-hidden="true">·</span>
                                                SKU: <span class="font-medium text-ink tabular-nums">{{ $item['sku'] }}</span>
                                                <span class="mx-1.5" aria-hidden="true">·</span>
                                                {{ Catalog::rupiah($itemProduct['price']) }} / pcs
                                            </p>
                                        </div>

                                        <p class="shrink-0 text-[14px] font-semibold text-ink tabular-nums" data-cart-line-total>
                                            {{ Catalog::rupiah($item['line_total']) }}
                                        </p>
                                    </div>

                                    <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-2">
                                        <form action="{{ route('cart.update') }}" method="POST" data-cart-page-update class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="key" value="{{ $item['key'] }}">

                                            <div class="inline-flex items-center rounded-md border border-line bg-white">
                                                <button
                                                    type="button"
                                                    data-cart-step="-1"
                                                    class="flex h-8 w-8 items-center justify-center text-sm font-semibold text-ink transition hover:bg-ecru"
                                                    aria-label="Kurangi jumlah {{ $itemProduct['name'] }}"
                                                >
                                                    −
                                                </button>
                                                <label for="cart-qty-{{ $loop->index }}" class="sr-only">Jumlah {{ $itemProduct['name'] }}</label>
                                                <input
                                                    id="cart-qty-{{ $loop->index }}"
                                                    type="number"
                                                    name="quantity"
                                                    min="1"
                                                    max="{{ $itemStock }}"
                                                    value="{{ $item['quantity'] }}"
                                                    inputmode="numeric"
                                                    class="w-11 border-x border-line bg-transparent py-1 text-center text-[13px] font-semibold text-ink tabular-nums focus:outline-none"
                                                >
                                                <button
                                                    type="button"
                                                    data-cart-step="1"
                                                    class="flex h-8 w-8 items-center justify-center text-sm font-semibold text-ink transition hover:bg-ecru"
                                                    aria-label="Tambah jumlah {{ $itemProduct['name'] }}"
                                                >
                                                    +
                                                </button>
                                            </div>

                                            <button type="submit" class="js:hidden text-[12px] font-medium text-stone underline decoration-line underline-offset-4 transition-colors hover:text-ink">
                                                Perbarui
                                            </button>
                                        </form>

                                        <form action="{{ route('cart.remove') }}" method="POST" data-cart-page-remove>
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="key" value="{{ $item['key'] }}">
                                            <button type="submit" class="text-[12px] font-medium text-stone underline decoration-line underline-offset-4 transition-colors hover:text-wine">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <aside class="lg:col-span-4">
                    <div class="rounded-lg border border-line bg-white p-6 lg:sticky lg:top-28">
                        <h2 class="font-display text-[1.35rem] leading-none text-ink">Ringkasan pesanan</h2>

                        <dl class="mt-5 space-y-3 text-[13.5px]">
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-stone">Subtotal</dt>
                                <dd class="font-medium text-ink tabular-nums" data-cart-page-subtotal>{{ Catalog::rupiah($subtotal) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-stone">Ongkir</dt>
                                <dd class="font-medium tabular-nums {{ $shipping === 0 ? 'text-wine' : 'text-ink' }}" data-cart-page-shipping>
                                    {{ $shipping === 0 ? 'Gratis' : Catalog::rupiah($shipping) }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 border-t border-line pt-3.5">
                                <dt class="font-semibold text-ink">Total</dt>
                                <dd class="text-[1.15rem] font-semibold text-ink tabular-nums" data-cart-page-total>{{ Catalog::rupiah($total) }}</dd>
                            </div>
                        </dl>

                        <a href="{{ route('checkout.create') }}" class="btn-dark mt-6 w-full">
                            Lanjut ke Checkout
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </a>

                        <p class="mt-3.5 text-center text-[12px] leading-relaxed text-stone">
                            Gratis ongkir untuk pembelian di atas {{ Catalog::rupiah($freeShippingThreshold) }}.
                        </p>
                    </div>
                </aside>
            </div>
        @endif
    </section>
@endsection
