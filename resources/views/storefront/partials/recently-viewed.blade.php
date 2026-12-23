@if (count($viewedProducts) > 0)
    <section id="terakhir-dilihat" class="border-t border-line/70 bg-paper py-14 sm:py-20" aria-labelledby="recent-heading" data-recently-viewed>
        <div class="site-container">
            <p class="eyebrow">Riwayat</p>
            <h2 id="recent-heading" class="mt-2 font-display text-[1.75rem] leading-[1.05] tracking-[-0.025em] text-ink sm:text-[2.25rem]">
                Terakhir dilihat.
            </h2>

            <div class="mt-8 grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 lg:grid-cols-4 lg:gap-x-6">
                @foreach ($viewedProducts as $viewed)
                    @include('storefront.partials.product-card', ['product' => $viewed])
                @endforeach
            </div>
        </div>
    </section>
@endif
