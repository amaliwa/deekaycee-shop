@extends('layouts.storefront')
@section('title', $product->name . ' | Dee Kay Cee')
@section('description', $product->description ?: 'Explore this product at Dee Kay Cee in Lilongwe.')
@section('content')
<section class="store-section product-page"><a class="back-link" href="{{ route('storefront.index') }}#shop">← Back to shop</a><div class="product-layout">
<div class="gallery" aria-label="Product photos">@forelse($product->images as $image)<img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" @if(!$loop->first) loading="lazy" @endif>@empty <div class="gallery-empty">Photo coming soon</div> @endforelse</div>
<div class="product-copy"><div class="product-meta"><span class="store-eyebrow">{{ $product->category?->name }}</span><span class="stock-badge">{{ $product->available_stock > 0 ? 'In stock' : 'Out of stock' }}</span></div><h1>{{ $product->name }}</h1><p class="store-price">MWK {{ number_format($product->price_mwk) }}</p><p>{{ $product->description }}</p>
@if($product->tracks_variants && $product->variants->isNotEmpty())
<section class="variant-options" aria-labelledby="variant-title"><h2 id="variant-title">Available options</h2><p>Select an option to ask about it on WhatsApp.</p><ul>@foreach($product->variants as $variant)
@php($option = collect([$variant->colour, $variant->size])->filter(fn ($value) => filled($value))->implode(' · ') ?: 'Standard')
@php($swatch = \App\Models\OptionPreset::swatch($variant->colour))
<li><div><strong>@if($swatch)<span class="colour-swatch" style="background-color: {{ $swatch }}" aria-hidden="true"></span>@endif {{ $option }}</strong><span>{{ $variant->stock_quantity > 0 ? 'In stock' : 'Out of stock' }}</span></div><a href="https://wa.me/265888068487?text={{ urlencode('Hello Dee Kay Cee, I would like to enquire about '.$product->name.' ('.$option.').') }}" target="_blank" rel="noopener" aria-label="Enquire about {{ $option }} on WhatsApp">Enquire</a></li>
@endforeach</ul></section>
@endif
<a class="store-button" href="https://wa.me/265888068487?text={{ urlencode('Hello Dee Kay Cee, I would like to enquire about '.$product->name.'.') }}" target="_blank" rel="noopener">Enquire on WhatsApp</a></div></div></section>
@endsection
