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
        $payload['available_categories'] = DB::table('products')
            ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->values()->all();

        return response()->json($payload);
    }

    public function save(Request $request, string $slug)
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'sections' => 'present|array|max:100',
            'sections.*' => 'array:type,variant,heading,body,hidden,link_url,cta_label,limit,image_url',
            'sections.*.type' => ['required', Rule::in(['hero', 'categories', 'featured', 'best-selling', 'all-products', 'banner', 'faq', 'testimonial'])],
            'sections.*.variant' => 'required|integer|between:1,5',
            'sections.*.heading' => 'required|string|max:180',
            'sections.*.body' => 'nullable|string|max:5000',
            'sections.*.hidden' => 'required|boolean',
            'sections.*.link_url' => 'nullable|string|max:500',
            'sections.*.cta_label' => 'nullable|string|max:80',
            'sections.*.limit' => 'nullable|integer|between:1,20',
            'sections.*.image_url' => 'nullable|string|max:2048',
            'publish' => 'required|boolean',
        ]);

        $json = json_encode(['title' => $data['title'], 'sections' => $data['sections']], JSON_THROW_ON_ERROR);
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

        $sales = DB::table('orders')->selectRaw('product_id, SUM(quantity) as units')
            ->where('status', '!=', 'cancelled')->groupBy('product_id');

        return response()->view('page', [
            'page' => json_decode($json),
            'slug' => $slug,
            'products' => DB::table('products')->latest('id')->limit(20)->get(),
            'categories' => DB::table('products')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'categoryImages' => DB::table('products')->whereNotNull('category')->whereNotNull('image_url')
                ->selectRaw('category, MAX(image_url) as image_url')->groupBy('category')->pluck('image_url', 'category'),
            'popular' => DB::table('products')->joinSub($sales, 'sales', 'products.id', '=', 'sales.product_id')
                ->orderByDesc('units')->limit(8)->get(['products.*']),
        ])->header('Cache-Control', $preview ? 'private, no-store' : 'no-cache');
    }

    public function preview(string $slug)
    {
        return $this->show($slug, true);
    }
}
