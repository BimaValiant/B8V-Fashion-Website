@extends('layouts.storefront')

@section('title', 'Lupa Kata Sandi — B&V')
@section('meta_description', 'Minta tautan untuk mengatur ulang kata sandi akun B&V kamu.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="forgot-password-heading">
        <div class="mx-auto max-w-md rounded-lg border border-line bg-white p-6 sm:p-10">
            <p class="eyebrow">Pemulihan Akun</p>
            <h1 id="forgot-password-heading" class="mt-2 font-display text-[1.9rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.2rem]">
                Lupa Kata Sandi?
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-stone">
                Masukkan email akun B&amp;V kamu. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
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

            <form action="{{ route('password.email') }}" method="POST" class="mt-7 space-y-5" novalidate>
                @csrf

                <div>
                    <label for="email" class="form-label">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        inputmode="email"
                        placeholder="nama@email.com"
                        required
                        autofocus
                        class="form-input"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-dark w-full">
                    Kirim Tautan Atur Ulang
                </button>
            </form>

            <p class="mt-7 border-t border-line pt-5 text-center text-[13px] text-stone">
                Ingat kata sandimu?
                <a href="{{ route('login') }}" class="font-semibold text-ink underline decoration-line underline-offset-4 transition-colors hover:text-wine">
                    Kembali ke halaman masuk
                </a>
            </p>
        </div>
    </section>
@endsection
