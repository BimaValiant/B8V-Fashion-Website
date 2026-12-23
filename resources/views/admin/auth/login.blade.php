<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#141312">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <title>Masuk Admin — B&amp;V</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-ink p-5 font-sans text-ink antialiased">
        <div class="w-full max-w-md rounded-lg border border-paper/10 bg-white p-6 shadow-xl sm:p-8">
            <div class="flex items-center justify-between">
                <span class="font-display text-2xl tracking-[-0.04em] text-ink">
                    B<span class="text-wine">&amp;</span>V
                </span>
                <span class="rounded-sm bg-ecru px-2.5 py-1 text-[10px] font-semibold uppercase tracking-label text-ink">
                    Admin CMS
                </span>
            </div>

            <h1 class="mt-6 font-display text-[1.75rem] leading-none text-ink">Masuk ke Panel Admin</h1>
            <p class="mt-2 text-[13px] leading-relaxed text-stone">
                Gunakan akun administrator B&amp;V untuk mengelola produk, stok, pesanan, dan pengajuan retur.
            </p>

            <form action="{{ route('admin.login.attempt') }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="admin-email" class="form-label">Email admin</label>
                    <input
                        id="admin-email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="admin@bv.id"
                        autocomplete="email"
                        class="form-input"
                        required
                    >
                    @error('email')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="admin-password" class="form-label">Kata sandi</label>
                    <input
                        id="admin-password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        class="form-input"
                        required
                    >
                    @error('password')
                        <p class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-[12.5px] text-stone">
                    <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-ink">
                    Ingat sesi saya
                </label>

                <button type="submit" class="btn-dark w-full">
                    Masuk ke Admin
                </button>
            </form>

            <div class="mt-6 border-t border-line pt-4 text-center">
                <a href="{{ route('home') }}" class="text-[12.5px] font-medium text-stone hover:text-ink">
                    ← Kembali ke Website B&amp;V
                </a>
            </div>
        </div>
    </body>
</html>
