@use('App\Support\Catalog')
@extends('layouts.storefront')

@section('title', $product['name'].' — B&V')
@section('meta_description', \Illuminate\Support\Str::limit($product['description'], 155))

@php
    $badgeClasses = match ($product['badge'] ?? null) {
        'Best Seller' => 'bg-ink text-paper',
        '-19%' => 'bg-wine text-paper',
        'Edisi Terbatas' => 'bg-paper text-ink ring-1 ring-line',
        default => 'bg-paper text-ink',
    };

    $chartLabels = [
        'size' => 'Ukuran',
        'chest' => 'Lingkar dada',
        'length' => 'Panjang',
        'waist' => 'Lingkar pinggang',
        'height' => 'Tinggi',
    ];

    $chartColumns = ! empty($product['size_chart']) ? array_keys($product['size_chart'][0]) : [];

    $requestedSku = request()->query('warna');
    $initialSku = old('sku', is_string($requestedSku) ? $requestedSku : null);
    $activeVariant = Catalog::variant($product, $initialSku) ?? $product['variants'][0];
    $activeGallery = $activeVariant['gallery'] ?? [];
    $requestedPhoto = filter_var(request()->query('foto'), FILTER_VALIDATE_INT);
    $activeShotIndex = is_int($requestedPhoto) && isset($activeGallery[$requestedPhoto - 1])
        ? $requestedPhoto - 1
        : 0;
    $activeShot = $activeGallery[$activeShotIndex] ?? [
        'key' => 'front',
        'label' => 'Tampak depan',
        'caption' => '',
        'image' => $activeVariant['image'],
        'image_url' => $activeVariant['image_url'],
        'origin' => '50% 50%',
        'scale' => 1.0,
    ];
    $variantGalleries = collect($product['variants'])
        ->mapWithKeys(fn (array $variant): array => [$variant['sku'] => $variant['gallery']])
        ->all();
    $variantStockMatrix = collect($product['variants'])
        ->mapWithKeys(fn (array $variant): array => [
            $variant['sku'] => [
                'total' => (int) $variant['stock'],
                'sizes' => $variant['size_stock'],
            ],
        ])
        ->all();
    $activeStock = (int) $activeVariant['stock'];
    $defaultSelectedSize = count($product['sizes']) === 1
        ? $product['sizes'][0]
        : ($mySizeRecommendation['size'] ?? null);
    $selectedSize = old('size', $defaultSelectedSize);
    $effectiveStock = $selectedSize !== null
        ? Catalog::stockFor($product, $activeVariant['sku'], $selectedSize)
        : $activeStock;
    $isOutOfStock = $effectiveStock <= 0;
    $currentSubscriptionKey = $selectedSize !== null
        ? \App\Models\RestockNotification::subscriptionKey($product['slug'], $activeVariant['sku'], $selectedSize)
        : '';
    $isRestockSubscribed = $currentSubscriptionKey !== '' && in_array($currentSubscriptionKey, $restockSubscribedKeys, true);
@endphp

