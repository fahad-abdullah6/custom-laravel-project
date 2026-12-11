<header class="nb-header-wrap">
  <div class="nb-container nb-topbar">
    <a class="nb-logo" href="/">
      <div class="nb-logo-mark">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
      </div>
      <div class="nb-logo-text">
        <strong>{{ config('app.name') }}<span>.</span></strong>
        <small>Living Store</small>
      </div>
    </a>

    <div class="nb-search-wrap">
      <form class="nb-search" method="get" action="{{ route('shop') }}">
        <input name="q" type="search" aria-label="পণ্য খুঁজুন" placeholder="কোন পণ্যটি খুঁজছেন?" value="{{ request('q') }}">
        <button class="nb-search-btn" type="submit" aria-label="খুঁজুন">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        </button>
      </form>
    </div>

    <div class="nb-actions">
      <a class="nb-action-btn" href="{{ route('shop') }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
        <span>শপ</span>
      </a>
      <a class="nb-action-btn" href="/admin">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span>ড্যাশবোর্ড</span>
      </a>
      <button type="button" class="nb-action-btn" data-open-cart>
        <span class="nb-badge-dot" data-cart-count>0</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
        <span>কার্ট</span>
      </button>
    </div>
  </div>

  <nav class="nb-nav-bar" aria-label="ক্যাটাগরি নেভিগেশন">
    <div class="nb-container nb-nav-list">
      <a class="nb-nav-link offer" href="{{ route('shop') }}"><span class="nb-dot"></span>সব পণ্য</a>
      @foreach(($categories ?? collect()) as $category)
        <a class="nb-nav-link {{ (isset($activeCategory) && $activeCategory === $category) ? 'active' : '' }}" href="{{ route('category', ['category' => $category]) }}">{{ $category }}</a>
      @endforeach
    </div>
  </nav>
</header>

<!-- Floating Sticky Cart Tab & Slide-Over Drawer -->
<button type="button" class="nb-float-cart" data-open-cart>
  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
  <span><b data-cart-count>0</b> টি</span>
  <span data-cart-total-mini style="background:rgba(0,0,0,.18);padding:2px 6px;border-radius:6px;margin-top:2px">৳০</span>
</button>

<div class="nb-drawer-backdrop" data-nb-backdrop></div>
<aside class="nb-drawer" data-nb-drawer aria-label="শপিং কার্ট">
  <div class="nb-drawer-head">
    <h3>আপনার কার্ট (<span data-cart-count>0</span>)</h3>
    <button type="button" class="nb-btn-outline" style="padding:5px 10px" data-close-cart>✕</button>
  </div>
  <div class="nb-drawer-body" data-nb-cart-items></div>
  <div class="nb-drawer-foot">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
      <span style="font-size:14px;color:var(--ink-secondary);font-weight:600">মোট মূল্য</span>
      <strong data-nb-cart-total style="font-size:20px;font-weight:800;color:var(--brand-hover)">৳০</strong>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1.3fr;gap:8px">
      <a href="{{ route('cart') }}" class="nb-btn-outline" style="padding:11px">কার্ট দেখুন</a>
      <a href="{{ route('checkout') }}" class="nb-btn-primary" style="padding:11px">চেকআউট →</a>
    </div>
  </div>
</aside>
