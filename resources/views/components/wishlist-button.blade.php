@props(['slug', 'name', 'large' => false])

@php
    $isWishlisted = app(\App\Support\Wishlist::class)->has($slug);
    $buttonSize = $large ? 'h-11 w-11' : 'h-9 w-9';
    $iconSize = $large ? 'h-5 w-5' : 'h-[17px] w-[17px]';
@endphp

<form action="{{ route('wishlist.toggle') }}" method="POST" data-wishlist-form data-wishlist-slug="{{ $slug }}" data-product-name="{{ $name }}" {{ $attributes->merge(['class' => '']) }}>
    @csrf
    <input type="hidden" name="slug" value="{{ $slug }}">

    <button
        type="submit"
        class="wishlist-btn {{ $buttonSize }} {{ $isWishlisted ? 'is-active' : '' }}"
        aria-label="{{ $isWishlisted ? 'Hapus '.$name.' dari favorit' : 'Tambah '.$name.' ke favorit' }}"
        aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}"
        title="{{ $isWishlisted ? 'Hapus dari favorit' : 'Tambah ke favorit' }}"
    >
        <svg class="{{ $iconSize }}" viewBox="0 0 24 24" fill="{{ $isWishlisted ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <path d="M12 20.25 4.6 13.2a4.7 4.7 0 0 1 0-6.8 4.8 4.8 0 0 1 6.8 0l.6.6.6-.6a4.8 4.8 0 0 1 6.8 0 4.7 4.7 0 0 1 0 6.8L12 20.25Z" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </button>
</form>
