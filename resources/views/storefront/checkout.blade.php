@use('App\Support\Catalog')
@extends('layouts.storefront')

@section('title', 'Checkout — B&V')
@section('meta_description', 'Lengkapi data penerima dan alamat pengiriman untuk menyelesaikan pesananmu di B&V.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="checkout-heading">
        <div class="max-w-2xl">
            <ol class="mb-5 flex flex-wrap items-center gap-2 text-[11.5px] font-medium text-stone" aria-label="Tahapan checkout">
                <li class="flex items-center gap-1.5">
                    <a href="{{ route('cart.show') }}" class="transition-colors hover:text-ink">01 · Keranjang</a>
                </li>
                <li aria-hidden="true" class="text-line">/</li>
                <li class="font-semibold text-ink" aria-current="step">02 · Pengiriman &amp; Pembayaran</li>
                <li aria-hidden="true" class="text-line">/</li>
                <li>03 · Selesai</li>
            </ol>

            <p class="eyebrow">Checkout</p>
            <h1 id="checkout-heading" class="mt-2 font-display text-[2rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.5rem]">
                Selesaikan Pesanan
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-stone">
                Isi data penerima dan alamat pengiriman. Pesanan akan kami konfirmasi setelah data diterima.
            </p>
        </div>

        <form action="{{ route('checkout.store') }}" method="POST" class="mt-8" novalidate>
            @csrf

            @if ($errors->any())
                <div role="alert" class="mb-6 flex items-start gap-2.5 rounded-lg border border-wine/25 bg-wine/5 px-4 py-3.5 text-[13px] font-medium text-wine">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7.5V13M12 16.4v.1" stroke-linecap="round" />
                    </svg>
                    <span>
                        {{ $errors->first('stock') ?: 'Mohon lengkapi data yang ditandai di bawah ini.' }}
                    </span>
                </div>
            @endif

            <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="space-y-8 lg:col-span-7">
                    <fieldset class="rounded-lg border border-line bg-white p-5 sm:p-6">
                        <legend class="sr-only">Data penerima</legend>
                        <h2 class="font-display text-[1.3rem] leading-none text-ink">Data penerima</h2>

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="customer_name" class="form-label">Nama penerima</label>
                                <input
                                    id="customer_name"
                                    type="text"
                                    name="customer_name"
                                    value="{{ old('customer_name', $defaultAddress->recipient_name ?? auth()->user()?->name) }}"
                                    autocomplete="name"
                                    required
                                    class="form-input"
                                    @error('customer_name') aria-invalid="true" aria-describedby="customer_name-error" @enderror
                                >
                                @error('customer_name')
                                    <p id="customer_name-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="customer_phone" class="form-label">Nomor WhatsApp / telepon</label>
                                <input
                                    id="customer_phone"
                                    type="tel"
                                    name="customer_phone"
                                    value="{{ old('customer_phone', $defaultAddress->phone ?? null) }}"
                                    autocomplete="tel"
                                    inputmode="tel"
                                    placeholder="08xx xxxx xxxx"
                                    required
                                    class="form-input tabular-nums"
                                    @error('customer_phone') aria-invalid="true" aria-describedby="customer_phone-error" @enderror
                                >
                                @error('customer_phone')
                                    <p id="customer_phone-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="customer_email" class="form-label">
                                    Email <span class="font-normal normal-case tracking-normal text-stone/80">(opsional)</span>
                                </label>
                                <input
                                    id="customer_email"
                                    type="email"
                                    name="customer_email"
                                    value="{{ old('customer_email', auth()->user()?->email) }}"
                                    autocomplete="email"
                                    placeholder="nama@email.com"
                                    class="form-input"
                                    @error('customer_email') aria-invalid="true" aria-describedby="customer_email-error" @enderror
                                >
                                @error('customer_email')
                                    <p id="customer_email-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="rounded-lg border border-line bg-white p-5 sm:p-6">
                        <legend class="sr-only">Alamat pengiriman</legend>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-display text-[1.3rem] leading-none text-ink">Alamat pengiriman</h2>
                            @auth
                                <a href="{{ route('account.addresses.index') }}" class="text-[12px] font-semibold text-wine hover:text-ink">Kelola alamat</a>
                            @endauth
                        </div>

                        @if ($savedAddresses->isNotEmpty())
                            <div class="mt-4 flex flex-wrap gap-2" data-saved-addresses>
                                @foreach ($savedAddresses as $saved)
                                    <button
                                        type="button"
                                        data-saved-address
                                        data-recipient-name="{{ $saved->recipient_name }}"
                                        data-phone="{{ $saved->phone }}"
                                        data-address="{{ $saved->address }}"
                                        data-city="{{ $saved->city }}"
                                        data-postal-code="{{ $saved->postal_code }}"
                                        class="rounded-md border px-3.5 py-1.5 text-[12px] font-medium transition {{ $defaultAddress?->id === $saved->id ? 'border-ink bg-ink text-paper' : 'border-line bg-paper text-ink hover:border-ink' }}"
                                    >
                                        {{ $saved->label }}{{ $saved->is_default ? ' · Utama' : '' }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="shipping_address" class="form-label">Alamat lengkap</label>
                                <textarea
                                    id="shipping_address"
                                    name="shipping_address"
                                    rows="3"
                                    autocomplete="street-address"
                                    placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan"
                                    required
                                    class="form-input resize-y leading-relaxed"
                                    @error('shipping_address') aria-invalid="true" aria-describedby="shipping_address-error" @enderror
                                >{{ old('shipping_address', $defaultAddress->address ?? null) }}</textarea>
                                @error('shipping_address')
                                    <p id="shipping_address-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="city" class="form-label">Kota / kabupaten</label>
                                <input
                                    id="city"
                                    type="text"
                                    name="city"
                                    value="{{ old('city', $defaultAddress->city ?? null) }}"
                                    autocomplete="address-level2"
                                    required
                                    class="form-input"
                                    @error('city') aria-invalid="true" aria-describedby="city-error" @enderror
                                >
                                @error('city')
                                    <p id="city-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="postal_code" class="form-label">Kode pos</label>
                                <input
                                    id="postal_code"
                                    type="text"
                                    name="postal_code"
                                    value="{{ old('postal_code', $defaultAddress->postal_code ?? null) }}"
                                    autocomplete="postal-code"
                                    inputmode="numeric"
                                    maxlength="10"
                                    required
                                    class="form-input tabular-nums"
                                    @error('postal_code') aria-invalid="true" aria-describedby="postal_code-error" @enderror
                                >
                                @error('postal_code')
                                    <p id="postal_code-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </fieldset>

                    <fieldset>
                        <legend class="sr-only">Metode pembayaran</legend>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="font-display text-[1.3rem] leading-none text-ink">Metode pembayaran</h2>
                            <span class="text-[11.5px] font-medium text-stone">Payment Gateway Otomatis &amp; Manual</span>
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            @foreach ($paymentOptions as $methodKey => $option)
                                <label class="block">
                                    <input
                                        type="radio"
                                        name="payment_method"
                                        value="{{ $methodKey }}"
                                        class="payment-radio sr-only"
                                        @checked(old('payment_method', 'qris') === $methodKey)
                                        required
                                    >
                                    <span class="payment-option h-full">
                                        <span class="payment-dot" aria-hidden="true"></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-center gap-2">
                                                <span class="text-[14px] font-semibold text-ink">{{ $option['label'] }}</span>
                                                @if ($option['badge'])
                                                    <span class="rounded-full bg-wine/10 px-2 py-0.5 text-[9.5px] font-semibold uppercase tracking-label text-wine">
                                                        {{ $option['badge'] }}
                                                    </span>
                                                @endif
                                            </span>
                                            <span class="mt-1 block text-[12px] leading-relaxed text-stone">{{ $option['description'] }}</span>
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @error('payment_method')
                            <p class="mt-2 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div>
                        <label for="notes" class="form-label">
                            Catatan <span class="font-normal normal-case tracking-normal text-stone/80">(opsional)</span>
                        </label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="3"
                            placeholder="Contoh: titip ke satpam, kirim setelah jam 15.00"
                            class="form-input resize-y leading-relaxed"
                            @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror
                        >{{ old('notes') }}</textarea>
                        @error('notes')
                            <p id="notes-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <aside class="lg:col-span-5">
                    <div class="rounded-lg border border-line bg-white p-6 lg:sticky lg:top-28">
                        <h2 class="font-display text-[1.35rem] leading-none text-ink">Pesananmu</h2>

                        <ul class="mt-5 divide-y divide-line/70">
                            @foreach ($items as $item)
                                <li class="flex gap-3 py-3 first:pt-0">
                                    <span class="block w-12 shrink-0 overflow-hidden rounded-lg bg-mist" aria-hidden="true">
                                        <img
                                            src="{{ asset($item['image']) }}"
                                            alt=""
                                            width="700"
                                            height="900"
                                            loading="lazy"
                                            class="aspect-[4/5] w-full object-cover"
                                        >
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-[13px] font-medium text-ink">{{ $item['product']['name'] }}</span>
                                        <span class="mt-0.5 block text-[12px] text-stone">
                                            {{ $item['color'] }} · {{ $item['size'] }} · <span class="whitespace-nowrap">{{ $item['quantity'] }} × {{ Catalog::rupiah($item['product']['price']) }}</span>
                                        </span>
                                        <span class="mt-0.5 block text-[11px] text-stone/80 tabular-nums">SKU {{ $item['sku'] }}</span>
                                    </span>
                                    <span class="shrink-0 text-[13px] font-semibold text-ink tabular-nums">{{ Catalog::rupiah($item['line_total']) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <dl class="mt-4 space-y-3 border-t border-line pt-4 text-[13.5px]">
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-stone">Subtotal</dt>
                                <dd class="font-medium text-ink tabular-nums">{{ Catalog::rupiah($subtotal) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-4">
                                <dt class="text-stone">Ongkir</dt>
                                <dd class="font-medium tabular-nums {{ $shipping === 0 ? 'text-wine' : 'text-ink' }}">
                                    {{ $shipping === 0 ? 'Gratis' : Catalog::rupiah($shipping) }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-4 border-t border-line pt-3.5">
                                <dt class="font-semibold text-ink">Total</dt>
                                <dd class="text-[1.15rem] font-semibold text-ink tabular-nums">{{ Catalog::rupiah($total) }}</dd>
                            </div>
                        </dl>

                        <button type="submit" class="btn-dark mt-6 w-full">
                            Buat Pesanan
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>

                        <a href="{{ route('cart.show') }}" class="mt-3 block text-center text-[12.5px] font-medium text-stone underline decoration-line underline-offset-4 transition-colors hover:text-ink">
                            Kembali ke keranjang
                        </a>
                    </div>
                </aside>
            </div>
        </form>
    </section>
@endsection
