@extends('layouts.admin')

@section('title', 'Restock Email — Admin B&V')
@section('page_title', 'Notifikasi Restock')
@section('breadcrumb', 'Pengingat Stok Habis Pelanggan')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-[1.9rem] leading-none text-ink sm:text-[2.25rem]">Notifikasi restock.</h1>
            <p class="mt-2 text-[13px] text-stone">
                Daftar email pelanggan yang menunggu pengingat restock dari halaman produk. Notifikasi dikirim otomatis saat stok ditambah dan dijadwalkan berkala; saat ini ada <strong class="text-ink">{{ $pendingCount }}</strong> antrean pending.
            </p>
        </div>

        <form action="{{ route('admin.restock.dispatch') }}" method="POST">
            @csrf
            <button type="submit" class="btn-dark px-5 py-2.5 text-[13px]">
                Kirim Email untuk Stok Tersedia
            </button>
        </form>
    </div>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-line bg-white shadow-[0_2px_10px_-4px_rgba(20,19,18,0.05)]">
        <table class="w-full text-left text-[13px]">
            <thead>
                <tr class="border-b border-line bg-paper/60 text-[11px] uppercase tracking-label text-stone">
                    <th class="px-5 py-3.5">Email Pelanggan</th>
                    <th class="px-5 py-3.5">Produk &amp; Varian</th>
                    <th class="px-5 py-3.5">Stok Sekarang</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Tanggal Daftar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line/70">
                @forelse ($alerts as $row)
                    @php
                        $alert = $row['alert'];
                        $stock = $row['current_stock'];
                    @endphp
                    <tr class="transition hover:bg-paper/45">
                        <td class="px-5 py-3.5 font-medium text-ink">{{ $alert->email }}</td>
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-ink">{{ $row['product_name'] }}</p>
                            <p class="text-[11.5px] text-stone">{{ $alert->color }} · Ukuran {{ $alert->size }} · {{ $alert->sku }}</p>
                        </td>
                        <td class="px-5 py-3.5 tabular-nums">
                            <span class="rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold {{ $stock > 0 ? 'bg-ink text-paper' : 'bg-wine/10 text-wine' }}">
                                {{ $stock }} pcs
                            </span>
                        </td>
                        <td class="px-5 py-3.5">
                            @if ($alert->notified_at)
                                <span class="rounded-full bg-ecru px-2.5 py-0.5 text-[11px] font-semibold text-stone">
                                    Terkirim {{ $alert->notified_at->format('d M Y') }}
                                </span>
                            @else
                                <span class="rounded-full bg-wine/10 px-2.5 py-0.5 text-[11px] font-semibold text-wine">
                                    Menunggu Restock
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-stone tabular-nums">{{ $alert->created_at?->format('d M Y, H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-stone">Belum ada permintaan notifikasi restock.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $alerts->links() }}</div>
@endsection
