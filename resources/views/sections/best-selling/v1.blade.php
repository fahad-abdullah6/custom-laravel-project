@php $href = $section->link_url ?: route('shop'); $items = collect($popular->isNotEmpty() ? $popular : $products)->take($section->limit ?? 4); @endphp
<section class="nb-section">
  <div class="nb-section-head"><h2 class="nb-section-title">{{ $section->heading }}</h2><a class="nb-view-all" href="{{ $href }}">{{ $section->cta_label ?: 'সব দেখুন' }}</a></div>
  <div class="nb-deals-grid">
    @foreach($items as $deal)
      <article class="nb-deal-card">
        <span class="nb-deal-ribbon">হট পিক</span>
        <a class="nb-deal-img" href="{{ url('/products/'.$deal->slug) }}">@if($deal->image_url)<img src="{{ $deal->image_url }}" alt="{{ $deal->name }}">@endif</a>
        <div class="nb-deal-info">
          <h3><a href="{{ url('/products/'.$deal->slug) }}">{{ $deal->name }}</a></h3>
          <div class="nb-price-row"><span class="nb-price-now">৳{{ number_format(($deal->sale_price_paisa ?? $deal->price_paisa) / 100, 2) }}</span></div>
          <div class="nb-deal-btns">
            @if($deal->stock)<button type="button" class="nb-btn-outline" data-add-cart data-id="{{ $deal->id }}" data-name="{{ $deal->name }}" data-price="{{ ($deal->sale_price_paisa ?? $deal->price_paisa) / 100 }}" data-image="{{ $deal->image_url ?? '' }}">কার্টে যোগ করুন</button>@endif
            <a class="nb-btn-primary" href="{{ url('/products/'.$deal->slug) }}">অর্ডার করুন</a>
          </div>
        </div>
      </article>
    @endforeach
  </div>
</section>
