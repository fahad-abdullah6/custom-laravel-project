<div class="mk-grid">@forelse($items as $item)
<article>@if($item->image_url)<a class="mk-photo" href="{{ url('/products/'.$item->slug) }}"><img loading="lazy" src="{{ $item->image_url }}" alt="{{ $item->name }}"></a>@endif
<small>{{ $item->category }}</small><h3><a href="{{ url('/products/'.$item->slug) }}">{{ $item->name }}</a></h3><strong>৳{{ number_format($item->price_paisa/100,2) }}</strong>
<a class="mk-buy" href="{{ url('/products/'.$item->slug) }}">{{ $item->stock ? 'অর্ডার করুন' : 'পণ্য দেখুন' }} ↗</a></article>
@empty<p>{{ request()->filled('q') || request()->filled('category') ? 'কোনো পণ্য পাওয়া যায়নি।' : 'এখনো কোনো পণ্য প্রকাশিত হয়নি।' }}</p>@endforelse</div>
