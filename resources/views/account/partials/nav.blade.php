<nav aria-label="Navigasi akun" class="flex flex-wrap items-center gap-2">
    <span class="eyebrow mr-2">Akun Saya</span>
    @foreach ([
        'index' => ['Ringkasan', route('account.index')],
        'orders' => ['Pesanan', route('account.orders.index')],
        'addresses' => ['Alamat', route('account.addresses.index')],
    ] as $key => [$label, $url])
        <a href="{{ $url }}" class="filter-chip border border-line bg-white {{ $active === $key ? 'is-active' : '' }}">{{ $label }}</a>
    @endforeach
</nav>
