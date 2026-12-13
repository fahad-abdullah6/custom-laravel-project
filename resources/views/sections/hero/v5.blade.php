@php $href = $section->link_url ?: route('shop'); $img = $section->image_url ?: '/market/nibas-interior.webp'; @endphp
<section class="nb-hero-section">
  <div class="nb-hero-v5">
    <a class="nb-hero-v5-tile" href="{{ $href }}">
      <img src="{{ $img }}" alt="{{ $section->heading }}">
      <span class="nb-hero-pill">{{ $section->cta_label ?: 'FEATURED' }}</span>
      <h2 style="margin:6px 0;font-size:26px">{{ $section->heading }}</h2>
      @if(!empty($section->body))<p style="margin:0;opacity:.88;font-size:13.5px">{{ $section->body }}</p>@endif
    </a>
    <a class="nb-hero-v5-tile" href="{{ route('shop') }}"><img src="/market/seat.jpg" alt="আসবাব"><h3 style="margin:0;font-size:20px">আসবাব ↗</h3></a>
    <a class="nb-hero-v5-tile" href="{{ route('shop') }}"><img src="/market/light.jpg" alt="আলো"><h3 style="margin:0;font-size:20px">আলো ও ল্যাম্প ↗</h3></a>
  </div>
</section>
