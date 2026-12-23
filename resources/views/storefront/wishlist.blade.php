@extends('layouts.storefront')

@section('title', 'Favorit — B&V')
@section('meta_description', 'Produk B&V yang kamu simpan untuk dilihat lagi kapan saja.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="wishlist-heading">
        <div class="flex flex-col gap-4 border-b border-line pb-8 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Favorit · {{ count($products) }} produk</p>
                <h1 id="wishlist-heading" class="mt-2.5 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.6rem]">
                    Produk yang kamu simpan.
                </h1>
                <p class="mt-3 max-w-md text-sm leading-relaxed text-stone">
                    Simpan potongan yang kamu suka, lalu kembali kapan saja untuk memilih ukuran dan menambahkannya ke keranjang.
                </p>
            </div>

            @if (count($products))
                <a href="{{ route('home') }}#baru" class="group hidden shrink-0 items-center gap-3 pb-1 text-[13px] font-medium text-stone transition-colors hover:text-ink sm:inline-flex">
                    Lanjut belanja
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border border-line text-ink transition duration-300 group-hover:border-ink">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </a>
            @endif
        </div>

        @if (count($products))
            <div class="mt-8 grid grid-cols-2 gap-x-3 gap-y-8 sm:mt-10 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($products as $product)
                    @include('storefront.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @else
            <div class="mx-auto mt-10 max-w-md rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-ecru text-wine" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path d="M12 20.25 4.6 13.2a4.7 4.7 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.6.6.6-.6a4.8 4.8 0 0 1 6.8 0 4.7 4.7 0 0 1 0 6.8L12 20.25Z" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <h2 class="mt-4 font-display text-[1.6rem] text-ink">Belum ada favorit.</h2>
                <p class="mt-2 text-sm leading-relaxed text-stone">
                    Ketuk ikon hati pada produk yang kamu suka, dan produk itu akan tersimpan di halaman ini.
                </p>
                <a href="{{ route('home') }}#baru" class="btn-dark mt-6">Jelajahi Koleksi</a>
            </div>
        @endif
    </section>
@endsection
