@unless (request()->routeIs('stylist.index'))
    <div
        class="fixed bottom-20 right-4 z-40 sm:bottom-6 sm:right-6"
        data-stylist-root
        data-endpoint="{{ route('stylist.ask') }}"
        data-cart-endpoint="{{ route('cart.add') }}"
        data-csrf="{{ csrf_token() }}"
    >
        {{-- Floating Trigger Pill --}}
        <button
            type="button"
            data-stylist-toggle
            aria-expanded="false"
            aria-controls="stylist-drawer"
            class="flex items-center gap-2.5 rounded-full bg-ink px-4 py-3 text-[12.5px] font-semibold text-paper shadow-xl transition hover:bg-wine focus:outline-none focus:ring-2 focus:ring-wine focus:ring-offset-2"
        >
            <span class="flex h-6 w-6 items-center justify-center rounded-full bg-wine text-[11px] font-bold text-paper">
                AI
            </span>
            <span>Tanya Stylist B&amp;V</span>
        </button>

        {{-- Chat Drawer --}}
        <section
            id="stylist-drawer"
            data-stylist-drawer
            hidden
            aria-label="AI Personal Stylist B&V"
            class="fixed bottom-20 right-4 z-50 flex h-[min(560px,calc(100vh-7rem))] w-[min(390px,calc(100vw-2rem))] flex-col overflow-hidden rounded-3xl border border-line bg-paper shadow-2xl sm:bottom-20 sm:right-6"
        >
            <header class="flex items-center justify-between border-b border-line bg-ink px-5 py-3.5 text-paper">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-wine text-xs font-bold text-paper">AI</span>
                    <div>
                        <p class="font-display text-base leading-tight">Personal Stylist</p>
                        <p class="text-[11px] text-paper/70">Rekomendasi outfit, ukuran &amp; stok real-time</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('stylist.index') }}" class="rounded-full bg-paper/10 px-2.5 py-1 text-[11px] font-medium text-paper/90 hover:bg-paper/20">
                        Layar Penuh
                    </a>
                    <button
                        type="button"
                        data-stylist-close
                        aria-label="Tutup asisten stylist"
                        class="flex h-7 w-7 items-center justify-center rounded-full bg-paper/10 text-sm text-paper hover:bg-paper/20"
                    >
                        ✕
                    </button>
                </div>
            </header>

            <div data-stylist-messages class="flex-1 space-y-3 overflow-y-auto p-4 text-[13px]">
                <div class="rounded-2xl border border-line bg-white p-3.5 text-ink shadow-xs">
                    <p class="font-medium">Halo! Saya Personal Stylist B&amp;V.</p>
                    <p class="mt-1 text-[12.5px] text-stone">
                        Ceritakan acara, warna favorit, atau budget kamu — saya carikan item yang stoknya ready beserta ukuran terbaikmu.
                    </p>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach (app(\App\Support\PersonalStylist::class)->defaultPrompts() as $prompt)
                            <button
                                type="button"
                                data-stylist-prompt="{{ $prompt }}"
                                class="rounded-full border border-line bg-ecru/70 px-3 py-1 text-left text-[11.5px] font-medium text-ink transition hover:border-ink hover:bg-ecru"
                            >
                                {{ $prompt }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <form data-stylist-form class="border-t border-line bg-white p-3">
                <label for="stylist-drawer-input" class="sr-only">Tanya Personal Stylist</label>
                <div class="flex items-center gap-2">
                    <input
                        id="stylist-drawer-input"
                        type="text"
                        name="prompt"
                        data-stylist-input
                        placeholder="Misal: outfit ngantor di bawah 400rb..."
                        class="form-input !rounded-full !py-2 text-[12.5px]"
                        autocomplete="off"
                        required
                    >
                    <button
                        type="submit"
                        data-stylist-submit
                        class="shrink-0 rounded-full bg-ink px-4 py-2 text-[12px] font-semibold text-paper transition hover:bg-wine disabled:opacity-50"
                    >
                        Kirim
                    </button>
                </div>
            </form>
        </section>
    </div>
@endunless
