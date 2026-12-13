@extends('layout')
@section('title', 'স্টোরফ্রন্ট')
@section('body')
<div class="nb-store">
  @include('partials.header', ['categories' => $categories])

  <div class="nb-container">
    @unless(request()->filled('q') || request()->filled('category'))
      @if($home)
        @include('sections', ['page' => $home])
      @else
        @php
          $lightingUrl = $categories->contains('আলো') ? route('category', ['category' => 'আলো']) : route('shop');
        @endphp
        <!-- Hero Bento -->
        <section class="nb-hero-section">
          <div class="nb-hero-bento">
            <div class="nb-hero-slider" data-nb-slider>
              <div class="nb-slide active">
                <img class="nb-slide-bg" src="/market/nibas-interior.webp" alt="ঘরের প্রিয় কোণ">
                <div class="nb-slide-content">
                  <span class="nb-hero-pill">THE HOME EDIT · নতুন কালেকশন</span>
                  <h1>ঘরের প্রিয় কোণ সাজান নতুন রূপে</h1>
                  <p>হ্যান্ডপিকড লাউঞ্জ চেয়ার, ওয়ার্ম ল্যাম্প ও আধুনিক হোম ডেকোর — সারা বাংলাদেশে দ্রুত ক্যাশ অন ডেলিভারি।</p>
                  <a class="nb-hero-cta" href="#catalog">কালেকশন দেখুন →</a>
                </div>
              </div>
              <div class="nb-slide">
                <img class="nb-slide-bg" src="/market/nibas-light.webp" alt="সন্ধ্যার নরম আলো">
                <div class="nb-slide-content">
                  <span class="nb-hero-pill">THE LIGHT EDIT · স্পেশাল কালেকশন</span>
                  <h1>সন্ধ্যার নরম আলোয় প্রশান্তির ছোঁয়া</h1>
                  <p>টেবিল ল্যাম্প ও ক্লাসিক লণ্ঠন কালেকশন — প্রতিটি ঘরের জন্য নিখুঁত ডিজাইন।</p>
                  <a class="nb-hero-cta" href="{{ $lightingUrl }}">আলোর কালেকশন দেখুন →</a>
                </div>
              </div>
              <div class="nb-hero-dots">
                <button type="button" class="nb-hero-dot active" aria-label="স্লাইড ১"></button>
                <button type="button" class="nb-hero-dot" aria-label="স্লাইড ২"></button>
              </div>
            </div>

            <a class="nb-hero-side" href="{{ $lightingUrl }}">
              <img src="/market/nibas-light.webp" alt="আলোর কালেকশন">
              <span class="nb-side-tag">COLLECTION</span>
              <div class="nb-side-bottom">
                <div>
                  <h2>{{ $categories->contains('আলো') ? 'আলোর কালেকশন' : 'নতুন কালেকশন' }}</h2>
                  <p>স্টুডিও টেবিল ল্যাম্প ও ডেকোর</p>
                </div>
                <span class="nb-circle-arrow" aria-hidden="true">↗</span>
              </div>
            </a>
          </div>
        </section>
      @endif

      <!-- Featured Categories Carousel -->
      @if($categories->isNotEmpty())
        <section class="nb-section">
          <div class="nb-section-head centered">
            <h2 class="nb-section-title">জনপ্রিয় ক্যাটাগরি</h2>
          </div>
          <div class="nb-cat-wrap">
            <button type="button" class="nb-carousel-btn prev" data-cat-scroll="-1" aria-label="পূর্ববর্তী">‹</button>
            <div class="nb-cat-track">
              @foreach($categories as $category)
                <a class="nb-cat-card" href="{{ route('category', ['category' => $category]) }}">
                  <div class="nb-cat-thumb">
                    <img src="{{ $categoryImages[$category] ?? '/market/seat.jpg' }}" alt="{{ $category }}">
                  </div>
                  <span>{{ $category }}</span>
                </a>
              @endforeach
            </div>
            <button type="button" class="nb-carousel-btn next" data-cat-scroll="1" aria-label="পরবর্তী">›</button>
          </div>
        </section>
      @endif

      <!-- 2x2 Featured Horizontal Deals -->
      @if($products->count() >= 2)
        <section class="nb-section" style="padding-top:6px">
          <div class="nb-deals-grid">
            @foreach($products->take(4) as $deal)
              <article class="nb-deal-card">
                <span class="nb-deal-ribbon">হট পিক</span>
                <a class="nb-deal-img" href="{{ url('/products/'.$deal->slug) }}">
                  @if($deal->image_url)
                    <img src="{{ $deal->image_url }}" alt="{{ $deal->name }}">
                  @endif
                </a>
                <div class="nb-deal-info">
                  <h3><a href="{{ url('/products/'.$deal->slug) }}">{{ $deal->name }}</a></h3>
                  <div class="nb-price-row">
                    <span class="nb-price-now">৳{{ number_format(($deal->sale_price_paisa ?? $deal->price_paisa) / 100, 2) }}</span>
                  </div>
                  <div class="nb-deal-btns">
                    @if($deal->stock)
                      <button type="button" class="nb-btn-outline"
                        data-add-cart
                        data-id="{{ $deal->id }}"
                        data-name="{{ $deal->name }}"
                        data-price="{{ ($deal->sale_price_paisa ?? $deal->price_paisa) / 100 }}"
                        data-image="{{ $deal->image_url ?? '' }}"
                        data-url="{{ url('/products/'.$deal->slug) }}">কার্টে যোগ করুন</button>
                    @endif
                    <a class="nb-btn-primary" href="{{ url('/products/'.$deal->slug) }}">অর্ডার করুন</a>
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        </section>
      @endif
    @endunless

    @auth
      <div style="margin:12px 0"><a class="nb-view-all" href="/dashboard/editor/?slug=home">Edit Page</a></div>
    @endauth

    <!-- Main Product Shelf -->
    <section id="catalog" class="nb-section">
      <div class="nb-section-head">
        <h2 class="nb-section-title">{{ request()->filled('q') || request()->filled('category') ? 'সার্চ ও ক্যাটাগরির ফলাফল' : 'নতুন এসেছে' }}</h2>
        <a class="nb-view-all" href="{{ route('shop') }}">সব দেখুন</a>
      </div>
      @include('product-grid', ['items' => $products])

      @if($products->previousPageUrl() || $products->nextPageUrl())
        <div class="nb-pagination">
          @if($products->previousPageUrl())<a class="nb-btn-outline" href="{{ $products->previousPageUrl() }}">← পূর্ববর্তী</a>@endif
          @if($products->nextPageUrl())<a class="nb-btn-outline" href="{{ $products->nextPageUrl() }}">পরবর্তী →</a>@endif
        </div>
      @endif
    </section>

    <!-- Best Sellers -->
    @if($popular->isNotEmpty() && !request()->filled('q') && !request()->filled('category'))
      <section class="nb-section">
        <div class="nb-section-head">
          <h2 class="nb-section-title">বেশি বিক্রি হয়েছে</h2>
          <a class="nb-view-all" href="{{ route('shop') }}">সব দেখুন</a>
        </div>
        @include('product-grid', ['items' => $popular])
      </section>
    @endif

    @unless(request()->filled('q') || request()->filled('category'))
      <!-- Mid Editorial Promo Banner -->
      <section class="nb-section">
        <div class="nb-mid-banner">
          <div class="nb-mid-copy">
            <small>SIGNATURE EDIT</small>
            <h2>একই ছাদের নিচে ঘরের সম্পূর্ণ আভিজাত্য</h2>
            <p>শতভাগ অরিজিনাল কোয়ালিটি, ৭ দিনের সহজ রিপ্লেসমেন্ট এবং সারা বাংলাদেশে দ্রুত ডেলিভারি।</p>
            <a class="nb-btn-primary" style="padding:11px 22px;border-radius:999px" href="{{ route('shop') }}">সব পণ্য ঘুরে দেখুন →</a>
          </div>
          <div class="nb-mid-visual">
            <img src="/market/nibas-interior.webp" alt="সিগনেচার কালেকশন">
          </div>
        </div>
      </section>
    @endunless
  </div>

  @include('partials.footer', ['categories' => $categories])
</div>
@endsection
