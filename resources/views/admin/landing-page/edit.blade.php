@extends('layouts.admin')

@section('title', 'Pengaturan Landing Page — Admin B&V')
@section('page_title', 'Landing Page')
@section('breadcrumb', 'Admin / Landing Page / Hero, Lookbook, Palet & Tentang B&V')

@section('content')
    @php
        $initialPalette = array_values(old('palette_items', $setting->palette_items ?? $landing['palette']));
        $initialTiles = array_values(old('lookbook_tiles', $setting->lookbook_tiles ?? $landing['lookbook_tiles']));
        $initialPoints = array_values(old('about_points', $setting->about_points ?? $landing['about']['points']));
        $initialArcSlugs = array_values(old('arc_product_slugs', $setting->arc_product_slugs ?? $landing['arc_product_slugs']));
        $initialLuminaSlides = array_values(old('lumina_slides', $setting->lumina_slides ?? $landing['lumina_slides']));
        $catalogProductOptions = array_values(array_map(fn (array $p): array => [
            'slug' => $p['slug'],
            'label' => $p['name'].' ('.$p['category_label'].' · '.\App\Support\Catalog::rupiah($p['price']).')',
        ], $catalogProducts));
        $heroImage = old('hero_image', $setting->hero_image);
        $heroPosition = old('hero_image_position', $setting->hero_image_position ?: 'object-[50%_24%]');
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="eyebrow">Konten Beranda Toko</p>
            <h1 class="mt-2 font-display text-[2rem] leading-none text-ink sm:text-[2.4rem]">
                Kelola Landing Page
            </h1>
            <p class="mt-2 max-w-2xl text-[13.5px] text-stone">
                Atur bagian Hero, Banner Lookbook, Palet Musim, dan bagian Tentang B&amp;V yang tampil di halaman utama toko.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a
                href="{{ route('home') }}"
                class="rounded-full border border-line bg-white px-4 py-2 text-[12.5px] font-semibold text-ink transition hover:border-ink"
            >
                Lihat Beranda Toko ↗
            </a>
            <form
                action="{{ route('admin.landing-page.reset') }}"
                method="POST"
                onsubmit="return confirm('Kembalikan seluruh konten Landing Page ke pengaturan bawaan?')"
            >
                @csrf
                <button
                    type="submit"
                    class="rounded-full border border-wine/30 bg-white px-4 py-2 text-[12.5px] font-semibold text-wine transition hover:bg-wine hover:text-paper"
                >
                    Reset Bawaan
                </button>
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
            {{ $errors->first() }}
        </div>
    @endif

    <form
        action="{{ route('admin.landing-page.update') }}"
        method="POST"
        enctype="multipart/form-data"
        class="mt-6 space-y-8"
        data-landing-form
    >
        @csrf
        @method('PUT')

        {{-- 1. HERO SECTION --}}
        <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
                <div>
                    <p class="eyebrow">Bagian 01</p>
                    <h2 class="mt-1 font-display text-xl text-ink">Hero Beranda</h2>
                </div>
                <span class="rounded-full bg-ecru px-3 py-1 text-[11px] font-semibold text-stone">
                    Tampil paling atas di beranda
                </span>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-12">
                {{-- Live Hero Preview & Image Upload --}}
                <div class="space-y-4 lg:col-span-5">
                    <div class="relative aspect-[4/5] overflow-hidden rounded-xl border border-line bg-ecru">
                        <img
                            src="{{ \App\Support\Catalog::imageUrl($heroImage, 'images/hero.jpg') }}"
                            alt="Preview Hero Beranda"
                            class="h-full w-full object-cover {{ $heroPosition }}"
                            data-hero-preview-img
                        >
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/80 via-ink/15 to-ink/20"></div>
                        <div class="pointer-events-none absolute inset-0 flex flex-col justify-between p-4 text-paper">
                            <p class="text-[10px] font-semibold uppercase tracking-label text-paper/85" data-hero-preview-eyebrow>
                                {{ old('hero_eyebrow', $setting->hero_eyebrow) }}
                            </p>
                            <div>
                                <p class="line-clamp-2 text-[11.5px] text-paper/85" data-hero-preview-description>
                                    {{ old('hero_description', $setting->hero_description) }}
                                </p>
                                <p class="mt-2 font-display text-2xl uppercase leading-[0.88] tracking-[-0.03em]" data-hero-preview-title>
                                    {{ str_replace(["\r\n", "\r", "\n"], ' ', old('hero_title', $setting->hero_title)) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="hero_image_file" class="form-label">Upload Foto Hero (JPG, PNG, WebP · maks. 5 MB)</label>
                        <div class="rounded-xl border border-dashed border-line bg-paper/70 p-3">
                            <input
                                id="hero_image_file"
                                name="hero_image_file"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-[12.5px] text-stone file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-3.5 file:py-1.5 file:text-[12px] file:font-semibold file:text-paper hover:file:bg-wine"
                                data-hero-file-input
                            >
                            <p class="mt-1.5 text-[11.5px] text-stone" data-hero-file-name>
                                Pilih gambar baru untuk mengganti foto hero saat ini.
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="hero_image_position" class="form-label">Fokus Crop Foto</label>
                            <select id="hero_image_position" name="hero_image_position" class="form-input" data-hero-position-select>
                                @foreach ($positionOptions as $posClass => $posLabel)
                                    <option value="{{ $posClass }}" @selected($heroPosition === $posClass)>{{ $posLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="hero_image" class="form-label">Path / Preset Foto</label>
                            <input
                                id="hero_image"
                                name="hero_image"
                                value="{{ $heroImage }}"
                                list="landing-image-presets"
                                placeholder="images/hero.jpg"
                                class="form-input text-[12.5px]"
                                data-hero-image-input
                            >
                        </div>
                    </div>
                </div>

                {{-- Hero Copy & CTA Fields --}}
                <div class="space-y-4 lg:col-span-7">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="hero_eyebrow" class="form-label">Label Atas (Eyebrow)</label>
                            <input
                                id="hero_eyebrow"
                                name="hero_eyebrow"
                                value="{{ old('hero_eyebrow', $setting->hero_eyebrow) }}"
                                placeholder="Koleksi Terbaru 2026"
                                class="form-input"
                                required
                                data-hero-eyebrow-input
                            >
                        </div>
                        <div>
                            <label for="hero_image_alt" class="form-label">Alt Text Foto Hero</label>
                            <input
                                id="hero_image_alt"
                                name="hero_image_alt"
                                value="{{ old('hero_image_alt', $setting->hero_image_alt) }}"
                                placeholder="Model mengenakan coat burgundy"
                                class="form-input"
                                required
                            >
                        </div>
                    </div>

                    <div>
                        <label for="hero_title" class="form-label">Judul Besar Hero (pisahkan baris dengan Enter jika ingin 2 baris di mobile)</label>
                        <textarea
                            id="hero_title"
                            name="hero_title"
                            rows="2"
                            class="form-input font-display text-lg"
                            required
                            data-hero-title-input
                        >{{ old('hero_title', $setting->hero_title) }}</textarea>
                    </div>

                    <div>
                        <label for="hero_description" class="form-label">Deskripsi Singkat Hero</label>
                        <textarea
                            id="hero_description"
                            name="hero_description"
                            rows="3"
                            class="form-input"
                            required
                            data-hero-description-input
                        >{{ old('hero_description', $setting->hero_description) }}</textarea>
                    </div>

                    <div class="grid gap-4 rounded-xl border border-line bg-paper/60 p-4 sm:grid-cols-2">
                        <div>
                            <label for="hero_primary_cta_label" class="form-label">Tombol Utama · Teks</label>
                            <input
                                id="hero_primary_cta_label"
                                name="hero_primary_cta_label"
                                value="{{ old('hero_primary_cta_label', $setting->hero_primary_cta_label) }}"
                                placeholder="Jelajahi Koleksi"
                                class="form-input"
                                required
                            >
                        </div>
                        <div>
                            <label for="hero_primary_cta_url" class="form-label">Tombol Utama · URL</label>
                            <input
                                id="hero_primary_cta_url"
                                name="hero_primary_cta_url"
                                value="{{ old('hero_primary_cta_url', $setting->hero_primary_cta_url) }}"
                                placeholder="/katalog"
                                class="form-input"
                                required
                            >
                        </div>
                        <div>
                            <label for="hero_secondary_cta_label" class="form-label">Tombol Sekunder · Teks (opsional)</label>
                            <input
                                id="hero_secondary_cta_label"
                                name="hero_secondary_cta_label"
                                value="{{ old('hero_secondary_cta_label', $setting->hero_secondary_cta_label) }}"
                                placeholder="StyleHint OOTD"
                                class="form-input"
                            >
                        </div>
                        <div>
                            <label for="hero_secondary_cta_url" class="form-label">Tombol Sekunder · URL (opsional)</label>
                            <input
                                id="hero_secondary_cta_url"
                                name="hero_secondary_cta_url"
                                value="{{ old('hero_secondary_cta_url', $setting->hero_secondary_cta_url) }}"
                                placeholder="/stylehint"
                                class="form-input"
                            >
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. LOOKBOOK & PALET MUSIM --}}
        <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
                <div>
                    <p class="eyebrow">Bagian 02</p>
                    <h2 class="mt-1 font-display text-xl text-ink">Banner Lookbook &amp; Palet Musim</h2>
                </div>
                <span class="rounded-full bg-ecru px-3 py-1 text-[11px] font-semibold text-stone">
                    Section #lookbook di beranda
                </span>
            </div>

            {{-- Lookbook Heading & Copy --}}
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="lookbook_eyebrow" class="form-label">Eyebrow Lookbook</label>
                    <input
                        id="lookbook_eyebrow"
                        name="lookbook_eyebrow"
                        value="{{ old('lookbook_eyebrow', $setting->lookbook_eyebrow) }}"
                        class="form-input"
                        required
                    >
                </div>
                <div>
                    <label for="lookbook_title" class="form-label">Judul Section Lookbook</label>
                    <input
                        id="lookbook_title"
                        name="lookbook_title"
                        value="{{ old('lookbook_title', $setting->lookbook_title) }}"
                        class="form-input"
                        required
                    >
                </div>
            </div>

            <div class="mt-4">
                <label for="lookbook_description" class="form-label">Deskripsi Lookbook</label>
                <textarea
                    id="lookbook_description"
                    name="lookbook_description"
                    rows="2"
                    class="form-input"
                    required
                >{{ old('lookbook_description', $setting->lookbook_description) }}</textarea>
            </div>

            {{-- Palet Musim --}}
            <div class="mt-6 rounded-xl border border-line bg-paper/60 p-4 sm:p-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="w-full max-w-xs">
                        <label for="palette_label" class="form-label">Judul Palet Musim</label>
                        <input
                            id="palette_label"
                            name="palette_label"
                            value="{{ old('palette_label', $setting->palette_label) }}"
                            placeholder="Palet musim ini"
                            class="form-input"
                            required
                        >
                    </div>
                    <button
                        type="button"
                        data-add-palette
                        class="rounded-full border border-ink bg-white px-4 py-2 text-[12px] font-semibold text-ink transition hover:bg-ink hover:text-paper"
                    >
                        + Tambah Warna
                    </button>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" data-palette-list>
                    @foreach ($initialPalette as $pIndex => $color)
                        @php
                            $colorName = $color['name'] ?? '';
                            $colorHex = $color['hex'] ?? '#141312';
                        @endphp
                        <div class="flex items-center gap-2.5 rounded-xl border border-line bg-white p-3" data-palette-row>
                            <input
                                type="color"
                                value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', $colorHex) ? $colorHex : '#141312' }}"
                                aria-label="Pilih warna {{ $colorName }}"
                                class="h-10 w-10 shrink-0 cursor-pointer rounded-md border border-line bg-transparent p-0.5"
                                data-palette-picker
                            >
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <input
                                    type="text"
                                    name="palette_items[{{ $pIndex }}][name]"
                                    value="{{ $colorName }}"
                                    placeholder="Nama warna"
                                    class="form-input py-1.5 text-[13px]"
                                    required
                                >
                                <input
                                    type="text"
                                    name="palette_items[{{ $pIndex }}][hex]"
                                    value="{{ $colorHex }}"
                                    placeholder="#8e1f2f"
                                    class="form-input py-1.5 font-mono text-[12px]"
                                    required
                                    data-palette-hex
                                >
                            </div>
                            <button
                                type="button"
                                data-remove-row="palette"
                                aria-label="Hapus warna"
                                class="rounded-lg p-1.5 text-[12px] font-semibold text-stone transition hover:bg-wine/10 hover:text-wine"
                            >
                                ✕
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Banner Tiles Lookbook --}}
            <div class="mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-lg text-ink">Kartu Banner Lookbook</h3>
                        <p class="text-[12px] text-stone">
                            Setiap kartu tampil dalam grid lookbook beranda dan dapat diarahkan ke kategori katalog atau URL khusus.
                        </p>
                    </div>
                    <button
                        type="button"
                        data-add-tile
                        class="rounded-full border border-ink bg-white px-4 py-2 text-[12px] font-semibold text-ink transition hover:bg-ink hover:text-paper"
                    >
                        + Tambah Banner
                    </button>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2" data-tile-list>
                    @foreach ($initialTiles as $tIndex => $tile)
                        @php
                            $tileFilter = $tile['filter'] ?? 'wanita';
                            $tilePos = $tile['position'] ?? 'object-[50%_20%]';
                            $tileImg = $tile['image'] ?? 'images/lookbook.jpg';
                        @endphp
                        <div class="rounded-xl border border-line bg-paper/55 p-4" data-tile-row data-tile-index="{{ $tIndex }}">
                            <div class="flex items-center justify-between gap-2 pb-3">
                                <span class="text-[11px] font-semibold uppercase tracking-label text-wine" data-tile-heading>
                                    Banner #{{ $tIndex + 1 }}
                                </span>
                                <button
                                    type="button"
                                    data-remove-row="tile"
                                    class="text-[12px] font-semibold text-stone transition hover:text-wine"
                                >
                                    Hapus Banner
                                </button>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-12">
                                <div class="sm:col-span-4">
                                    <div class="aspect-[3/4] overflow-hidden rounded-lg border border-line bg-ecru">
                                        <img
                                            src="{{ \App\Support\Catalog::imageUrl($tileImg, 'images/lookbook.jpg') }}"
                                            alt="{{ $tile['name'] ?? 'Banner Lookbook' }}"
                                            class="h-full w-full object-cover {{ $tilePos }}"
                                            data-tile-preview-img
                                        >
                                    </div>
                                    <label class="mt-2 block text-[11px] font-semibold uppercase tracking-label text-stone">
                                        Upload Foto
                                        <input
                                            type="file"
                                            name="lookbook_tile_files[{{ $tIndex }}]"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="mt-1 block w-full text-[11px] text-stone file:mr-2 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-paper hover:file:bg-wine"
                                            data-tile-file-input
                                        >
                                    </label>
                                </div>

                                <div class="space-y-3 sm:col-span-8">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="form-label">Label Atas</label>
                                            <input
                                                type="text"
                                                name="lookbook_tiles[{{ $tIndex }}][eyebrow]"
                                                value="{{ $tile['eyebrow'] ?? 'Koleksi' }}"
                                                placeholder="Koleksi"
                                                class="form-input"
                                            >
                                        </div>
                                        <div>
                                            <label class="form-label">Judul Banner</label>
                                            <input
                                                type="text"
                                                name="lookbook_tiles[{{ $tIndex }}][name]"
                                                value="{{ $tile['name'] ?? '' }}"
                                                placeholder="Wanita"
                                                class="form-input"
                                                required
                                            >
                                        </div>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="form-label">Arah Tautan</label>
                                            <select
                                                name="lookbook_tiles[{{ $tIndex }}][filter]"
                                                class="form-input"
                                                data-tile-filter-select
                                            >
                                                @foreach ($filterOptions as $fKey => $fLabel)
                                                    <option value="{{ $fKey }}" @selected($tileFilter === $fKey)>{{ $fLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label">Fokus Crop</label>
                                            <select
                                                name="lookbook_tiles[{{ $tIndex }}][position]"
                                                class="form-input"
                                                data-tile-position-select
                                            >
                                                @foreach ($positionOptions as $posClass => $posLabel)
                                                    <option value="{{ $posClass }}" @selected($tilePos === $posClass)>{{ $posLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="{{ $tileFilter === 'custom' ? '' : 'hidden' }}" data-tile-custom-url-wrap>
                                        <label class="form-label">URL Kustom</label>
                                        <input
                                            type="text"
                                            name="lookbook_tiles[{{ $tIndex }}][url]"
                                            value="{{ $tile['url'] ?? '' }}"
                                            placeholder="/katalog?koleksi=baru"
                                            class="form-input"
                                        >
                                    </div>

                                    <div>
                                        <label class="form-label">Path / Preset Gambar</label>
                                        <input
                                            type="text"
                                            name="lookbook_tiles[{{ $tIndex }}][image]"
                                            value="{{ $tileImg }}"
                                            list="landing-image-presets"
                                            placeholder="images/lookbook.jpg"
                                            class="form-input text-[12.5px]"
                                            data-tile-image-input
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Callout StyleHint di bawah Lookbook --}}
            <div class="mt-6 rounded-xl border border-line bg-paper/60 p-4 sm:p-5">
                <h3 class="font-display text-base text-ink">Banner Callout Bawah Lookbook (Opsional)</h3>
                <p class="mt-0.5 text-[12px] text-stone">Tampil di bawah grid foto lookbook. Kosongkan jika tidak ingin menampilkan callout.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="lookbook_callout_eyebrow" class="form-label">Eyebrow Callout</label>
                        <input
                            id="lookbook_callout_eyebrow"
                            name="lookbook_callout_eyebrow"
                            value="{{ old('lookbook_callout_eyebrow', $setting->lookbook_callout_eyebrow) }}"
                            class="form-input"
                        >
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="lookbook_callout_cta_label" class="form-label">Teks Tombol</label>
                            <input
                                id="lookbook_callout_cta_label"
                                name="lookbook_callout_cta_label"
                                value="{{ old('lookbook_callout_cta_label', $setting->lookbook_callout_cta_label) }}"
                                class="form-input"
                            >
                        </div>
                        <div>
                            <label for="lookbook_callout_cta_url" class="form-label">URL Tombol</label>
                            <input
                                id="lookbook_callout_cta_url"
                                name="lookbook_callout_cta_url"
                                value="{{ old('lookbook_callout_cta_url', $setting->lookbook_callout_cta_url) }}"
                                class="form-input"
                            >
                        </div>
                    </div>
                </div>

                <div class="mt-3">
                    <label for="lookbook_callout_text" class="form-label">Teks Callout</label>
                    <input
                        id="lookbook_callout_text"
                        name="lookbook_callout_text"
                        value="{{ old('lookbook_callout_text', $setting->lookbook_callout_text) }}"
                        class="form-input"
                    >
                </div>
            </div>
        </section>

        {{-- 3. TENTANG B&V --}}
        <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
                <div>
                    <p class="eyebrow">Bagian 03</p>
                    <h2 class="mt-1 font-display text-xl text-ink">Bagian &ldquo;Tentang B&amp;V&rdquo;</h2>
                </div>
                <span class="rounded-full bg-ecru px-3 py-1 text-[11px] font-semibold text-stone">
                    Section #tentang di beranda
                </span>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-5">
                    <div>
                        <label for="about_eyebrow" class="form-label">Eyebrow</label>
                        <input
                            id="about_eyebrow"
                            name="about_eyebrow"
                            value="{{ old('about_eyebrow', $setting->about_eyebrow) }}"
                            class="form-input"
                            required
                        >
                    </div>
                    <div>
                        <label for="about_title" class="form-label">Judul Utama</label>
                        <input
                            id="about_title"
                            name="about_title"
                            value="{{ old('about_title', $setting->about_title) }}"
                            class="form-input"
                            required
                        >
                    </div>
                    <div>
                        <label for="about_description" class="form-label">Deskripsi Brand</label>
                        <textarea
                            id="about_description"
                            name="about_description"
                            rows="4"
                            class="form-input"
                            required
                        >{{ old('about_description', $setting->about_description) }}</textarea>
                    </div>
                </div>

                <div class="lg:col-span-7">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-display text-base text-ink">Poin Keunggulan Toko</h3>
                            <p class="text-[12px] text-stone">Ditampilkan sebagai daftar di sisi kanan bagian Tentang B&amp;V.</p>
                        </div>
                        <button
                            type="button"
                            data-add-point
                            class="rounded-full border border-ink bg-white px-4 py-2 text-[12px] font-semibold text-ink transition hover:bg-ink hover:text-paper"
                        >
                            + Tambah Poin
                        </button>
                    </div>

                    <div class="mt-3 space-y-3" data-point-list>
                        @foreach ($initialPoints as $ptIndex => $point)
                            <div class="rounded-xl border border-line bg-paper/60 p-4" data-point-row>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold uppercase tracking-label text-stone" data-point-heading>
                                        Poin #{{ $ptIndex + 1 }}
                                    </span>
                                    <button
                                        type="button"
                                        data-remove-row="point"
                                        class="text-[12px] font-semibold text-stone transition hover:text-wine"
                                    >
                                        Hapus
                                    </button>
                                </div>
                                <div class="mt-2 space-y-2.5">
                                    <div>
                                        <label class="form-label">Judul Poin</label>
                                        <input
                                            type="text"
                                            name="about_points[{{ $ptIndex }}][title]"
                                            value="{{ $point['title'] ?? '' }}"
                                            class="form-input"
                                            required
                                        >
                                    </div>
                                    <div>
                                        <label class="form-label">Penjelasan</label>
                                        <textarea
                                            name="about_points[{{ $ptIndex }}][text]"
                                            rows="2"
                                            class="form-input"
                                            required
                                        >{{ $point['text'] ?? '' }}</textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. ARC SHOWCASE & LUMINA EDITORIAL SLIDER --}}
        <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-4">
                <div>
                    <p class="eyebrow">Bagian 04</p>
                    <h2 class="mt-1 font-display text-xl text-ink">Arc Showcase &amp; Lumina Slider</h2>
                </div>
                <span class="rounded-full bg-ecru px-3 py-1 text-[11px] font-semibold text-stone">
                    Beranda &amp; /try-the-look
                </span>
            </div>

            {{-- Arc Showcase Curated Products --}}
            <div class="mt-5 rounded-xl border border-line bg-paper/55 p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base text-ink">Produk Spotlight Arc Showcase</h3>
                        <p class="text-[12px] text-stone">Pilih urutan produk yang tampil pada slider melengkung (maksimal 10 produk).</p>
                    </div>
                    <button
                        type="button"
                        data-add-arc-slot
                        class="rounded-full border border-ink bg-white px-4 py-2 text-[12px] font-semibold text-ink transition hover:bg-ink hover:text-paper"
                    >
                        + Tambah Produk Arc
                    </button>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3" data-arc-slot-list>
                    @foreach ($initialArcSlugs as $arcIdx => $arcSlug)
                        <div class="flex items-center gap-2.5 rounded-xl border border-line bg-white p-3" data-arc-slot-row>
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-ecru text-[11px] font-semibold text-ink tabular-nums" data-arc-slot-num>
                                {{ str_pad((string) ($arcIdx + 1), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <select
                                name="arc_product_slugs[]"
                                class="form-input min-w-0 flex-1 py-1.5 text-[12.5px]"
                                aria-label="Produk Arc #{{ $arcIdx + 1 }}"
                                required
                            >
                                @foreach ($catalogProducts as $catalogProduct)
                                    <option value="{{ $catalogProduct['slug'] }}" @selected($catalogProduct['slug'] === $arcSlug)>
                                        {{ $catalogProduct['name'] }} ({{ $catalogProduct['category_label'] }} · {{ \App\Support\Catalog::rupiah($catalogProduct['price']) }})
                                    </option>
                                @endforeach
                            </select>
                            <button
                                type="button"
                                data-remove-row="arcSlot"
                                aria-label="Hapus slot Arc"
                                class="rounded-lg p-1.5 text-[12px] font-semibold text-stone transition hover:bg-wine/10 hover:text-wine"
                            >
                                ✕
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Lumina Editorial Slider --}}
            <div class="mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base text-ink">Slide Editorial Lumina Slider</h3>
                        <p class="text-[12px] text-stone">Ditampilkan pada bagian editorial gelap di halaman /try-the-look.</p>
                    </div>
                    <button
                        type="button"
                        data-add-lumina-slide
                        class="rounded-full border border-ink bg-white px-4 py-2 text-[12px] font-semibold text-ink transition hover:bg-ink hover:text-paper"
                    >
                        + Tambah Slide Lumina
                    </button>
                </div>

                <div class="mt-4 space-y-4" data-lumina-list>
                    @foreach ($initialLuminaSlides as $lIdx => $slide)
                        @php
                            $slideImage = $slide['image'] ?? 'images/lookbook.jpg';
                            $slidePos = $slide['position'] ?? 'object-[50%_20%]';
                        @endphp
                        <div class="rounded-xl border border-line bg-paper/55 p-4" data-lumina-row>
                            <div class="flex items-center justify-between gap-2 pb-3">
                                <span class="text-[11px] font-semibold uppercase tracking-label text-wine">
                                    Slide Lumina #{{ $lIdx + 1 }}
                                </span>
                                <button
                                    type="button"
                                    data-remove-row="lumina"
                                    class="text-[12px] font-semibold text-stone transition hover:text-wine"
                                >
                                    Hapus Slide
                                </button>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-12">
                                <div class="sm:col-span-4">
                                    <div class="aspect-[16/10] overflow-hidden rounded-lg border border-line bg-ink">
                                        <img
                                            src="{{ \App\Support\Catalog::imageUrl($slideImage, 'images/lookbook.jpg') }}"
                                            alt="{{ $slide['title'] ?? 'Slide Lumina' }}"
                                            class="h-full w-full object-cover opacity-80 {{ $slidePos }}"
                                            data-lumina-preview-img
                                        >
                                    </div>
                                    <label class="mt-2 block text-[11px] font-semibold uppercase tracking-label text-stone">
                                        Upload Foto Slide
                                        <input
                                            type="file"
                                            name="lumina_slide_files[{{ $lIdx }}]"
                                            accept="image/jpeg,image/png,image/webp"
                                            class="mt-1 block w-full text-[11px] text-stone file:mr-2 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-paper hover:file:bg-wine"
                                            data-lumina-file-input
                                        >
                                    </label>
                                </div>

                                <div class="space-y-3 sm:col-span-8">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="form-label">Eyebrow</label>
                                            <input
                                                type="text"
                                                name="lumina_slides[{{ $lIdx }}][eyebrow]"
                                                value="{{ $slide['eyebrow'] ?? '' }}"
                                                placeholder="B&V Editorial · 01"
                                                class="form-input"
                                            >
                                        </div>
                                        <div>
                                            <label class="form-label">Judul Slide</label>
                                            <input
                                                type="text"
                                                name="lumina_slides[{{ $lIdx }}][title]"
                                                value="{{ $slide['title'] ?? '' }}"
                                                placeholder="Lumina Silhouette"
                                                class="form-input"
                                                required
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label class="form-label">Subjudul / Deskripsi</label>
                                        <textarea
                                            name="lumina_slides[{{ $lIdx }}][subtitle]"
                                            rows="2"
                                            class="form-input"
                                        >{{ $slide['subtitle'] ?? '' }}</textarea>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="form-label">Teks Tombol CTA</label>
                                            <input
                                                type="text"
                                                name="lumina_slides[{{ $lIdx }}][cta_label]"
                                                value="{{ $slide['cta_label'] ?? '' }}"
                                                placeholder="Belanja Koleksi Baru"
                                                class="form-input"
                                                required
                                            >
                                        </div>
                                        <div>
                                            <label class="form-label">URL Tombol CTA</label>
                                            <input
                                                type="text"
                                                name="lumina_slides[{{ $lIdx }}][cta_url]"
                                                value="{{ $slide['cta_url'] ?? '' }}"
                                                placeholder="/katalog?koleksi=baru"
                                                class="form-input"
                                                required
                                            >
                                        </div>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label class="form-label">Path / Preset Gambar</label>
                                            <input
                                                type="text"
                                                name="lumina_slides[{{ $lIdx }}][image]"
                                                value="{{ $slideImage }}"
                                                list="landing-image-presets"
                                                class="form-input text-[12.5px]"
                                                data-lumina-image-input
                                            >
                                        </div>
                                        <div>
                                            <label class="form-label">Fokus Crop</label>
                                            <select
                                                name="lumina_slides[{{ $lIdx }}][position]"
                                                class="form-input"
                                                data-lumina-position-select
                                            >
                                                @foreach ($positionOptions as $posClass => $posLabel)
                                                    <option value="{{ $posClass }}" @selected($slidePos === $posClass)>
                                                        {{ $posLabel }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <datalist id="landing-image-presets">
            @foreach ($imagePresets as $presetPath => $presetLabel)
                <option value="{{ $presetPath }}">{{ $presetLabel }}</option>
            @endforeach
        </datalist>

        <div class="sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-white/95 px-5 py-4 shadow-lg backdrop-blur">
            <p class="text-[12.5px] text-stone">
                Semua perubahan langsung disinkronkan ke halaman utama toko saat disimpan.
            </p>
            <button type="submit" class="btn-dark">
                Simpan Pengaturan Landing Page
            </button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const assetBase = @json(asset(''));
            const positionOptions = @json($positionOptions);
            const filterOptions = @json($filterOptions);
            const catalogProducts = @json($catalogProductOptions);

            const resolveAssetUrl = (path) => {
                const cleaned = (path || '').trim().replace(/^\/+/, '');
                if (!cleaned) return `${assetBase}images/hero.jpg`;
                if (cleaned.startsWith('http://') || cleaned.startsWith('https://')) return cleaned;
                return `${assetBase}${cleaned}`;
            };

            // Hero live preview
            const heroImg = document.querySelector('[data-hero-preview-img]');
            const heroFile = document.querySelector('[data-hero-file-input]');
            const heroFileName = document.querySelector('[data-hero-file-name]');
            const heroImageInput = document.querySelector('[data-hero-image-input]');
            const heroPositionSelect = document.querySelector('[data-hero-position-select]');
            const heroEyebrowInput = document.querySelector('[data-hero-eyebrow-input]');
            const heroTitleInput = document.querySelector('[data-hero-title-input]');
            const heroDescInput = document.querySelector('[data-hero-description-input]');
            const heroPreviewEyebrow = document.querySelector('[data-hero-preview-eyebrow]');
            const heroPreviewTitle = document.querySelector('[data-hero-preview-title]');
            const heroPreviewDesc = document.querySelector('[data-hero-preview-description]');

            const applyPositionClass = (imgEl, posClass) => {
                if (!imgEl) return;
                Object.keys(positionOptions).forEach((cls) => imgEl.classList.remove(cls));
                if (posClass) imgEl.classList.add(posClass);
            };

            heroFile?.addEventListener('change', () => {
                const file = heroFile.files?.[0];
                if (!file) return;
                if (heroFileName) heroFileName.textContent = `File dipilih: ${file.name}`;
                if (heroImg) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        if (typeof e.target?.result === 'string') heroImg.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
            });

            heroImageInput?.addEventListener('input', () => {
                if (heroFile?.files?.length) return;
                if (heroImg) heroImg.src = resolveAssetUrl(heroImageInput.value);
            });

            heroPositionSelect?.addEventListener('change', () => {
                applyPositionClass(heroImg, heroPositionSelect.value);
            });

            heroEyebrowInput?.addEventListener('input', () => {
                if (heroPreviewEyebrow) heroPreviewEyebrow.textContent = heroEyebrowInput.value;
            });

            heroTitleInput?.addEventListener('input', () => {
                if (heroPreviewTitle) heroPreviewTitle.textContent = heroTitleInput.value.replace(/\r?\n/g, ' ');
            });

            heroDescInput?.addEventListener('input', () => {
                if (heroPreviewDesc) heroPreviewDesc.textContent = heroDescInput.value;
            });

            // Palet Musim dynamic rows
            const paletteList = document.querySelector('[data-palette-list]');
            let nextPaletteIndex = paletteList ? paletteList.querySelectorAll('[data-palette-row]').length : 0;

            const wirePaletteRow = (row) => {
                const picker = row.querySelector('[data-palette-picker]');
                const hex = row.querySelector('[data-palette-hex]');
                picker?.addEventListener('input', () => {
                    if (hex) hex.value = picker.value;
                });
                hex?.addEventListener('input', () => {
                    if (picker && /^#[0-9a-fA-F]{6}$/.test(hex.value.trim())) {
                        picker.value = hex.value.trim();
                    }
                });
            };

            paletteList?.querySelectorAll('[data-palette-row]').forEach(wirePaletteRow);

            document.querySelector('[data-add-palette]')?.addEventListener('click', () => {
                if (!paletteList) return;
                const idx = nextPaletteIndex++;
                const row = document.createElement('div');
                row.className = 'flex items-center gap-2.5 rounded-xl border border-line bg-white p-3';
                row.setAttribute('data-palette-row', '');
                row.innerHTML = `
                    <input type="color" value="#8e1f2f" aria-label="Pilih warna baru" class="h-10 w-10 shrink-0 cursor-pointer rounded-md border border-line bg-transparent p-0.5" data-palette-picker>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <input type="text" name="palette_items[${idx}][name]" value="" placeholder="Nama warna" class="form-input py-1.5 text-[13px]" required>
                        <input type="text" name="palette_items[${idx}][hex]" value="#8e1f2f" placeholder="#8e1f2f" class="form-input py-1.5 font-mono text-[12px]" required data-palette-hex>
                    </div>
                    <button type="button" data-remove-row="palette" aria-label="Hapus warna" class="rounded-lg p-1.5 text-[12px] font-semibold text-stone transition hover:bg-wine/10 hover:text-wine">✕</button>
                `;
                paletteList.appendChild(row);
                wirePaletteRow(row);
            });

            // Lookbook tiles dynamic rows
            const tileList = document.querySelector('[data-tile-list]');
            let nextTileIndex = tileList ? tileList.querySelectorAll('[data-tile-row]').length : 0;

            const wireTileRow = (row) => {
                const imgEl = row.querySelector('[data-tile-preview-img]');
                const fileInput = row.querySelector('[data-tile-file-input]');
                const pathInput = row.querySelector('[data-tile-image-input]');
                const posSelect = row.querySelector('[data-tile-position-select]');
                const filterSelect = row.querySelector('[data-tile-filter-select]');
                const customUrlWrap = row.querySelector('[data-tile-custom-url-wrap]');

                fileInput?.addEventListener('change', () => {
                    const file = fileInput.files?.[0];
                    if (!file || !imgEl) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        if (typeof e.target?.result === 'string') imgEl.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                });

                pathInput?.addEventListener('input', () => {
                    if (fileInput?.files?.length) return;
                    if (imgEl) imgEl.src = resolveAssetUrl(pathInput.value);
                });

                posSelect?.addEventListener('change', () => {
                    applyPositionClass(imgEl, posSelect.value);
                });

                filterSelect?.addEventListener('change', () => {
                    if (!customUrlWrap) return;
                    customUrlWrap.classList.toggle('hidden', filterSelect.value !== 'custom');
                });
            };

            tileList?.querySelectorAll('[data-tile-row]').forEach(wireTileRow);

            const buildOptionsHtml = (optionsObj, selectedKey) => Object.entries(optionsObj)
                .map(([key, label]) => `<option value="${key}" ${key === selectedKey ? 'selected' : ''}>${label}</option>`)
                .join('');

            document.querySelector('[data-add-tile]')?.addEventListener('click', () => {
                if (!tileList) return;
                const idx = nextTileIndex++;
                const row = document.createElement('div');
                row.className = 'rounded-xl border border-line bg-paper/55 p-4';
                row.setAttribute('data-tile-row', '');
                row.setAttribute('data-tile-index', String(idx));
                row.innerHTML = `
                    <div class="flex items-center justify-between gap-2 pb-3">
                        <span class="text-[11px] font-semibold uppercase tracking-label text-wine" data-tile-heading>Banner Baru</span>
                        <button type="button" data-remove-row="tile" class="text-[12px] font-semibold text-stone transition hover:text-wine">Hapus Banner</button>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-12">
                        <div class="sm:col-span-4">
                            <div class="aspect-[3/4] overflow-hidden rounded-lg border border-line bg-ecru">
                                <img src="${resolveAssetUrl('images/lookbook.jpg')}" alt="Banner Lookbook" class="h-full w-full object-cover object-[50%_20%]" data-tile-preview-img>
                            </div>
                            <label class="mt-2 block text-[11px] font-semibold uppercase tracking-label text-stone">
                                Upload Foto
                                <input type="file" name="lookbook_tile_files[${idx}]" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-[11px] text-stone file:mr-2 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-paper hover:file:bg-wine" data-tile-file-input>
                            </label>
                        </div>
                        <div class="space-y-3 sm:col-span-8">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="form-label">Label Atas</label>
                                    <input type="text" name="lookbook_tiles[${idx}][eyebrow]" value="Koleksi" placeholder="Koleksi" class="form-input">
                                </div>
                                <div>
                                    <label class="form-label">Judul Banner</label>
                                    <input type="text" name="lookbook_tiles[${idx}][name]" value="" placeholder="Nama Lookbook" class="form-input" required>
                                </div>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="form-label">Arah Tautan</label>
                                    <select name="lookbook_tiles[${idx}][filter]" class="form-input" data-tile-filter-select>${buildOptionsHtml(filterOptions, 'wanita')}</select>
                                </div>
                                <div>
                                    <label class="form-label">Fokus Crop</label>
                                    <select name="lookbook_tiles[${idx}][position]" class="form-input" data-tile-position-select>${buildOptionsHtml(positionOptions, 'object-[50%_20%]')}</select>
                                </div>
                            </div>
                            <div class="hidden" data-tile-custom-url-wrap>
                                <label class="form-label">URL Kustom</label>
                                <input type="text" name="lookbook_tiles[${idx}][url]" value="" placeholder="/katalog?koleksi=baru" class="form-input">
                            </div>
                            <div>
                                <label class="form-label">Path / Preset Gambar</label>
                                <input type="text" name="lookbook_tiles[${idx}][image]" value="images/lookbook.jpg" list="landing-image-presets" class="form-input text-[12.5px]" data-tile-image-input>
                            </div>
                        </div>
                    </div>
                `;
                tileList.appendChild(row);
                wireTileRow(row);
            });

            // About points dynamic rows
            const pointList = document.querySelector('[data-point-list]');
            let nextPointIndex = pointList ? pointList.querySelectorAll('[data-point-row]').length : 0;

            document.querySelector('[data-add-point]')?.addEventListener('click', () => {
                if (!pointList) return;
                const idx = nextPointIndex++;
                const row = document.createElement('div');
                row.className = 'rounded-xl border border-line bg-paper/60 p-4';
                row.setAttribute('data-point-row', '');
                row.innerHTML = `
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold uppercase tracking-label text-stone" data-point-heading>Poin Baru</span>
                        <button type="button" data-remove-row="point" class="text-[12px] font-semibold text-stone transition hover:text-wine">Hapus</button>
                    </div>
                    <div class="mt-2 space-y-2.5">
                        <div>
                            <label class="form-label">Judul Poin</label>
                            <input type="text" name="about_points[${idx}][title]" value="" class="form-input" required>
                        </div>
                        <div>
                            <label class="form-label">Penjelasan</label>
                            <textarea name="about_points[${idx}][text]" rows="2" class="form-input" required></textarea>
                        </div>
                    </div>
                `;
                pointList.appendChild(row);
            });

            // Arc Showcase slot rows
            const arcSlotList = document.querySelector('[data-arc-slot-list]');
            const renumberArcSlots = () => {
                arcSlotList?.querySelectorAll('[data-arc-slot-num]').forEach((el, idx) => {
                    el.textContent = String(idx + 1).padStart(2, '0');
                });
            };

            document.querySelector('[data-add-arc-slot]')?.addEventListener('click', () => {
                if (!arcSlotList || catalogProducts.length === 0) return;
                const currentCount = arcSlotList.querySelectorAll('[data-arc-slot-row]').length;
                if (currentCount >= 10) return;
                const row = document.createElement('div');
                row.className = 'flex items-center gap-2.5 rounded-xl border border-line bg-white p-3';
                row.setAttribute('data-arc-slot-row', '');

                const badge = document.createElement('span');
                badge.className = 'inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-ecru text-[11px] font-semibold text-ink tabular-nums';
                badge.setAttribute('data-arc-slot-num', '');
                badge.textContent = String(currentCount + 1).padStart(2, '0');

                const select = document.createElement('select');
                select.name = 'arc_product_slugs[]';
                select.className = 'form-input min-w-0 flex-1 py-1.5 text-[12.5px]';
                select.required = true;
                catalogProducts.forEach((p, idx) => {
                    const opt = document.createElement('option');
                    opt.value = p.slug;
                    opt.textContent = p.label;
                    if (idx === currentCount % catalogProducts.length) opt.selected = true;
                    select.appendChild(opt);
                });

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.setAttribute('data-remove-row', 'arcSlot');
                removeBtn.setAttribute('aria-label', 'Hapus slot Arc');
                removeBtn.className = 'rounded-lg p-1.5 text-[12px] font-semibold text-stone transition hover:bg-wine/10 hover:text-wine';
                removeBtn.textContent = '✕';

                row.append(badge, select, removeBtn);
                arcSlotList.appendChild(row);
                renumberArcSlots();
            });

            // Lumina editorial slides dynamic rows
            const luminaList = document.querySelector('[data-lumina-list]');
            let nextLuminaIndex = luminaList ? luminaList.querySelectorAll('[data-lumina-row]').length : 0;

            const wireLuminaRow = (row) => {
                const imgEl = row.querySelector('[data-lumina-preview-img]');
                const fileInput = row.querySelector('[data-lumina-file-input]');
                const pathInput = row.querySelector('[data-lumina-image-input]');
                const posSelect = row.querySelector('[data-lumina-position-select]');

                fileInput?.addEventListener('change', () => {
                    const file = fileInput.files?.[0];
                    if (!file || !imgEl) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        if (typeof e.target?.result === 'string') imgEl.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                });

                pathInput?.addEventListener('input', () => {
                    if (fileInput?.files?.length) return;
                    if (imgEl) imgEl.src = resolveAssetUrl(pathInput.value);
                });

                posSelect?.addEventListener('change', () => {
                    applyPositionClass(imgEl, posSelect.value);
                });
            };

            luminaList?.querySelectorAll('[data-lumina-row]').forEach(wireLuminaRow);

            document.querySelector('[data-add-lumina-slide]')?.addEventListener('click', () => {
                if (!luminaList) return;
                const currentCount = luminaList.querySelectorAll('[data-lumina-row]').length;
                if (currentCount >= 8) return;
                const idx = nextLuminaIndex++;
                const row = document.createElement('div');
                row.className = 'rounded-xl border border-line bg-paper/55 p-4';
                row.setAttribute('data-lumina-row', '');
                row.innerHTML = `
                    <div class="flex items-center justify-between gap-2 pb-3">
                        <span class="text-[11px] font-semibold uppercase tracking-label text-wine">Slide Lumina Baru</span>
                        <button type="button" data-remove-row="lumina" class="text-[12px] font-semibold text-stone transition hover:text-wine">Hapus Slide</button>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-12">
                        <div class="sm:col-span-4">
                            <div class="aspect-[16/10] overflow-hidden rounded-lg border border-line bg-ink">
                                <img src="${resolveAssetUrl('images/lookbook.jpg')}" alt="Slide Lumina" class="h-full w-full object-cover opacity-80 object-[50%_20%]" data-lumina-preview-img>
                            </div>
                            <label class="mt-2 block text-[11px] font-semibold uppercase tracking-label text-stone">
                                Upload Foto Slide
                                <input type="file" name="lumina_slide_files[${idx}]" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-[11px] text-stone file:mr-2 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-paper hover:file:bg-wine" data-lumina-file-input>
                            </label>
                        </div>
                        <div class="space-y-3 sm:col-span-8">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="form-label">Eyebrow</label>
                                    <input type="text" name="lumina_slides[${idx}][eyebrow]" value="B&V Editorial" class="form-input">
                                </div>
                                <div>
                                    <label class="form-label">Judul Slide</label>
                                    <input type="text" name="lumina_slides[${idx}][title]" value="" placeholder="Judul Editorial" class="form-input" required>
                                </div>
                            </div>
                            <div>
                                <label class="form-label">Subjudul / Deskripsi</label>
                                <textarea name="lumina_slides[${idx}][subtitle]" rows="2" class="form-input"></textarea>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="form-label">Teks Tombol CTA</label>
                                    <input type="text" name="lumina_slides[${idx}][cta_label]" value="Jelajahi Koleksi" class="form-input" required>
                                </div>
                                <div>
                                    <label class="form-label">URL Tombol CTA</label>
                                    <input type="text" name="lumina_slides[${idx}][cta_url]" value="/katalog" class="form-input" required>
                                </div>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="form-label">Path / Preset Gambar</label>
                                    <input type="text" name="lumina_slides[${idx}][image]" value="images/lookbook.jpg" list="landing-image-presets" class="form-input text-[12.5px]" data-lumina-image-input>
                                </div>
                                <div>
                                    <label class="form-label">Fokus Crop</label>
                                    <select name="lumina_slides[${idx}][position]" class="form-input" data-lumina-position-select>${buildOptionsHtml(positionOptions, 'object-[50%_20%]')}</select>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                luminaList.appendChild(row);
                wireLuminaRow(row);
            });

            // Delegated remove handlers (prevent deleting the last remaining item)
            document.addEventListener('click', (event) => {
                const btn = event.target.closest('[data-remove-row]');
                if (!btn) return;
                const kind = btn.getAttribute('data-remove-row');
                const config = {
                    palette: { list: paletteList, rowSelector: '[data-palette-row]' },
                    tile: { list: tileList, rowSelector: '[data-tile-row]' },
                    point: { list: pointList, rowSelector: '[data-point-row]' },
                    arcSlot: { list: arcSlotList, rowSelector: '[data-arc-slot-row]' },
                    lumina: { list: luminaList, rowSelector: '[data-lumina-row]' },
                }[kind];
                if (!config?.list) return;
                const rows = config.list.querySelectorAll(config.rowSelector);
                if (rows.length <= 1) return;
                btn.closest(config.rowSelector)?.remove();
                if (kind === 'arcSlot') renumberArcSlots();
            });
        });
    </script>
@endsection
