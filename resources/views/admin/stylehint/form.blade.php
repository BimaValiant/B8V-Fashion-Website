@extends('layouts.admin')

@section('title', ($isEdit ? 'Edit '.$look->title : 'Tambah StyleHint').' — Admin B&V')
@section('page_title', $isEdit ? $look->title : 'Tambah Look StyleHint')
@section('breadcrumb', 'Admin / StyleHint / '.($isEdit ? $look->title : 'Look Baru'))

@section('content')
    @php
        $initialItems = old('items', is_array($look->items) && $look->items !== [] ? $look->items : [
            ['role' => 'Atasan', 'slug' => $products->first()?->slug ?? '', 'sku' => $products->first()?->variants->first()?->sku ?? '', 'model_size' => 'M', 'x' => 50, 'y' => 45],
        ]);
        $productOptions = $products->mapWithKeys(fn ($p) => [
            $p->slug => [
                'name' => $p->name,
                'sizes' => $p->sizes,
                'variants' => $p->variants->map(fn ($v) => [
                    'sku' => $v->sku,
                    'color' => $v->color,
                ])->values()->all(),
            ],
        ])->all();
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="eyebrow">{{ $isEdit ? 'Sunting Kurasi OOTD' : 'Buat Kurasi OOTD Baru' }}</p>
            <h1 class="mt-2 font-display text-[2rem] leading-none text-ink sm:text-[2.3rem]">
                {{ $isEdit ? $look->title : 'Tambah Look StyleHint' }}
            </h1>
        </div>
        <div class="flex items-center gap-3">
            @if ($isEdit && $look->is_active)
                <a href="{{ route('stylehint.show', $look->slug) }}" class="rounded-full border border-line bg-white px-4 py-2 text-[12.5px] font-semibold text-ink hover:border-ink">
                    Lihat di Website ↗
                </a>
            @endif
            <a href="{{ route('admin.stylehint.index') }}" class="text-[13px] font-medium text-stone hover:text-ink">← Semua StyleHint</a>
        </div>
    </div>

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
            {{ $errors->first() }}
        </div>
    @endif

    <form
        action="{{ $isEdit ? route('admin.stylehint.update', $look) : route('admin.stylehint.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="mt-6 grid gap-6 lg:grid-cols-12"
        data-stylehint-form
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-4 rounded-2xl border border-line bg-white p-5 lg:col-span-7">
            <h2 class="font-display text-lg text-ink">Informasi Tampilan &amp; Editorial</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="title" class="form-label">Judul Look</label>
                    <input id="title" name="title" value="{{ old('title', $look->title) }}" placeholder="Contoh: Urban Linen Layer" class="form-input" required>
                </div>
                <div>
                    <label for="eyebrow" class="form-label">Label Eyebrow</label>
                    <input id="eyebrow" name="eyebrow" value="{{ old('eyebrow', $look->eyebrow) }}" placeholder="StyleHint · Look 07" class="form-input" required>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="category" class="form-label">Kategori Gaya</label>
                    <select id="category" name="category" class="form-input" required>
                        @foreach ($categories as $catKey => $catLabel)
                            <option value="{{ $catKey }}" @selected(old('category', $look->category) === $catKey)>{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stylist_name" class="form-label">Nama Stylist</label>
                    <input id="stylist_name" name="stylist_name" value="{{ old('stylist_name', $look->stylist_name) }}" placeholder="Contoh: Nadia" class="form-input" required>
                </div>
                <div>
                    <label for="model_height" class="form-label">Tinggi Model</label>
                    <input id="model_height" name="model_height" value="{{ old('model_height', $look->model_height) }}" placeholder="168 cm" class="form-input">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="occasion" class="form-label">Momen / Acara</label>
                    <input id="occasion" name="occasion" value="{{ old('occasion', $look->occasion) }}" placeholder="Kantor hingga makan malam" class="form-input">
                </div>
                <div>
                    <label for="slug" class="form-label">Slug URL (opsional)</label>
                    <input id="slug" name="slug" value="{{ old('slug', $look->slug) }}" placeholder="otomatis-dari-judul" class="form-input">
                </div>
            </div>

            <div>
                <label for="description" class="form-label">Catatan Styling</label>
                <textarea id="description" name="description" rows="3" class="form-input" required>{{ old('description', $look->description) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-12">
                <div class="sm:col-span-5">
                    <div class="relative aspect-[4/5] overflow-hidden rounded-xl border border-line bg-mist" data-stylehint-preview-frame>
                        <img
                            src="{{ \App\Support\Catalog::imageUrl(old('image', $look->image), 'images/lookbook.jpg') }}"
                            alt="Preview Foto OOTD"
                            class="h-full w-full object-cover {{ old('image_position', $look->image_position ?: 'object-[50%_22%]') }}"
                            data-stylehint-preview-img
                        >
                        <div class="pointer-events-none absolute inset-0" data-stylehint-preview-pins>
                            @foreach ($initialItems as $index => $item)
                                <span
                                    class="absolute flex h-5 w-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border border-paper bg-ink/85 text-[10px] font-bold text-paper shadow"
                                    style="left: {{ (int) ($item['x'] ?? 50) }}%; top: {{ (int) ($item['y'] ?? 50) }}%;"
                                >
                                    {{ $index + 1 }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="space-y-4 sm:col-span-7">
                    <div>
                        <label for="image_file" class="form-label">Upload Foto OOTD (JPG, PNG, WebP · maks. 5 MB)</label>
                        <div class="mt-1 rounded-xl border border-dashed border-line bg-paper/70 p-3">
                            <input
                                id="image_file"
                                name="image_file"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-[12.5px] text-stone file:mr-3 file:cursor-pointer file:rounded-full file:border-0 file:bg-ink file:px-3.5 file:py-1.5 file:text-[12px] file:font-semibold file:text-paper hover:file:bg-wine"
                                data-stylehint-image-file
                            >
                            <p class="mt-1.5 text-[11.5px] text-stone" data-stylehint-image-file-name>
                                Pilih foto OOTD dari perangkatmu untuk mengganti gambar aktif.
                            </p>
                        </div>
                        @error('image_file')
                            <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="image_position" class="form-label">Fokus Crop Foto</label>
                        <select id="image_position" name="image_position" class="form-input" data-stylehint-position-select>
                            @php $pos = old('image_position', $look->image_position ?: 'object-[50%_22%]'); @endphp
                            <option value="object-[50%_18%]" @selected($pos === 'object-[50%_18%]')>Atas (50% 18%)</option>
                            <option value="object-[50%_22%]" @selected($pos === 'object-[50%_22%]')>Standar Editorial (50% 22%)</option>
                            <option value="object-[50%_30%]" @selected($pos === 'object-[50%_30%]')>Tengah Atas (50% 30%)</option>
                            <option value="object-[50%_50%]" @selected($pos === 'object-[50%_50%]')>Tengah (50% 50%)</option>
                        </select>
                    </div>

                    <details class="text-[12px] text-stone" @if (old('image') || $errors->has('image')) open @endif>
                        <summary class="cursor-pointer font-medium hover:text-ink">Atau pilih preset / path gambar bawaan (opsional)</summary>
                        <div class="mt-2">
                            <label for="image" class="sr-only">Path Foto OOTD</label>
                            <input
                                id="image"
                                name="image"
                                value="{{ old('image', $look->image) }}"
                                list="stylehint-image-presets"
                                placeholder="images/lookbook.jpg"
                                class="form-input text-[12.5px]"
                                data-stylehint-image-input
                            >
                            <datalist id="stylehint-image-presets">
                                @foreach ($imagePresets as $presetPath => $presetLabel)
                                    <option value="{{ $presetPath }}">{{ $presetLabel }}</option>
                                @endforeach
                            </datalist>
                        </div>
                    </details>
                </div>
            </div>

            <label class="flex items-center gap-2 text-[13px] font-medium text-ink">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-ink" @checked(old('is_active', $look->is_active ?? true))>
                Tampilkan look ini di halaman StyleHint website
            </label>
        </div>

        <div class="space-y-4 lg:col-span-5">
            <div class="rounded-2xl border border-line bg-white p-5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-lg text-ink">Tag Produk pada OOTD</h2>
                        <p class="text-[12px] text-stone">Tentukan produk, warna (SKU), ukuran model, dan posisi pin (X% / Y%).</p>
                    </div>
                    <button
                        type="button"
                        data-add-stylehint-item
                        class="rounded-full border border-line bg-ecru px-3.5 py-1.5 text-[12px] font-semibold text-ink transition hover:border-ink"
                    >
                        + Tambah Item
                    </button>
                </div>

                <div class="mt-4 space-y-3" data-stylehint-items-container>
                    @foreach ($initialItems as $index => $item)
                        @php
                            $selectedSlug = $item['slug'] ?? '';
                            $selectedProduct = $products->firstWhere('slug', $selectedSlug) ?? $products->first();
                            $selectedVariants = $selectedProduct?->variants ?? collect();
                        @endphp
                        <div class="rounded-xl border border-line bg-paper/60 p-3.5" data-stylehint-item-row>
                            <div class="mb-2.5 flex items-center justify-between">
                                <span class="text-[11px] font-semibold uppercase tracking-label text-wine" data-item-label>Item #{{ $index + 1 }}</span>
                                <button type="button" data-remove-stylehint-item class="text-[11.5px] font-medium text-stone hover:text-wine">
                                    Hapus
                                </button>
                            </div>

                            <div class="grid gap-2.5 sm:grid-cols-2">
                                <div>
                                    <label class="form-label">Peran (Role)</label>
                                    <input
                                        name="items[{{ $index }}][role]"
                                        value="{{ $item['role'] ?? 'Atasan' }}"
                                        placeholder="Atasan / Bawahan / Tas"
                                        class="form-input !py-1.5 text-[12.5px]"
                                        required
                                    >
                                </div>
                                <div>
                                    <label class="form-label">Ukuran Model</label>
                                    <input
                                        name="items[{{ $index }}][model_size]"
                                        value="{{ $item['model_size'] ?? 'M' }}"
                                        placeholder="M / L / 30 / All Size"
                                        class="form-input !py-1.5 text-[12.5px]"
                                        required
                                    >
                                </div>
                            </div>

                            <div class="mt-2.5 grid gap-2.5 sm:grid-cols-2">
                                <div>
                                    <label class="form-label">Produk Katalog</label>
                                    <select
                                        name="items[{{ $index }}][slug]"
                                        class="form-input !py-1.5 text-[12.5px]"
                                        data-item-product-select
                                        required
                                    >
                                        @foreach ($products as $prod)
                                            <option value="{{ $prod->slug }}" @selected($selectedSlug === $prod->slug)>{{ $prod->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="form-label">Varian Warna (SKU)</label>
                                    <select
                                        name="items[{{ $index }}][sku]"
                                        class="form-input !py-1.5 text-[12.5px]"
                                        data-item-sku-select
                                        required
                                    >
                                        @foreach ($selectedVariants as $variant)
                                            <option value="{{ $variant->sku }}" @selected(($item['sku'] ?? '') === $variant->sku)>
                                                {{ $variant->color }} ({{ $variant->sku }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="mt-2.5 grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="form-label">Posisi X (%)</label>
                                    <input
                                        type="number"
                                        min="5"
                                        max="95"
                                        name="items[{{ $index }}][x]"
                                        value="{{ (int) ($item['x'] ?? 50) }}"
                                        class="form-input !py-1.5 text-[12.5px] tabular-nums"
                                        required
                                    >
                                </div>
                                <div>
                                    <label class="form-label">Posisi Y (%)</label>
                                    <input
                                        type="number"
                                        min="5"
                                        max="95"
                                        name="items[{{ $index }}][y]"
                                        value="{{ (int) ($item['y'] ?? 50) }}"
                                        class="form-input !py-1.5 text-[12.5px] tabular-nums"
                                        required
                                    >
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <button type="submit" class="btn-dark w-full">
                {{ $isEdit ? 'Simpan Perubahan StyleHint' : 'Simpan & Publikasikan StyleHint' }}
            </button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const productCatalog = @json($productOptions);
            const container = document.querySelector('[data-stylehint-items-container]');
            const addBtn = document.querySelector('[data-add-stylehint-item]');
            const fileInput = document.querySelector('[data-stylehint-image-file]');
            const fileNameEl = document.querySelector('[data-stylehint-image-file-name]');
            const pathInput = document.querySelector('[data-stylehint-image-input]');
            const posSelect = document.querySelector('[data-stylehint-position-select]');
            const previewImg = document.querySelector('[data-stylehint-preview-img]');
            const previewPins = document.querySelector('[data-stylehint-preview-pins]');
            const assetBase = @json(rtrim(asset(''), '/'));

            const renderPreviewPins = () => {
                if (!container || !previewPins) return;
                previewPins.innerHTML = '';
                container.querySelectorAll('[data-stylehint-item-row]').forEach((row, idx) => {
                    const xInput = row.querySelector('input[name*="[x]"]');
                    const yInput = row.querySelector('input[name*="[y]"]');
                    const x = Math.min(95, Math.max(5, parseInt(xInput?.value || '50', 10) || 50));
                    const y = Math.min(95, Math.max(5, parseInt(yInput?.value || '50', 10) || 50));
                    const pin = document.createElement('span');
                    pin.className = 'absolute flex h-5 w-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border border-paper bg-ink/85 text-[10px] font-bold text-paper shadow';
                    pin.style.left = `${x}%`;
                    pin.style.top = `${y}%`;
                    pin.textContent = String(idx + 1);
                    previewPins.appendChild(pin);
                });
            };

            if (fileInput && previewImg) {
                fileInput.addEventListener('change', () => {
                    const file = fileInput.files && fileInput.files[0];
                    if (!file) return;
                    previewImg.src = URL.createObjectURL(file);
                    if (fileNameEl) {
                        fileNameEl.textContent = `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
                    }
                });
            }

            if (pathInput && previewImg) {
                pathInput.addEventListener('change', () => {
                    if (fileInput && fileInput.files && fileInput.files.length > 0) return;
                    const val = pathInput.value.trim().replace(/^\/+/, '');
                    if (val !== '') {
                        previewImg.src = /^https?:\/\//.test(val) ? val : `${assetBase}/${val}`;
                    }
                });
            }

            if (posSelect && previewImg) {
                posSelect.addEventListener('change', () => {
                    previewImg.className = `h-full w-full object-cover ${posSelect.value || 'object-[50%_22%]'}`;
                });
            }

            if (!container || !addBtn) return;

            const reindexRows = () => {
                const rows = container.querySelectorAll('[data-stylehint-item-row]');
                rows.forEach((row, idx) => {
                    const label = row.querySelector('[data-item-label]');
                    if (label) label.textContent = `Item #${idx + 1}`;
                    row.querySelectorAll('input[name], select[name]').forEach((el) => {
                        el.name = el.name.replace(/items\[\d+\]/, `items[${idx}]`);
                    });
                });
                renderPreviewPins();
            };

            const bindRowEvents = (row) => {
                const prodSelect = row.querySelector('[data-item-product-select]');
                const skuSelect = row.querySelector('[data-item-sku-select]');
                const removeBtn = row.querySelector('[data-remove-stylehint-item]');

                row.querySelectorAll('input[name*="[x]"], input[name*="[y]"]').forEach((coordInput) => {
                    coordInput.addEventListener('input', renderPreviewPins);
                });

                if (prodSelect && skuSelect) {
                    prodSelect.addEventListener('change', () => {
                        const info = productCatalog[prodSelect.value];
                        skuSelect.innerHTML = '';
                        if (info && Array.isArray(info.variants)) {
                            info.variants.forEach((v) => {
                                const opt = document.createElement('option');
                                opt.value = v.sku;
                                opt.textContent = `${v.color} (${v.sku})`;
                                skuSelect.appendChild(opt);
                            });
                        }
                    });
                }

                if (removeBtn) {
                    removeBtn.addEventListener('click', () => {
                        if (container.querySelectorAll('[data-stylehint-item-row]').length <= 1) {
                            return;
                        }
                        row.remove();
                        reindexRows();
                    });
                }
            };

            container.querySelectorAll('[data-stylehint-item-row]').forEach(bindRowEvents);

            addBtn.addEventListener('click', () => {
                const firstRow = container.querySelector('[data-stylehint-item-row]');
                if (!firstRow) return;
                const clone = firstRow.cloneNode(true);
                clone.querySelectorAll('input').forEach((input) => {
                    if (input.name.includes('[x]') || input.name.includes('[y]')) {
                        input.value = '50';
                    } else if (input.name.includes('[role]')) {
                        input.value = 'Pelengkap';
                    }
                });
                container.appendChild(clone);
                bindRowEvents(clone);
                reindexRows();
            });
        });
    </script>
@endsection
