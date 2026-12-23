<nav aria-label="Navigasi admin" class="flex flex-wrap items-center gap-2">
    <span class="eyebrow mr-2">Admin B&amp;V</span>
    @foreach ([
        'dashboard' => ['Dashboard', route('admin.dashboard')],
        'products' => ['Produk & Stok', route('admin.products.index')],
        'orders' => ['Pesanan', route('admin.orders.index')],
    ] as $key => [$label, $url])
        <a href="{{ $url }}" class="filter-chip border border-line bg-white {{ $active === $key ? 'is-active' : '' }}">{{ $label }}</a>
    @endforeach
</nav>
