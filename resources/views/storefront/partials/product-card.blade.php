@php
    $price = 'Rp '.number_format($product['price'], 0, ',', '.');
    $productUrl = route('products.show', $product['slug']);
    $badgeClasses = match ($product['badge'] ?? null) {
        'Best Seller' => 'bg-ink text-paper',
        '-19%' => 'bg-wine text-paper',
        'Edisi Terbatas' => 'bg-paper text-ink ring-1 ring-line',
        default => 'bg-paper text-ink',
    };
@endphp

<article
    id="produk-{{ $product['slug'] }}"
    class="product-card group scroll-mt-28"
    data-product-card
    data-category="{{ $product['category'] }}"
    data-category-label="{{ $product['category_label'] }}"
    data-name="{{ $product['name'] }}"
    data-color="{{ $product['color'] }}"
    data-keywords="{{ $product['keywords'] }}"
    data-price-value="{{ $product['price'] }}"
    data-price="{{ $price }}"
    data-image="{{ asset($product['image']) }}"
>
    <div class="product-media relative overflow-hidden rounded-xl bg-mist">
        <a href="{{ $productUrl }}" class="block aspect-[4/5] overflow-hidden" tabindex="-1" aria-hidden="true">
            <img
                src="{{ asset($product['image']) }}"
                alt=""
                width="700"
                height="900"
                loading="lazy"
                data-card-image
                class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.035]"
            >
        </a>

        @if ($product['badge'])
            <span class="pointer-events-none absolute left-3 top-3 rounded-full px-2.5 py-1 text-[9.5px] font-semibold uppercase tracking-label tabular-nums {{ $badgeClasses }}">
                {{ $product['badge'] }}
            </span>
        @endif

        <x-wishlist-button :slug="$product['slug']" :name="$product['name']" class="absolute right-3 top-3 z-10" />
    </div>

    <div class="mt-3">
        <p class="text-[10px] font-semibold uppercase tracking-label text-stone" data-card-meta>
            {{ $product['category_label'] }} · {{ $product['color'] }}
        </p>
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
                    aria-label="Warna {{ $variant['color'] }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                    title="{{ $variant['color'] }}"
                ></button>
            @endforeach
        </div>

        <div class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
            <span class="text-[13px] font-semibold tabular-nums sm:text-[14px] {{ $product['compare_price'] ? 'text-wine' : 'text-ink' }}">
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
