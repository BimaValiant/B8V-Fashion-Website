@extends('layouts.admin')

@section('title', 'Kelola StyleHint — Admin B&V')
@section('page_title', 'StyleHint OOTD')
@section('breadcrumb', 'Admin / StyleHint / Kurasi Padu Padan')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Shop the Look · Kurasi OOTD</p>
            <h1 class="mt-2 font-display text-[2rem] leading-none text-ink sm:text-[2.4rem]">Kelola StyleHint</h1>
            <p class="mt-2 text-[13.5px] text-stone">
                Atur foto inspirasi gaya, titik tag produk, dan padu padan yang tampil di halaman
                <a href="{{ route('stylehint.index') }}" class="font-semibold text-wine underline underline-offset-4 hover:text-wine-dark">/stylehint</a>.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('stylehint.index') }}" class="rounded-full border border-line bg-white px-4 py-2 text-[12.5px] font-semibold text-ink transition hover:border-ink">
                Lihat StyleHint ↗
            </a>
            <a href="{{ route('admin.stylehint.create') }}" class="btn-dark !py-2.5 !px-5 !text-[12.5px]">
                + Tambah Look Baru
            </a>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.stylehint.index', array_filter(['q' => $search !== '' ? $search : null])) }}" class="filter-chip {{ $activeCategory === null ? 'filter-chip-active' : '' }}">
                Semua Gaya ({{ $looks->count() }})
            </a>
            @foreach ($categories as $catKey => $catLabel)
                <a
                    href="{{ route('admin.stylehint.index', array_filter(['kategori' => $catKey, 'q' => $search !== '' ? $search : null])) }}"
                    class="filter-chip {{ $activeCategory === $catKey ? 'filter-chip-active' : '' }}"
                >
                    {{ $catLabel }}
                </a>
            @endforeach
        </div>

        <form action="{{ route('admin.stylehint.index') }}" method="GET" class="flex items-center gap-2">
            @if ($activeCategory)
                <input type="hidden" name="kategori" value="{{ $activeCategory }}">
            @endif
            <label for="stylehint-search" class="sr-only">Cari look StyleHint</label>
            <input
                id="stylehint-search"
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari judul, stylist, atau acara..."
                class="form-input !w-56 !py-1.5 text-[12.5px]"
            >
            <button type="submit" class="rounded-full border border-line bg-white px-3.5 py-1.5 text-[12px] font-semibold text-ink transition hover:border-ink">
                Cari
            </button>
        </form>
    </div>

    @if ($looks->isEmpty())
        <div class="mt-8 rounded-2xl border border-line bg-white p-10 text-center">
            <p class="font-display text-xl text-ink">Belum ada look StyleHint yang sesuai.</p>
            <p class="mt-1.5 text-[13px] text-stone">Tambahkan inspirasi gaya baru agar pelanggan dapat membeli seluruh padu padan dalam satu klik.</p>
            <a href="{{ route('admin.stylehint.create') }}" class="btn-dark mt-5 inline-flex">+ Tambah Look Pertama</a>
        </div>
    @else
        <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($looks as $look)
                @php
                    $items = is_array($look->items) ? $look->items : [];
                @endphp
                <article class="flex flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-[0_1px_2px_rgba(20,19,18,0.03)] transition hover:border-ink/35">
                    <div class="relative aspect-[4/3] overflow-hidden bg-mist">
                        <img
                            src="{{ $look->imageUrl() }}"
                            alt="{{ $look->title }}"
                            class="h-full w-full object-cover {{ $look->image_position ?: 'object-[50%_22%]' }}"
                        >
                        <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                            <span class="rounded-full bg-ink/85 px-2.5 py-1 text-[10.5px] font-semibold uppercase tracking-label text-paper backdrop-blur-sm">
                                {{ $look->category_label }}
                            </span>
                            @if ($look->is_active)
                                <span class="rounded-full bg-paper/95 px-2.5 py-1 text-[10.5px] font-semibold text-ink shadow-sm">
                                    Live
                                </span>
                            @else
                                <span class="rounded-full bg-wine px-2.5 py-1 text-[10.5px] font-semibold text-paper shadow-sm">
                                    Nonaktif
                                </span>
                            @endif
                        </div>

                        @foreach ($items as $idx => $item)
                            <span
                                class="pointer-events-none absolute flex h-5 w-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border border-paper bg-ink/85 text-[10px] font-bold text-paper shadow"
                                style="left: {{ (int) ($item['x'] ?? 50) }}%; top: {{ (int) ($item['y'] ?? 50) }}%;"
                            >
                                {{ $idx + 1 }}
                            </span>
                        @endforeach
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <p class="text-[10.5px] font-semibold uppercase tracking-label text-stone">{{ $look->eyebrow }}</p>
                        <h2 class="mt-1 font-display text-xl leading-snug text-ink">{{ $look->title }}</h2>
                        <p class="mt-1 text-[12.5px] text-stone">
                            Stylist: <span class="font-medium text-ink">{{ $look->stylist_name }}</span>
                            @if ($look->model_height)
                                · Tinggi {{ $look->model_height }}
                            @endif
                        </p>
                        @if ($look->occasion)
                            <p class="mt-0.5 text-[12px] text-stone">Acara: {{ $look->occasion }}</p>
                        @endif

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($items as $item)
                                <span class="rounded-full bg-ecru px-2.5 py-0.5 text-[11px] font-medium text-ink">
                                    {{ $item['role'] ?? 'Item' }} · {{ $item['model_size'] ?? '' }}
                                </span>
                            @endforeach
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-2 border-t border-line pt-4">
                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ route('admin.stylehint.edit', $look) }}"
                                    class="rounded-full bg-ink px-4 py-1.5 text-[12px] font-semibold text-paper transition hover:bg-wine"
                                >
                                    Edit Look
                                </a>
                                @if ($look->is_active)
                                    <a
                                        href="{{ route('stylehint.show', $look->slug) }}"
                                        class="rounded-full border border-line px-3 py-1.5 text-[12px] font-semibold text-ink transition hover:border-ink"
                                    >
                                        Lihat ↗
                                    </a>
                                @endif
                            </div>

                            <form action="{{ route('admin.stylehint.destroy', $look) }}" method="POST" onsubmit="return confirm('Hapus look StyleHint ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[12px] font-medium text-stone transition hover:text-wine">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
