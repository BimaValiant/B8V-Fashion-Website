@extends('layouts.admin')

@section('title', 'Kelola '.$product->name.' — Admin B&V')
@section('page_title', $product->name)
@section('breadcrumb', 'Admin / Produk & Stok / '.$product->name)

@section('content')
    @php
        $productSizes = is_array($product->sizes) && $product->sizes !== [] ? array_values($product->sizes) : ['All Size'];
        $canDeleteVariant = $product->variants->count() > 1;
        $defaultNewVariantImage = $product->variants->first()?->imageUrl() ?? asset('images/products/oversized-cotton-tee.jpg');
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="font-display text-[2rem] leading-none text-ink sm:text-[2.3rem]">{{ $product->name }}</h1>
        <div class="flex items-center gap-3">
            <a href="{{ route('products.show', $product->slug) }}" class="rounded-full border border-line bg-white px-4 py-2 text-[12.5px] font-semibold text-ink hover:border-ink">
                Lihat di Website ↗
            </a>
            <a href="{{ route('admin.products.index') }}" class="text-[13px] font-medium text-stone hover:text-ink">← Semua produk</a>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data" class="mt-6 grid gap-6 lg:grid-cols-12">
        @csrf
        @method('PUT')

        <div class="space-y-4 rounded-2xl border border-line bg-white p-5 lg:col-span-7">
            <h2 class="font-display text-lg text-ink">Detail produk</h2>
            <div>
                <label for="name" class="form-label">Nama produk</label>
                <input id="name" name="name" value="{{ old('name', $product->name) }}" class="form-input" required>
            </div>
            <div>
                <label for="description" class="form-label">Deskripsi</label>
                <textarea id="description" name="description" rows="4" class="form-input" required>{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="price" class="form-label">Harga normal (Rp)</label>
                    <input id="price" name="price" type="number" value="{{ old('price', $product->price) }}" class="form-input tabular-nums" required>
                </div>
                <div>
                    <label for="compare_price" class="form-label">Harga coret (Rp)</label>
                    <input id="compare_price" name="compare_price" type="number" value="{{ old('compare_price', $product->compare_price) }}" class="form-input tabular-nums">
                </div>
                <div>
                    <label for="limited_offer_price" class="form-label">Harga Limited Offer (Rp)</label>
                    <input id="limited_offer_price" name="limited_offer_price" type="number" value="{{ old('limited_offer_price', $product->limited_offer_price) }}" class="form-input tabular-nums">
                </div>
                <div>
                    <label for="limited_offer_ends_at" class="form-label">Berakhir pada</label>
                    <input id="limited_offer_ends_at" name="limited_offer_ends_at" type="datetime-local" value="{{ old('limited_offer_ends_at', $product->limited_offer_ends_at?->format('Y-m-d\TH:i')) }}" class="form-input">
                </div>
            </div>
            <label class="flex items-center gap-2 text-[13px] font-medium text-ink">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-ink" @checked(old('is_active', $product->is_active))>
                Produk tampil di toko
            </label>
        </div>

        <div class="space-y-4 lg:col-span-5">
            @foreach ($product->variants as $variant)
                <fieldset class="rounded-2xl border border-line bg-white p-5" data-admin-variant="{{ $variant->sku }}">
                    <legend class="sr-only">Stok {{ $variant->color }}</legend>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border border-ink/15" style="background-color: {{ $variant->hex }}"></span>
                            <h2 class="truncate text-[13px] font-semibold text-ink">
                                {{ $variant->color }} <span class="font-normal text-stone">· {{ $variant->sku }}</span>
                            </h2>
                        </div>
                        @if ($canDeleteVariant)
                            <button
                                type="submit"
                                form="delete-variant-{{ $variant->id }}"
                                class="shrink-0 rounded-full border border-wine/30 px-2.5 py-1 text-[11px] font-semibold text-wine transition hover:bg-wine hover:text-paper"
                                data-delete-variant="{{ $variant->sku }}"
                            >
                                Hapus Varian
                            </button>
                        @else
                            <span class="shrink-0 rounded-full bg-ecru px-2.5 py-0.5 text-[10.5px] font-medium text-stone" title="Produk minimal harus memiliki 1 varian warna">
                                Varian utama
                            </span>
                        @endif
                    </div>

                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-line/80 bg-paper/60 p-2.5" data-variant-upload-box>
                        <img
                            src="{{ $variant->imageUrl() }}"
                            alt="{{ $product->name }} {{ $variant->color }}"
                            class="h-14 w-11 shrink-0 rounded-lg bg-mist object-cover"
                            data-variant-preview-img
                        >
                        <div class="min-w-0 flex-1">
                            <label for="variant-image-{{ $variant->id }}" class="block text-[11px] font-semibold uppercase tracking-label text-stone">
                                Ganti foto varian (opsional)
                            </label>
                            <input
                                id="variant-image-{{ $variant->id }}"
                                name="variants[{{ $variant->id }}][image_file]"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="mt-1 block w-full text-[11.5px] text-stone file:mr-2.5 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-3 file:py-1 file:text-[11px] file:font-semibold file:text-paper hover:file:bg-wine"
                                data-variant-preview-input
                            >
                        </div>
                    </div>
                    @error("variants.{$variant->id}.image_file")
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror

                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4">
                        @foreach ($productSizes as $size)
                            <div>
                                <label for="stock-{{ $variant->id }}-{{ $loop->index }}" class="form-label">{{ $size }}</label>
                                <input
                                    id="stock-{{ $variant->id }}-{{ $loop->index }}"
                                    name="variants[{{ $variant->id }}][size_stock][{{ $size }}]"
                                    type="number"
                                    min="0"
                                    value="{{ old("variants.{$variant->id}.size_stock.{$size}", $variant->stockForSize($size)) }}"
                                    class="form-input tabular-nums"
                                >
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <button type="submit" class="btn-dark w-full">Simpan Perubahan</button>
        </div>
    </form>

    <div class="mt-6 grid gap-6 lg:grid-cols-12">
        <section class="rounded-2xl border border-line bg-white p-5 lg:col-span-7" aria-labelledby="heading-add-variant">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="heading-add-variant" class="font-display text-lg text-ink">Tambah varian warna baru</h2>
                <span class="text-[12px] text-stone">Langsung tampil di pilihan warna produk</span>
            </div>

            <form action="{{ route('admin.products.variants.store', $product) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="new-variant-color" class="form-label">Nama warna</label>
                        <input
                            id="new-variant-color"
                            name="color"
                            value="{{ old('color') }}"
                            placeholder="Contoh: Navy"
                            class="form-input"
                            required
                        >
                        @error('color')
                            <p class="mt-1 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new-variant-hex" class="form-label">Kode warna (Hex)</label>
                        <div class="flex items-center gap-2">
                            <input
                                type="color"
                                value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) old('hex', '#141312')) === 1 ? old('hex', '#141312') : '#141312' }}"
                                aria-label="Pilih warna hex"
                                class="h-10 w-11 shrink-0 cursor-pointer rounded-lg border border-line bg-white p-1"
                                data-hex-picker
                            >
                            <input
                                id="new-variant-hex"
                                name="hex"
                                value="{{ old('hex', '#141312') }}"
                                placeholder="#141312"
                                class="form-input font-mono text-[13px]"
                                data-hex-input
                                required
                            >
                        </div>
                        @error('hex')
                            <p class="mt-1 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new-variant-sku" class="form-label">SKU varian</label>
                        <input
                            id="new-variant-sku"
                            name="sku"
                            value="{{ old('sku') }}"
                            placeholder="Contoh: BV-PRD-NVY"
                            class="form-input uppercase"
                            required
                        >
                        @error('sku')
                            <p class="mt-1 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="new-variant-image-file" class="form-label">Foto varian (JPG, PNG, WebP · maks. 5 MB)</label>
                    <div class="mt-1 flex items-center gap-3 rounded-xl border border-dashed border-line bg-paper/70 p-3" data-variant-upload-box>
                        <img
                            src="{{ $defaultNewVariantImage }}"
                            alt="Preview varian warna baru"
                            class="h-16 w-12 shrink-0 rounded-lg border border-line bg-mist object-cover"
                            data-variant-preview-img
                        >
                        <div class="min-w-0 flex-1">
                            <input
                                id="new-variant-image-file"
                                name="image_file"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-[12px] text-stone file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-3.5 file:py-1.5 file:text-[11.5px] file:font-semibold file:text-paper hover:file:bg-wine"
                                data-variant-preview-input
                            >
                            <p class="mt-1 text-[11.5px] text-stone">Kosongkan untuk memakai foto varian utama produk.</p>
                        </div>
                    </div>
                    @error('image_file')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror

                    <details class="mt-2 text-[12px] text-stone">
                        <summary class="cursor-pointer font-medium hover:text-ink">Atau isi path gambar bawaan (opsional)</summary>
                        <div class="mt-2">
                            <label for="new-variant-image-path" class="sr-only">Path gambar varian</label>
                            <input
                                id="new-variant-image-path"
                                name="image"
                                value="{{ old('image') }}"
                                placeholder="images/products/oversized-cotton-tee"
                                class="form-input text-[12.5px]"
                            >
                        </div>
                    </details>
                </div>

                <div>
                    <p class="form-label">Stok awal per ukuran</p>
                    <div class="mt-1.5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($productSizes as $size)
                            <div>
                                <label for="new-variant-stock-{{ $loop->index }}" class="form-label">{{ $size }}</label>
                                <input
                                    id="new-variant-stock-{{ $loop->index }}"
                                    name="size_stock[{{ $size }}]"
                                    type="number"
                                    min="0"
                                    value="{{ old("size_stock.{$size}", 5) }}"
                                    class="form-input tabular-nums"
                                    required
                                >
                            </div>
                        @endforeach
                    </div>
                    @error('size_stock.*')
                        <p class="mt-1 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-1">
                    <button type="submit" class="btn-dark w-full sm:w-auto">+ Tambah Varian Warna</button>
                </div>
            </form>
        </section>

        <section class="flex flex-col justify-between rounded-2xl border border-wine/25 bg-white p-5 lg:col-span-5" aria-labelledby="heading-delete-product">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-label text-wine">Zona Berbahaya</p>
                <h2 id="heading-delete-product" class="mt-1 font-display text-lg text-ink">Hapus produk ini</h2>
                <p class="mt-2 text-[13px] leading-relaxed text-stone">
                    Menghapus <strong class="text-ink">{{ $product->name }}</strong> akan menghapus produk beserta seluruh varian warna, foto yang diunggah, dan daftar favorit terkait dari katalog toko. Riwayat pesanan lama tetap aman tersimpan.
                </p>
            </div>

            <form
                action="{{ route('admin.products.destroy', $product) }}"
                method="POST"
                class="mt-5 border-t border-line pt-4"
                onsubmit="return confirm({{ \Illuminate\Support\Js::from('Yakin ingin menghapus produk '.$product->name.' beserta seluruh variannya?') }});"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="inline-flex w-full items-center justify-center rounded-full border border-wine bg-wine/5 px-5 py-2.5 text-[13px] font-semibold text-wine transition hover:bg-wine hover:text-paper"
                >
                    Hapus Produk Permanen
                </button>
            </form>
        </section>
    </div>

    @if ($canDeleteVariant)
        @foreach ($product->variants as $variant)
            <form
                id="delete-variant-{{ $variant->id }}"
                action="{{ route('admin.products.variants.destroy', [$product, $variant]) }}"
                method="POST"
                class="hidden"
                onsubmit="return confirm({{ \Illuminate\Support\Js::from('Hapus varian warna '.$variant->color.' ('.$variant->sku.')?') }});"
            >
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-variant-upload-box]').forEach((box) => {
                const input = box.querySelector('[data-variant-preview-input]');
                const img = box.querySelector('[data-variant-preview-img]');
                if (!input || !img) return;
                input.addEventListener('change', () => {
                    const file = input.files && input.files[0];
                    if (file) img.src = URL.createObjectURL(file);
                });
            });

            const hexPicker = document.querySelector('[data-hex-picker]');
            const hexInput = document.querySelector('[data-hex-input]');
            if (hexPicker && hexInput) {
                hexPicker.addEventListener('input', () => {
                    hexInput.value = hexPicker.value;
                });
                hexInput.addEventListener('input', () => {
                    if (/^#[0-9a-fA-F]{6}$/.test(hexInput.value.trim())) {
                        hexPicker.value = hexInput.value.trim();
                    }
                });
            }
        });
    </script>
@endsection
