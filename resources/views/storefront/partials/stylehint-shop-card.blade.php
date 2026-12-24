@php
    $firstItem = $look['items'][0];
    $qualifiesFreeShipping = $look['available_total_price'] >= $freeShippingThreshold;
@endphp

<div
    data-stylehint-card
    data-look-slug="{{ $look['slug'] }}"
    data-total-items="{{ $look['item_count'] }}"
    data-free-shipping="{{ $freeShippingThreshold }}"
    class="grid overflow-hidden rounded-2xl border border-line/85 bg-white shadow-[0_24px_60px_-32px_rgba(20,19,18,0.18)] lg:grid-cols-12"
>
    {{-- Left: OOTD Photo with Interactive Hotspot Pins --}}
    <div class="group/photo relative aspect-[4/5] w-full overflow-hidden bg-ecru lg:col-span-5 lg:aspect-auto lg:h-full lg:min-h-[580px]">
        <img
            src="{{ $look['image_url'] }}"
            alt="Inspirasi OOTD {{ $look['title'] }} — B&V"
            width="900"
            height="1125"
            loading="lazy"
            class="h-full w-full object-cover {{ $look['image_position'] }} transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover/photo:scale-[1.03]"
        >
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/10 to-ink/25" aria-hidden="true"></div>

        <div class="absolute left-4 right-4 top-4 flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-ink/75 px-3 py-1 text-[10.5px] font-semibold uppercase tracking-label text-paper backdrop-blur-md">
                {{ $look['eyebrow'] }} · {{ $look['category_label'] }}
            </span>

            <span class="inline-flex items-center rounded-full bg-paper/90 px-3 py-1 text-[11px] font-medium text-ink shadow-xs backdrop-blur-md">
                {{ $look['stylist_name'] }} · {{ $look['model_height'] }}
            </span>
        </div>

        {{-- Numbered Hotspot Pins --}}
        @foreach ($look['items'] as $index => $item)
            <button
                type="button"
                data-stylehint-pin="{{ $index }}"
                data-pin-role="{{ $item['role'] }}"
                data-pin-name="{{ $item['product']['name'] }}"
                data-pin-color="{{ $item['default_color'] }}"
                data-pin-price="{{ $item['price_formatted'] }}"
                data-pin-image="{{ $item['default_image_url'] }}"
                data-pin-url="{{ route('products.show', ['slug' => $item['slug'], 'warna' => $item['default_sku']]) }}"
                aria-label="Tag produk {{ $index + 1 }}: {{ $item['role'] }} — {{ $item['product']['name'] }}"
                aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                style="left: {{ $item['x'] }}%; top: {{ $item['y'] }}%;"
                class="stylehint-pin {{ $loop->first ? 'is-active' : '' }}"
            >
                <span>{{ $index + 1 }}</span>
            </button>
        @endforeach

        {{-- Floating Active Product Tag Popover --}}
        <div class="absolute inset-x-4 bottom-4 z-10" data-stylehint-popover>
            <a
                href="{{ route('products.show', ['slug' => $firstItem['slug'], 'warna' => $firstItem['default_sku']]) }}"
                data-popover-link
                class="stylehint-popover-card group/pop flex items-center gap-3 rounded-2xl border border-white/70 bg-paper/92 p-3 text-ink shadow-[0_20px_44px_-16px_rgba(20,19,18,0.42)] backdrop-blur-xl transition-all duration-300 hover:-translate-y-0.5 hover:bg-white"
            >
                <img
                    src="{{ $firstItem['default_image_url'] }}"
                    alt=""
                    width="80"
                    height="100"
                    data-popover-img
                    class="h-14 w-11 shrink-0 rounded-xl bg-mist object-cover transition-transform duration-300 group-hover/pop:scale-105"
                >
                <span class="min-w-0 flex-1">
                    <span class="block text-[10px] font-semibold uppercase tracking-label text-wine" data-popover-meta>
                        #1 · {{ $firstItem['role'] }} · {{ $firstItem['default_color'] }}
                    </span>
                    <span class="mt-0.5 block truncate text-[13.5px] font-semibold text-ink" data-popover-name>
                        {{ $firstItem['product']['name'] }}
                    </span>
                </span>
                <span class="flex shrink-0 items-center gap-2">
                    <span class="text-[13px] font-semibold text-ink tabular-nums" data-popover-price>
                        {{ $firstItem['price_formatted'] }}
                    </span>
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-ink text-[11px] text-paper transition-transform duration-200 group-hover/pop:translate-x-0.5 group-hover/pop:bg-wine" aria-hidden="true">
                        ↗
                    </span>
                </span>
            </a>
        </div>
    </div>

    {{-- Right: Tagged Outfit Items & "Pilih Ukuran / Beli Semua" Form --}}
    <div class="flex flex-col justify-between p-5 sm:p-7 lg:col-span-7 lg:p-8">
        <div>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-label text-stone">
                        {{ $look['occasion'] }} · {{ $look['item_count'] }} item dipadukan
                    </p>
                    <h3 class="mt-1.5 font-display text-[1.7rem] leading-[1.04] tracking-[-0.025em] text-ink sm:text-[2rem]">
                        @if ($currentProductSlug !== null)
                            <a href="{{ route('stylehint.show', $look['slug']) }}" class="transition-colors hover:text-wine">
                                {{ $look['title'] }}
                            </a>
                        @else
                            {{ $look['title'] }}
                        @endif
                    </h3>
                </div>

                @if ($currentProductSlug !== null)
                    <a
                        href="{{ route('stylehint.show', $look['slug']) }}"
                        class="inline-flex items-center gap-1.5 rounded-md border border-line px-3.5 py-1.5 text-[11.5px] font-semibold text-ink transition hover:border-ink"
                    >
                        Detail Look
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                @endif
            </div>

            <p class="mt-2.5 text-[13.5px] leading-relaxed text-stone">
                {{ $look['description'] }}
            </p>

            @error('stylehint_items')
                <div class="mt-4 rounded-xl border border-wine/25 bg-wine/10 px-4 py-3 text-[12.5px] font-medium text-wine" role="alert">
                    {{ $message }}
                </div>
            @enderror
        </div>

        <form
            action="{{ route('stylehint.cart', $look['slug']) }}"
            method="POST"
            data-stylehint-form
            class="mt-5"
        >
            @csrf
            <input type="hidden" name="redirect_to" value="cart">

            <div class="space-y-3">
                @foreach ($look['items'] as $index => $item)
                    @php
                        $isCurrentProduct = $currentProductSlug === $item['slug'];
                        $defaultVariantHex = collect($item['product']['variants'])->firstWhere('sku', $item['default_sku'])['hex'] ?? ($item['product']['variants'][0]['hex'] ?? '#141312');
                    @endphp
                    <div
                        data-stylehint-item="{{ $index }}"
                        data-item-price="{{ $item['price'] }}"
                        class="stylehint-item-row group/item rounded-xl border p-3.5 pl-4 sm:p-4 sm:pl-5 {{ $loop->first ? 'is-highlighted' : '' }}"
                    >
                        <script type="application/json" data-item-variants>@json($item['variant_map'])</script>
                        <input type="hidden" name="items[{{ $index }}][slug]" value="{{ $item['slug'] }}">

                        <div class="flex items-start gap-3">
                            <div class="pt-1">
                                <input
                                    id="look-{{ $look['slug'] }}-check-{{ $index }}"
                                    type="checkbox"
                                    name="items[{{ $index }}][selected]"
                                    value="1"
                                    data-stylehint-check
                                    aria-label="Pilih {{ $item['product']['name'] }}"
                                    class="h-4 w-4 cursor-pointer rounded border-line accent-ink"
                                    @checked($item['is_available'])
                                    @disabled(! $item['is_available'])
                                >
                            </div>

                            <a
                                href="{{ route('products.show', ['slug' => $item['slug'], 'warna' => $item['default_sku']]) }}"
                                class="shrink-0 overflow-hidden rounded-lg"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <img
                                    src="{{ $item['default_image_url'] }}"
                                    alt=""
                                    width="112"
                                    height="140"
                                    loading="lazy"
                                    data-stylehint-item-img
                                    class="h-20 w-16 rounded-lg bg-mist object-cover transition-transform duration-300 group-hover/item:scale-105"
                                >
                            </a>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-ink text-[10.5px] font-semibold text-paper tabular-nums">
                                            {{ $index + 1 }}
                                        </span>
                                        <span class="text-[10.5px] font-semibold uppercase tracking-label text-stone">
                                            {{ $item['role'] }}
                                        </span>

                                        @if ($isCurrentProduct)
                                            <span class="rounded-full bg-ecru px-2 py-0.5 text-[10px] font-semibold text-ink">
                                                Produk Ini
                                            </span>
                                        @endif

                                        @if ($item['size_source'] === 'mysize')
                                            <span class="rounded-full bg-wine/10 px-2 py-0.5 text-[10px] font-semibold text-wine">
                                                MySize: {{ $item['default_size'] }}
                                            </span>
                                        @endif
                                    </div>

                                    <span class="text-[13.5px] font-semibold text-ink tabular-nums">
                                        {{ $item['price_formatted'] }}
                                    </span>
                                </div>

                                <div class="mt-1 flex flex-wrap items-baseline justify-between gap-2">
                                    <label
                                        for="look-{{ $look['slug'] }}-check-{{ $index }}"
                                        class="cursor-pointer text-[14px] font-semibold text-ink"
                                    >
                                        <a href="{{ route('products.show', ['slug' => $item['slug'], 'warna' => $item['default_sku']]) }}" class="transition hover:text-wine">
                                            {{ $item['product']['name'] }}
                                        </a>
                                    </label>
                                    <span class="text-[11.5px] text-stone">
                                        Model pakai <strong class="font-medium text-ink">{{ $item['model_size'] }}</strong>
                                    </span>
                                </div>

                                <div class="mt-2.5 grid grid-cols-2 gap-2">
                                    <div class="relative flex items-center">
                                        <span
                                            data-stylehint-color-dot
                                            class="pointer-events-none absolute left-3 h-3 w-3 rounded-full border border-ink/15"
                                            style="background-color: {{ $defaultVariantHex }};"
                                            aria-hidden="true"
                                        ></span>
                                        <label for="look-{{ $look['slug'] }}-sku-{{ $index }}" class="sr-only">
                                            Warna {{ $item['product']['name'] }}
                                        </label>
                                        <select
                                            id="look-{{ $look['slug'] }}-sku-{{ $index }}"
                                            name="items[{{ $index }}][sku]"
                                            data-stylehint-sku
                                            class="form-input rounded-lg py-2 pl-8 text-[12.5px]"
                                        >
                                            @foreach ($item['product']['variants'] as $variant)
                                                <option
                                                    value="{{ $variant['sku'] }}"
                                                    data-hex="{{ $variant['hex'] }}"
                                                    @selected($variant['sku'] === $item['default_sku'])
                                                >
                                                    {{ $variant['color'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="look-{{ $look['slug'] }}-size-{{ $index }}" class="sr-only">
                                            Ukuran {{ $item['product']['name'] }}
                                        </label>
                                        <select
                                            id="look-{{ $look['slug'] }}-size-{{ $index }}"
                                            name="items[{{ $index }}][size]"
                                            data-stylehint-size
                                            class="form-input rounded-lg py-2 text-[12.5px]"
                                        >
                                            @foreach ($item['product']['sizes'] as $size)
                                                @php
                                                    $optionStock = \App\Support\Catalog::stockFor($item['product'], $item['default_sku'], $size);
                                                @endphp
                                                <option
                                                    value="{{ $size }}"
                                                    @selected($size === $item['default_size'])
                                                    @disabled($optionStock <= 0)
                                                >
                                                    Ukuran {{ $size }}{{ $optionStock <= 0 ? ' (Habis)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex flex-col gap-3 rounded-xl border border-line/80 bg-ecru/45 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11.5px] text-stone">
                        Total pilihan (<span class="font-semibold text-ink tabular-nums" data-stylehint-selected-count>{{ $look['available_count'] }}</span> dari {{ $look['item_count'] }} produk)
                    </p>
                    <div class="mt-0.5 flex flex-wrap items-baseline gap-2">
                        <span class="stylehint-total-value font-display text-[1.55rem] leading-none text-ink tabular-nums" data-stylehint-total>
                            {{ $look['available_total_formatted'] }}
                        </span>
                        <span
                            data-stylehint-shipping
                            @class([
                                'inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-0.5 text-[10.5px] font-semibold text-ink shadow-xs',
                                'hidden' => ! $qualifiesFreeShipping,
                            ])
                        >
                            Gratis Ongkir
                        </span>
                    </div>
                </div>

                <button
                    type="submit"
                    data-stylehint-submit
                    class="btn-dark group w-full rounded-xl shadow-[0_12px_28px_-14px_rgba(20,19,18,0.55)] sm:w-auto sm:min-w-[245px] disabled:cursor-not-allowed disabled:opacity-50"
                    @disabled($look['available_count'] === 0)
                >
                    <span data-stylehint-submit-label>
                        @if ($look['available_count'] === $look['item_count'])
                            Beli Semua ({{ $look['available_count'] }} Produk)
                        @elseif ($look['available_count'] > 0)
                            Tambah {{ $look['available_count'] }} Produk ke Keranjang
                        @else
                            Pilih Produk Tersedia
                        @endif
                    </span>
                    <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </button>
            </div>
        </form>
    </div>
</div>
