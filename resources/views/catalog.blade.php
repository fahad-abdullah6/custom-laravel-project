@extends('layout')
@section('title', 'পণ্য')
@section('body')
@if($home)
@include('sections', ['page' => $home])
@endif
@auth<a href="/dashboard/editor/?slug=home">Edit Page</a>@endauth
<h1>পণ্যসমূহ</h1><div class="grid">@forelse($products as $product)
<article><h2><a href="{{ url('/products/'.$product->slug) }}">{{ $product->name }}</a></h2>
<p>৳{{ number_format($product->price_paisa/100,2) }}</p></article>
@empty<p>এখনো কোনো পণ্য প্রকাশিত হয়নি।</p>@endforelse</div>
@if($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">পূর্ববর্তী</a>@endif
@if($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">পরবর্তী</a>@endif
@endsection
