@extends('layouts.admin')

@section('title', 'Flash Sale & Limited Offer — Admin B&V')
@section('page_title', 'Flash Sale & Promo')
@section('breadcrumb', 'Admin / Flash Sale / Limited Offer')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Promo Mingguan · Limited Offer</p>
            <h1 class="mt-2 font-display text-[2rem] leading-none text-ink sm:text-[2.4rem]">Kelola Flash Sale</h1>
            <p class="mt-2 text-[13.5px] text-stone">
                Jadwalkan harga promo terbatas beserta countdown timer otomatis yang tampil di beranda, katalog, dan halaman produk.
            </p>
        </div>
        <a href="{{ route('catalog.index', ['koleksi' => 'diskon']) }}" class="rounded-full border border-line bg-white px-4 py-2 text-[12.5px] font-semibold text-ink transition hover:border-ink">
            Lihat Promo di Toko ↗
        </a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        {{-- Form Jadwalkan Flash Sale --}}
        <section class="rounded-2xl border border-line bg-white p-5 lg:col-span-5">
            <h2 class="font-display text-xl text-ink">Jadwalkan Limited Offer</h2>
            <p class="mt-1 text-[12.5px] text-stone">Pilih produk, tetapkan harga promo, dan tentukan kapan penawaran berakhir.</p>

            <form action="{{ route('admin.flash-sale.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="product_id" class="form-label">Produk</label>
                    <select id="product_id" name="product_id" class="form-input" required>
                        @foreach ($allProducts as $product)
                            <option value="{{ $product->id }}" @selected((int) old('product_id') === $product->id)>
                                {{ $product->name }} (Normal: Rp {{ number_format($product->price, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="limited_offer_price" class="form-label">Harga Promo (Rp)</label>
                    <input
                        id="limited_offer_price"
                        name="limited_offer_price"
                        type="number"
                        min="1000"
                        value="{{ old('limited_offer_price') }}"
                        placeholder="Contoh: 149000"
                        class="form-input tabular-nums"
                        required
                    >
                </div>

                <div>
                    <label for="limited_offer_ends_at" class="form-label">Berakhir Pada</label>
                    <input
                        id="limited_offer_ends_at"
                        name="limited_offer_ends_at"
                        type="datetime-local"
                        value="{{ old('limited_offer_ends_at', now()->addDays(3)->format('Y-m-d\TH:i')) }}"
                        class="form-input"
                        required
                    >
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button type="button" data-promo-preset-hours="24" class="rounded-full border border-line bg-ecru/70 px-3 py-1 text-[11px] font-semibold text-ink hover:border-ink">
                            +24 Jam
                        </button>
                        <button type="button" data-promo-preset-hours="72" class="rounded-full border border-line bg-ecru/70 px-3 py-1 text-[11px] font-semibold text-ink hover:border-ink">
                            +3 Hari
                        </button>
                        <button type="button" data-promo-preset-hours="168" class="rounded-full border border-line bg-ecru/70 px-3 py-1 text-[11px] font-semibold text-ink hover:border-ink">
                            +7 Hari
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-dark w-full">Aktifkan Flash Sale</button>
            </form>
        </section>

        {{-- Daftar Promo Aktif --}}
        <section class="space-y-4 lg:col-span-7">
            <div class="rounded-2xl border border-line bg-white p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-xl text-ink">Sedang Berlangsung ({{ $activeOffers->count() }})</h2>
                    <span class="rounded-full bg-wine/10 px-3 py-1 text-[11px] font-semibold text-wine">Live di Website</span>
                </div>

                @if ($activeOffers->isEmpty())
                    <p class="mt-4 rounded-xl bg-mist px-4 py-6 text-center text-[13px] text-stone">
                        Belum ada produk dalam promo Limited Offer saat ini.
                    </p>
                @else
                    <div class="mt-4 divide-y divide-line">
                        @foreach ($activeOffers as $offer)
                            @php
                                $discountPct = $offer->price > 0
                                    ? (int) round((1 - ($offer->limited_offer_price / $offer->price)) * 100)
                                    : 0;
                                $firstVariant = $offer->variants->first();
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-4 py-3.5 first:pt-0 last:pb-0">
                                <div class="flex items-center gap-3.5">
                                    @if ($firstVariant)
                                        <img
                                            src="{{ $firstVariant->imageUrl() }}"
                                            alt="{{ $offer->name }}"
                                            class="h-14 w-11 rounded-lg bg-mist object-cover"
                                        >
                                    @endif
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('admin.products.edit', $offer) }}" class="text-[14px] font-semibold text-ink hover:text-wine">
                                                {{ $offer->name }}
                                            </a>
                                            <span class="rounded-full bg-wine px-2 py-0.5 text-[10px] font-semibold text-paper">
                                                -{{ $discountPct }}%
                                            </span>
                                        </div>
                                        <p class="mt-0.5 text-[12.5px] tabular-nums">
                                            <span class="font-semibold text-wine">Rp {{ number_format($offer->limited_offer_price, 0, ',', '.') }}</span>
                                            <span class="ml-1.5 text-stone line-through">Rp {{ number_format($offer->price, 0, ',', '.') }}</span>
                                        </p>
                                        <p class="mt-0.5 text-[11.5px] text-stone">
                                            Berakhir: {{ $offer->limited_offer_ends_at?->format('d M Y, H:i') }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a href="{{ route('products.show', $offer->slug) }}" class="rounded-full border border-line px-3 py-1.5 text-[11.5px] font-semibold text-ink hover:border-ink">
                                        Lihat ↗
                                    </a>
                                    <form action="{{ route('admin.flash-sale.destroy', $offer) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-full border border-wine/30 px-3 py-1.5 text-[11.5px] font-semibold text-wine transition hover:bg-wine hover:text-paper">
                                            Hentikan
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($expiredOffers->isNotEmpty())
                <div class="rounded-2xl border border-line bg-white p-5">
                    <h2 class="font-display text-lg text-ink">Riwayat Promo Berakhir ({{ $expiredOffers->count() }})</h2>
                    <div class="mt-3 divide-y divide-line">
                        @foreach ($expiredOffers as $expired)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div>
                                    <p class="text-[13.5px] font-semibold text-ink">{{ $expired->name }}</p>
                                    <p class="text-[12px] text-stone">
                                        Pernah promo Rp {{ number_format($expired->limited_offer_price, 0, ',', '.') }} · Berakhir {{ $expired->limited_offer_ends_at?->format('d M Y, H:i') }}
                                    </p>
                                </div>
                                <form action="{{ route('admin.flash-sale.destroy', $expired) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[12px] font-medium text-stone hover:text-wine">
                                        Bersihkan
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('limited_offer_ends_at');
            if (!input) return;

            document.querySelectorAll('[data-promo-preset-hours]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const hours = parseInt(btn.getAttribute('data-promo-preset-hours') || '24', 10);
                    const target = new Date(Date.now() + hours * 3600 * 1000);
                    const pad = (n) => String(n).padStart(2, '0');
                    input.value = `${target.getFullYear()}-${pad(target.getMonth() + 1)}-${pad(target.getDate())}T${pad(target.getHours())}:${pad(target.getMinutes())}`;
                });
            });
        });
    </script>
@endsection
