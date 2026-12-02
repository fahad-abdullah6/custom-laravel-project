<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function load(string $slug)
    {
        $row = DB::table('pages')->where('slug', $slug)->first();

        return response()->json($row ? json_decode($row->draft) : ['title' => '', 'sections' => []]);
    }

    public function save(Request $request, string $slug)
    {
        $data = $request->validate([
            'title' => 'required|string|max:180', 'sections' => 'present|array|max:100',
            'sections.*' => 'array:type,variant,heading,body,hidden',
            'sections.*.type' => ['required', Rule::in(['hero', 'banner', 'faq', 'testimonial'])],
            'sections.*.variant' => 'required|integer|between:1,5',
            'sections.*.heading' => 'required|string|max:180', 'sections.*.body' => 'nullable|string|max:5000',
            'sections.*.hidden' => 'required|boolean', 'publish' => 'required|boolean',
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

        return response()->view('page', ['page' => json_decode($json), 'slug' => $slug])
            ->header('Cache-Control', $preview ? 'private, no-store' : 'no-cache');
    }

    public function preview(string $slug)
    {
        return $this->show($slug, true);
    }
}
