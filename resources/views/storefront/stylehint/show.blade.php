@extends('layouts.storefront')

@section('title', $look['title'].' — StyleHint B&V')
@section('meta_description', $look['description'])

@section('content')
    <div class="relative overflow-hidden bg-gradient-to-b from-ecru/45 via-paper to-paper">
        <section class="site-container py-7 sm:py-11" aria-labelledby="look-heading">
            <nav aria-label="Breadcrumb" class="inline-flex flex-wrap items-center gap-2 rounded-full border border-line/80 bg-white/80 px-3.5 py-1.5 text-[11.5px] text-stone backdrop-blur-sm">
                <a href="{{ route('home') }}" class="transition-colors hover:text-ink">Beranda</a>
                <span aria-hidden="true" class="text-line">/</span>
                <a href="{{ route('stylehint.index') }}" class="transition-colors hover:text-ink">StyleHint</a>
                <span aria-hidden="true" class="text-line">/</span>
                <span class="font-medium text-ink" aria-current="page">{{ $look['title'] }}</span>
            </nav>

            <div class="stylehint-enter mt-5 mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-wine/20 bg-wine/8 px-3 py-1 text-[11px] font-semibold uppercase tracking-label text-wine">
                        <span class="stylehint-live-dot h-1.5 w-1.5 rounded-full bg-wine" aria-hidden="true"></span>
                        {{ $look['eyebrow'] }} · Shop the Look
                    </div>
                    <h1 id="look-heading" class="mt-2.5 font-display text-[2.1rem] leading-[1.0] tracking-[-0.03em] text-ink sm:text-[2.85rem]">
                        {{ $look['title'] }}
                    </h1>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a
                        href="{{ route('try-look') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-line bg-white/90 px-4 py-2 text-[12.5px] font-medium text-ink backdrop-blur-sm transition hover:border-ink"
                    >
                        <span>✦ Studio Lookbook</span>
                    </a>
                    <a
                        href="{{ route('stylehint.index') }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-line bg-white/90 px-4 py-2 text-[12.5px] font-semibold text-ink backdrop-blur-sm transition hover:border-ink"
                    >
                        ← Semua StyleHint
                    </a>
                </div>
            </div>

            <div class="stylehint-enter" style="animation-delay: 80ms;">
                @include('storefront.partials.stylehint-shop-card', [
                    'look' => $look,
                    'currentProductSlug' => null,
                    'freeShippingThreshold' => $freeShippingThreshold,
                ])
            </div>
        </section>
    </div>

    @if (count($otherLooks) > 0)
        <section class="border-t border-line/70 bg-white py-14 sm:py-20" aria-labelledby="other-looks-heading">
            <div class="site-container">
                <div data-reveal-block class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">Eksplorasi Gaya</p>
                        <h2 id="other-looks-heading" class="mt-2 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.25rem]">
                            Inspirasi OOTD Lainnya
                        </h2>
                    </div>

                    <a href="{{ route('stylehint.index') }}" class="group inline-flex items-center gap-1.5 rounded-full border border-line bg-paper px-4 py-2 text-[12.5px] font-semibold text-ink transition hover:border-ink hover:bg-ecru">
                        <span>Lihat semua</span>
                        <span class="transition-transform duration-200 group-hover:translate-x-0.5" aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="mt-8 grid gap-6 md:grid-cols-3" data-reveal-stagger>
                    @foreach ($otherLooks as $other)
                        <a
                            href="{{ route('stylehint.show', $other['slug']) }}"
                            data-stagger-item
                            class="stylehint-look-card group block overflow-hidden rounded-2xl border border-line/85 bg-paper"
                        >
                            <div class="relative aspect-[4/5] overflow-hidden bg-ecru">
                                <img
                                    src="{{ $other['image_url'] }}"
                                    alt="Outfit {{ $other['title'] }}"
                                    width="640"
                                    height="800"
                                    loading="lazy"
                                    class="h-full w-full object-cover {{ $other['image_position'] }} transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.05]"
                                >
                                <span class="stylehint-card-sheen" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/15 to-transparent" aria-hidden="true"></span>

                                <span class="absolute left-3.5 top-3.5 rounded-full bg-paper/88 px-3 py-1 text-[10px] font-semibold uppercase tracking-label text-ink backdrop-blur-md">
                                    {{ $other['category_label'] }} · {{ $other['item_count'] }} Produk
                                </span>

                                <span class="absolute inset-x-4 bottom-4 flex items-end justify-between gap-3 text-paper">
                                    <span class="min-w-0">
                                        <span class="block text-[11px] font-medium text-paper/80">
                                            {{ $other['stylist_name'] }} · {{ $other['total_price_formatted'] }}
                                        </span>
                                        <span class="mt-0.5 block truncate font-display text-xl">{{ $other['title'] }}</span>
                                    </span>
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-paper/15 text-sm text-paper backdrop-blur-sm transition-all duration-300 group-hover:translate-x-0.5 group-hover:bg-wine">
                                        →
                                    </span>
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
