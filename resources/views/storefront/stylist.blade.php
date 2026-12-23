@extends('layouts.storefront')

@section('title', 'Pencari Padu Padan — B&V')

@section('content')
    <section class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 lg:py-14">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-line pb-6">
            <div>
                <p class="eyebrow">Padu Padan</p>
                <h1 class="mt-2 font-display text-[2.1rem] leading-none text-ink sm:text-[2.6rem]">
                    Konsultasi Padu Padan B&amp;V
                </h1>
                <p class="mt-2.5 max-w-2xl text-[14px] text-stone">
                    Masukkan kebutuhan acara, batas anggaran, atau item yang ingin dipadukan untuk mencari pilihan stok, promo, dan referensi ukuran dari katalog kami.
                </p>
            </div>
            <a href="{{ route('stylehint.index') }}" class="rounded-md border border-line bg-white px-4 py-2 text-[12.5px] font-semibold text-ink transition hover:border-ink">
                Lihat StyleHint
            </a>
        </div>

        <div
            class="mt-8 overflow-hidden rounded-lg border border-line bg-white"
            data-stylist-root
            data-endpoint="{{ route('stylist.ask') }}"
            data-cart-endpoint="{{ route('cart.add') }}"
            data-csrf="{{ csrf_token() }}"
        >
            <div data-stylist-messages class="min-h-[340px] max-h-[540px] space-y-4 overflow-y-auto bg-paper/50 p-5 sm:p-7">
                <div class="max-w-2xl rounded-md border border-line bg-white p-4 text-[13.5px] text-ink">
                    <p class="font-semibold">Cari kombinasi pakaian sesuai kebutuhanmu</p>
                    <p class="mt-1 text-stone">
                        Pilih contoh pencarian di bawah atau ketik kategori, warna, dan batas anggaran yang kamu inginkan:
                    </p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($quickPrompts as $prompt)
                            <button
                                type="button"
                                data-stylist-prompt="{{ $prompt }}"
                                class="rounded-md border border-line bg-ecru/70 px-3 py-1.5 text-[12px] font-medium text-ink transition hover:border-ink hover:bg-ecru"
                            >
                                {{ $prompt }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <form data-stylist-form class="border-t border-line bg-white p-4 sm:p-5">
                <label for="stylist-page-input" class="sr-only">Tulis kebutuhan pakaian kamu</label>
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <input
                        id="stylist-page-input"
                        type="text"
                        name="prompt"
                        data-stylist-input
                        placeholder="Contoh: outfit ngantor pria di bawah 500rb atau padu padan kaos putih"
                        class="form-input py-3"
                        autocomplete="off"
                        required
                    >
                    <button type="submit" data-stylist-submit class="btn-dark shrink-0 px-7">
                        Cari Pilihan
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection
