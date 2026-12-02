@foreach($page->sections as $section)
@continue($section->hidden)
<section class="variant-{{ $section->variant }}">
@if($section->type === 'faq')<details><summary>{{ $section->heading }}</summary><p>{{ $section->body ?? '' }}</p></details>
@elseif($section->type === 'testimonial')<blockquote>{{ $section->body ?? '' }}</blockquote><cite>{{ $section->heading }}</cite>
@else<h2>{{ $section->heading }}</h2><p>{{ $section->body ?? '' }}</p>@endif
</section>
@endforeach
