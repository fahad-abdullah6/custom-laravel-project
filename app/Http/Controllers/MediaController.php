<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function index()
    {
        $files = DB::table('media')->latest('id')->paginate(24);
        $files->getCollection()->transform(fn ($file) => (object) [
            'id' => $file->id, 'name' => $file->original_name, 'image_url' => url('/media/'.$file->filename),
        ]);
        return $files;
    }

    public function upload(Request $request)
    {
        $request->validate(['image' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:5120|dimensions:max_width=8000,max_height=8000']);
        $image = $request->file('image');
        $filename = Str::uuid().'.'.$image->extension();
        $path = $image->storeAs('media', $filename, 'local');
        abort_unless($path, 500, 'Image could not be stored.');
        try {
            DB::table('media')->insert([
                'filename' => $filename, 'original_name' => mb_substr($image->getClientOriginalName(), 0, 255),
                'size' => $image->getSize(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }
        return response()->json(['url' => url('/media/'.$filename)], 201);
    }

    public function show(string $filename)
    {
        abort_unless(DB::table('media')->where('filename', $filename)->exists(), 404);
        return response()->file(Storage::disk('local')->path('media/'.$filename), ['X-Content-Type-Options' => 'nosniff']);
    }
}
