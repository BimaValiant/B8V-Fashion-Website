@extends('layouts.storefront')

@section('title', 'Try the Look & Piece Studio — B&V')
@section('meta_description', 'Eksplorasi lookbook interaktif Try the Look dengan pin produk, slider melengkung Curved Piece Showcase, dan editorial Lumina B&V.')

@section('content')
    {{-- 1. Interactive "Try the Look." Studio --}}
    @include('storefront.partials.try-look-studio', [
        'looks' => $looks,
        'studioId' => 'try-look-studio',
    ])

    {{-- 2. Curved Arc Piece Showcase & Quick-Buy --}}
    @include('storefront.partials.arc-showcase', [
        'spotlightProducts' => $spotlightProducts,
        'arcId' => 'arc-piece-showcase',
    ])

    {{-- 3. Dark Cinematic "Lumina Slider" Editorial --}}
    @if (count($editorialSlides) > 0)
        <section
            data-lumina-slider
            class="relative overflow-hidden bg-[#0c0b0b] py-14 text-paper sm:py-20"
            aria-labelledby="lumina-heading"
        >
            <div class="site-container">
                <div class="relative h-[440px] overflow-hidden rounded-2xl border border-paper/10 bg-[#141312] sm:h-[520px] lg:h-[580px]">
                    @foreach ($editorialSlides as $idx => $slide)
                        <div
                            data-lumina-slide="{{ $idx }}"
                            class="lumina-slide absolute inset-0 transition duration-700 ease-out {{ $idx === 0 ? 'opacity-100 scale-100 z-10' : 'pointer-events-none opacity-0 scale-105 z-0' }}"
                        >
                            <img
                                src="{{ $slide['image'] }}"
                                alt="{{ $slide['title'] }}"
                                class="h-full w-full object-cover {{ $slide['position'] }} opacity-60"
                            >
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#0c0b0b]/90 via-[#0c0b0b]/45 to-transparent" aria-hidden="true"></div>

                            <div class="absolute inset-0 flex flex-col justify-end p-6 sm:p-10 lg:p-14">
                                <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#e7b7be]">
                                    {{ $slide['eyebrow'] }}
                                </p>
                                <h2
                                    @if ($idx === 0) id="lumina-heading" @endif
                                    class="mt-2 font-display text-[2.2rem] leading-[0.96] tracking-[-0.03em] text-paper sm:text-[3.5rem]"
                                >
                                    {{ $slide['title'] }}
                                </h2>
                                <p class="mt-3 max-w-md text-[14px] leading-relaxed text-paper/75">
                                    {{ $slide['subtitle'] }}
                                </p>
                                <div class="mt-6">
                                    <a href="{{ $slide['cta_url'] }}" class="btn-light">
                                        {{ $slide['cta_label'] }} →
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <div class="absolute bottom-6 right-6 z-20 flex items-center gap-2 sm:bottom-10 sm:right-10">
                        <button
                            type="button"
                            data-lumina-prev
                            class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-paper/25 bg-ink/60 text-paper backdrop-blur transition hover:bg-paper hover:text-ink"
                            aria-label="Slide editorial sebelumnya"
                        >
                            ←
                        </button>
                        <button
                            type="button"
                            data-lumina-next
                            class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-paper/25 bg-ink/60 text-paper backdrop-blur transition hover:bg-paper hover:text-ink"
                            aria-label="Slide editorial berikutnya"
                        >
                            →
                        </button>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
