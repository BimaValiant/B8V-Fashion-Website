@extends('layouts.storefront')

@section('title', 'Lacak Pesanan — B&V')
@section('meta_description', 'Lacak status pesanan B&V menggunakan nomor pesanan dan nomor telepon penerima.')

@section('content')
    <section class="site-container py-10 sm:py-16" aria-labelledby="tracking-heading">
        <div class="mx-auto max-w-lg">
            <p class="eyebrow">Lacak Pesanan</p>
            <h1 id="tracking-heading" class="mt-2 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.5rem]">
                Cek Status Pesanan
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-stone">
                Masukkan nomor pesanan (contoh: <span class="font-medium text-ink">BV-20261223-XXXXX</span>) dan nomor WhatsApp / telepon yang digunakan saat checkout.
            </p>

            @if (! empty($notFound))
                <div role="alert" class="mt-6 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3.5 text-[13px] font-medium text-wine">
                    Pesanan tidak ditemukan atau nomor telepon tidak cocok. Periksa kembali data yang kamu masukkan.
                </div>
            @endif

            <form action="{{ route('tracking.lookup') }}" method="POST" class="mt-6 space-y-4 rounded-lg border border-line bg-white p-5 sm:p-6">
                @csrf

                <div>
                    <label for="order_number" class="form-label">Nomor pesanan</label>
                    <input
                        id="order_number"
                        type="text"
                        name="order_number"
                        value="{{ old('order_number') }}"
                        placeholder="BV-20261223-ABCDE"
                        class="form-input uppercase tabular-nums"
                        required
                    >
                    @error('order_number')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="phone" class="form-label">Nomor WhatsApp / telepon</label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="{{ old('phone') }}"
                        inputmode="tel"
                        placeholder="08xx xxxx xxxx"
                        class="form-input tabular-nums"
                        required
                    >
                    @error('phone')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-dark w-full">Lacak Pesanan</button>
            </form>

            @guest
                <p class="mt-5 text-center text-[12.5px] text-stone">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-semibold text-wine underline decoration-wine/40 underline-offset-4 hover:text-ink">Masuk</a>
                    untuk melihat seluruh riwayat pesananmu.
                </p>
            @endguest
        </div>
    </section>
@endsection
