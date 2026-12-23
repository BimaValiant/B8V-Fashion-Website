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
                {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-sm bg-wine/10 px-2 py-0.5 text-[10.5px] font-semibold text-wine tabular-nums']) }}
                data-countdown-until="{{ $deadline->toIso8601String() }}"
            >
                <span>Promo ·</span>
                <span data-countdown-display>{{ $initialText }}</span>
            </span>
        @else
            <div
                {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-2 rounded-md border border-wine/20 bg-wine/5 px-3 py-1.5 text-[12px]']) }}
                data-countdown-until="{{ $deadline->toIso8601String() }}"
            >
                <span class="font-semibold uppercase tracking-label text-wine text-[10.5px]">
                    Promo Terbatas
                </span>
                <span class="text-stone">Berakhir dalam</span>
                <span class="rounded-sm bg-white px-2 py-0.5 font-semibold text-ink tabular-nums" data-countdown-display>
                    {{ $initialText }}
                </span>
            </div>
        @endif
    @endif
@endif
