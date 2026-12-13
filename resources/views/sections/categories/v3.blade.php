@php $href = $section->link_url ?: route('shop'); @endphp
@if($categories->isNotEmpty())
<section class="nb-section">
  <div class="nb-section-head"><h2 class="nb-section-title">{{ $section->heading }}</h2><a class="nb-view-all" href="{{ $href }}">{{ $section->cta_label ?: 'সব দেখুন' }}</a></div>
  <div class="nb-cat-v3">
    @foreach($categories->take(3) as $cat)
      <a class="nb-cat-tile" href="{{ route('category', ['category' => $cat]) }}"><img src="{{ $categoryImages[$cat] ?? '/market/nibas-interior.webp' }}" alt="{{ $cat }}"><span>{{ $cat }}</span></a>
    @endforeach
  </div>
</section>
@endif
