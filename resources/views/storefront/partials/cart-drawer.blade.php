@php
    $initialCart = \App\Http\Controllers\CartController::cartSummaryPayload(app(\App\Support\Cart::class));
@endphp

<div
    id="cart-drawer"
    data-cart-drawer
    data-summary-url="{{ route('cart.summary') }}"
    data-update-url="{{ route('cart.update') }}"
    data-remove-url="{{ route('cart.remove') }}"
    data-cart-url="{{ route('cart.show') }}"
    data-checkout-url="{{ route('checkout.create') }}"
    class="fixed inset-0 z-[85] hidden"
    hidden
    role="dialog"
    aria-modal="true"
    aria-labelledby="cart-drawer-title"
>
    <script type="application/json" data-cart-drawer-initial>@json($initialCart)</script>

    <button
        type="button"
        data-cart-drawer-close
        class="absolute inset-0 h-full w-full cursor-default bg-ink/50 backdrop-blur-[2px]"
        aria-label="Tutup keranjang"
        tabindex="-1"
    ></button>

    <aside class="cart-drawer-panel absolute inset-y-0 right-0 flex w-[min(27.5rem,94vw)] flex-col bg-paper shadow-2xl">
        {{-- Drawer Header --}}
        <div class="flex items-center justify-between border-b border-line bg-white px-5 py-4">
            <div class="flex items-baseline gap-2.5">
                <h2 id="cart-drawer-title" class="font-display text-[1.4rem] leading-none tracking-[-0.02em] text-ink">
                    Keranjang
                </h2>
                <span data-cart-drawer-count class="rounded-full bg-ecru px-2.5 py-0.5 text-[11px] font-semibold text-ink tabular-nums">
                    {{ $initialCart['count'] }} item
                </span>
            </div>

            <button
                type="button"
                data-cart-drawer-close
                class="icon-btn -mr-2"
                aria-label="Tutup keranjang"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        {{-- Free Shipping Progress Bar --}}
        <div data-cart-drawer-shipping-wrap class="border-b border-line bg-white px-5 py-3.5">
            <div class="flex items-center justify-between gap-2 text-[12.5px]">
                <span data-cart-drawer-shipping-text class="font-medium text-stone">
                    Tambah <strong class="text-ink tabular-nums">{{ $initialCart['free_shipping_remaining_formatted'] }}</strong> lagi untuk Gratis Ongkir
                </span>
                <span data-cart-drawer-shipping-pct class="shrink-0 text-[11px] font-semibold text-ink tabular-nums">
                    {{ $initialCart['free_shipping_progress'] }}%
                </span>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-ecru" aria-hidden="true">
                <div
                    data-cart-drawer-shipping-bar
                    class="h-full rounded-full bg-ink transition-[width,background-color] duration-500 ease-out"
                    style="width: {{ $initialCart['free_shipping_progress'] }}%"
                ></div>
            </div>
        </div>

        {{-- Toast Notice inside Drawer --}}
        <div
            data-cart-drawer-notice
            class="mx-5 mt-4 hidden rounded-lg border border-ink/15 bg-white px-3.5 py-2.5 text-[12.5px] font-medium text-ink shadow-xs"
            role="status"
        ></div>

        {{-- Scrollable Items Body --}}
        <div class="flex-1 overflow-y-auto px-5 py-4">
            <div data-cart-drawer-items class="divide-y divide-line"></div>

            <div data-cart-drawer-empty class="hidden py-12 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-ecru text-ink" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path d="M5 8h14l1 12H4L5 8Z" stroke-linejoin="round" />
                        <path d="M9 10V7a3 3 0 0 1 6 0v3" stroke-linecap="round" />
                    </svg>
                </span>
                <p class="mt-4 font-display text-lg text-ink">Keranjangmu masih kosong</p>
                <p class="mx-auto mt-1.5 max-w-[260px] text-[13px] leading-relaxed text-stone">
                    Pilih piece favoritmu dari Try the Look atau katalog B&amp;V.
                </p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <a href="{{ route('try-look') }}" class="btn-dark px-4 py-2.5 text-[12.5px]">
                        Jelajahi Try the Look
                    </a>
                    <a href="{{ route('catalog.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-md border border-line bg-white px-4 py-2 text-[12.5px] font-semibold text-ink transition hover:border-ink">
                        Lihat Katalog
                    </a>
                </div>
            </div>
        </div>

        {{-- Drawer Footer --}}
        <div data-cart-drawer-footer class="border-t border-line bg-white px-5 py-4">
            <div class="space-y-1.5 text-[13px]">
                <div class="flex items-center justify-between text-stone">
                    <span>Subtotal</span>
                    <span data-cart-drawer-subtotal class="font-medium text-ink tabular-nums">{{ $initialCart['subtotal_formatted'] }}</span>
                </div>
                <div class="flex items-center justify-between text-stone">
                    <span>Estimasi Ongkir</span>
                    <span data-cart-drawer-shipping class="font-medium text-ink tabular-nums">{{ $initialCart['shipping_formatted'] }}</span>
                </div>
                <div class="flex items-baseline justify-between border-t border-line pt-2 text-[14.5px]">
                    <span class="font-semibold text-ink">Total</span>
                    <span data-cart-drawer-total class="font-display text-lg text-ink tabular-nums">{{ $initialCart['total_formatted'] }}</span>
                </div>
            </div>

            <div class="mt-4 flex flex-col gap-2">
                <a
                    href="{{ route('checkout.create') }}"
                    data-cart-drawer-checkout
                    class="btn-dark w-full justify-between px-5 py-3.5 text-[13px]"
                >
                    <span>Checkout Sekarang</span>
                    <span aria-hidden="true">→</span>
                </a>
                <a
                    href="{{ route('cart.show') }}"
                    class="inline-flex min-h-10 w-full items-center justify-center rounded-md border border-line bg-paper px-4 py-2 text-[12.5px] font-semibold text-ink transition hover:border-ink"
                >
                    Lihat Detail Keranjang
                </a>
            </div>
        </div>
    </aside>
</div>
