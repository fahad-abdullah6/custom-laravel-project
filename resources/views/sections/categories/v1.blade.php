@php $href = $section->link_url ?: route('shop'); @endphp
@if($categories->isNotEmpty())
<section class="nb-section">
  <div class="nb-section-head centered"><h2 class="nb-section-title">{{ $section->heading }}</h2><a class="nb-view-all" href="{{ $href }}">{{ $section->cta_label ?: 'সব দেখুন' }}</a></div>
  <div class="nb-cat-wrap">
    <button type="button" class="nb-carousel-btn prev" data-cat-scroll="-1" aria-label="পূর্ববর্তী">‹</button>
    <div class="nb-cat-track">
      @foreach($categories as $cat)
        <a class="nb-cat-card" href="{{ route('category', ['category' => $cat]) }}">
          <div class="nb-cat-thumb"><img src="{{ $categoryImages[$cat] ?? '/market/seat.jpg' }}" alt="{{ $cat }}"></div>
          <span>{{ $cat }}</span>
        </a>
      @endforeach
    </div>
    <button type="button" class="nb-carousel-btn next" data-cat-scroll="1" aria-label="পরবর্তী">›</button>
  </div>
</section>
@endif
