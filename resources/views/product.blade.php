@extends('layout')
@section('title', $product->name)
@section('body')
<link rel="stylesheet" href="/product.css"><div class="pdp">
<nav class="pd-crumb"><a href="/">স্টোর</a> / @if($product->category)<a href="{{ url('/').'?'.http_build_query(['category'=>$product->category]) }}">{{ $product->category }}</a> / @endif {{ $product->name }}</nav>
@if(session('payment_reference'))
<form method="post" action="{{ url('/payments/start/'.session('payment_reference')) }}">@csrf<button>SSLCommerz দিয়ে পেমেন্ট করুন</button></form>
@endif
<div class="pd-panel"><div class="pd-visual">@if($images)<img id="pd-main-photo" class="pd-image" src="{{ $images[0] }}" alt="{{ $product->name }}">
@if(count($images)>1)<div class="pd-gallery" aria-label="পণ্যের ছবি">@foreach($images as $image)<button type="button" aria-label="ছবি {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true':'false' }}" data-photo="{{ $image }}"><img src="{{ $image }}" alt=""></button>@endforeach</div>
@endif@else<div class="pd-image pd-missing">ছবি পাওয়া যায়নি</div>@endif</div>
<div class="pd-info"><span class="pd-stock {{ $product->stock ? '' : 'empty' }}">{{ $product->stock ? '● স্টকে আছে' : 'স্টক শেষ' }}</span>
<h1>{{ $product->name }}</h1><div class="pd-meta">{{ $product->category }} · পণ্য #{{ $product->id }}</div>
<strong class="pd-price">৳{{ number_format($product->price_paisa/100,2) }}</strong><p>মজুত {{ $product->stock }}টি</p>
@if($product->stock)
<form class="pd-buy" method="post" action="{{ url('/products/'.$product->slug.'/order') }}">@csrf
<div class="pd-qty"><label for="qty">পরিমাণ</label><button type="button" data-step="-1" aria-label="পরিমাণ কমান" hidden>−</button><input id="qty" name="quantity" type="number" value="{{ old('quantity',1) }}" min="1" max="{{ min(100,$product->stock) }}" required><button type="button" data-step="1" aria-label="পরিমাণ বাড়ান" hidden>+</button></div>
<p aria-live="polite" id="quantity-total" data-price="{{ $product->price_paisa }}"></p>
<details @if($errors->any()) open @endif><summary>অর্ডার করুন</summary>
@if(config('commerce.ssl_store') && config('commerce.ssl_password'))
<label>পেমেন্ট<select name="payment_method"><option value="cod">ক্যাশ অন ডেলিভারি</option><option value="online" @selected(old('payment_method') === 'online')>SSLCommerz</option></select></label>
<label>অনলাইন পেমেন্টের ইমেইল<input type="email" name="email" value="{{ old('email') }}"></label>
<label>শহর<input name="city" value="{{ old('city') }}"></label>
@else<p>ক্যাশ অন ডেলিভারি</p>@endif
<label>নাম<input name="customer" value="{{ old('customer') }}" required></label>
<label>মোবাইল<input type="tel" name="phone" value="{{ old('phone') }}" required></label>
<label>ঠিকানা<textarea name="address" required>{{ old('address') }}</textarea></label>
<button class="pd-primary">অর্ডার দিন</button></details></form>@endif
</div></div><details class="pd-notes" open><summary>পণ্যের বিবরণ</summary><p>{{ $product->description ?: $product->name }}</p></details>
@if($related->isNotEmpty())<h2>আরও পছন্দ হতে পারে</h2><div class="pd-related">@foreach($related as $item)<a href="{{ url('/products/'.$item->slug) }}">@if($item->image_url)<img loading="lazy" src="{{ $item->image_url }}" alt="">@endif<strong>{{ $item->name }}</strong>৳{{ number_format($item->price_paisa/100,2) }}</a>@endforeach</div>@endif</div>
<script defer src="/product-gallery.js"></script>
@endsection
