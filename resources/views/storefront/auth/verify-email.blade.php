@extends('layouts.storefront')

@section('title', 'Verifikasi Email — B&V')
@section('meta_description', 'Verifikasi alamat email akun B&V kamu.')

@section('content')
    <section class="site-container py-10 sm:py-14" aria-labelledby="verify-email-heading">
        <div class="mx-auto max-w-lg rounded-lg border border-line bg-white p-6 sm:p-10">
            <p class="eyebrow">Verifikasi Email</p>
            <h1 id="verify-email-heading" class="mt-2 font-display text-[1.9rem] leading-[1.02] tracking-[-0.03em] text-ink sm:text-[2.2rem]">
                Verifikasi Alamat Emailmu
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-stone">
                Kami telah mengirimkan tautan verifikasi ke <strong class="font-semibold text-ink">{{ auth()->user()->email }}</strong>.
                Silakan cek kotak masuk atau folder spam, lalu klik tautan tersebut untuk mengaktifkan verifikasi akun.
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-3">
                <form action="{{ route('verification.send') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-dark">
                        Kirim Ulang Email Verifikasi
                    </button>
                </form>

                <a href="{{ route('account.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-line px-5 text-[13px] font-semibold text-ink transition hover:border-ink">
                    Ke Akun Saya
                </a>
            </div>
        </div>
    </section>
@endsection
