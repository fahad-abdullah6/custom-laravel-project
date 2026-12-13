@php $href = $section->link_url ?: route('shop'); $items = collect($popular->isNotEmpty() ? $popular : $products)->take($section->limit ?? 3); @endphp
<section class="nb-section">
  <div class="nb-section-head"><h2 class="nb-section-title">{{ $section->heading }}</h2><a class="nb-view-all" href="{{ $href }}">{{ $section->cta_label ?: 'সব দেখুন' }}</a></div>
  <div class="nb-grid-3">
    @foreach($items as $item)
      <article class="nb-card">
        <a class="nb-card-media" href="{{ url('/products/'.$item->slug) }}">@if($item->image_url)<img loading="lazy" src="{{ $item->image_url }}" alt="{{ $item->name }}">@endif</a>
        <span class="nb-card-cat">{{ $item->category ?: 'পণ্য' }}</span>
        <h3 class="nb-card-title"><a href="{{ url('/products/'.$item->slug) }}">{{ $item->name }}</a></h3>
        <div class="nb-card-price"><strong>৳{{ number_format(($item->sale_price_paisa ?? $item->price_paisa) / 100, 2) }}</strong></div>
        <button type="button" class="nb-card-cta" data-add-cart data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-price="{{ ($item->sale_price_paisa ?? $item->price_paisa) / 100 }}" data-image="{{ $item->image_url ?? '' }}">+ কার্টে যোগ করুন</button>
      </article>
    @endforeach
  </div>
</section>
