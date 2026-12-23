@extends('layouts.storefront')

@section('title', 'Buku Alamat — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('account.partials.nav', ['active' => 'addresses'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">Buku alamat.</h1>

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="space-y-3 lg:col-span-7">
                @forelse ($addresses as $address)
                    <article class="rounded-2xl border bg-white p-4 sm:p-5 {{ $address->is_default ? 'border-ink' : 'border-line' }}" data-address-card="{{ $address->id }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display text-lg text-ink">{{ $address->label }}</h2>
                            @if ($address->is_default)
                                <span class="rounded-full bg-ink px-2.5 py-0.5 text-[10px] font-semibold uppercase tracking-label text-paper">Utama</span>
                            @endif
                        </div>
                        <p class="mt-2 text-[13px] font-semibold text-ink">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                        <p class="mt-1 text-[13px] leading-relaxed text-stone">{{ $address->address }}, {{ $address->city }} {{ $address->postal_code }}</p>

                        <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-line/70 pt-3 text-[12.5px] font-semibold">
                            <a href="{{ route('account.addresses.edit', $address) }}" class="text-wine hover:text-ink">Ubah</a>

                            @unless ($address->is_default)
                                <form action="{{ route('account.addresses.default', $address) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-ink hover:text-wine">Jadikan utama</button>
                                </form>
                            @endunless

                            <form action="{{ route('account.addresses.destroy', $address) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-stone hover:text-wine">Hapus</button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-line bg-white px-6 py-12 text-center text-[13px] text-stone">
                        Belum ada alamat tersimpan. Tambahkan alamat agar checkout lebih cepat.
                    </div>
                @endforelse
            </div>

            <form action="{{ route('account.addresses.store') }}" method="POST" class="rounded-2xl border border-line bg-white p-5 lg:col-span-5">
                @csrf
                <h2 class="font-display text-lg text-ink">Tambah alamat</h2>
                <p class="mb-4 mt-1 text-[12px] text-stone">{{ $addresses->count() }} dari {{ $maxAddresses }} alamat tersimpan.</p>
                @include('account.partials.address-fields')
                <button type="submit" class="btn-dark mt-5 w-full">Simpan Alamat</button>
            </form>
        </div>
    </section>
@endsection
