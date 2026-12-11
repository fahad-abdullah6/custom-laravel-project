@php $href = $section->link_url ?: route('shop'); $img = $section->image_url ?: '/market/nibas-interior.webp'; @endphp
<section class="nb-hero-section">
  <div class="nb-hero-bento">
    <div class="nb-hero-slider">
      <div class="nb-slide active">
        <img class="nb-slide-bg" src="{{ $img }}" alt="{{ $section->heading }}">
        <div class="nb-slide-content">
          <span class="nb-hero-pill">THE HOME EDIT</span>
          <h1>{{ $section->heading }}</h1>
          @if(!empty($section->body))<p>{{ $section->body }}</p>@endif
          <a class="nb-hero-cta" href="{{ $href }}">{{ $section->cta_label ?: 'কালেকশন দেখুন →' }}</a>
        </div>
      </div>
    </div>
    <a class="nb-hero-side" href="{{ $href }}">
      <img src="/market/nibas-light.webp" alt="{{ $section->heading }}">
      <span class="nb-side-tag">COLLECTION</span>
      <div class="nb-side-bottom">
        <div><h2>স্পেশাল কালেকশন</h2><p>নতুন স্টাইল ও অফার</p></div>
        <span class="nb-circle-arrow">↗</span>
      </div>
    </a>
  </div>
</section>
