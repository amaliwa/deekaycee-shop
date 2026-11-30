@extends('layouts.storefront')
@section('content')
<section class="store-hero"><div><p class="store-eyebrow">GOUJI SHOPPING CENTRE · LILONGWE</p><h1>Find your <em>everyday</em> shine.</h1><p>Explore clothes, shoes, fragrances and more, then enquire on WhatsApp.</p><a class="store-button" href="#shop">Browse products</a></div><img src="{{ asset('brand/shop-front.webp') }}" alt="The Dee Kay Cee shop at Gouji Shopping Centre" fetchpriority="high"></section>
<section class="store-section" id="shop"><h2>Find your next favourite.</h2><div class="store-grid">
@forelse($products as $product)
    <article class="store-card"><a href="{{ route('storefront.product', $product->slug) }}"><div class="store-card-media">@if($product->images->first())<img loading="lazy" src="{{ Storage::disk('public')->url($product->images->first()->path) }}" alt="{{ $product->images->first()->alt_text ?? $product->name }}">@else<span>Photo coming soon</span>@endif<span class="stock-badge">{{ $product->available_stock > 0 ? 'In stock' : 'Out of stock' }}</span></div><h3>{{ $product->name }}</h3></a><p class="store-price">MWK {{ number_format($product->price_mwk) }}</p></article>
@empty <p>Our collection is being prepared. Please check back soon.</p> @endforelse
</div></section><section class="store-section" id="shipping"><h2>Shopping &amp; shipping</h2><p>Ask us about custom orders and delivery arrangements across Malawi.</p></section>
@endsection
