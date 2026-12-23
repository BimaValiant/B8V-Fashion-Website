@php
    $price = 'Rp '.number_format($product['price'], 0, ',', '.');
    $productUrl = route('products.show', $product['slug']);
    $firstVariant = $product['variants'][0] ?? null;
    $badgeClasses = match ($product['badge'] ?? null) {
        'Best Seller' => 'bg-ink text-paper',
        '-19%' => 'bg-wine text-paper',
        'Edisi Terbatas' => 'bg-paper/95 text-ink ring-1 ring-line backdrop-blur-sm',
        default => 'bg-paper/95 text-ink backdrop-blur-sm',
    };
@endphp

<article
    id="produk-{{ $product['slug'] }}"
    class="product-card group scroll-mt-28"
    data-product-card
    data-slug="{{ $product['slug'] }}"
    data-category="{{ $product['category'] }}"
    data-category-label="{{ $product['category_label'] }}"
    data-name="{{ $product['name'] }}"
    data-color="{{ $product['color'] }}"
    data-keywords="{{ $product['keywords'] }}"
    data-price-value="{{ $product['price'] }}"
    data-price="{{ $price }}"
    data-image="{{ asset($product['image']) }}"
    data-cart-add-url="{{ route('cart.add') }}"
>
    <div class="product-media relative overflow-hidden rounded-md bg-mist">
        <a href="{{ $productUrl }}" class="block aspect-[4/5] overflow-hidden" tabindex="-1" aria-hidden="true">
            <img
                src="{{ asset($product['image']) }}"
                alt=""
                width="700"
                height="900"
                loading="lazy"
                data-card-image
                class="h-full w-full object-cover transition duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.035]"
            >
        </a>

        @if ($product['badge'])
            <span class="pointer-events-none absolute left-2.5 top-2.5 rounded-sm px-2 py-0.5 text-[10px] font-semibold uppercase tracking-label tabular-nums {{ $badgeClasses }}">
                {{ $product['badge'] }}
            </span>
        @endif

        <x-wishlist-button :slug="$product['slug']" :name="$product['name']" class="absolute right-2.5 top-2.5 z-10" />

        {{-- Flat Docked Quick-Add Size Bar (desktop) --}}
        @if ($firstVariant !== null && count($product['sizes']) > 0)
            <div
                data-card-quick-add
                class="pointer-events-none absolute inset-x-0 bottom-0 z-10 hidden translate-y-full border-t border-line bg-paper/95 px-2.5 py-2 opacity-0 transition duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:pointer-events-auto group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:pointer-events-auto group-focus-within:translate-y-0 group-focus-within:opacity-100 sm:block"
            >
                <div class="mb-1.5 flex items-center justify-between text-[9.5px] font-semibold uppercase tracking-label text-stone">
                    <span>Pilih ukuran</span>
                    <span class="text-ink" data-quick-add-status>{{ $firstVariant['color'] }}</span>
                </div>

                <div class="grid gap-1" style="grid-template-columns: repeat({{ min(count($product['sizes']), 5) }}, minmax(0, 1fr));">
                    @foreach ($product['sizes'] as $size)
                        @php
                            $sizeStock = (int) ($firstVariant['size_stock'][$size] ?? 0);
                        @endphp
                        <button
                            type="button"
                            data-quick-size-btn="{{ $size }}"
                            @disabled($sizeStock <= 0)
                            class="inline-flex h-7 items-center justify-center rounded-sm border px-1 text-[10.5px] font-semibold tabular-nums transition duration-150 {{ $sizeStock <= 0 ? 'cursor-not-allowed border-dashed border-line bg-paper text-stone/45 line-through' : 'border-line bg-white text-ink hover:border-ink hover:bg-ink hover:text-paper' }}"
                        >
                            {{ $size }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="mt-3.5 px-0.5">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[10px] font-semibold uppercase tracking-label text-stone" data-card-meta>
                {{ $product['category_label'] }} · {{ $product['color'] }}
            </p>
        </div>

        <h3 class="mt-1 font-sans text-[13.5px] font-medium leading-snug tracking-normal text-ink sm:text-[14.5px]">
            <a href="{{ $productUrl }}" class="transition-colors hover:text-wine">{{ $product['name'] }}</a>
        </h3>

        <div class="mt-2 flex flex-wrap items-center gap-1.5" role="group" aria-label="Warna {{ $product['name'] }}">
            @foreach ($product['variants'] as $variant)
                <button
                    type="button"
                    class="swatch-button {{ $loop->first ? 'is-active' : '' }}"
                    style="--swatch-color: {{ $variant['hex'] }}"
                    data-swatch
                    data-sku="{{ $variant['sku'] }}"
                    data-color="{{ $variant['color'] }}"
                    data-image="{{ $variant['image_url'] }}"
                    data-size-stock='@json($variant['size_stock'])'
                    aria-label="Warna {{ $variant['color'] }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                    title="{{ $variant['color'] }}"
                ></button>
            @endforeach
        </div>

        <div class="mt-1.5 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
            <span class="text-[13.5px] font-semibold tabular-nums sm:text-[14.5px] {{ $product['compare_price'] ? 'text-wine' : 'text-ink' }}">
                {{ $price }}
            </span>
            @if ($product['compare_price'])
                <span class="text-[11px] text-stone line-through tabular-nums">
                    Rp {{ number_format($product['compare_price'], 0, ',', '.') }}
                </span>
            @endif
        </div>

        @if (! empty($product['is_limited_offer']) && ! empty($product['limited_offer_ends_at']))
            <div class="mt-1.5">
                <x-limited-offer-countdown :ends-at="$product['limited_offer_ends_at']" :compact="true" />
            </div>
        @endif
    </div>
</article>
