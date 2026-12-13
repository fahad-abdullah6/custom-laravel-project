@php $href = $section->link_url ?: route('shop'); $items = collect($popular->isNotEmpty() ? $popular : $products)->take($section->limit ?? 4); @endphp
<section class="nb-section">
  <div class="nb-section-head"><h2 class="nb-section-title">{{ $section->heading }}</h2><a class="nb-view-all" href="{{ $href }}">{{ $section->cta_label ?: 'সব দেখুন' }}</a></div>
  <div class="nb-grid-4">
    @foreach($items as $item)
      <article class="nb-card">
        <a class="nb-card-media" href="{{ url('/products/'.$item->slug) }}">
          <span class="nb-rank-badge">#{{ $loop->iteration }}</span>
          @if($item->image_url)<img loading="lazy" src="{{ $item->image_url }}" alt="{{ $item->name }}">@endif
        </a>
        <span class="nb-card-cat">{{ $item->category ?: 'পণ্য' }}</span>
        <h3 class="nb-card-title"><a href="{{ url('/products/'.$item->slug) }}">{{ $item->name }}</a></h3>
        <div class="nb-card-price"><strong>৳{{ number_format(($item->sale_price_paisa ?? $item->price_paisa) / 100, 2) }}</strong></div>
        <a class="nb-card-cta" href="{{ url('/products/'.$item->slug) }}">পণ্য দেখুন →</a>
      </article>
    @endforeach
  </div>
</section>
