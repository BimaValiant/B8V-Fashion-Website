@extends('layouts.storefront')

@section('title', 'Kelola '.$product->name.' — Admin B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('admin.partials.nav', ['active' => 'products'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">{{ $product->name }}</h1>

        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3 text-[13px] font-medium text-wine">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.products.update', $product) }}" method="POST" class="mt-6 grid gap-6 lg:grid-cols-12">
            @csrf
            @method('PUT')

            <div class="space-y-4 rounded-2xl border border-line bg-white p-5 lg:col-span-7">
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
                        <h2 class="text-[13px] font-semibold text-ink">{{ $variant->color }} <span class="font-normal text-stone">· {{ $variant->sku }}</span></h2>
                        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4">
                            @foreach ($product->sizes as $size)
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
    </section>
@endsection
