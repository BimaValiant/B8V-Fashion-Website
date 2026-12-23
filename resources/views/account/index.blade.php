@extends('layouts.storefront')

@section('title', 'Akun Saya — B&V')

@section('content')
    <section class="site-container py-10 sm:py-14">
        @include('account.partials.nav', ['active' => 'index'])

        <div class="mt-6 grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <div class="relative overflow-hidden rounded-3xl bg-ink p-6 text-paper shadow-xl" data-member-card>
                    <p class="text-[10.5px] font-semibold uppercase tracking-label text-paper/60">B&amp;V Member</p>
                    <p class="mt-6 font-display text-2xl leading-tight">{{ $user->name }}</p>
                    <p class="mt-1 text-[12.5px] text-paper/70">{{ $user->email }}</p>
                    <div class="mt-8 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-[10px] uppercase tracking-label text-paper/55">Member ID</p>
                            <p class="mt-0.5 font-display text-lg tracking-wider tabular-nums" data-member-id>{{ $user->memberId() }}</p>
                        </div>
                        <p class="text-[11px] text-paper/60">Sejak {{ $user->created_at?->translatedFormat('M Y') }}</p>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-line bg-white p-4">
                        <dt class="text-[10.5px] font-semibold uppercase tracking-label text-stone">Total pesanan</dt>
                        <dd class="mt-1 font-display text-xl tabular-nums" data-order-count>{{ $orderCount }}</dd>
                    </div>
                    <div class="rounded-2xl border border-line bg-white p-4">
                        <dt class="text-[10.5px] font-semibold uppercase tracking-label text-stone">Total belanja</dt>
                        <dd class="mt-1 font-display text-xl tabular-nums">{{ \App\Support\Catalog::rupiah($totalSpend) }}</dd>
                    </div>
                </dl>

                @can('access-admin')
                    <a href="{{ route('admin.dashboard') }}" class="btn-dark mt-4 w-full">Buka Panel Admin</a>
                @endcan
            </div>

            <div class="space-y-6 lg:col-span-7">
                <div class="rounded-2xl border border-line bg-white p-5">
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

                <div class="rounded-2xl border border-line bg-white p-5">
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
            </div>
        </div>
    </section>
@endsection
