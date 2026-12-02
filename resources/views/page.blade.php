@extends('layout')
@section('title', $page->title)
@section('body')
<h1>{{ $page->title }}</h1>
@auth<a href="/dashboard/editor/?slug={{ $slug }}">Edit Page</a>@endauth
@include('sections')
@endsection
