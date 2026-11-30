<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dee Kay Cee Shopping & Shipping')</title>
    <meta name="description" content="@yield('description', 'Explore fashion, fragrance and accessories at Dee Kay Cee in Lilongwe, Malawi.')">
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    <script>try{document.documentElement.dataset.theme=localStorage.getItem('dkc-theme')||'light'}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="store-header"><a href="{{ route('storefront.index') }}" class="store-brand" aria-label="Dee Kay Cee home"><img class="brand-light" src="{{ asset('brand/horizontal-traced.svg') }}" alt="Dee Kay Cee Shopping and Shipping"><img class="brand-dark" src="{{ asset('brand/horizontal-traced-dark.svg') }}" alt=""></a><nav aria-label="Main navigation"><a href="{{ route('storefront.index') }}#shop">Shop</a><a href="{{ route('storefront.index') }}#new-in">New in</a><a href="{{ route('storefront.index') }}#about">Our story</a><a href="{{ route('storefront.index') }}#shipping">Shipping</a></nav><button type="button" class="theme-toggle" aria-label="Switch colour theme" aria-pressed="false"><span aria-hidden="true">◐</span></button></header>
    <main id="main-content">@yield('content')</main>
    <footer class="store-footer"><img src="{{ asset('brand/horizontal-traced-dark.svg') }}" alt="Dee Kay Cee Shopping and Shipping"><p>Gouji Shopping Centre · Shop 2A · Lilongwe, Malawi</p><a href="{{ url('/admin') }}">Owner portal</a></footer>
</body>
</html>
