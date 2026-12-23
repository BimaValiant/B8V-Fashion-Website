@extends('layouts.storefront')

@section('title', 'Daftar — B&V')
@section('meta_description', 'Buat akun B&V untuk menyimpan favorit dan checkout lebih cepat.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="register-heading">
        <div class="mx-auto grid max-w-5xl overflow-hidden rounded-3xl border border-line bg-white lg:grid-cols-2">
            <div class="relative hidden min-h-[600px] lg:block">
                <img
                    src="{{ asset('images/lookbook.jpg') }}"
                    alt="Lookbook B&V"
                    width="1200"
                    height="1500"
                    class="absolute inset-0 h-full w-full object-cover object-[50%_20%]"
                >
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/20 to-ink/10" aria-hidden="true"></div>
                <div class="absolute inset-x-0 bottom-0 p-10 text-paper">
                    <p class="text-[10.5px] font-semibold uppercase tracking-label text-paper/75">Akun B&amp;V</p>
                    <p class="mt-3 max-w-xs font-display text-[1.8rem] leading-[1.05] tracking-[-0.03em]">
                        Jadikan belanja lebih personal.
                    </p>
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-paper/75">
                        Buat akun untuk menyimpan daftar favorit dan mempercepat proses checkout.
                    </p>
                </div>
            </div>

            <div class="p-6 sm:p-10 lg:p-12">
                <p class="eyebrow">Daftar</p>
                <h1 id="register-heading" class="mt-2.5 font-display text-[2rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.4rem]">
                    Buat akun baru.
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-stone">
                    Isi data berikut untuk mulai berbelanja di B&amp;V.
                </p>

                @if ($errors->any())
                    <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-xl border border-wine/25 bg-wine/5 px-4 py-3.5 text-[13px] font-medium text-wine">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M12 7.5V13M12 16.4v.1" stroke-linecap="round" />
                        </svg>
                        Mohon lengkapi data yang ditandai di bawah ini.
                    </div>
                @endif

                <form action="{{ route('register.store') }}" method="POST" class="mt-7 space-y-5" novalidate>
                    @csrf

                    <div>
                        <label for="name" class="form-label">Nama lengkap</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name') }}"
                            autocomplete="name"
                            placeholder="Nama kamu"
                            required
                            autofocus
                            class="form-input"
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                        >
                        @error('name')
                            <p id="name-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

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
                            class="form-input"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                        >
                        @error('email')
                            <p id="email-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="form-label">Kata sandi</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            required
                            class="form-input"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password')
                            <p id="password-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="form-label">Ulangi kata sandi</label>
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
                        Buat Akun
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </form>

                <p class="mt-7 border-t border-line pt-5 text-center text-[13px] text-stone">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-semibold text-ink underline decoration-line underline-offset-4 transition-colors hover:text-wine">
                        Masuk di sini
                    </a>
                </p>
            </div>
        </div>
    </section>
@endsection
