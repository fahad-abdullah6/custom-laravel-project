@php $href = $section->link_url ?: route('shop'); $img = $section->image_url ?: '/market/nibas-interior.webp'; @endphp
<section class="nb-hero-section">
  <div class="nb-hero-v2">
    <img src="{{ $img }}" alt="{{ $section->heading }}">
    <div>
      <span class="nb-hero-pill">EDITORIAL EDIT</span>
      <h1>{{ $section->heading }}</h1>
      @if(!empty($section->body))<p>{{ $section->body }}</p>@endif
      <a class="nb-hero-cta" href="{{ $href }}">{{ $section->cta_label ?: 'এখনই কিনুন →' }}</a>
    </div>
  </div>
</section>
