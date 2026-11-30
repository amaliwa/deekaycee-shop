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
    <div class="page-loader" data-page-loader role="status" aria-live="polite" hidden>
        <img class="page-loader-light" src="{{ asset('brand/loader-burgundy.svg') }}" alt="">
        <img class="page-loader-dark" src="{{ asset('brand/loader-light.svg') }}" alt="">
        <span>Loading</span>
    </div>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="store-header">
        <a href="{{ route('storefront.index') }}" class="store-brand" aria-label="Dee Kay Cee home"><img class="brand-light" src="{{ asset('brand/horizontal-traced.svg') }}" alt="Dee Kay Cee Shopping and Shipping"><img class="brand-dark" src="{{ asset('brand/horizontal-traced-dark.svg') }}" alt=""></a>
        <nav aria-label="Main navigation"><a href="{{ route('storefront.index') }}#shop" data-en="Shop" data-ny="Sitolosi">Shop</a><a href="{{ route('storefront.index') }}#new-in" data-en="New in" data-ny="Zatsopano">New in</a><a href="{{ route('storefront.index') }}#about" data-en="Our story" data-ny="Nkhani yathu">Our story</a><a href="{{ route('storefront.index') }}#shipping" data-en="Shipping" data-ny="Kutumiza">Shipping</a></nav>
        <div class="store-header-actions">
            <div class="language-switch" role="group" aria-label="Language">
                <button type="button" class="language-option is-active" data-language="en" aria-label="English" aria-pressed="true"><span class="language-flag flag-gb" aria-hidden="true"></span><span class="language-short">ENG</span><span class="language-full">English</span></button>
                <button type="button" class="language-option" data-language="ny" aria-label="Chichewa" aria-pressed="false"><span class="language-flag flag-mw" aria-hidden="true"></span><span class="language-short">CHI</span><span class="language-full">Chichewa</span></button>
            </div>
            <button type="button" class="theme-toggle" aria-label="Switch colour theme" aria-pressed="false"><i data-lucide="moon" aria-hidden="true"></i></button>
        </div>
    </header>
    <p class="language-notice" data-language-notice role="status" hidden>Chichewa translation is in progress; some content remains in English.</p>
    <main id="main-content">@yield('content')</main>
    <footer class="store-footer"><img src="{{ asset('brand/horizontal-traced-dark.svg') }}" alt="Dee Kay Cee Shopping and Shipping"><p>Gouji Shopping Centre · Shop 2A · Lilongwe, Malawi</p><a href="{{ url('/admin') }}">Owner portal</a></footer>
</body>
</html>
