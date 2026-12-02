<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $home = DB::table('pages')->where('slug', 'home')->value('published');

        $filters = $request->validate(['q' => 'nullable|string|max:160', 'category' => 'nullable|string|max:80']);
        $products = DB::table('products');
        if (filled($filters['q'] ?? null)) {
            $products->where('name', 'like', '%'.$filters['q'].'%');
        }
        if (filled($filters['category'] ?? null)) {
            $products->where('category', $filters['category']);
        }
        $sales = DB::table('orders')->selectRaw('product_id, SUM(quantity) as units')
            ->where('status', '!=', 'cancelled')->groupBy('product_id');

        return view('catalog', [
            'home' => $home ? json_decode($home) : null,
            'products' => $products->latest('id')->paginate(20)->withQueryString(),
            'categories' => DB::table('products')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'popular' => DB::table('products')->joinSub($sales, 'sales', 'products.id', '=', 'sales.product_id')
                ->orderByDesc('units')->limit(5)->get(['products.*']),
        ]);
    }

    public function product(string $slug)
    {
        $product = DB::table('products')->where('slug', $slug)->firstOrFail();
        $related = DB::table('products')->where('id', '!=', $product->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$product->category])
            ->latest('id')->limit(4)->get();

        $images = array_values(array_unique(array_filter([$product->image_url, ...json_decode($product->gallery ?? '[]', true)])));

        return view('product', compact('product', 'related', 'images'));
    }

    public function order(Request $request, string $slug)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|min:1|max:100',
            'customer' => 'required|string|max:120',
            'phone' => 'required|regex:/^(?:\\+?88)?01[3-9][0-9]{8}$/',
            'address' => 'required|string|max:1000',
            'payment_method' => 'sometimes|required|in:cod,online',
            'email' => 'nullable|required_if:payment_method,online|email|max:200',
            'city' => 'nullable|required_if:payment_method,online|string|max:100',
        ]);
        $online = ($data['payment_method'] ?? 'cod') === 'online';
        abort_if($online && (! config('commerce.ssl_store') || ! config('commerce.ssl_password')), 503);
        $reference = DB::transaction(function () use ($data, $slug) {
            $product = DB::table('products')->where('slug', $slug)->lockForUpdate()->firstOrFail();
            $updated = DB::table('products')->where('id', $product->id)
                ->where('stock', '>=', $data['quantity'])->decrement('stock', $data['quantity']);
            if (! $updated) {
                throw ValidationException::withMessages(['quantity' => 'পর্যাপ্ত স্টক নেই।']);
            }
            $reference = (string) Str::uuid();
            DB::table('orders')->insert($data + [
                'reference' => $reference, 'product_id' => $product->id,
                'product_name' => $product->name, 'unit_price_paisa' => $product->price_paisa,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $reference;
        }, 3);

        return back()->with('message', 'অর্ডার গ্রহণ করা হয়েছে। রেফারেন্স '.$reference)
            ->with('payment_reference', $online ? $reference : null);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'লগইন তথ্য সঠিক নয়।']);
        }
        $request->session()->regenerate();

        return redirect('/admin');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function dashboard()
    {
        $products = DB::table('products')->count();
        $total = DB::table('orders')->count();
        $statuses = DB::table('orders')->selectRaw('status, COUNT(*) as amount')->groupBy('status')->pluck('amount', 'status');
        $start = now()->startOfDay()->subDays(6);
        $daily = DB::table('orders')->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, SUM(quantity * unit_price_paisa) as paisa')
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $row = $daily->get($day);
            $days[] = ['day' => $day, 'count' => (int) ($row->orders ?? 0), 'value' => ($row->paisa ?? 0) / 100];
        }

        return response()->json([
            'products' => $products,
            'order_count' => $total,
            'inventory' => DB::table('products')->orderBy('stock')->orderBy('id')->limit(20)->get(['id', 'name', 'stock']),
            'stats' => [
                'products' => $products, 'total' => $total, 'days' => $days,
                'value' => DB::table('orders')->sum(DB::raw('quantity * unit_price_paisa')) / 100,
                'low' => DB::table('products')->where('stock', '<=', 3)->count(),
                'confirmed' => (int) ($statuses['confirmed'] ?? 0), 'pending' => (int) ($statuses['pending'] ?? 0),
                'cancelled' => (int) ($statuses['cancelled'] ?? 0),
                'booked' => DB::table('orders')->where('booking_status', 'booked')->count(),
            ],
            'orders' => DB::table('orders')->latest('id')->paginate(20),
            'csrf' => csrf_token(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function createProduct(Request $request)
    {
        $data = $request->validate([
            'gallery' => 'sometimes|array|max:6', 'gallery.*' => 'required|url:https|max:2048',
            'category' => 'nullable|string|max:80', 'image_url' => 'nullable|url:https|max:2048',
            'name' => 'required|string|max:160', 'description' => 'nullable|string|max:5000',
            'price_paisa' => 'required|integer|min:1|max:1000000000', 'stock' => 'required|integer|min:0|max:10000000',
        ]);
        $data['gallery'] = json_encode(array_values($data['gallery'] ?? []), JSON_THROW_ON_ERROR);
        $slug = (Str::slug($data['name']) ?: 'product').'-'.Str::uuid();
        DB::table('products')->insert($data + ['slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['url' => url('/products/'.$slug)], 201);
    }
}
