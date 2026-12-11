@php $href = $section->link_url ?: route('shop'); $items = collect($popular->isNotEmpty() ? $popular : $products)->take($section->limit ?? 5); @endphp
<section class="nb-section">
  <div class="nb-section-head"><h2 class="nb-section-title">{{ $section->heading }}</h2><a class="nb-view-all" href="{{ $href }}">{{ $section->cta_label ?: 'সব দেখুন' }}</a></div>
  @include('product-grid', ['items' => $items])
</section>
