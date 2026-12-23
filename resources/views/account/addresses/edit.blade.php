@extends('layouts.storefront')

@section('title', 'Ubah Alamat — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('account.partials.nav', ['active' => 'addresses'])

        <h1 class="mt-6 font-display text-[2rem] leading-none text-ink sm:text-[2.5rem]">Ubah alamat.</h1>

        <form action="{{ route('account.addresses.update', $address) }}" method="POST" class="mt-6 max-w-2xl rounded-2xl border border-line bg-white p-5 sm:p-6">
            @csrf
            @method('PUT')
            @include('account.partials.address-fields')
            <div class="mt-5 flex gap-3">
                <a href="{{ route('account.addresses.index') }}" class="inline-flex min-h-11 items-center rounded-full border border-line px-5 text-[13px] font-medium text-ink hover:border-ink">Batal</a>
                <button type="submit" class="btn-dark flex-1">Simpan Perubahan</button>
            </div>
        </form>
    </section>
@endsection
