<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index()
    {
        return response()->json(DB::table('pages')->select('slug', 'created_at', 'updated_at')
            ->orderByDesc('updated_at')->paginate(30));
    }

    public function destroy(string $slug)
    {
        abort_if($slug === 'home', 422);
        abort_unless(DB::table('pages')->where('slug', $slug)->delete(), 404);

        return response()->noContent();
    }

    public function load(string $slug)
    {
        $row = DB::table('pages')->where('slug', $slug)->first();
        $payload = $row ? json_decode($row->draft, true) : ['title' => '', 'sections' => []];
        if (! $row && $slug === 'home') {
            $payload['title'] = 'নিবাস';
            foreach (['hero' => 'ঘরের প্রিয় কোণ সাজান নতুন রূপে', 'categories' => 'জনপ্রিয় ক্যাটাগরি',
                'featured' => 'নির্বাচিত পণ্য', 'all-products' => 'নতুন এসেছে',
                'best-selling' => 'বেশি বিক্রি হয়েছে', 'banner' => 'ঘরের সম্পূর্ণ কালেকশন'] as $type => $heading) {
                $payload['sections'][] = compact('type', 'heading') + ['variant' => 1, 'hidden' => false];
            }
        }
        $payload['saved'] = (bool) $row;
        $payload['published'] = (bool) ($row->published ?? false);
        $payload['available_categories'] = DB::table('products')->where('products.publication', 'published')
            ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->values()->all();

        return response()->json($payload);
    }

    private function pageData(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:180',
            'sections' => 'present|array|max:100',
            'sections.*' => 'array:type,variant,heading,body,hidden,link_url,cta_label,limit,image_url,background,padding,product_ids',
            'sections.*.type' => ['required', Rule::in(['hero', 'categories', 'featured', 'best-selling', 'all-products', 'banner', 'faq', 'testimonial', 'order-form'])],
            'sections.*.variant' => 'required|integer|between:1,5',
            'sections.*.heading' => 'required|string|max:180',
            'sections.*.body' => 'nullable|string|max:5000',
            'sections.*.hidden' => 'required|boolean',
            'sections.*.link_url' => ['nullable', 'string', 'max:500', 'regex:~^(?:/(?!/)|https?://|#)[^\\\\\s]*$~i'],
            'sections.*.cta_label' => 'nullable|string|max:80',
            'sections.*.limit' => 'nullable|integer|between:1,20',
            'sections.*.image_url' => ['nullable', 'string', 'max:2048', 'regex:~^(?:/(?!/)|https://)[^\\\\\s]*$~i'],
            'sections.*.background' => ['nullable','regex:/^#[0-9a-f]{6}$/i'],
            'sections.*.padding' => 'nullable|integer|between:0,96',
            'sections.*.product_ids' => 'sometimes|array|max:20',
            'sections.*.product_ids.*' => 'integer|distinct|exists:products,id',
            'meta_pixel_id' => 'nullable|regex:/^[0-9]+$/|max:80',
            'tiktok_pixel_id' => 'nullable|alpha_num|max:80',
            'publish' => 'required|boolean',
        ]);
    }

    public function save(Request $request, string $slug)
    {
        $data = $this->pageData($request);
        $json = json_encode(['meta_pixel_id' => $data['meta_pixel_id'] ?? null, 'tiktok_pixel_id' => $data['tiktok_pixel_id'] ?? null, 'managed_layout' => true, 'title' => $data['title'], 'sections' => $data['sections']], JSON_THROW_ON_ERROR);
        $values = ['slug' => $slug, 'draft' => $json, 'created_at' => now(), 'updated_at' => now()];
        $fields = ['draft', 'updated_at'];
        if ($data['publish']) {
            $values['published'] = $json;
            $fields[] = 'published';
        }
        DB::table('pages')->upsert([$values], ['slug'], $fields);

        return response()->noContent();
    }

    public function show(string $slug, bool $preview = false)
    {
        $json = DB::table('pages')->where('slug', $slug)->value($preview ? 'draft' : 'published');
        abort_if(! $json, 404);

        return $this->renderPage(json_decode($json), $slug, $preview);
    }

    public function canvas(Request $request, string $slug)
    {
        $data = $this->pageData($request);
        $page = json_decode(json_encode($data, JSON_THROW_ON_ERROR));
        return $this->renderPage($page, $slug, true);
    }

    private function renderPage(object $page, string $slug, bool $preview)
    {
        if (!$preview) {
            foreach (['meta_pixel_id', 'tiktok_pixel_id'] as $pixel) {
                if (!empty($page->$pixel)) {
                    config(['commerce.'.$pixel => $page->$pixel]);
                }
            }
        }
        $selectedIds = collect($page->sections)->flatMap(fn ($section) => $section->product_ids ?? [])->unique()->values();
        $selectedProducts = DB::table('products')->where('publication', 'published')->whereIn('id', $selectedIds)->get();
        $sales = DB::table('orders')->selectRaw('product_id, SUM(quantity) as units')
            ->where('status', '!=', 'cancelled')->groupBy('product_id');

        return response()->view('page', [
            'page' => $page,
            'slug' => $slug,
            'selectedProducts' => $selectedProducts,
            'products' => DB::table('products')->where('products.publication', 'published')->latest('id')->limit(20)->get(),
            'categories' => DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'categoryImages' => DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->whereNotNull('image_url')
                ->selectRaw('category, MAX(image_url) as image_url')->groupBy('category')->pluck('image_url', 'category'),
            'popular' => DB::table('products')->where('products.publication', 'published')->joinSub($sales, 'sales', 'products.id', '=', 'sales.product_id')
                ->orderByDesc('units')->limit(20)->get(['products.*']),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'no-cache');
    }

    public function preview(string $slug)
    {
        return $this->show($slug, true);
    }
}
