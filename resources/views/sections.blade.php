@foreach($page->sections as $section)
  @continue($section->hidden ?? false)
  @php
    $section->link_url ??= null;
    $section->image_url ??= null;
    $section->cta_label ??= null;
    $type = $section->type ?? 'hero';
    $variant = (int) ($section->variant ?? 1);
    $viewPath = "sections.{$type}.v{$variant}";
    $fallbackPath = "sections.{$type}.v1";
  @endphp

  <div data-design-section="{{ $loop->index }}" style="@if(!empty($section->background))background-color:{{ $section->background }};@endif @if(isset($section->padding))padding:{{ (int)$section->padding }}px;@endif">
  @if(view()->exists($viewPath) || view()->exists($fallbackPath))
    @includeFirst([$viewPath, $fallbackPath], [
      'section' => $section,
      'products' => $products ?? collect(),
      'categories' => $categories ?? collect(),
      'categoryImages' => $categoryImages ?? collect(),
      'popular' => $popular ?? collect(),
    ])
  @else
    <section class="nb-section nb-custom-block nb-block-{{ $type }} variant-{{ $variant }}">
      @if($type === 'faq')
        <details class="nb-faq-item"><summary>{{ $section->heading }}</summary><p>{{ $section->body ?? '' }}</p></details>
      @elseif($type === 'testimonial')
        <blockquote class="nb-quote">{{ $section->body ?? '' }}</blockquote><cite>{{ $section->heading }}</cite>
      @else
        <div class="nb-mid-banner">
          @if(!empty($section->image_url))<img class="nb-banner-image" src="{{ $section->image_url }}" alt="">@endif
          <div class="nb-mid-copy">
            <h2>{{ $section->heading }}</h2>
            <p>{{ $section->body ?? '' }}</p>
            @if(!empty($section->link_url))
              <a class="nb-btn-primary" href="{{ $section->link_url }}">{{ $section->cta_label ?? 'আরও দেখুন →' }}</a>
            @endif
          </div>
        </div>
      @endif
    </section>
  @endif
  </div>
@endforeach
