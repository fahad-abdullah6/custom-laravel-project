@extends('layout')
@section('title', $product->name)
@section('body')
@if(session('payment_reference'))
<form method="post" action="{{ url('/payments/start/'.session('payment_reference')) }}">@csrf<button>SSLCommerz দিয়ে পেমেন্ট করুন</button></form>
@endif
<h1>{{ $product->name }}</h1><p>{{ $product->description }}</p>
<p>৳{{ number_format($product->price_paisa/100,2) }} · স্টক {{ $product->stock }}</p>
@if($product->stock)
<form method="post" action="{{ url('/products/'.$product->slug.'/order') }}">@csrf
<h2>অর্ডার করুন</h2>
@if(config('commerce.ssl_store') && config('commerce.ssl_password'))
<label>পেমেন্ট<select name="payment_method"><option value="cod">ক্যাশ অন ডেলিভারি</option><option value="online">SSLCommerz</option></select></label>
<label>অনলাইন পেমেন্টের ইমেইল<input type="email" name="email" value="{{ old('email') }}"></label>
<label>শহর<input name="city" value="{{ old('city') }}"></label>
@else<p>ক্যাশ অন ডেলিভারি</p>@endif
<label>পরিমাণ<input name="quantity" type="number" value="{{ old('quantity',1) }}" min="1" max="{{ min(100,$product->stock) }}" required></label>
<label>নাম<input name="customer" value="{{ old('customer') }}" required></label>
<label>মোবাইল<input type="tel" name="phone" value="{{ old('phone') }}" required></label>
<label>ঠিকানা<textarea name="address" required>{{ old('address') }}</textarea></label>
<button>অর্ডার দিন</button></form>@endif
@endsection
