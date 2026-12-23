@extends('layouts.storefront')

@section('title', 'Masuk — B&V')
@section('meta_description', 'Masuk ke akun B&V untuk melanjutkan belanja dan menyimpan produk favoritmu.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="login-heading">
        <div class="mx-auto grid max-w-5xl overflow-hidden rounded-lg border border-line bg-white lg:grid-cols-2">
            <div class="relative hidden min-h-[560px] lg:block">
                <img
                    src="{{ asset('images/hero.jpg') }}"
                    alt="Model mengenakan coat burgundy B&V"
                    width="1200"
                    height="1500"
                    class="absolute inset-0 h-full w-full object-cover object-[50%_24%]"
                >
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/20 to-ink/10" aria-hidden="true"></div>
                <div class="absolute inset-x-0 bottom-0 p-10 text-paper">
                    <p class="text-[10.5px] font-semibold uppercase tracking-label text-paper/75">Akun B&amp;V</p>
                    <p class="mt-3 max-w-xs font-display text-[1.8rem] leading-[1.05] tracking-[-0.03em]">
                        Simpan favorit, checkout lebih cepat.
                    </p>
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-paper/75">
                        Masuk untuk melanjutkan belanja dan menyimpan produk pilihanmu.
                    </p>
                </div>
            </div>

            <div class="p-6 sm:p-10 lg:p-12">
                <p class="eyebrow">Masuk</p>
                <h1 id="login-heading" class="mt-2 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.4rem]">
                    Masuk ke Akun B&amp;V
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-stone">
                    Masukkan email dan kata sandi akun B&amp;V kamu.
                </p>

                @if ($errors->any())
                    <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3.5 text-[13px] font-medium text-wine">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 7.5V13M12 16.4v.1" stroke-linecap="round" />
                        </svg>
                        Periksa kembali email dan kata sandi yang dimasukkan.
                    </div>
                @endif

                <form action="{{ route('login.attempt') }}" method="POST" class="mt-7 space-y-5" novalidate>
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

                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="password" class="form-label mb-0">Kata sandi</label>
                            <a href="{{ route('password.request') }}" class="text-[12px] font-medium text-stone underline decoration-line underline-offset-4 transition-colors hover:text-wine">
                                Lupa kata sandi?
                            </a>
                        </div>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            required
                            class="form-input mt-2"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password')
                            <p id="password-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2.5 text-[13px] text-stone">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            class="h-4 w-4 rounded border-line text-ink accent-[var(--color-ink)] focus:outline-none"
                            @checked(old('remember'))
                        >
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn-dark w-full">
                        Masuk
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </form>

                <p class="mt-7 border-t border-line pt-5 text-center text-[13px] text-stone">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-semibold text-ink underline decoration-line underline-offset-4 transition-colors hover:text-wine">
                        Daftar sekarang
                    </a>
                </p>
            </div>
        </div>
    </section>
@endsection
