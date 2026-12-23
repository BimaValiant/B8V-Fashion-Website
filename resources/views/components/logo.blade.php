@props(['accent' => 'text-wine'])

<a
    href="{{ route('home') }}"
    {{ $attributes->merge(['class' => 'inline-flex items-baseline font-display text-[1.9rem] leading-none tracking-[-0.045em]']) }}
    aria-label="B&V — Beranda"
>
    <span>B</span><span class="{{ $accent }} px-[0.04em]">&amp;</span><span>V</span>
</a>
