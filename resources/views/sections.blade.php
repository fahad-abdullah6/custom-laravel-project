@foreach($page->sections as $section)
  @continue($section->hidden ?? false)
  @php
    $section->link_url ??= null;
    $section->image_url ??= null;
    $section->cta_label ??= null;
    $sectionProducts = !empty($section->product_ids)
        ? ($selectedProducts ?? collect())->whereIn('id', $section->product_ids)->values()
        : ($products ?? collect());
    $type = $section->type ?? 'hero';
    $variant = (int) ($section->variant ?? 1);
    $viewPath = "sections.{$type}.v{$variant}";
    $fallbackPath = "sections.{$type}.v1";
  @endphp

  <div data-design-section="{{ $loop->index }}" style="@if(!empty($section->background))background-color:{{ $section->background }};@endif @if(isset($section->padding))padding:{{ (int)$section->padding }}px;@endif">
  @if(view()->exists($viewPath) || view()->exists($fallbackPath))
    @includeFirst([$viewPath, $fallbackPath], [
      'section' => $section,
      'products' => $sectionProducts,
      'categories' => $categories ?? collect(),
      'categoryImages' => $categoryImages ?? collect(),
      'popular' => !empty($section->product_ids) ? $sectionProducts : ($popular ?? collect()),
    ])
  @else
    <section class="nb-section nb-custom-block nb-block-{{ $type }} variant-{{ $variant }}">
      @if($type === 'order-form')
        <h2>{{ $section->heading }}</h2>
        <p>{{ $section->body ?? '' }}</p>
        @foreach($sectionProducts->take($section->limit ?? 1) as $orderProduct)
          <form class="nb-landing-order" method="post" action="{{ url('/products/'.$orderProduct->slug.'/order') }}">
            @csrf
            <h3>{{ $orderProduct->name }} · ৳{{ number_format(($orderProduct->sale_price_paisa ?? $orderProduct->price_paisa)/100, 2) }}</h3>
            @if($orderProduct->image_url)<img src="{{ $orderProduct->image_url }}" alt="{{ $orderProduct->name }}" style="max-width:140px;border-radius:12px">@endif
            <input type="hidden" name="landing_slug" value="{{ $slug }}">
            <label>Quantity<input type="number" name="quantity" required min="1" max="{{ min(100,$orderProduct->stock) }}" value="1"></label>
            <label>Name<input name="customer" required maxlength="120" autocomplete="name"></label>
            <label>Phone<input name="phone" required maxlength="20" autocomplete="tel"></label>
            <label>Address<textarea name="address" required maxlength="1000" autocomplete="street-address"></textarea></label>
            <label>Delivery<select name="delivery_area"><option value="inside">Inside Dhaka · ৳{{ number_format(config('commerce.inside_delivery',7000)/100,2) }}</option><option value="outside">Outside Dhaka · ৳{{ number_format(config('commerce.outside_delivery',13000)/100,2) }}</option></select></label>
            <input type="hidden" name="payment_method" value="cod">
            <button class="nb-btn-primary" @disabled(!$orderProduct->stock)>{{ $orderProduct->stock ? ($section->cta_label ?: 'Place order · Cash on delivery') : 'Out of stock' }}</button>
          </form>
        @endforeach
      @elseif($type === 'faq')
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
