<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#141312">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <title>@yield('title', 'B&V — Pakaian Harian')</title>
        <meta name="description" content="@yield('meta_description', 'B&V menghadirkan pakaian harian dengan potongan rapi, bahan nyaman, dan warna yang mudah dipadupadankan.')">

        <script>
            document.documentElement.classList.add('js');
        </script>

        <script type="application/json" id="product-search-index">@json(\App\Support\Catalog::searchIndex())</script>
        <script type="application/json" id="recently-viewed-slugs">@json(app(\App\Support\RecentlyViewed::class)->slugs())</script>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body id="top" class="min-h-screen bg-paper font-sans text-ink antialiased">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-ink focus:px-5 focus:py-3 focus:text-sm focus:font-medium focus:text-paper"
        >
            Lewati ke konten utama
        </a>

        @include('storefront.partials.header')
        @include('storefront.partials.mobile-menu')
        @include('storefront.partials.search')
        @include('storefront.partials.cart-drawer')

        <main id="main-content">
            @include('storefront.partials.flash')
            @yield('content')
        </main>

        @include('storefront.partials.footer')

        @if (request()->routeIs('home'))
            @include('storefront.partials.mobile-nav')
        @endif
    </body>
</html>
