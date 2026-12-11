@php $href = $section->link_url ?: route('shop'); $img = $section->image_url ?: '/market/nibas-light.webp'; @endphp
<section class="nb-hero-section">
  <div class="nb-hero-v4">
    <img src="{{ $img }}" alt="{{ $section->heading }}">
    <div>
      <span class="nb-hero-pill">SIGNATURE LOOKBOOK</span>
      <h1>{{ $section->heading }}</h1>
      @if(!empty($section->body))<p>{{ $section->body }}</p>@endif
      <a class="nb-hero-cta" href="{{ $href }}">{{ $section->cta_label ?: 'শপ ঘুরে দেখুন →' }}</a>
    </div>
  </div>
</section>
