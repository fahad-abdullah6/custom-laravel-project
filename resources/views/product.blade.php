@extends('layout')
@section('title', $product->seo_title ?: $product->name)
@push('styles')
  @if($product->seo_description)<meta name="description" content="{{ $product->seo_description }}">@endif
  <link rel="stylesheet" href="/product.css">
@endpush
@push('scripts')
  <script>
    if (window.fbq) fbq('track', 'ViewContent', {content_ids:[@json((string) $product->id)], content_type:'product', currency:'BDT', value:@json(($product->sale_price_paisa ?? $product->price_paisa) / 100)});
    if (window.ttq?.track) ttq.track('ViewContent', {content_id:@json((string) $product->id), currency:'BDT', value:@json(($product->sale_price_paisa ?? $product->price_paisa) / 100)});
  </script>
@endpush
@section('body')
@php
  $onePage = (bool) ($product->one_page_checkout ?? false);
  $unitPrice = ($product->sale_price_paisa ?? $product->price_paisa) / 100;
@endphp
<div class="nb-store">
  @include('partials.header', ['categories' => $categories ?? collect(), 'activeCategory' => $product->category])

  <div class="nb-container pdp-wrap">
    <!-- Breadcrumb -->
    <nav class="pd-crumb" aria-label="Breadcrumb">
      <a href="/">হোম</a><span>›</span>
      @if($product->category)
        <a href="{{ route('category', ['category' => $product->category]) }}">{{ $product->category }}</a><span>›</span>
      @endif
      <strong>{{ $product->name }}</strong>
    </nav>

    @if(session('payment_reference'))
      <form method="post" action="{{ url('/payments/start/'.session('payment_reference')) }}" style="margin-bottom:16px">
        @csrf
        <button class="nb-btn-primary">SSLCommerz দিয়ে পেমেন্ট সম্পন্ন করুন →</button>
      </form>
    @endif

    <!-- Main Product Panel -->
    <section class="pdp-card">
      <!-- Gallery -->
      <div class="pd-gallery-col">
        <div class="pd-stage" id="pdStage">
          @if($images)
            <img id="pd-main-photo" src="{{ $images[0] }}" alt="{{ $product->name }}">
          @else
            <div class="pd-missing">ছবি পাওয়া যায়নি</div>
          @endif
        </div>
        @if(count($images) > 1)
          <div class="pd-thumbs" aria-label="পণ্যের ছবি">
            @foreach($images as $image)
              <button type="button" class="pd-thumb {{ $loop->first ? 'active' : '' }}" data-photo="{{ $image }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                <img src="{{ $image }}" alt="{{ $product->name }}">
              </button>
            @endforeach
          </div>
        @endif
      </div>

      <!-- Buy Box -->
      <div class="pd-buy-col">
        <h1 class="pd-title">{{ $product->name }}</h1>
        <div class="pd-meta-row">
          <span>SKU: {{ $product->sku ?: 'NB-'.str_pad((string)$product->id, 4, '0', STR_PAD_LEFT) }}</span>
          <span class="pd-stock-pill {{ $product->stock ? '' : 'empty' }}">
            {{ $product->stock ? 'স্টকে আছে ('.$product->stock.'টি)' : 'স্টক শেষ' }}
          </span>
        </div>

        @if($variations->isNotEmpty())
          <nav aria-label="Product options" style="display:flex;gap:8px;flex-wrap:wrap;margin:16px 0">
            @foreach($variations as $variation)
              <a class="nb-btn-outline" href="{{ url('/products/'.$variation->slug) }}" @if($variation->id === $product->id) aria-current="true" style="border:2px solid #ff7618" @endif>
                {{ $variation->variation_label }} · ৳{{ number_format(($variation->sale_price_paisa ?? $variation->price_paisa)/100,2) }}
                @if(!$variation->stock) · Out of stock @endif
              </a>
            @endforeach
          </nav>
        @endif
        <div class="pd-price-box">
          <strong class="pd-price-now">৳{{ number_format($unitPrice, 2) }}</strong>
        </div>

        @if($product->stock)
          <div class="pd-qty-row">
            <div class="pd-qty-left">
              <label for="pdQty">পরিমাণ:</label>
              <div class="pd-stepper">
                <button type="button" id="pdQtyMinus" aria-label="কমান">−</button>
                <input id="pdQty" type="number" value="{{ old('quantity', 1) }}" min="1" max="{{ min(100, $product->stock) }}">
                <button type="button" id="pdQtyPlus" aria-label="বাড়ান">+</button>
              </div>
            </div>
            <div class="pd-live-total">মোট: <strong id="pdLiveTotal">৳{{ number_format($unitPrice, 2) }}</strong></div>
          </div>

          <div class="pd-cta-grid">
            <button type="button" class="pd-cta pd-cta-cart"
              data-add-cart
              data-id="{{ $product->id }}"
              data-name="{{ $product->name }}"
              data-price="{{ $unitPrice }}"
              data-image="{{ $images[0] ?? '' }}"
              data-url="{{ url('/products/'.$product->slug) }}">
              কার্টে যোগ করুন
            </button>
            <button type="button" class="pd-cta pd-cta-buy" id="pdBuyNowBtn" data-one-page="{{ $onePage ? '1' : '0' }}">
              এখনই কিনুন →
            </button>
            <a class="pd-cta pd-cta-wa" href="https://wa.me/?text={{ urlencode('আমি অর্ডার করতে চাই: '.$product->name.' - '.url('/products/'.$product->slug)) }}" target="_blank" rel="noopener">
              হোয়াটসঅ্যাপে অর্ডার
            </a>
            <a class="pd-cta pd-cta-call" href="tel:+8809612000000">
              কল করে অর্ডার করুন
            </a>
          </div>
        @endif

        <div class="pd-sub-meta">
          <div class="pd-brand-pill">ক্যাটাগরি: <strong>{{ $product->category ?: config('app.name') }}</strong></div>
          <button type="button" class="pd-wish-pill" data-wish-id="{{ $product->id }}">♡ উইশলিস্টে যোগ করুন</button>
        </div>

        <div class="pd-trust">
          <div>✓ ক্যাশ অন ডেলিভারি</div>
          <div>✓ ৭ দিনের সহজ রিটার্ন</div>
          <div>✓ সারা দেশে ডেলিভারি</div>
        </div>
      </div>
    </section>

    <!-- Description Card -->
    <section class="pd-tabs-card">
      <div class="pd-tab-head"><span class="active">পণ্যের বিবরণ</span></div>
      <div class="pd-desc-body">
        <p>{{ $product->description ?: $product->name }}</p>
      </div>
    </section>

    <!-- INLINE ONE-PAGE CHECKOUT (Rendered when product has one_page_checkout enabled) -->
    @if($product->stock && $onePage)
      <section class="pd-onepage" id="one-page-checkout">
        <div class="pd-onepage-card">
          <div class="pd-onepage-head">
            <span class="pd-onepage-pill">⚡ ওয়ান-পেজ কুইক অর্ডার</span>
            <h2>সরাসরি অর্ডার কনফার্ম করুন</h2>
            <p>নিচের তথ্যগুলো দিয়ে ঝামেলাহীনভাবে অর্ডার সম্পন্ন করুন</p>
          </div>
          @include('partials.quick-order-form', ['product' => $product, 'images' => $images, 'unitPrice' => $unitPrice, 'formId' => 'inline'])
        </div>
      </section>
    @endif

    <!-- Related Products -->
    @if($related->isNotEmpty())
      <section class="nb-section">
        <div class="nb-section-head">
          <h2 class="nb-section-title">সম্পর্কিত পণ্য</h2>
          <a class="nb-view-all" href="{{ route('shop') }}">আরও পণ্য →</a>
        </div>
        @include('product-grid', ['items' => $related])
      </section>
    @endif
  </div>

  <!-- CLEAN PREMIUM POPUP CHECKOUT MODAL (Used when one_page_checkout is OFF) -->
  @if($product->stock && ! $onePage)
    <div class="pd-modal-backdrop {{ $errors->any() ? 'open' : '' }}" id="pdCheckoutModal">
      <div class="pd-modal" role="dialog" aria-modal="true" aria-label="দ্রুত অর্ডার করুন">
        <div class="pd-modal-head">
          <h3>দ্রুত অর্ডার করুন</h3>
          <button type="button" class="pd-modal-close" id="pdModalClose">✕</button>
        </div>
        @include('partials.quick-order-form', ['product' => $product, 'images' => $images, 'unitPrice' => $unitPrice, 'formId' => 'popup'])
      </div>
    </div>
  @endif

  @include('partials.footer', ['categories' => $categories ?? collect()])
