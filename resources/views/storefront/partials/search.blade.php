<div
    id="search-panel"
    class="fixed inset-0 z-[70] hidden"
    hidden
    role="dialog"
    aria-modal="true"
    aria-labelledby="search-title"
>
    <button
        type="button"
        data-search-close
        class="absolute inset-0 h-full w-full cursor-default bg-ink/55 backdrop-blur-sm"
        aria-label="Tutup pencarian"
        tabindex="-1"
    ></button>

    <div class="search-panel relative mx-auto max-h-[88svh] w-full max-w-2xl overflow-y-auto bg-paper px-5 pb-8 pt-5 shadow-2xl sm:mt-6 sm:rounded-b-2xl sm:px-8 sm:pb-9 sm:pt-6">
        <div class="flex items-center justify-between gap-4">
            <p id="search-title" class="eyebrow">Cari di B&amp;V</p>

            <button type="button" data-search-close class="icon-btn -mr-2" aria-label="Tutup pencarian">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <form id="search-form" role="search" class="mt-4 flex items-center gap-3 border-b border-ink/15 pb-3 transition-colors focus-within:border-wine">
            <svg class="h-[18px] w-[18px] shrink-0 text-wine" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <circle cx="11" cy="11" r="6.75" />
                <path d="m16 16 4.25 4.25" stroke-linecap="round" />
            </svg>

            <label for="search-input" class="sr-only">Cari produk</label>
            <input
                id="search-input"
                type="search"
                name="q"
                autocomplete="off"
                placeholder="Cari kaos, dress, jaket..."
                class="w-full min-w-0 bg-transparent text-[17px] font-medium leading-tight text-ink placeholder:text-stone focus:outline-none sm:text-lg"
            >

            <kbd class="hidden shrink-0 rounded-md border border-line px-2 py-1 text-[10px] font-medium text-stone sm:inline-block">Esc</kbd>
        </form>

        <div id="search-suggestions" class="mt-6">
            <div id="search-recent" class="mb-6 hidden">
                <p class="text-[10px] font-semibold uppercase tracking-label text-stone">Terakhir dilihat</p>
                <div id="search-recent-list" class="mt-2 divide-y divide-line/70"></div>
            </div>

            <p class="text-[10px] font-semibold uppercase tracking-label text-stone">Pencarian populer</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach (['Kaos', 'Dress', 'Jaket', 'Jeans', 'Anak', 'Tas', 'Jam'] as $suggestion)
                    <button
                        type="button"
                        data-search-suggestion="{{ $suggestion }}"
                        class="rounded-full border border-line px-3.5 py-1.5 text-[12.5px] font-medium text-ink/80 transition hover:border-ink hover:text-ink"
                    >
                        {{ $suggestion }}
                    </button>
                @endforeach
            </div>
        </div>

        <div id="search-results-wrap" class="mt-6 hidden" aria-live="polite">
            <div id="search-autocomplete" class="mb-4 hidden">
                <p class="text-[10px] font-semibold uppercase tracking-label text-stone">Saran kata kunci</p>
                <div id="search-autocomplete-list" class="mt-2 flex flex-wrap gap-2"></div>
            </div>

            <div class="flex items-center justify-between gap-4">
                <p class="text-[10px] font-semibold uppercase tracking-label text-stone">Hasil pencarian</p>
                <p id="search-count" class="text-[11px] text-stone tabular-nums"></p>
            </div>

            <div id="search-results" class="mt-2 divide-y divide-line/70"></div>

            <div id="search-empty" class="hidden py-10 text-center">
                <p class="font-display text-xl text-ink">Belum ketemu.</p>
                <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-stone">Coba kata kunci lain seperti “kaos”, “dress”, atau “jaket”.</p>
            </div>
        </div>
    </div>
</div>
