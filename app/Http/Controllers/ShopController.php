<?php

namespace App\Http\Controllers;

use App\Services\PurchaseTracking;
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

        if (($home && (json_decode($home)->managed_layout ?? false)) && ! $request->filled('q') && ! $request->filled('category')) {
            return app(PageController::class)->show('home');
        }
        $filters = $request->validate(['q' => 'nullable|string|max:160', 'category' => 'nullable|string|max:80']);
        $products = DB::table('products')->where('products.publication', 'published');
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
            'categories' => DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'categoryImages' => DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->whereNotNull('image_url')
                ->selectRaw('category, MAX(image_url) as image_url')->groupBy('category')->pluck('image_url', 'category'),
            'popular' => DB::table('products')->where('products.publication', 'published')->joinSub($sales, 'sales', 'products.id', '=', 'sales.product_id')
                ->orderByDesc('units')->limit(5)->get(['products.*']),
        ]);
    }

    public function shop(Request $request)
    {
        return $this->renderCatalogPage($request, null);
    }

    public function category(Request $request, string $category)
    {
        return $this->renderCatalogPage($request, urldecode($category));
    }

    private function renderCatalogPage(Request $request, ?string $activeCategory)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:160',
            'category' => 'nullable|string|max:80',
            'max_price' => 'nullable|numeric|min:0',
            'sort' => 'nullable|in:default,price-asc,price-desc',
            'in_stock' => 'nullable|boolean',
        ]);

        $cat = $activeCategory ?? ($filters['category'] ?? null);
        $query = DB::table('products')->where('products.publication', 'published');
        if (filled($filters['q'] ?? null)) {
            $query->where('name', 'like', '%'.$filters['q'].'%');
        }
        if (filled($cat)) {
            $query->where('category', $cat);
        }
        if (filled($filters['max_price'] ?? null)) {
            $query->where('price_paisa', '<=', (int) round($filters['max_price'] * 100));
        }
        if (! empty($filters['in_stock'])) {
            $query->where('stock', '>', 0);
        }

        match ($filters['sort'] ?? 'default') {
            'price-asc' => $query->orderBy('price_paisa'),
            'price-desc' => $query->orderByDesc('price_paisa'),
            default => $query->latest('id'),
        };

        $categories = DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
        $categoryCounts = DB::table('products')->where('products.publication', 'published')->whereNotNull('category')
            ->selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category');

        return view('category', [
            'activeCategory' => $cat,
            'products' => $query->paginate(16)->withQueryString(),
            'categories' => $categories,
            'categoryCounts' => $categoryCounts,
            'sort' => $filters['sort'] ?? 'default',
            'maxPrice' => $filters['max_price'] ?? 25000,
        ]);
    }

    public function product(string $slug)
    {
        $product = DB::table('products')->where('products.publication', 'published')->where('slug', $slug)->firstOrFail();
        $related = DB::table('products')->where('products.publication', 'published')->where('id', '!=', $product->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$product->category])
            ->latest('id')->limit(5)->get();
        $categories = DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        $variations = $product->variation_group
            ? DB::table('products')->where('publication', 'published')->where('variation_group', $product->variation_group)->orderBy('variation_label')->get()
            : collect();
        $images = array_values(array_unique(array_filter([$product->image_url, ...json_decode($product->gallery ?? '[]', true)])));

        return view('product', compact('product', 'related', 'images', 'categories', 'variations'));
    }

    public function cart()
    {
        $categories = DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
        $recommended = DB::table('products')->where('products.publication', 'published')->where('stock', '>', 0)->latest('id')->limit(4)->get();

        return view('cart', compact('categories', 'recommended'));
    }

    public function checkout()
    {
        session(['checkout_draft_token' => (string) Str::uuid()]);
        $categories = DB::table('products')->where('products.publication', 'published')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        return view('checkout', compact('categories'));
    }

    public function saveCheckoutDraft(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|uuid', 'customer' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:20', 'address' => 'nullable|string|max:1000',
            'items' => 'nullable|array|max:100',
            'items.*.id' => 'required|integer', 'items.*.quantity' => 'required|integer|min:1|max:100',
        ]);
        abort_unless(hash_equals((string) $request->session()->get('checkout_draft_token'), $data['token']), 403);
        DB::table('checkout_drafts')->upsert([[
            'token' => $data['token'], 'customer' => $data['customer'] ?? null,
            'phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null,
            'items' => json_encode($data['items'] ?? [], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]], ['token'], ['customer', 'phone', 'address', 'items', 'updated_at']);

        return response()->noContent();
    }

    public function placeCartOrder(Request $request)
    {
        $data = $request->validate([
            'customer' => 'required|string|max:120',
            'phone' => 'required|regex:/^(?:\\+?88)?01[3-9][0-9]{8}$/',
            'address' => 'required|string|max:1000',
            'delivery_area' => 'nullable|in:inside,outside',
            'payment_method' => 'sometimes|required|in:cod,online',
            'email' => 'nullable|required_if:payment_method,online|email|max:200',
            'city' => 'nullable|required_if:payment_method,online|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:100',
        ]);

        $online = ($data['payment_method'] ?? 'cod') === 'online';
        abort_if($online && (! config('commerce.ssl_store') || ! config('commerce.ssl_password')), 503);

        $area = $data['delivery_area'] ?? 'outside';
        $deliveryChargePaisa = (int) config($area === 'inside' ? 'commerce.inside_delivery' : 'commerce.outside_delivery', $area === 'inside' ? 7000 : 13000);

        $lines = collect($data['items'])->groupBy('id')->map(fn ($items) => $items->sum('quantity'))->sortKeys();
        if ($lines->contains(fn ($quantity) => $quantity > 100)) {
            throw ValidationException::withMessages(['items' => 'একটি পণ্যের পরিমাণ ১০০টির বেশি হতে পারে না।']);
        }
        $fingerprint = hash('sha256', substr($data['phone'], -11).'|'.$lines->toJson());

        $reference = DB::transaction(function () use ($data, $area, $deliveryChargePaisa, $lines, $fingerprint) {
            $items = [];
            $subtotal = 0;
            foreach ($lines as $productId => $quantity) {
                $product = DB::table('products')->where('products.publication', 'published')->where('id', $productId)->lockForUpdate()->firstOrFail();
                if ($items === []) {
                    $this->assertNoRecentRepeat($fingerprint);
                }
                $updated = DB::table('products')->where('products.publication', 'published')->where('id', $product->id)
                    ->where('stock', '>=', $quantity)->decrement('stock', $quantity);
                if (! $updated) {
                    throw ValidationException::withMessages(['items' => $product->name.'-এর পর্যাপ্ত স্টক নেই।']);
                }
                \App\Services\StockHistory::record($product->id, -$quantity, 'sale');
                $items[] = ['product_id' => $product->id, 'product_name' => $product->name,
                    'unit_price_paisa' => $product->sale_price_paisa ?? $product->price_paisa, 'quantity' => $quantity];
                $subtotal += ($product->sale_price_paisa ?? $product->price_paisa) * $quantity;
            }

            $first = $items[0];
            $reference = (string) Str::uuid();
            $orderId = DB::table('orders')->insertGetId([
                'reference' => $reference,
                'product_id' => $first['product_id'], 'product_name' => $first['product_name'],
                'unit_price_paisa' => $first['unit_price_paisa'], 'quantity' => $first['quantity'],
                'subtotal_paisa' => $subtotal,
                'repeat_fingerprint' => $fingerprint,
                'customer' => $data['customer'], 'phone' => $data['phone'], 'address' => $data['address'],
                'payment_method' => $data['payment_method'] ?? 'cod',
                'email' => $data['email'] ?? null, 'city' => $data['city'] ?? null,
                'delivery_area' => $area, 'delivery_charge_paisa' => $deliveryChargePaisa,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('order_items')->insert(array_map(fn ($item) => $item + ['order_id' => $orderId], $items));

            $draftToken = request()->session()->get('checkout_draft_token');
            if ($draftToken) {
                DB::table('checkout_drafts')->where('token', $draftToken)
                    ->update(['status' => 'completed', 'order_id' => $orderId, 'updated_at' => now()]);
            }

            return $reference;
        }, 3);
        $request->session()->forget('checkout_draft_token');
        if (! $online) {
            app(PurchaseTracking::class)->record(DB::table('orders')->where('reference', $reference)->value('id'));
        }

        return redirect()->route('thank-you', ['reference' => $reference])
            ->with('message', 'অর্ডার গ্রহণ করা হয়েছে। রেফারেন্স '.$reference)
            ->with('payment_reference', $online ? $reference : null)
            ->with('clear_cart', true);
    }

    public function order(Request $request, string $slug)
    {
        $data = $request->validate([
            'landing_slug' => ['nullable','string','max:100','regex:/^[a-z0-9-]+$/','exists:pages,slug'],
            'quantity' => 'required|integer|min:1|max:100',
            'customer' => 'required|string|max:120',
            'phone' => 'required|regex:/^(?:\\+?88)?01[3-9][0-9]{8}$/',
            'address' => 'required|string|max:1000',
            'delivery_area' => 'nullable|in:inside,outside',
            'payment_method' => 'sometimes|required|in:cod,online',
            'email' => 'nullable|required_if:payment_method,online|email|max:200',
            'city' => 'nullable|required_if:payment_method,online|string|max:100',
        ]);
        $online = ($data['payment_method'] ?? 'cod') === 'online';
        abort_if($online && (! config('commerce.ssl_store') || ! config('commerce.ssl_password')), 503);

        $area = $data['delivery_area'] ?? null;
        $deliveryChargePaisa = match ($area) {
            'inside' => (int) config('commerce.inside_delivery', 7000),
            'outside' => (int) config('commerce.outside_delivery', 13000),
            default => 0,
        };

        $reference = DB::transaction(function () use ($data, $slug, $area, $deliveryChargePaisa) {
            $product = DB::table('products')->where('products.publication', 'published')->where('slug', $slug)->lockForUpdate()->firstOrFail();
            $fingerprint = hash('sha256', substr($data['phone'], -11).'|'.json_encode([$product->id => $data['quantity']]));
            $this->assertNoRecentRepeat($fingerprint);
            $updated = DB::table('products')->where('products.publication', 'published')->where('id', $product->id)
                ->where('stock', '>=', $data['quantity'])->decrement('stock', $data['quantity']);
            if (! $updated) {
                throw ValidationException::withMessages(['quantity' => 'পর্যাপ্ত স্টক নেই।']);
            }
            \App\Services\StockHistory::record($product->id, -$data['quantity'], 'sale');
            $reference = (string) Str::uuid();
            DB::table('orders')->insert($data + [
                'reference' => $reference, 'product_id' => $product->id,
                'product_name' => $product->name, 'unit_price_paisa' => $product->sale_price_paisa ?? $product->price_paisa,
                'delivery_area' => $area, 'delivery_charge_paisa' => $deliveryChargePaisa,
                'subtotal_paisa' => ($product->sale_price_paisa ?? $product->price_paisa) * $data['quantity'],
                'repeat_fingerprint' => $fingerprint,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $reference;
        }, 3);
        if (! $online) {
            app(PurchaseTracking::class)->record(DB::table('orders')->where('reference', $reference)->value('id'));
        }

        return redirect()->route('thank-you', ['reference' => $reference])
            ->with('message', 'অর্ডার গ্রহণ করা হয়েছে। রেফারেন্স '.$reference)
            ->with('payment_reference', $online ? $reference : null);
    }

    public function thankYou(string $reference)
    {
        $order = DB::table('orders')->where('reference', $reference)->firstOrFail();

        $items = DB::table('order_items')->where('order_id', $order->id)->get();

        return view('thank-you', compact('order', 'items'));
    }

    private function assertNoRecentRepeat(string $fingerprint): void
    {
        $minutes = max(0, config('commerce.repeat_order_window_minutes'));
        if ($minutes > 0 && DB::table('orders')->where('repeat_fingerprint', $fingerprint)
            ->where('status', '!=', 'cancelled')->where('created_at', '>=', now()->subMinutes($minutes))->exists()) {
            throw ValidationException::withMessages(['phone' => 'এই অর্ডারটি সম্প্রতি জমা হয়েছে। আবার অর্ডার করার আগে অপেক্ষা করুন।']);
        }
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
        if (request()->filled('search')) {
            $term = trim(request()->validate(['search' => 'string|max:100'])['search']);
            $pattern = '%'.addcslashes($term, '%_\\').'%';
            return response()->json([
                'orders' => DB::table('orders')->where('customer', 'like', $pattern)
                    ->orWhere('id', (int) ltrim($term, '#'))->latest('id')->limit(5)->get(['id', 'customer']),
                'products' => DB::table('products')->where('name', 'like', $pattern)
                    ->limit(5)->get(['name', 'slug']),
            ])->header('Cache-Control', 'private, no-store');
        }
        $products = DB::table('products')->count();
        $total = DB::table('orders')->count();
        $statuses = DB::table('orders')->selectRaw('status, COUNT(*) as amount')->groupBy('status')->pluck('amount', 'status');
        $start = now()->startOfDay()->subDays(6);
        $sales = DB::table('orders')->where('status', '!=', 'cancelled');
        $current = (clone $sales)->where('created_at', '>=', $start);
        $previous = (clone $sales)->where('created_at', '>=', $start->copy()->subWeek())->where('created_at', '<', $start);
        $summary = static function ($query) {
            $row = $query->selectRaw('COUNT(*) as volume, COUNT(DISTINCT SUBSTR(phone, -11)) as customers, SUM(COALESCE(subtotal_paisa, quantity * unit_price_paisa)) as amount')->first();
            return [(float) $row->amount / 100, $row->volume, $row->volume ? $row->amount / 100 / $row->volume : 0, $row->customers];
        };
        $lines = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')
            ->where('o.status', '!=', 'cancelled')->where('o.created_at', '>=', $start)
            ->select('i.product_id', 'i.quantity');
        $single = (clone $current)->whereNotExists(function ($query) {
            $query->selectRaw('1')->from('order_items')->whereColumn('order_items.order_id', 'orders.id');
        })->select('product_id', 'quantity');
        $popular = DB::query()->fromSub($lines->unionAll($single), 'sold')
            ->join('products as p', 'p.id', '=', 'sold.product_id')
            ->selectRaw('p.id, p.name, p.category, p.image_url, SUM(sold.quantity) as units')
            ->groupBy('p.id', 'p.name', 'p.category', 'p.image_url')->orderByDesc('units')->limit(4)->get();
        $daily = (clone $current)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, COUNT(DISTINCT SUBSTR(phone, -11)) as customers, SUM(COALESCE(subtotal_paisa, quantity * unit_price_paisa)) as paisa')
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i)->toDateString();
            $row = $daily->get($day);
            $days[] = ['day' => $day, 'customers' => (int) ($row->customers ?? 0), 'count' => (int) ($row->orders ?? 0), 'value' => ($row->paisa ?? 0) / 100];
        }

        return response()->json([
            'products' => $products,
            'order_count' => $total,
            'inventory' => DB::table('products')->orderBy('stock')->orderBy('id')->limit(20)->get(['id', 'name', 'stock', 'one_page_checkout']),
            'stats' => [
                'week' => $summary($current), 'previous' => $summary($previous),
                'popular' => $popular,
                'recent' => DB::table('orders')->latest('id')->limit(4)->get([
                    'id', 'customer', 'product_name', 'subtotal_paisa', 'unit_price_paisa', 'quantity', 'status',
                ]),
                'products' => $products, 'total' => $total, 'days' => $days,
                'value' => DB::table('orders')->sum(DB::raw('COALESCE(subtotal_paisa, quantity * unit_price_paisa)')) / 100,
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
            'publication' => 'sometimes|required|in:draft,published,archived',
            'sku' => ['nullable','string','max:80','unique:products,sku'],
            'variation_group' => 'nullable|string|max:120',
            'variation_label' => 'nullable|required_with:variation_group|string|max:120',
            'brand' => 'nullable|string|max:100', 'seo_title' => 'nullable|string|max:160',
            'seo_description' => 'nullable|string|max:320',
            'sale_price_paisa' => 'nullable|integer|min:1|lt:price_paisa',
            'gallery' => 'sometimes|array|max:6', 'gallery.*' => 'required|url:https|max:2048',
            'category' => 'nullable|string|max:80', 'image_url' => 'nullable|url:https|max:2048',
            'name' => 'required|string|max:160', 'description' => 'nullable|string|max:5000',
            'price_paisa' => 'required|integer|min:1|max:1000000000', 'stock' => 'required|integer|min:0|max:10000000',
            'one_page_checkout' => 'sometimes|boolean',
        ]);
        $data['gallery'] = json_encode(array_values($data['gallery'] ?? []), JSON_THROW_ON_ERROR);
        $data['one_page_checkout'] = (bool) ($data['one_page_checkout'] ?? false);
        $slug = (Str::slug($data['name']) ?: 'product').'-'.Str::uuid();
        DB::table('products')->insert($data + ['slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['url' => url('/products/'.$slug)], 201);
    }
}