</div>
@endsection

@push('scripts')
<script>
(() => {
  const unitPrice = {{ json_encode($unitPrice) }};
  const maxStock = {{ (int) min(100, max(1, $product->stock)) }};
  const qtyInput = document.getElementById('pdQty');
  const stage = document.getElementById('pdStage');
  const mainPhoto = document.getElementById('pd-main-photo');
  let deliveryCharge = @json(config('commerce.inside_delivery', 7000) / 100);

  // Gallery thumbnails & zoom
  document.querySelectorAll('.pd-thumb').forEach(btn => {
    btn.addEventListener('click', () => {
      if (mainPhoto) mainPhoto.src = btn.dataset.photo;
      document.querySelectorAll('.pd-thumb').forEach(b => {
        b.classList.toggle('active', b === btn);
        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
      });
    });
  });
  stage?.addEventListener('click', () => stage.classList.toggle('zoomed'));

  const fmt = n => '৳' + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function syncTotals() {
    const qty = Math.min(maxStock, Math.max(1, parseInt(qtyInput?.value || '1', 10) || 1));
    if (qtyInput) qtyInput.value = qty;
    const sub = qty * unitPrice;
    const grand = sub + deliveryCharge;
    const live = document.getElementById('pdLiveTotal');
    if (live) live.textContent = fmt(sub);
    document.querySelectorAll('[data-qo-qty]').forEach(el => el.value = qty);
    document.querySelectorAll('[data-qo-qty-txt]').forEach(el => el.textContent = qty);
    document.querySelectorAll('[data-qo-sub-txt]').forEach(el => el.textContent = fmt(sub));
    document.querySelectorAll('[data-qo-grand-txt]').forEach(el => el.textContent = fmt(grand));
  }

  document.getElementById('pdQtyMinus')?.addEventListener('click', () => { qtyInput.value = Math.max(1, Number(qtyInput.value) - 1); syncTotals(); });
  document.getElementById('pdQtyPlus')?.addEventListener('click', () => { qtyInput.value = Math.min(maxStock, Number(qtyInput.value) + 1); syncTotals(); });
  qtyInput?.addEventListener('input', syncTotals);

  // Delivery area buttons inside Quick Order Form
  document.querySelectorAll('[data-qo-area]').forEach(btn => {
    btn.addEventListener('click', () => {
      const val = btn.dataset.qoArea;
      deliveryCharge = val === 'inside' ? @json(config('commerce.inside_delivery', 7000) / 100) : @json(config('commerce.outside_delivery', 13000) / 100);
      document.querySelectorAll('[data-qo-area]').forEach(b => b.classList.toggle('selected', b.dataset.qoArea === val));
      document.querySelectorAll('[data-qo-area-input]').forEach(inp => inp.value = val);
      syncTotals();
    });
  });

  // Buy Now button behavior: Scroll to Inline One-Page Checkout OR Open Clean Popup Modal
  const buyBtn = document.getElementById('pdBuyNowBtn');
  const modal = document.getElementById('pdCheckoutModal');
  buyBtn?.addEventListener('click', () => {
    if (buyBtn.dataset.onePage === '1') {
      const sec = document.getElementById('one-page-checkout');
      sec?.scrollIntoView({ behavior: 'smooth', block: 'start' });
      setTimeout(() => sec?.querySelector('input[name="customer"]')?.focus({ preventScroll: true }), 450);
    } else if (modal) {
      modal.classList.add('open');
      setTimeout(() => modal.querySelector('input[name="customer"]')?.focus(), 160);
    }
  });
  document.getElementById('pdModalClose')?.addEventListener('click', () => modal?.classList.remove('open'));
  modal?.addEventListener('click', e => { if (e.target === modal) modal.classList.remove('open'); });

  syncTotals();
})();
</script>
@endpush
