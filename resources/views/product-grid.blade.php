<div class="nb-product-grid">
  @forelse($items as $item)
    <article class="nb-card">
      <a class="nb-card-media" href="{{ url('/products/'.$item->slug) }}">
        @if($item->stock > 0 && $item->stock <= 3)
          <span class="nb-card-badge sale">স্টক কম</span>
        @elseif($item->stock === 0)
          <span class="nb-card-badge stock">স্টক শেষ</span>
        @endif
        <button type="button" class="nb-wish-btn" data-wish-id="{{ $item->id }}" aria-label="উইশলিস্ট">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
        </button>
        @if($item->image_url)
          <img loading="lazy" src="{{ $item->image_url }}" alt="{{ $item->name }}">
        @else
          <div style="width:100%;height:100%;display:grid;place-items:center;color:#9ca3af;font-size:12px">ছবি নেই</div>
        @endif
      </a>

      <span class="nb-card-cat">{{ $item->category ?: 'পণ্য' }}</span>
      <h3 class="nb-card-title"><a href="{{ url('/products/'.$item->slug) }}">{{ $item->name }}</a></h3>
      <div class="nb-card-price">
        <strong>৳{{ number_format(($item->sale_price_paisa ?? $item->price_paisa) / 100, 2) }}</strong>
      </div>

      @if($item->stock)
        <button type="button" class="nb-card-cta"
          data-add-cart
          data-id="{{ $item->id }}"
          data-name="{{ $item->name }}"
          data-price="{{ ($item->sale_price_paisa ?? $item->price_paisa) / 100 }}"
          data-image="{{ $item->image_url ?? '' }}"
          data-url="{{ url('/products/'.$item->slug) }}">
          + কার্টে যোগ করুন
        </button>
      @else
        <a class="nb-card-cta" href="{{ url('/products/'.$item->slug) }}">পণ্য দেখুন ↗</a>
      @endif
    </article>
  @empty
    <p style="grid-column:1/-1;text-align:center;padding:36px;color:var(--ink-muted);background:#fff;border:1px solid var(--border);border-radius:16px">
      {{ request()->filled('q') || request()->filled('category') ? 'কোনো পণ্য পাওয়া যায়নি।' : 'এখনো কোনো পণ্য প্রকাশিত হয়নি।' }}
    </p>
  @endforelse
</div>
