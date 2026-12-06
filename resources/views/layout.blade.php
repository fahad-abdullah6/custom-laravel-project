<!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') · {{ config('app.name') }}</title><link rel="stylesheet" href="/shop.css"><link rel="stylesheet" href="/sections.css"><link rel="stylesheet" href="/market.css"><link rel="stylesheet" href="/typography.css"/></head>
<body><header><a href="/">{{ config('app.name') }}</a><a href="/admin">ড্যাশবোর্ড</a></header><main>
@if(session('message'))<p role="status">{{ session('message') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
@yield('body')</main></body></html>
