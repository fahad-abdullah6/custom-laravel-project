@php $href = $section->link_url ?: route('shop'); $img = $section->image_url ?: '/market/seat.jpg'; @endphp
<section class="nb-hero-section">
  <div class="nb-hero-v3">
    <div class="nb-hero-v3-copy">
      <small style="color:var(--brand-hover);font-weight:800;letter-spacing:.1em;text-transform:uppercase">NEW ARRIVAL</small>
      <h1>{{ $section->heading }}</h1>
      @if(!empty($section->body))<p>{{ $section->body }}</p>@endif
      <div><a class="nb-hero-cta" href="{{ $href }}">{{ $section->cta_label ?: 'কালেকশন দেখুন →' }}</a></div>
    </div>
    <div class="nb-hero-v3-img"><img src="{{ $img }}" alt="{{ $section->heading }}"></div>
  </div>
</section>
