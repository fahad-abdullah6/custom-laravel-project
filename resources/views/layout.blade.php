<!doctype html>
<html lang="bn">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title') · {{ config('app.name') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/shop.css">
  <link rel="stylesheet" href="/sections.css">
  <link rel="stylesheet" href="/market.css?v=121bebb">
  <link rel="stylesheet" href="/typography.css">
  <link rel="stylesheet" href="/page-layouts.css">
  @stack('styles')
</head>
@php
  $layoutPage = match (true) {
    request()->is('products/*') => 'product',
    request()->is('category/*') => 'category',
    request()->is('shop') => 'shop',
    request()->is('cart') => 'cart',
    request()->is('checkout') => 'checkout',
    default => 'home',
  };
  $layoutStyle = config('store.'.$layoutPage.'_layout', 'classic') ?: 'classic';
@endphp
<body class="store-page-{{ $layoutPage }} store-layout-{{ $layoutStyle }}">
  <header><a href="/">{{ config('app.name') }}</a><a href="/admin">ড্যাশবোর্ড</a></header>
  <main>
    @if(session('message'))
      <div class="nb-flash" role="status" style="max-width:1260px;margin:12px auto;padding:12px 18px;border-radius:12px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-weight:600">{{ session('message') }}</div>
    @endif
    @if($errors->any())
      <ul role="alert" style="max-width:1260px;margin:12px auto;padding:12px 24px;border-radius:12px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-weight:600">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
      </ul>
    @endif
    @yield('body')
  </main>
  <script defer src="/storefront-ui.js"></script>
  @if(config('commerce.tracking_mode') !== 'demo' && config('commerce.meta_pixel_id'))
    <script>
      !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
      n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
      n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
      t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
      (window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
      fbq('init', @json(config('commerce.meta_pixel_id')));
      fbq('track', 'PageView');
    </script>
  @endif
  @if(config('commerce.tracking_mode') !== 'demo' && config('commerce.tiktok_pixel_id'))
    <script>
      window.ttq = window.ttq || [];
      ttq.methods = ['page','track'];
      ttq.methods.forEach(method => { ttq[method] = function(){ ttq.push([method].concat([].slice.call(arguments))); }; });
      const ttScript = document.createElement('script');
      ttScript.async = true;
      ttScript.src = 'https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=' + encodeURIComponent(@json(config('commerce.tiktok_pixel_id'))) + '&lib=ttq';
      document.head.appendChild(ttScript);
      ttq.page();
    </script>
  @endif
  @stack('scripts')
</body>
</html>
