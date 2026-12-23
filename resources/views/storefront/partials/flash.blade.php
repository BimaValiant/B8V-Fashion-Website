@if (session('status'))
    <div class="site-container pt-4 sm:pt-5">
        <p role="status" class="flex items-center gap-2.5 rounded-xl border border-line bg-white px-4 py-3 text-[13px] font-medium text-ink">
            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-wine text-paper" aria-hidden="true">
                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="m5 12 4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            {{ session('status') }}
        </p>
    </div>
@endif
