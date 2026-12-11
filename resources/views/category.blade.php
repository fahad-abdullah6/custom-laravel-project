@extends('layout')
@section('title', $activeCategory ? $activeCategory : 'সব পণ্য')
@section('body')
<div class="nb-store">
  @include('partials.header', ['categories' => $categories, 'activeCategory' => $activeCategory])

  <div style="background:#fff;border-bottom:1px solid var(--border);padding:16px 0;margin-bottom:22px">
    <div class="nb-container" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap">
      <h1 style="margin:0;font-size:clamp(20px,2.2vw,26px);font-weight:800">{{ $activeCategory ?: 'সব পণ্য (শপ)' }}</h1>
      <nav style="display:flex;gap:7px;font-size:13px;color:var(--ink-muted)">
        <a href="/">হোম</a><span>›</span><strong>{{ $activeCategory ?: 'সব পণ্য' }}</strong>
      </nav>
    </div>
  </div>

  <div class="nb-container nb-catalog-layout">
    <!-- Left Filter Sidebar -->
    <button type="button" class="nb-filter-toggle" data-filter-toggle aria-expanded="false" aria-controls="nbCatalogFilters" hidden>ফিল্টার করুন <span aria-hidden="true">☰</span></button>
    <aside id="nbCatalogFilters" class="nb-catalog-filters" style="background:#fff;border:1px solid var(--border);border-radius:18px;padding:18px;box-shadow:var(--shadow-xs)">
      <form method="get" action="{{ $activeCategory ? route('category', ['category' => $activeCategory]) : route('shop') }}" style="max-width:none;padding:0;border:0;margin:0;background:transparent">
        @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif

        <div style="padding-bottom:16px;margin-bottom:16px;border-bottom:1px solid var(--border)">
          <div style="font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:10px">ক্যাটাগরি</div>
          <div style="display:grid;gap:7px">
            <a href="{{ route('shop') }}" style="display:flex;justify-content:space-between;font-size:13.5px;font-weight:{{ !$activeCategory ? '700' : '500' }};color:{{ !$activeCategory ? 'var(--brand-hover)' : 'var(--ink-secondary)' }}">
              <span>সব পণ্য</span>
            </a>
            @foreach($categories as $cat)
              <a href="{{ route('category', ['category' => $cat]) }}" style="display:flex;justify-content:space-between;align-items:center;font-size:13.5px;font-weight:{{ $activeCategory === $cat ? '700' : '500' }};color:{{ $activeCategory === $cat ? 'var(--brand-hover)' : 'var(--ink-secondary)' }}">
                <span>{{ $cat }}</span>
                <span style="font-size:11px;background:var(--bg-subtle);padding:1px 7px;border-radius:999px;color:var(--ink-muted)">{{ $categoryCounts[$cat] ?? 0 }}</span>
              </a>
            @endforeach
          </div>
        </div>

        <div style="padding-bottom:16px;margin-bottom:16px;border-bottom:1px solid var(--border)">
          <div style="font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-bottom:10px">সর্বোচ্চ মূল্য</div>
          <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700;margin-bottom:6px">
            <span>৳০</span><span id="catPriceLabel" style="color:var(--brand-hover)">৳{{ number_format((float)$maxPrice) }}</span>
          </div>
          <input type="range" name="max_price" min="500" max="50000" step="500" value="{{ $maxPrice }}" style="width:100%;accent-color:var(--brand);padding:0;border:0" oninput="document.getElementById('catPriceLabel').textContent='৳'+Number(this.value).toLocaleString()">
        </div>

        <div style="margin-bottom:16px">
          <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;cursor:pointer">
            <input type="checkbox" name="in_stock" value="1" @checked(request('in_stock')) style="width:16px;height:16px;accent-color:var(--brand)">
            <span>শুধুমাত্র স্টকে আছে</span>
          </label>
        </div>

        <button type="submit" class="nb-btn-primary" style="width:100%;padding:10px">ফিল্টার প্রয়োগ করুন</button>
        <a href="{{ route('shop') }}" class="nb-btn-outline" style="width:100%;padding:9px;margin-top:8px">ফিল্টার রিসেট</a>
      </form>
    </aside>

    <!-- Right Product Grid -->
    <div class="nb-catalog-results">
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:12px 16px;background:#fff;border:1px solid var(--border);border-radius:14px;margin-bottom:16px">
        <form method="get" action="{{ url()->current() }}" style="display:flex;align-items:center;gap:10px;max-width:none;padding:0;border:0;margin:0;background:transparent">
          @foreach(request()->except('sort') as $k => $v)
            @if(is_scalar($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
          @endforeach
          <label for="sortSelect" style="font-size:13px;color:var(--ink-muted);margin:0">সাজান:</label>
          <select id="sortSelect" name="sort" onchange="this.form.submit()" style="padding:7px 12px;border-radius:9px;border:1px solid var(--border-strong);font-size:13px;font-weight:600">
            <option value="default" @selected($sort === 'default')>নতুন পণ্য</option>
            <option value="price-asc" @selected($sort === 'price-asc')>দাম: কম থেকে বেশি</option>
            <option value="price-desc" @selected($sort === 'price-desc')>দাম: বেশি থেকে কম</option>
          </select>
        </form>
        <span style="font-size:13px;font-weight:600;color:var(--ink-secondary)">মোট {{ $products->total() }}টি পণ্য</span>
      </div>

      <div style="--grid-cols:4">
        @include('product-grid', ['items' => $products])
      </div>

      @if($products->previousPageUrl() || $products->nextPageUrl())
        <div class="nb-pagination">
          @if($products->previousPageUrl())<a class="nb-btn-outline" href="{{ $products->previousPageUrl() }}">← পূর্ববর্তী</a>@endif
          @if($products->nextPageUrl())<a class="nb-btn-outline" href="{{ $products->nextPageUrl() }}">পরবর্তী →</a>@endif
        </div>
      @endif
    </div>
  </div>

  @include('partials.footer', ['categories' => $categories])
</div>
@endsection
