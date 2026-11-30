@extends('layouts.storefront')

@section('content')
<section class="store-hero" id="new-in">
    <div>
        <p class="store-eyebrow">GOUJI SHOPPING CENTRE · LILONGWE</p>
        <h1>Find your <em>everyday</em> shine.</h1>
        <p data-en="Clothes, shoes, cosmetics, perfumes and accessories—curated for your everyday. Explore online, check availability and enquire before you visit our shop." data-ny="Zovala, nsapato, zodzikongoletsera, mafuta onunkhira ndi zinthu zina—zosankhidwa kwa inu. Yang'anani pa intaneti, onani zomwe zilipo ndi kutifunsa musanabwere ku shopu.">Clothes, shoes, cosmetics, perfumes and accessories—curated for your everyday. Explore online, check availability and enquire before you visit our shop.</p>
        <a class="store-button" href="#shop">Browse products</a>
    </div>
    <figure class="store-hero-photo"><img src="{{ asset('brand/shop-front.webp') }}" alt="The Dee Kay Cee shop at Gouji Shopping Centre" fetchpriority="high"><figcaption>SHOP 2A · GOUJI SHOPPING CENTRE</figcaption></figure>
</section>

<section class="store-benefits" aria-label="Store benefits">
    <span><i data-lucide="check" aria-hidden="true"></i> Real-time availability</span>
    <span><i data-lucide="sparkles" aria-hidden="true"></i> Personal service</span>
    <span><i data-lucide="message-circle" aria-hidden="true"></i> Easy WhatsApp enquiry</span>
    <span><i data-lucide="truck" aria-hidden="true"></i> Malawi-wide delivery</span>
</section>

<section class="store-section" id="shop" aria-labelledby="shop-heading">
    <div class="shop-heading">
        <div><p class="store-eyebrow">THE EDIT</p><h2 id="shop-heading">Find your next favourite.</h2></div>
        <p>Browse the current collection, then ask us to reserve or confirm your size.</p>
    </div>
    @if($products->isNotEmpty())
        <div class="shop-controls" data-shop-controls>
            <label class="shop-search">
                <i data-lucide="search" aria-hidden="true"></i>
                <span class="sr-only">Search products</span>
                <input type="search" data-shop-search placeholder="Search dresses, boots..." autocomplete="off">
            </label>
            <div class="shop-filters" role="group" aria-label="Filter products by category">
                <button type="button" class="shop-filter is-active" data-category="all" aria-pressed="true">All</button>
                @foreach($products->pluck('category')->filter()->unique('id')->sortBy('name') as $category)
                    <button type="button" class="shop-filter" data-category="{{ $category->id }}" aria-pressed="false">{{ $category->name }}</button>
                @endforeach
            </div>
        </div>
        <div class="store-grid" data-shop-grid>
            @foreach($products as $product)
                <article class="store-card" data-product-card data-category="{{ $product->category_id }}" data-search="{{ mb_strtolower($product->name.' '.($product->category?->name ?? '').' '.($product->description ?? '')) }}">
                    <a href="{{ route('storefront.product', $product->slug) }}">
                        <div class="store-card-media">
                            @if($product->images->first())
                                <img loading="lazy" src="{{ Storage::disk('public')->url($product->images->first()->path) }}" alt="{{ $product->images->first()->alt_text ?? $product->name }}">
                            @else
                                <span>Photo coming soon</span>
                            @endif
                            <span class="stock-badge">{{ $product->available_stock > 0 ? 'In stock' : 'Out of stock' }}</span>
                        </div>
                        <h3>{{ $product->name }}</h3>
                    </a>
                    <p class="store-price">MWK {{ number_format($product->price_mwk) }}</p>
                </article>
            @endforeach
        </div>
        <p class="shop-empty" data-shop-empty role="status" hidden>No products match your search. Try another search or category.</p>
    @else
        <p class="shop-empty">Our collection is being prepared. Please check back soon.</p>
    @endif
</section>

<section class="shipping-section" id="shipping" aria-labelledby="shipping-heading">
    <div class="shipping-intro">
        <p class="store-eyebrow">DKC SHOPPING &amp; SHIPPING</p>
        <h2 id="shipping-heading">Bring your next order home.</h2>
        <p>Need something from China? We help you place custom orders, arrange delivery to Malawi and keep the process clear from enquiry to arrival.</p>
        <a class="shipping-cta" href="https://wa.me/265888068487?text={{ urlencode('Hello Dee Kay Cee, I would like to ask about shipping from China.') }}" target="_blank" rel="noopener">Ask about shipping</a>
    </div>
    <div class="shipping-panel">
        <div class="shipping-panel-heading"><span>HOW IT WORKS</span><span class="shipping-badge">Malawi-wide</span></div>
        <div class="shipping-step"><span class="shipping-icon"><i data-lucide="monitor" aria-hidden="true"></i></span><div><strong>Tell us what you need</strong><p>Share the item, quantity and preferred finish.</p></div></div>
        <div class="shipping-step"><span class="shipping-icon"><i data-lucide="wallet-cards" aria-hidden="true"></i></span><div><strong>Choose your payment</strong><p class="payment-label">Payment methods</p><ul class="payment-methods"><li><i data-lucide="landmark" aria-hidden="true"></i>Bank transfer</li><li><i data-lucide="smartphone" aria-hidden="true"></i>Mobile money</li></ul></div></div>
        <div class="shipping-step"><span class="shipping-icon"><i data-lucide="truck" aria-hidden="true"></i></span><div><strong>We arrange delivery</strong><p>We deliver anywhere within Malawi upon arrangement.</p></div></div>
        <p class="shipping-foot">Ask us for updates on your order.</p>
    </div>
</section>
<section class="store-section store-story" id="about">
    <div><p class="store-eyebrow">THE DEE KAY CEE WAY</p><h2>Come for the look.<br><em>Stay for the feeling.</em></h2></div>
    <p>We believe shopping should feel personal. Find us at Gouji Shopping Centre, Shop 2A, Area 49, Lilongwe. For delivery or product questions, message us on WhatsApp.</p>
</section>
@endsection
