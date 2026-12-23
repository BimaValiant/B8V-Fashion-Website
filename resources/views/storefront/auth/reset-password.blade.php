@extends('layouts.storefront')

@section('title', 'Atur Ulang Kata Sandi — B&V')
@section('meta_description', 'Buat kata sandi baru untuk akun B&V kamu.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="reset-password-heading">
        <div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6 sm:p-10">
            <p class="eyebrow">Pemulihan Akun</p>
            <h1 id="reset-password-heading" class="mt-2 font-display text-[1.9rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.2rem]">
                Atur Ulang Kata Sandi
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-stone">
                Masukkan kata sandi baru untuk akunmu.
            </p>

            @if ($errors->any())
                <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3.5 text-[13px] font-medium text-wine">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7.5V13M12 16.4v.1" stroke-linecap="round" />
                    </svg>
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="mt-7 space-y-5" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $email) }}"
                        autocomplete="email"
                        inputmode="email"
                        placeholder="nama@email.com"
                        required
                        class="form-input"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="form-label">Kata sandi baru</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="new-password"
                        placeholder="Minimal 8 karakter"
                        required
                        autofocus
                        class="form-input"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p id="password-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="form-label">Ulangi kata sandi baru</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                        required
                        class="form-input"
                    >
                </div>

                <button type="submit" class="btn-dark w-full">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </div>
    </section>
@endsection
