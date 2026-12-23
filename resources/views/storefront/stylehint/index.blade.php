@extends('layouts.storefront')

@section('title', 'StyleHint · Inspirasi Gaya & Shop the Look — B&V')
@section('meta_description', 'Temukan inspirasi OOTD B&V ala StyleHint. Lihat setiap item yang dikenakan model, pilih ukuranmu, dan tambahkan satu outfit lengkap ke keranjang.')

@section('content')
    <section class="site-container py-8 sm:py-12" aria-labelledby="stylehint-page-heading">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[12px] text-stone">
            <a href="{{ route('home') }}" class="transition-colors hover:text-ink">Beranda</a>
            <span aria-hidden="true">/</span>
            <span class="text-ink" aria-current="page">StyleHint</span>
        </nav>

        <div class="mt-5 flex flex-col gap-5 border-b border-line pb-7 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="eyebrow">StyleHint · Shop the Look</p>
                <h1 id="stylehint-page-heading" class="mt-2 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.6rem]">
                    Inspirasi Gaya Siap Pakai
                </h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-stone">
                    Setiap foto OOTD menampilkan tag atasan, bawahan, hingga aksesori yang dipakai model. Klik satu tampilan untuk memilih ukuran masing-masing item dan beli sekaligus.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Filter kategori StyleHint">
                @foreach ($categories as $key => $label)
                    <a
                        href="{{ route('stylehint.index', $key !== 'semua' ? ['kategori' => $key] : []) }}"
                        class="filter-chip border border-line bg-white {{ $activeCategory === $key ? 'is-active' : '' }}"
                        @if ($activeCategory === $key) aria-current="page" @endif
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <p class="text-[12.5px] text-stone">
                Menampilkan <span class="font-semibold text-ink tabular-nums" data-stylehint-count="{{ count($looks) }}">{{ count($looks) }}</span> dari {{ $totalLooks }} inspirasi outfit
            </p>

            <a href="{{ route('try-look') }}" class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-1.5 text-[12px] font-semibold text-ink transition hover:border-ink">
                Buka Mode Studio Try the Look →
            </a>
        </div>

        <div class="mt-6 grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-reveal-stagger>
            @foreach ($looks as $look)
                <article
                    data-stylehint-look-card="{{ $look['slug'] }}"
                    data-stagger-item
                    class="group flex flex-col overflow-hidden rounded-md border border-line bg-white transition duration-200 hover:border-ink/45"
                >
                    <a href="{{ route('stylehint.show', $look['slug']) }}" class="relative block aspect-[4/5] overflow-hidden bg-ecru">
                        <img
                            src="{{ $look['image_url'] }}"
                            alt="Outfit {{ $look['title'] }}"
                            width="720"
                            height="900"
                            loading="lazy"
                            class="h-full w-full object-cover {{ $look['image_position'] }} transition duration-500 ease-out group-hover:scale-[1.03]"
                        >
                        <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/75 via-transparent to-ink/10" aria-hidden="true"></span>

                        <span class="absolute left-3 top-3 rounded-sm bg-paper/92 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-label text-ink">
                            {{ $look['category_label'] }} · {{ $look['item_count'] }} item
                        </span>

                        @foreach ($look['items'] as $index => $item)
                            <span
                                style="left: {{ $item['x'] }}%; top: {{ $item['y'] }}%; transition-delay: {{ $index * 45 }}ms;"
                                class="pointer-events-none absolute flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 scale-90 items-center justify-center rounded-full border border-ink/20 bg-paper/95 text-[10.5px] font-bold text-ink opacity-90 shadow-sm tabular-nums transition duration-300 group-hover:scale-105 group-hover:opacity-100"
                                aria-hidden="true"
                            >
                                {{ $index + 1 }}
                            </span>
                        @endforeach

                        <span class="absolute inset-x-4 bottom-4 text-paper">
                            <span class="block text-[11px] font-medium text-paper/80">
                                {{ $look['stylist_name'] }} · Tinggi {{ $look['model_height'] }}
                            </span>
                            <span class="mt-1 block font-display text-[1.45rem] leading-tight">
                                {{ $look['title'] }}
                            </span>
                        </span>
                    </a>

                    <div class="flex flex-1 flex-col justify-between p-5">
                        <div>
                            <p class="text-[12.5px] leading-relaxed text-stone">
                                {{ $look['description'] }}
                            </p>

                            <ul class="mt-4 divide-y divide-line/70 border-y border-line/70">
                                @foreach ($look['items'] as $index => $item)
                                    <li class="flex items-center justify-between gap-2 py-2.5 text-[12.5px]">
                                        <span class="min-w-0 truncate">
                                            <span class="mr-1.5 inline-flex h-4 w-4 items-center justify-center rounded-full bg-ecru text-[10px] font-semibold text-ink tabular-nums">{{ $index + 1 }}</span>
                                            <span class="font-medium text-ink">{{ $item['product']['name'] }}</span>
                                            <span class="text-stone">· {{ $item['default_color'] }}</span>
                                        </span>
                                        <span class="shrink-0 font-semibold text-ink tabular-nums">{{ $item['price_formatted'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3">
                            <div>
                                <span class="block text-[10.5px] font-semibold uppercase tracking-label text-stone">Total Outfit</span>
                                <span class="font-display text-lg text-ink tabular-nums">{{ $look['total_price_formatted'] }}</span>
                            </div>

                            <a href="{{ route('stylehint.show', $look['slug']) }}" class="btn-dark px-5 py-2.5 text-[12.5px]">
                                Pilih Ukuran & Beli
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endsection