@section('content')
    <div class="site-container pt-5 sm:pt-7">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[12px] text-stone">
            <a href="{{ route('home') }}" class="transition-colors hover:text-ink">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('catalog.index', ['kategori' => $product['category']]) }}" class="transition-colors hover:text-ink">{{ $product['category_label'] }}</a>
            <span aria-hidden="true">/</span>
            <span class="text-ink" aria-current="page">{{ $product['name'] }}</span>
        </nav>
    </div>

    <section class="site-container py-6 sm:py-10" aria-labelledby="product-heading">
        <div class="grid gap-8 lg:grid-cols-2 lg:gap-14" data-product-detail data-product-slug="{{ $product['slug'] }}" data-product-name="{{ $product['name'] }}" data-category-label="{{ $product['category_label'] }}">
            <script type="application/json" data-product-galleries>@json($variantGalleries)</script>
            <script type="application/json" data-product-stock-matrix>@json($variantStockMatrix)</script>
            <script type="application/json" data-restock-subscriptions>@json($restockSubscribedKeys)</script>

            <div class="lg:sticky lg:top-28 lg:self-start" data-product-gallery data-active-index="{{ $activeShotIndex }}">
                <div class="grid gap-3 lg:grid-cols-[74px_minmax(0,1fr)] lg:gap-3.5">
                    {{-- Angle Thumbnails --}}
                    @if (count($activeGallery) > 1)
                        <div
                            class="order-2 grid grid-cols-4 gap-2.5 lg:order-1 lg:flex lg:flex-col lg:gap-2.5"
                            role="group"
                            aria-label="Sudut foto {{ $product['name'] }}"
                        >
                            @foreach ($activeGallery as $index => $shot)
                                <button
                                    type="button"
                                    data-gallery-thumb="{{ $index }}"
                                    aria-label="Foto {{ $index + 1 }} dari {{ count($activeGallery) }}: {{ $shot['label'] }}"
                                    aria-pressed="{{ $index === $activeShotIndex ? 'true' : 'false' }}"
                                    title="{{ $shot['label'] }}"
                                    class="gallery-thumb relative aspect-[4/5] overflow-hidden rounded-md bg-mist transition {{ $index === $activeShotIndex ? 'is-active' : '' }}"
                                >
                                    <img
                                        src="{{ $shot['image_url'] }}"
                                        alt=""
                                        width="180"
                                        height="225"
                                        loading="lazy"
                                        data-gallery-thumb-img
                                        style="transform-origin: {{ $shot['origin'] }}; transform: scale({{ $shot['scale'] }});"
                                        class="h-full w-full object-cover transition duration-300"
                                    >
                                    <span class="sr-only" data-gallery-thumb-label>{{ $shot['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    {{-- Main Photo Stage (3D Inspect & 360° Ready) --}}
                    <div
                        data-product-3d-stage
                        class="product-media product-3d-stage group relative order-1 rounded-lg lg:order-2"
                    >
                        <div data-product-3d-card class="product-3d-card relative">
                            <div class="product-3d-face relative overflow-hidden rounded-lg bg-mist">
                                <img
                                    src="{{ $activeShot['image_url'] }}"
                                    alt="{{ $product['name'] }} warna {{ $activeVariant['color'] }} — {{ $activeShot['label'] }}"
                                    width="700"
                                    height="900"
                                    fetchpriority="high"
                                    data-product-image
                                    style="transform-origin: {{ $activeShot['origin'] }}; transform: scale({{ $activeShot['scale'] }});"
                                    class="aspect-[4/5] w-full object-cover transition-transform duration-500 ease-out"
                                >

                                <div data-product-3d-glint class="product-3d-glint pointer-events-none absolute inset-0 z-[5]" aria-hidden="true"></div>

                                @if ($product['badge'])
                                    <span class="pointer-events-none absolute left-3.5 top-3.5 z-10 rounded-sm px-2.5 py-1 text-[10px] font-semibold uppercase tracking-label tabular-nums {{ $badgeClasses }}">
                                        {{ $product['badge'] }}
                                    </span>
                                @endif

                                <span
                                    data-gallery-3d-badge
                                    hidden
                                    class="pointer-events-none absolute left-3.5 top-12 z-10 hidden items-center gap-1.5 rounded-full border border-paper/20 bg-ink/85 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-label text-paper backdrop-blur-md tabular-nums"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-wine" aria-hidden="true"></span>
                                    <span>3D · <span data-gallery-3d-deg>0°</span></span>
                                </span>

                                <x-wishlist-button :slug="$product['slug']" :name="$product['name']" :large="true" class="absolute right-3.5 top-3.5 z-10" />

                                @if (count($activeGallery) > 1)
                                    <button
                                        type="button"
                                        data-gallery-prev
                                        aria-label="Foto sebelumnya"
                                        class="absolute left-3 top-1/2 z-10 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-line/80 bg-paper/95 text-ink transition hover:bg-paper lg:opacity-0 lg:group-hover:opacity-100 lg:focus-visible:opacity-100"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                            <path d="m15 18-6-6 6-6" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        data-gallery-next
                                        aria-label="Foto berikutnya"
                                        class="absolute right-3 top-1/2 z-10 inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-full border border-line/80 bg-paper/95 text-ink transition hover:bg-paper lg:opacity-0 lg:group-hover:opacity-100 lg:focus-visible:opacity-100"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                            <path d="m9 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </button>
                                @endif

                                <div class="absolute inset-x-3 bottom-3 z-10 flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-sm bg-ink/80 px-2.5 py-1 text-[11px] font-medium text-paper tabular-nums backdrop-blur-xs">
                                        <span data-gallery-counter>{{ $activeShotIndex + 1 }} / {{ count($activeGallery) }}</span>
                                        <span aria-hidden="true">·</span>
                                        <span data-gallery-angle-label>{{ $activeShot['label'] }}</span>
                                    </span>

                                    <div class="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            data-gallery-3d-toggle
                                            aria-pressed="false"
                                            aria-label="Aktifkan mode inspeksi 3D 360 derajat"
                                            class="inline-flex items-center gap-1.5 rounded-sm border border-line/80 bg-paper/95 px-2.5 py-1 text-[11px] font-semibold text-ink transition hover:bg-paper"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z" stroke-linejoin="round" />
                                                <path d="M12 12 4 7.5M12 12l8-4.5M12 12v9" stroke-linejoin="round" />
                                            </svg>
                                            <span>3D / 360°</span>
                                        </button>

                                        <button
                                            type="button"
                                            data-gallery-zoom-open
                                            aria-haspopup="dialog"
                                            aria-expanded="false"
                                            aria-controls="product-gallery-lightbox"
                                            aria-label="Perbesar foto produk"
                                            class="inline-flex items-center gap-1.5 rounded-sm border border-line/80 bg-paper/95 px-2.5 py-1 text-[11px] font-semibold text-ink transition hover:bg-paper"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <circle cx="11" cy="11" r="6.5" />
                                                <path d="m16 16 4.25 4.25M11 8.5v5M8.5 11h5" stroke-linecap="round" />
                                            </svg>
                                            <span class="hidden sm:inline">Perbesar</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- 3D / 360° Turntable HUD Bar --}}
                        <div
                            data-gallery-3d-hud
                            hidden
                            class="mt-3 hidden rounded-xl border border-line bg-white px-3.5 py-2.5 shadow-xs"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2.5">
                                <span class="text-[11px] font-semibold text-ink">
                                    Geser foto atau slider untuk putar 360°
                                </span>

                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        data-gallery-3d-spin
                                        aria-pressed="false"
                                        class="inline-flex items-center gap-1 rounded-full border border-line bg-paper px-2.5 py-1 text-[11px] font-semibold text-ink transition hover:border-ink"
                                    >
                                        <span data-gallery-3d-spin-label>Putar Otomatis</span>
                                    </button>
                                    <button
                                        type="button"
                                        data-gallery-3d-reset
                                        class="inline-flex items-center rounded-full border border-line bg-paper px-2.5 py-1 text-[11px] font-semibold text-stone transition hover:border-ink hover:text-ink"
                                    >
                                        Reset 0°
                                    </button>
                                </div>
                            </div>

                            <div class="mt-2 flex items-center gap-3">
                                <span class="text-[10.5px] font-semibold text-stone tabular-nums">-180°</span>
                                <input
                                    type="range"
                                    min="-180"
                                    max="180"
                                    step="1"
                                    value="0"
                                    data-gallery-3d-range
                                    aria-label="Sudut rotasi 3D produk"
                                    class="h-1.5 w-full cursor-pointer accent-ink"
                                >
                                <span class="text-[10.5px] font-semibold text-stone tabular-nums">+180°</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Active Shot Caption & UNIQLO Model Info --}}
                <div class="mt-3.5 space-y-2.5 lg:pl-[88px]">
                    <p class="text-[12.5px] leading-relaxed text-stone" data-gallery-caption>
                        {{ $activeShot['caption'] }}
                    </p>

                    <div
                        data-model-info
                        class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-line bg-white px-4 py-3"
                    >
                        <div class="flex items-center gap-2.5 text-[12.5px]">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-ecru text-ink" aria-hidden="true">
                                @if ($product['model_info']['height'] !== null)
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <circle cx="12" cy="5.5" r="2.5" />
                                        <path d="M8.5 11.5h7l-1 4.5v5M10.5 21v-5l-1-4.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                @else
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M3 8.5 8.5 3 21 15.5 15.5 21 3 8.5Z" stroke-linejoin="round" />
                                        <path d="m7 6.5 2 2m2.5.5 1.5 1.5m2.5 1 2 2" stroke-linecap="round" />
                                    </svg>
                                @endif
                            </span>

                            <div>
                                <span class="font-semibold text-ink">
                                    {{ $product['model_info']['height'] !== null ? 'Info Model' : 'Spesifikasi Ukuran' }}
                                </span>
                                <span class="text-stone"> · {{ $product['model_info']['summary'] }}</span>
                            </div>
                        </div>

                        @if ($mySizeScope !== null)
                            <button
                                type="button"
                                data-mysize-open
                                class="text-[11.5px] font-semibold text-wine underline decoration-wine/40 underline-offset-4 transition hover:text-ink"
                            >
                                Bandingkan denganmu
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <div class="lg:py-2">
                <p class="eyebrow" data-product-eyebrow>{{ $product['category_label'] }} · {{ $activeVariant['color'] }}</p>

                <h1 id="product-heading" class="mt-3 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.6rem]">
                    {{ $product['name'] }}
                </h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1.5 text-[12.5px]">
                    @if ($reviewSummary['total_count'] > 0)
                        <a href="#ulasan" class="inline-flex items-center gap-1.5 font-medium text-ink transition hover:text-wine">
                            <span class="inline-flex items-center gap-0.5 text-wine" aria-hidden="true">
                                @for ($star = 1; $star <= 5; $star++)
                                    <svg class="h-3.5 w-3.5 {{ $star <= round($reviewSummary['average_rating']) ? 'text-wine' : 'text-line' }} fill-current" viewBox="0 0 20 20">
                                        <path d="m9.05 2.93c.3-.92 1.6-.92 1.9 0l1.28 3.95a1 1 0 0 0 .95.69h4.16c.97 0 1.37 1.24.59 1.81l-3.37 2.45a1 1 0 0 0-.36 1.12l1.28 3.95c.3.92-.75 1.68-1.54 1.12l-3.37-2.45a1 1 0 0 0-1.18 0l-3.37 2.45c-.79.56-1.84-.2-1.54-1.12l1.28-3.95a1 1 0 0 0-.36-1.12L2.07 9.38c-.78-.57-.38-1.81.59-1.81h4.16a1 1 0 0 0 .95-.69l1.28-3.95Z" />
                                    </svg>
                                @endfor
                            </span>
                            <span class="font-semibold tabular-nums">{{ number_format($reviewSummary['average_rating'], 1) }}</span>
                            <span class="text-stone tabular-nums">({{ $reviewSummary['total_count'] }} ulasan)</span>
                        </a>

                        @if ($reviewSummary['fit_label'])
                            <span class="text-line" aria-hidden="true">·</span>
                            <a href="#ulasan" class="text-stone transition hover:text-ink">
                                Ukuran terasa: <span class="font-semibold text-ink">{{ $reviewSummary['fit_label'] }}</span>
                            </a>
                        @endif
                    @else
                        <button
                            type="button"
                            data-review-open
                            class="text-stone underline decoration-stone/40 underline-offset-4 transition hover:text-wine"
                        >
                            Belum ada ulasan · Tulis ulasan pertama
                        </button>
                    @endif
                </div>

                <div class="mt-5 flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    <span class="text-[1.5rem] font-semibold tabular-nums {{ $product['compare_price'] ? 'text-wine' : 'text-ink' }}">
                        {{ Catalog::rupiah($product['price']) }}
                    </span>
                    @if ($product['compare_price'])
                        <span class="text-[14px] text-stone line-through tabular-nums">
                            {{ Catalog::rupiah($product['compare_price']) }}
                        </span>
                        <span class="rounded-sm bg-wine/10 px-2 py-0.5 text-[10.5px] font-semibold uppercase tracking-label text-wine tabular-nums">
                            Hemat {{ Catalog::rupiah($product['compare_price'] - $product['price']) }}
                        </span>
                    @endif
                </div>

                @if (! empty($product['is_limited_offer']) && ! empty($product['limited_offer_ends_at']))
                    <div class="mt-3.5">
                        <x-limited-offer-countdown :ends-at="$product['limited_offer_ends_at']" />
                    </div>
                @endif

                <p class="mt-4 flex items-center gap-2 text-[12.5px] tabular-nums {{ $effectiveStock <= 5 ? 'font-medium text-wine' : 'text-stone' }}" data-product-stock>
                    <span class="h-1.5 w-1.5 rounded-full {{ $effectiveStock <= 5 ? 'bg-wine' : 'bg-ink/50' }}" aria-hidden="true" data-product-stock-dot></span>
                    <span data-product-stock-text>
                        @if ($effectiveStock <= 0)
                            @if ($selectedSize !== null && $selectedSize !== 'All Size')
                                Stok habis untuk ukuran {{ $selectedSize }} · 0 pcs
                            @else
                                Stok habis · 0 pcs
                            @endif
                        @elseif ($effectiveStock <= 5)
                            Stok terbatas · tersisa {{ $effectiveStock }} pcs
                        @else
                            Tersedia · {{ $effectiveStock }} pcs
                        @endif
                    </span>
                </p>
                <p class="mt-2 text-[10.5px] font-semibold uppercase tracking-label text-stone">
                    SKU <span class="tabular-nums text-ink" data-product-sku>{{ $activeVariant['sku'] }}</span>
                </p>

                <p class="mt-6 max-w-lg text-[15px] leading-relaxed text-stone">
                    {{ $product['description'] }}
                </p>

                <form action="{{ route('cart.add') }}" method="POST" data-ajax-cart-form class="mt-8 border-t border-line pt-7">
                    @csrf
                    <input type="hidden" name="slug" value="{{ $product['slug'] }}">
                    <input type="hidden" name="sku" value="{{ $activeVariant['sku'] }}" data-sku-input>

                    <fieldset class="mb-6">
                        <legend class="form-label">
                            Pilih warna
                            <span class="font-normal normal-case tracking-normal text-stone/80">· <span class="font-medium text-ink" data-product-color>{{ $activeVariant['color'] }}</span></span>
                        </legend>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($product['variants'] as $variant)
                                <button
                                    type="button"
                                    class="swatch-option {{ $variant['sku'] === $activeVariant['sku'] ? 'is-active' : '' }}"
                                    data-swatch
                                    data-sku="{{ $variant['sku'] }}"
                                    data-color="{{ $variant['color'] }}"
                                    data-image-url="{{ $variant['image_url'] }}"
                                    data-stock="{{ $variant['stock'] }}"
                                    aria-pressed="{{ $variant['sku'] === $activeVariant['sku'] ? 'true' : 'false' }}"
                                    aria-label="Warna {{ $variant['color'] }}"
                                >
                                    <span class="swatch-option-dot" style="--swatch-color: {{ $variant['hex'] }}" aria-hidden="true"></span>
                                    {{ $variant['color'] }}
                                </button>
                            @endforeach
                        </div>
                        @error('sku')
                            <p class="mt-2.5 text-[12.5px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset>
                        <legend class="sr-only">Pilih ukuran</legend>
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <span class="form-label mb-0" aria-hidden="true">Pilih ukuran</span>

                            @if ($mySizeScope !== null)
                                <button
                                    type="button"
                                    data-mysize-open
                                    aria-haspopup="dialog"
                                    aria-expanded="false"
                                    aria-controls="mysize-assist-modal"
                                    class="inline-flex items-center gap-1.5 rounded-md border border-line bg-white px-3 py-1 text-[11.5px] font-semibold text-ink transition duration-200 hover:border-ink"
                                >
                                    <svg class="h-3.5 w-3.5 text-wine" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path d="M3 8.5 8.5 3 21 15.5 15.5 21 3 8.5Z" stroke-linejoin="round" />
                                        <path d="m7 6.5 2 2m2.5.5 1.5 1.5m2.5 1 2 2" stroke-linecap="round" />
                                    </svg>
                                    <span data-mysize-trigger-label>
                                        @if ($mySizeRecommendation)
                                            MySize: {{ $mySizeRecommendation['size'] }} · Ubah
                                        @else
                                            MySize Assist · Cek ukuranmu
                                        @endif
                                    </span>
                                </button>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-2">
                            @foreach ($product['sizes'] as $size)
                                @php
                                    $sizeStock = Catalog::stockFor($product, $activeVariant['sku'], $size);
                                @endphp
                                <input
                                    id="size-{{ $loop->index }}"
                                    type="radio"
                                    name="size"
                                    value="{{ $size }}"
                                    data-size-radio
                                    class="size-radio sr-only"
                                    required
                                    @checked($selectedSize === $size)
                                >
                                <label
                                    for="size-{{ $loop->index }}"
                                    data-size-chip="{{ $size }}"
                                    class="size-chip gap-1.5 {{ $sizeStock <= 0 ? 'is-out-of-stock' : '' }}"
                                >
                                    <span>{{ $size }}</span>
                                    <span
                                        data-size-soldout-tag
                                        @class([
                                            'text-[10px] font-semibold uppercase tracking-label',
                                            'hidden' => $sizeStock > 0,
                                        ])
                                    >· Habis</span>
                                </label>
                            @endforeach
                        </div>
                        @error('size')
                            <p class="mt-2.5 text-[12.5px] font-medium text-wine">{{ $message }}</p>
                        @enderror

                        @if ($mySizeScope !== null)
                            <div
                                data-mysize-banner
                                @class([
                                    'mt-3.5 rounded-lg border border-wine/20 bg-ecru/55 px-4 py-3',
                                    'hidden' => $mySizeRecommendation === null,
                                ])
                                @if ($mySizeRecommendation === null) hidden @endif
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            class="inline-flex h-7 min-w-7 items-center justify-center rounded-md bg-wine px-2.5 text-[12px] font-semibold text-paper tabular-nums"
                                            data-mysize-banner-size
                                        >
                                            {{ $mySizeRecommendation['size'] ?? '' }}
                                        </span>
                                        <div>
                                            <p class="text-[12.5px] font-semibold text-ink">
                                                Rekomendasi MySize
                                                <span class="font-normal text-stone" data-mysize-banner-status>· {{ $mySizeRecommendation['badge_label'] ?? '' }}</span>
                                            </p>
                                            <p class="text-[11.5px] text-stone tabular-nums" data-mysize-banner-profile>
                                                {{ $mySizeRecommendation['profile_summary'] ?? '' }}
                                            </p>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        data-mysize-open
                                        class="text-[11.5px] font-semibold text-wine underline decoration-wine/40 underline-offset-4 transition hover:text-ink"
                                    >
                                        Sesuaikan
                                    </button>
                                </div>
                                <p class="mt-2 text-[12px] leading-relaxed text-stone" data-mysize-banner-summary>
                                    {{ $mySizeRecommendation['summary'] ?? '' }}
                                </p>
                            </div>
                        @endif
                    </fieldset>

                    <div
                        data-cart-cta-group
                        @class(['mt-6 flex flex-wrap items-end gap-3', 'hidden' => $isOutOfStock])
                        @if ($isOutOfStock) hidden @endif
                    >
                        <div>
                            <label for="quantity" class="form-label">Jumlah</label>
                            <input
                                id="quantity"
                                type="number"
                                name="quantity"
                                min="1"
                                max="{{ max(1, $effectiveStock) }}"
                                value="{{ old('quantity', 1) }}"
                                data-quantity-input
                                inputmode="numeric"
                                class="form-input w-24 px-3 text-center tabular-nums {{ $errors->has('quantity') ? 'border-wine' : '' }}"
                                @disabled($isOutOfStock)
                                required
                            >
                        </div>

                        <button type="submit" data-add-to-cart-button class="btn-dark flex-1 sm:flex-none sm:min-w-[260px]" @disabled($isOutOfStock)>
                            Tambah ke Keranjang
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>

                    <div
                        data-restock-cta-group
                        @class(['mt-6', 'hidden' => ! $isOutOfStock])
                        @unless ($isOutOfStock) hidden @endunless
                    >
                        <button
                            type="button"
                            data-restock-open
                            aria-haspopup="dialog"
                            aria-expanded="false"
                            aria-controls="restock-notify-modal"
                            class="btn-restock w-full sm:w-auto sm:min-w-[300px] {{ $isRestockSubscribed ? 'is-subscribed' : '' }}"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10.3 20a2 2 0 0 0 3.4 0" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <span data-restock-trigger-label>
                                {{ $isRestockSubscribed ? 'Pengingat Email Aktif' : 'Ingatkan Saya Jika Tersedia' }}
                            </span>
                        </button>
                        <p class="mt-2.5 text-[12px] leading-relaxed text-stone" data-restock-hint>
                            @if ($isRestockSubscribed)
                                Kamu sudah terdaftar untuk menerima email saat warna & ukuran ini kembali tersedia.
                            @else
                                Stok warna & ukuran ini sedang habis. Daftar agar kami mengabarimu via email saat stok tersedia kembali.
                            @endif
                        </p>
                    </div>

                    @error('quantity')
                        <p class="mt-2.5 text-[12.5px] font-medium text-wine">{{ $message }}</p>
                    @enderror

                    @error('slug')
                        <p class="mt-2.5 text-[12.5px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </form>

                <p class="mt-4 text-[12px] leading-relaxed text-stone">
                    Gratis ongkir untuk pembelian di atas {{ Catalog::rupiah(Catalog::FREE_SHIPPING_THRESHOLD) }}.
                </p>

                <div class="mt-8 border-t border-line pt-6">
                    <h2 class="font-sans text-[10.5px] font-semibold uppercase tracking-label text-stone">Detail produk</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($product['details'] as $detail)
                            <li class="flex items-start gap-2.5 text-[13.5px] leading-relaxed text-ink">
                                <span class="mt-2 h-1 w-1 shrink-0 rounded-full bg-stone" aria-hidden="true"></span>
                                <span>{{ $detail }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if (! empty($product['size_chart']))
                    <div class="mt-5 overflow-hidden rounded-lg border border-line bg-white">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-4">
                            <h2 class="font-sans text-[10.5px] font-semibold uppercase tracking-label text-stone">Panduan ukuran</h2>
                            @if ($mySizeScope !== null)
                                <button
                                    type="button"
                                    data-mysize-open
                                    class="text-[11.5px] font-semibold text-wine transition hover:text-ink"
                                >
                                    Coba MySize Assist
                                </button>
                            @endif
                        </div>
                        <div class="overflow-x-auto">
                            <table class="size-chart w-full text-left text-[13px]">
                                <thead>
                                    <tr class="border-b border-line text-[11px] uppercase tracking-label text-stone">
                                        @foreach ($chartColumns as $column)
                                            <th scope="col" class="whitespace-nowrap px-5 py-3 font-semibold">{{ $chartLabels[$column] ?? $column }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line/70">
                                    @foreach ($product['size_chart'] as $row)
                                        @php
                                            $isRecommendedRow = ($mySizeRecommendation['size'] ?? null) === $row['size'];
                                        @endphp
                                        <tr
                                            data-size-chart-row="{{ $row['size'] }}"
                                            class="transition-colors {{ $isRecommendedRow ? 'bg-ecru/70' : '' }}"
                                        >
                                            @foreach ($chartColumns as $column)
                                                <td class="whitespace-nowrap px-5 py-3 {{ $loop->first ? 'font-semibold text-ink' : 'text-stone' }}">
                                                    @if ($loop->first)
                                                        <span class="inline-flex items-center gap-2">
                                                            <span>{{ $row[$column] }}</span>
                                                            <span
                                                                data-size-chart-badge
                                                                @class([
                                                                    'rounded-full bg-wine/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-label text-wine',
                                                                    'hidden' => ! $isRecommendedRow,
                                                                ])
                                                            >
                                                                MySize
                                                            </span>
                                                        </span>
                                                    @else
                                                        {{ $row[$column] }}
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($mySizeScope !== null)
        @include('storefront.partials.mysize-modal')
    @endif

    @include('storefront.partials.gallery-lightbox')
    @include('storefront.partials.restock-modal')
    @include('storefront.partials.product-stylehint')
    @include('storefront.partials.recently-viewed', ['viewedProducts' => $recentlyViewedProducts])
    @include('storefront.partials.product-reviews')
    @include('storefront.partials.review-modal')

    @if (count($relatedProducts))
        <section class="border-t border-line/70 bg-white py-14 sm:py-20" aria-labelledby="related-heading">
            <div class="site-container">
                <div>
                    <p class="eyebrow">Lengkapi Gaya</p>
                    <h2 id="related-heading" class="mt-2 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.25rem]">
                        Produk Lainnya
                    </h2>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-x-3 gap-y-8 sm:mt-10 sm:gap-x-5 sm:gap-y-10 lg:grid-cols-4 lg:gap-x-6">
                    @foreach ($relatedProducts as $related)
                        @include('storefront.partials.product-card', ['product' => $related])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Sticky Mobile Buy Bar --}}
    <div
        data-product-sticky-bar
        class="pointer-events-none fixed inset-x-0 bottom-0 z-30 translate-y-full border-t border-line bg-paper/95 px-4 py-3 backdrop-blur-sm transition duration-300 ease-out lg:hidden"
        aria-hidden="true"
    >
        <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="truncate text-[13px] font-semibold text-ink">{{ $product['name'] }}</p>
                <p class="text-[12.5px] font-semibold text-wine tabular-nums">{{ Catalog::rupiah($product['price']) }}</p>
            </div>
            <button
                type="button"
                data-sticky-add-trigger
                class="btn-dark min-h-10 shrink-0 px-5 py-2 text-[12.5px]"
            >
                Tambah ke Keranjang
            </button>
        </div>
    </div>
@endsection
