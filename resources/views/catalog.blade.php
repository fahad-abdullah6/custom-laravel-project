@extends('layout')
@section('title', 'পণ্য')
@section('body')
<div class="market">
<div class="mk-head"><a class="mk-brand" href="/">{{ config('app.name') }}<span>.</span></a>
<form class="mk-search" method="get" action="/"><input name="q" aria-label="পণ্য খুঁজুন" placeholder="কোন পণ্যটি খুঁজছেন?" value="{{ request('q') }}"><button>খুঁজুন</button></form>
<a href="/admin">ড্যাশবোর্ড</a></div>
<nav class="mk-nav"><a href="/#catalog">সব পণ্য</a>@foreach($categories as $category)<a href="{{ url('/').'?'.http_build_query(['category'=>$category]) }}#catalog">{{ $category }}</a>@endforeach</nav>
<div class="mk-inner">
@unless(request()->filled('q') || request()->filled('category'))
@if($home) @include('sections',['page'=>$home]) @else
@php
$lightingUrl = $categories->contains('আলো') ? url('/').'?'.http_build_query(['category'=>'আলো']).'#catalog' : '#catalog';
$slides = [
    ['image'=>'/market/nibas-interior.webp','title'=>'ঘরের প্রিয় কোণ','caption'=>'THE HOME EDIT','label'=>'ঘর','href'=>'#catalog','alt'=>'ঘরের কালেকশন'],
    ['image'=>'/market/nibas-light.webp','title'=>'সন্ধ্যার নরম আলো','caption'=>'THE LIGHT EDIT','label'=>'আলো','href'=>$lightingUrl,'alt'=>'আলোকসজ্জার কালেকশন'],
];
@endphp
<div class="mk-promos"><div data-collection-slides="{{ json_encode($slides, JSON_UNESCAPED_UNICODE) }}">
<div class="mk-hero campaign"><div><small>THE HOME EDIT</small><h1>ঘরের প্রিয় কোণ</h1><a href="#catalog">কালেকশন দেখুন ↗</a></div><img src="/market/nibas-interior.webp" alt="ভেলভেট চেয়ার"></div>
</div><script defer src="/collection-hero.js"></script>
<a class="mk-side lighting" href="{{ $categories->contains('আলো') ? url('/').'?'.http_build_query(['category'=>'আলো']).'#catalog' : '#catalog' }}"><img src="/market/nibas-light.webp" alt="টেবিল ল্যাম্প"><span><small>COLLECTION</small>{{ $categories->contains('আলো') ? 'আলোর কালেকশন' : 'নতুন কালেকশন' }}</span><i aria-hidden="true">↗</i></a></div>@endif
<div class="mk-benefits"><div>ক্যাশ অন ডেলিভারি</div><div>স্টক দেখে কেনাকাটা</div><div>টাকায় মূল্য</div><div>অর্ডার রেফারেন্স</div></div>
@if($categories->isNotEmpty())<section class="mk-categories"><h2>ক্যাটাগরি বেছে নিন</h2><div>@foreach($categories as $category)<a href="{{ url('/').'?'.http_build_query(['category'=>$category]) }}#catalog">{{ $category }}</a>@endforeach</div></section>@endif
@endunless
@auth<a href="/dashboard/editor/?slug=home">Edit Page</a>@endauth
<section id="catalog" class="mk-shelf"><h2>{{ request()->filled('q') || request()->filled('category') ? 'সার্চ ও ক্যাটাগরির ফলাফল' : 'নতুন এসেছে' }}</h2>
@include('product-grid',['items'=>$products])
@if($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">পূর্ববর্তী</a>@endif
@if($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">পরবর্তী</a>@endif</section>
@if($popular->isNotEmpty() && !request()->filled('q') && !request()->filled('category'))<section class="mk-shelf"><h2>বেশি বিক্রি হয়েছে</h2>@include('product-grid',['items'=>$popular])</section>@endif
</div><footer class="mk-footer"><b>{{ config('app.name') }}</b><a href="#catalog">সব পণ্য</a><a href="/admin">স্টোর ড্যাশবোর্ড</a><small>ছবি © Wayfair / Eric Chadwick · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></small></footer></div>
@endsection
