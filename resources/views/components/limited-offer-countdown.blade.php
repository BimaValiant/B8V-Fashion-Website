@props([
    'endsAt' => null,
    'compact' => false,
])

@if (! empty($endsAt))
    @php
        $deadline = \Illuminate\Support\Carbon::parse((string) $endsAt);
        $diffSeconds = max(0, now()->diffInSeconds($deadline, false));
        $days = intdiv($diffSeconds, 86400);
        $hours = intdiv($diffSeconds % 86400, 3600);
        $minutes = intdiv($diffSeconds % 3600, 60);
        $seconds = $diffSeconds % 60;
        $initialText = sprintf('%02dh %02dj %02dm %02dd', $days, $hours, $minutes, $seconds);
    @endphp

    @if ($diffSeconds > 0)
        @if ($compact)
            <span
                {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full bg-wine/10 px-2.5 py-0.5 text-[10.5px] font-semibold text-wine tabular-nums']) }}
                data-countdown-until="{{ $deadline->toIso8601String() }}"
            >
                <span class="h-1.5 w-1.5 rounded-full bg-wine animate-pulse" aria-hidden="true"></span>
                <span>Limited Offer ·</span>
                <span data-countdown-display>{{ $initialText }}</span>
            </span>
        @else
            <div
                {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-2.5 rounded-2xl border border-wine/20 bg-wine/5 px-3.5 py-2 text-[12px]']) }}
                data-countdown-until="{{ $deadline->toIso8601String() }}"
            >
                <span class="inline-flex items-center gap-1.5 font-semibold uppercase tracking-label text-wine text-[10.5px]">
                    <span class="h-1.5 w-1.5 rounded-full bg-wine animate-pulse" aria-hidden="true"></span>
                    Limited Offer
                </span>
                <span class="text-stone">Berakhir dalam</span>
                <span class="rounded-lg bg-white px-2.5 py-1 font-semibold text-ink shadow-xs tabular-nums" data-countdown-display>
                    {{ $initialText }}
                </span>
            </div>
        @endif
    @endif
@endif
