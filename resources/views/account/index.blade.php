@extends('layouts.storefront')

@section('title', 'Akun Saya — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('account.partials.nav', ['active' => 'index'])

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <div class="relative overflow-hidden rounded-lg border border-paper/10 bg-ink p-6 text-paper sm:p-7" data-member-card>
                    <div class="flex items-center justify-between">
                        <p class="text-[10.5px] font-semibold uppercase tracking-label text-paper/65">B&amp;V Member</p>
                        <div class="flex items-center gap-1.5">
                            <span class="rounded-sm border border-paper/20 bg-paper/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-label text-paper/85">
                                {{ $user->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum Verifikasi' }}
                            </span>
                            <span class="rounded-sm border border-paper/20 bg-paper/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-label text-paper/85">
                                Aktif
                            </span>
                        </div>
                    </div>

                    <p class="mt-6 font-display text-2xl leading-tight">{{ $user->name }}</p>
                    <p class="mt-1 text-[12.5px] text-paper/70">{{ $user->email }}</p>

                    <div class="mt-8 flex items-end justify-between gap-3 border-t border-paper/10 pt-4">
                        <div>
                            <p class="text-[10px] uppercase tracking-label text-paper/55">Member ID</p>
                            <p class="mt-0.5 font-display text-lg tracking-wider tabular-nums" data-member-id>{{ $user->memberId() }}</p>
                        </div>
                        <p class="text-[11px] text-paper/60">Sejak {{ $user->created_at?->translatedFormat('M Y') }}</p>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3">
                    <div class="rounded-lg border border-line bg-white p-4">
                        <dt class="text-[10.5px] font-semibold uppercase tracking-label text-stone">Total pesanan</dt>
                        <dd class="mt-1 font-display text-xl tabular-nums" data-order-count>{{ $orderCount }}</dd>
                    </div>
                    <div class="rounded-lg border border-line bg-white p-4">
                        <dt class="text-[10.5px] font-semibold uppercase tracking-label text-stone">Total belanja</dt>
                        <dd class="mt-1 font-display text-xl tabular-nums">{{ \App\Support\Catalog::rupiah($totalSpend) }}</dd>
                    </div>
                </dl>

                @can('access-admin')
                    <a href="{{ route('admin.dashboard') }}" class="btn-dark mt-4 w-full">Buka Panel Admin</a>
                @endcan
            </div>

            <div class="space-y-6 lg:col-span-7">
                @unless ($user->hasVerifiedEmail())
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-wine/30 bg-wine/5 p-5" data-email-verification-banner>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-label text-wine">Email belum terverifikasi</p>
                            <p class="mt-1 text-[13px] leading-relaxed text-ink">
                                Verifikasi alamat email <span class="font-semibold">{{ $user->email }}</span> untuk keamanan akunmu.
                            </p>
                        </div>
                        <form action="{{ route('verification.send') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-dark">Kirim Ulang Verifikasi</button>
                        </form>
                    </div>
                @endunless

                <div class="rounded-lg border border-line bg-white p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-lg text-ink">Pesanan terbaru</h2>
                        <a href="{{ route('account.orders.index') }}" class="text-[12.5px] font-semibold text-wine hover:text-ink">Lihat semua</a>
                    </div>
                    <ul class="mt-3 divide-y divide-line/70 text-[13px]">
                        @forelse ($recentOrders as $order)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <a href="{{ route('account.orders.show', $order->order_number) }}" class="font-medium text-ink hover:text-wine">{{ $order->order_number }}</a>
                                <span class="text-stone">{{ $order->statusLabel() }}</span>
                                <span class="font-semibold tabular-nums">{{ \App\Support\Catalog::rupiah($order->total) }}</span>
                            </li>
                        @empty
                            <li class="py-3 text-stone">Belum ada pesanan. <a href="{{ route('catalog.index') }}" class="font-semibold text-wine">Mulai belanja</a></li>
                        @endforelse
                    </ul>
                </div>

                <div class="rounded-lg border border-line bg-white p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-display text-lg text-ink">Alamat utama</h2>
                        <a href="{{ route('account.addresses.index') }}" class="text-[12.5px] font-semibold text-wine hover:text-ink">Kelola</a>
                    </div>
                    @if ($defaultAddress)
                        <p class="mt-3 text-[13px] font-semibold text-ink">{{ $defaultAddress->label }} · {{ $defaultAddress->recipient_name }}</p>
                        <p class="mt-1 text-[13px] leading-relaxed text-stone">{{ $defaultAddress->address }}, {{ $defaultAddress->city }} {{ $defaultAddress->postal_code }}</p>
                    @else
                        <p class="mt-3 text-[13px] text-stone">Belum ada alamat tersimpan.</p>
                    @endif
                </div>

                <div class="grid gap-6 md:grid-cols-2">
                    <form action="{{ route('account.profile.update') }}" method="POST" class="rounded-lg border border-line bg-white p-5" data-profile-form novalidate>
                        @csrf
                        @method('PATCH')

                        <h2 class="font-display text-lg text-ink">Edit profil</h2>
                        <p class="mt-1 text-[12px] text-stone">Perbarui nama lengkap dan alamat email akunmu.</p>

                        <div class="mt-4 space-y-4">
                            <div>
                                <label for="profile-name" class="form-label">Nama lengkap</label>
                                <input
                                    id="profile-name"
                                    type="text"
                                    name="name"
                                    value="{{ old('name', $user->name) }}"
                                    autocomplete="name"
                                    required
                                    class="form-input"
                                    @error('name') aria-invalid="true" aria-describedby="profile-name-error" @enderror
                                >
                                @error('name')
                                    <p id="profile-name-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="profile-email" class="form-label">Email</label>
                                <input
                                    id="profile-email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email', $user->email) }}"
                                    autocomplete="email"
                                    inputmode="email"
                                    required
                                    class="form-input"
                                    @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror
                                >
                                @error('email')
                                    <p id="profile-email-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                                <p class="mt-1.5 text-[11.5px] text-stone">Mengubah email akan meminta verifikasi ulang ke alamat baru.</p>
                            </div>
                        </div>

                        <button type="submit" class="btn-dark mt-5 w-full">Simpan Profil</button>
                    </form>

                    <form action="{{ route('account.password.update') }}" method="POST" class="rounded-lg border border-line bg-white p-5" data-password-form novalidate>
                        @csrf
                        @method('PUT')

                        <h2 class="font-display text-lg text-ink">Ganti kata sandi</h2>
                        <p class="mt-1 text-[12px] text-stone">Gunakan minimal 8 karakter untuk menjaga keamanan akun.</p>

                        <div class="mt-4 space-y-4">
                            <div>
                                <label for="current-password" class="form-label">Kata sandi saat ini</label>
                                <input
                                    id="current-password"
                                    type="password"
                                    name="current_password"
                                    autocomplete="current-password"
                                    required
                                    class="form-input"
                                    @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
                                >
                                @error('current_password')
                                    <p id="current-password-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="new-password" class="form-label">Kata sandi baru</label>
                                <input
                                    id="new-password"
                                    type="password"
                                    name="password"
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                    required
                                    class="form-input"
                                    @error('password') aria-invalid="true" aria-describedby="new-password-error" @enderror
                                >
                                @error('password')
                                    <p id="new-password-error" class="mt-1.5 text-[12px] font-medium text-wine">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="new-password-confirmation" class="form-label">Ulangi kata sandi baru</label>
                                <input
                                    id="new-password-confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    autocomplete="new-password"
                                    required
                                    class="form-input"
                                >
                            </div>
                        </div>

                        <button type="submit" class="btn-dark mt-5 w-full">Perbarui Kata Sandi</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
