@extends('layout')
@section('title', $page->title)
@section('body')
<div class="nb-store">
  @include('partials.header', ['categories' => $categories])
  <div class="nb-container nb-landing-content">
    @auth<a class="nb-view-all" href="/dashboard/editor/?slug={{ $slug }}">পেজ এডিট করুন</a>@endauth
    @include('sections')
  </div>
  @include('partials.footer', ['categories' => $categories])
</div>
@endsection
