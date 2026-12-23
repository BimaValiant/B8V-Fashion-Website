@extends('layouts.storefront')

@section('title', $look['title'].' — StyleHint B&V')
@section('meta_description', $look['description'])

@section('content')
    <section class="site-container py-7 sm:py-11" aria-labelledby="look-heading">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[12px] text-stone">
            <a href="{{ route('home') }}" class="transition-colors hover:text-ink">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('stylehint.index') }}" class="transition-colors hover:text-ink">StyleHint</a>
            <span aria-hidden="true">/</span>
            <span class="text-ink" aria-current="page">{{ $look['title'] }}</span>
        </nav>

        <div class="mt-5 mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="eyebrow">{{ $look['eyebrow'] }} · Shop the Look</p>
                <h1 id="look-heading" class="mt-2 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.6rem]">
                    {{ $look['title'] }}
                </h1>
            </div>

            <a
                href="{{ route('stylehint.index') }}"
                class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-4 py-2 text-[12.5px] font-medium text-ink transition hover:border-ink"
            >
                ← Semua StyleHint
            </a>
        </div>

        @include('storefront.partials.stylehint-shop-card', [
            'look' => $look,
            'currentProductSlug' => null,
            'freeShippingThreshold' => $freeShippingThreshold,
        ])
    </section>

    @if (count($otherLooks) > 0)
        <section class="border-t border-line/70 bg-white py-14 sm:py-20" aria-labelledby="other-looks-heading">
            <div class="site-container">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">Eksplorasi Gaya</p>
                        <h2 id="other-looks-heading" class="mt-2.5 font-display text-[1.85rem] leading-[1] tracking-[-0.03em] text-ink sm:text-[2.3rem]">
                            Inspirasi OOTD lainnya.
                        </h2>
                    </div>

                    <a href="{{ route('stylehint.index') }}" class="text-[13px] font-semibold text-wine underline decoration-wine/40 underline-offset-4 transition hover:text-ink">
                        Lihat semua
                    </a>
                </div>

                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    @foreach ($otherLooks as $other)
                        <a
                            href="{{ route('stylehint.show', $other['slug']) }}"
                            class="group block overflow-hidden rounded-2xl border border-line bg-paper transition hover:border-ink/40"
                        >
                            <div class="relative aspect-[4/5] overflow-hidden bg-ecru">
                                <img
                                    src="{{ $other['image_url'] }}"
                                    alt="Outfit {{ $other['title'] }}"
                                    width="640"
                                    height="800"
                                    loading="lazy"
                                    class="h-full w-full object-cover {{ $other['image_position'] }} transition duration-700 ease-out group-hover:scale-[1.03]"
                                >
                                <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/75 via-transparent to-transparent" aria-hidden="true"></span>
                                <span class="absolute inset-x-4 bottom-4 text-paper">
                                    <span class="block text-[10.5px] font-semibold uppercase tracking-label text-paper/75">
                                        {{ $other['category_label'] }} · {{ $other['item_count'] }} Produk
                                    </span>
                                    <span class="mt-1 block font-display text-xl">{{ $other['title'] }}</span>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
