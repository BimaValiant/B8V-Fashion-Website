@extends('layouts.admin')

@section('title', 'Tambah Produk — Admin B&V')
@section('page_title', 'Tambah Produk')
@section('breadcrumb', 'Admin / Produk & Stok / Tambah Baru')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="font-display text-[2rem] leading-none text-ink sm:text-[2.3rem]">Tambah produk baru.</h1>
        <a href="{{ route('admin.products.index') }}" class="text-[13px] font-medium text-stone hover:text-ink">← Kembali ke daftar</a>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" class="mt-6 grid gap-6 lg:grid-cols-12">
        @csrf

        <div class="space-y-4 rounded-2xl border border-line bg-white p-5 lg:col-span-7">
            <h2 class="font-display text-lg text-ink">Informasi produk</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="form-label">Nama produk</label>
                    <input id="name" name="name" value="{{ old('name') }}" placeholder="Contoh: Linen Relaxed Shirt" class="form-input" required>
                </div>
                <div>
                    <label for="slug" class="form-label">Slug URL (opsional)</label>
                    <input id="slug" name="slug" value="{{ old('slug') }}" placeholder="linen-relaxed-shirt" class="form-input">
                </div>
                <div>
                    <label for="category" class="form-label">Kategori</label>
                    <select id="category" name="category" class="form-input" required>
                        @foreach ($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="chart" class="form-label">Tipe panduan ukuran</label>
                    <select id="chart" name="chart" class="form-input">
                        @foreach ($charts as $key => $label)
                            <option value="{{ $key }}" @selected(old('chart', 'top') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="description" class="form-label">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="form-input" required>{{ old('description') }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="price" class="form-label">Harga normal (Rp)</label>
                    <input id="price" name="price" type="number" min="1000" value="{{ old('price', 299000) }}" class="form-input tabular-nums" required>
                </div>
                <div>
                    <label for="compare_price" class="form-label">Harga coret (opsional)</label>
                    <input id="compare_price" name="compare_price" type="number" min="1000" value="{{ old('compare_price') }}" class="form-input tabular-nums">
                </div>
                <div>
                    <label for="badge" class="form-label">Badge (opsional)</label>
                    <input id="badge" name="badge" value="{{ old('badge', 'Baru') }}" placeholder="Baru / Best Seller" class="form-input">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="sizes_input" class="form-label">Daftar ukuran (pisahkan koma)</label>
                    <input id="sizes_input" name="sizes_input" value="{{ old('sizes_input', 'S, M, L, XL') }}" class="form-input" required>
                </div>
                <div>
                    <label for="keywords" class="form-label">Kata kunci pencarian</label>
                    <input id="keywords" name="keywords" value="{{ old('keywords') }}" placeholder="kemeja linen santai" class="form-input">
                </div>
            </div>

            <label class="flex items-center gap-2 text-[13px] font-medium text-ink">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-ink" @checked(old('is_active', true))>
                Langsung tampilkan di toko
            </label>
        </div>

        <div class="space-y-4 rounded-2xl border border-line bg-white p-5 lg:col-span-5">
            <h2 class="font-display text-lg text-ink">Varian warna awal</h2>

            <div>
                <label for="variant_color" class="form-label">Nama warna</label>
                <input id="variant_color" name="variant_color" value="{{ old('variant_color', 'White') }}" class="form-input" required>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="variant_hex" class="form-label">Kode warna (Hex)</label>
                    <input id="variant_hex" name="variant_hex" value="{{ old('variant_hex', '#f2efe9') }}" class="form-input" required>
                </div>
                <div>
                    <label for="variant_sku" class="form-label">SKU</label>
                    <input id="variant_sku" name="variant_sku" value="{{ old('variant_sku') }}" placeholder="BV-LNN-WHT" class="form-input uppercase" required>
                </div>
            </div>

            <div>
                <label for="variant_stock" class="form-label">Stok awal per ukuran</label>
                <input id="variant_stock" name="variant_stock" type="number" min="0" value="{{ old('variant_stock', 5) }}" class="form-input tabular-nums" required>
            </div>

            <div>
                <label for="variant_image_file" class="form-label">Foto produk (JPG, PNG, WebP · maks. 5 MB)</label>
                <div class="mt-1 rounded-xl border border-dashed border-line bg-paper/70 p-3.5" data-upload-preview-box>
                    <div class="flex items-center gap-3.5">
                        <div class="relative h-20 w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-mist">
                            <img
                                src="{{ \App\Support\Catalog::imageUrl(old('variant_image'), 'images/products/oversized-cotton-tee.jpg') }}"
                                alt="Preview foto produk"
                                class="h-full w-full object-cover"
                                data-upload-preview-img
                            >
                        </div>
                        <div class="min-w-0 flex-1">
                            <input
                                id="variant_image_file"
                                name="variant_image_file"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-[12.5px] text-stone file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-3.5 file:py-1.5 file:text-[12px] file:font-semibold file:text-paper hover:file:bg-wine"
                                data-upload-preview-input
                            >
                            <p class="mt-1.5 truncate text-[11.5px] text-stone" data-upload-preview-name>
                                Belum ada file dipilih · Kosongkan untuk memakai gambar default.
                            </p>
                        </div>
                    </div>
                </div>
                @error('variant_image_file')
                    <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                @enderror

                <details class="mt-2.5 text-[12px] text-stone">
                    <summary class="cursor-pointer font-medium hover:text-ink">Atau gunakan path / preset gambar bawaan (opsional)</summary>
                    <div class="mt-2">
                        <label for="variant_image" class="sr-only">Path gambar (opsional)</label>
                        <input id="variant_image" name="variant_image" value="{{ old('variant_image') }}" placeholder="images/products/oversized-cotton-tee" class="form-input text-[12.5px]">
                    </div>
                </details>
            </div>

            <button type="submit" class="btn-dark w-full">Simpan Produk Baru</button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const box = document.querySelector('[data-upload-preview-box]');
            if (!box) return;
            const input = box.querySelector('[data-upload-preview-input]');
            const img = box.querySelector('[data-upload-preview-img]');
            const nameEl = box.querySelector('[data-upload-preview-name]');
            if (!input || !img) return;

            input.addEventListener('change', () => {
                const file = input.files && input.files[0];
                if (!file) return;
                img.src = URL.createObjectURL(file);
                if (nameEl) {
                    nameEl.textContent = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
                }
            });
        });
    </script>
@endsection
