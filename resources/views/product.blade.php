@extends('layout')
@section('title', $product->name)
@section('body')
<h1>{{ $product->name }}</h1><p>{{ $product->description }}</p>
<p>৳{{ number_format($product->price_paisa/100,2) }} · স্টক {{ $product->stock }}</p>
@if($product->stock)
<form method="post" action="{{ url('/products/'.$product->slug.'/order') }}">@csrf
<h2>ক্যাশ অন ডেলিভারি</h2>
<label>পরিমাণ<input name="quantity" type="number" value="{{ old('quantity',1) }}" min="1" max="{{ min(100,$product->stock) }}" required></label>
<label>নাম<input name="customer" value="{{ old('customer') }}" required></label>
<label>মোবাইল<input type="tel" name="phone" value="{{ old('phone') }}" required></label>
<label>ঠিকানা<textarea name="address" required>{{ old('address') }}</textarea></label>
<button>অর্ডার দিন</button></form>@endif
@endsection
