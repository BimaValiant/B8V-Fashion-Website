@php
    $steps = [
        'pending' => 'Pesanan dibuat',
        'paid' => 'Pembayaran diterima',
        'processing' => 'Sedang dikemas',
        'shipped' => 'Dalam pengiriman',
        'completed' => 'Selesai',
    ];
    $keys = array_keys($steps);
    $isCancelled = $order->status === 'cancelled';
    $currentIndex = array_search($order->status, $keys, true);
    $currentIndex = $currentIndex === false ? 0 : $currentIndex;
@endphp

@if ($isCancelled)
    <div class="rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine" data-order-cancelled>
        Pesanan ini telah dibatalkan.
    </div>
@else
    <ol class="grid gap-3 sm:grid-cols-5" data-order-timeline aria-label="Status pesanan">
        @foreach ($steps as $key => $label)
            @php
                $state = $loop->index < $currentIndex ? 'done' : ($loop->index === $currentIndex ? 'current' : 'upcoming');
            @endphp
            <li
                data-step="{{ $key }}"
                data-state="{{ $state }}"
                @if ($state === 'current') aria-current="step" @endif
                class="flex items-center gap-3 sm:flex-col sm:items-start sm:gap-2"
            >
                <span @class([
                    'flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold tabular-nums',
                    'bg-ink text-paper' => $state === 'done',
                    'bg-wine text-paper ring-4 ring-wine/15' => $state === 'current',
                    'border border-line bg-white text-stone' => $state === 'upcoming',
                ])>
                    @if ($state === 'done')
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m5 12 4.5 4.5L19 7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    @else
                        {{ $loop->iteration }}
                    @endif
                </span>
                <span @class([
                    'text-[12.5px] leading-snug',
                    'font-semibold text-ink' => $state !== 'upcoming',
                    'text-stone' => $state === 'upcoming',
                ])>{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    @if ($order->courier && $order->tracking_number)
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-paper/60 px-4 py-3 text-[13px]" data-shipping-tracking>
            <div>
                <p class="text-[10.5px] font-semibold uppercase tracking-label text-stone">Informasi Pengiriman</p>
                <p class="mt-0.5 font-semibold text-ink">
                    {{ $order->courier }} · <span class="tabular-nums" data-tracking-number>{{ $order->tracking_number }}</span>
                </p>
            </div>
            @if ($order->shipped_at)
                <span class="text-[12px] text-stone tabular-nums">
                    Dikirim {{ $order->shipped_at->translatedFormat('d M Y, H:i') }}
                </span>
            @endif
        </div>
    @endif
@endif
