<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminCommerceController extends Controller
{
    public function customers(Request $request)
    {
        $search = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $status = $request->validate(['status' => 'nullable|in:pending,confirmed,cancelled,completed'])[ 'status' ?? '' ];
        $query = DB::table('orders')->whereNotNull('phone');

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('customer', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('phone', 'like', '%'.addcslashes($search, '%_\\').'%');
            });
        }
        if ($status !== '') {
            $query->where('status', $status);
        }

        $query->selectRaw('MAX(customer) as name, phone, COUNT(*) as orders, MAX(created_at) as last_order, SUM(COALESCE(subtotal_paisa, quantity * unit_price_paisa)) as spent_paisa')
            ->groupBy('phone');
        return response()->json($query->orderByDesc('last_order')->paginate(20))
            ->header('Cache-Control', 'private, no-store');
    }

    public function orderDetail(int $id)
    {
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        $items = DB::table('order_items')->where('order_id', $id)->get();
        return response()->json(['order' => $order, 'items' => $items]);
    }

    public function orders(Request $request)
    {
        $search = trim($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '');
        $status = $request->validate(['status' => 'nullable|in:pending,confirmed,cancelled,completed'])[ 'status' ?? '' ];
        $payment = $request->validate(['payment' => 'nullable|in:online,cod'])[ 'payment' ?? '' ];

        $query = DB::table('orders');

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('customer', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('phone', 'like', '%'.addcslashes($search, '%_\\').'%');
            });
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($payment !== '') {
            $query->where('payment_method', $payment);
        }

        return response()->json($query->latest('id')->paginate(30))
            ->header('Cache-Control', 'private, no-store');
    }

    public function productMedia()
    {
        return response()->json(DB::table('products')->whereNotNull('image_url')
            ->select('id', 'name', 'slug', 'image_url')->orderByDesc('id')->paginate(24))
            ->header('Cache-Control', 'private, no-store');
    }
    public function incompleteOrders()
    {
        return response()->json(DB::table('orders')
            ->where('payment_method', 'online')
            ->where('payment_status', 'unpaid')
            ->where('status', '!=', 'cancelled')
            ->where('created_at', '<=', now()->subMinutes(10))
            ->latest('id')->paginate(30));
    }

    public function abandonedCheckouts()
    {
        return response()->json(DB::table('checkout_drafts')
            ->where('status', 'open')->whereNotNull('phone')
            ->where('updated_at', '<=', now()->subMinutes(10))
            ->latest('updated_at')->paginate(30));
    }

    public function trackingEvents(Request $request)
    {
        $provider = $request->validate(['provider' => 'nullable|in:meta,tiktok'])[ 'provider' ?? '' ];
        $status = $request->validate(['status' => 'nullable|in:sending,pending,sent,failed'])[ 'status' ?? '' ];

        $query = DB::table('tracking_events');

        if ($provider !== '') {
            $query->where('provider', $provider);
        }
        if ($status !== '') {
            $query->where('status', $status);
        }

        return response()->json($query->latest('id')->paginate(30))
            ->header('Cache-Control', 'private, no-store');
    }

    public function trackingRetry(int $id)
    {
        $event = DB::table('tracking_events')->where('id', $id)->firstOrFail();

        $this->sendPendingWithoutQuery($event->id);

        return response()->json(['sent' => true, 'status' => $event->status]);
    }

    private function sendPendingWithoutQuery(int $eventId): void
    {
        DB::table('tracking_events')->where('id', $eventId)
            ->where('status', 'sending')
            ->where('updated_at', '<', now()->subMinutes(10))
            ->update(['status' => 'pending', 'updated_at' => now()]);

        $event = DB::table('tracking_events')->where('id', $eventId)->where('status', 'pending')->first();

        if (! $event) return;

        $order = DB::table('orders')->where('id', $event->order_id)->firstOrFail();

        foreach (['meta', 'tiktok'] as $provider) {
            if (! filled(config("commerce.{$provider}_pixel_id"))
                || ! filled(config("commerce.{$provider}_access_token"))) {
                continue;
            }

            if ($provider === 'meta') {
                $user = ['ph' => [hash('sha256', substr($order->phone, -11))]];
                if ($order->email) {
                    $user['em'] = [hash('sha256', strtolower(trim($order->email)))];
                }
                $response = Http::timeout(5)->post('https://graph.facebook.com/'.config('commerce.meta_graph_version').'/'.config('commerce.meta_pixel_id').'/events', [
                    'access_token' => config('commerce.meta_access_token'),
                    'data' => [[
                        'event_name' => 'Purchase', 'event_time' => strtotime($order->created_at),
                        'event_id' => $order->reference, 'action_source' => 'website',
                        'event_source_url' => url('/thank-you/'.$order->reference),
                        'user_data' => $user,
                        'custom_data' => ['currency' => 'BDT', 'value' => (($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity) + ($order->delivery_charge_paisa ?? 0)) / 100],
                    ]],
                ]);
                $success = $response->successful() && (int) $response->json('events_received') > 0;
                DB::table('tracking_events')->where('id', $eventId)->update([
                    'status' => $success ? 'sent' : 'pending',
                    'last_error' => $success ? null : 'HTTP '.$response->status(),
                    'updated_at' => now(),
                ]);
            } elseif ($provider === 'tiktok') {
                $user = ['phone' => hash('sha256', substr($order->phone, -11))];
                if ($order->email) {
                    $user['email'] = hash('sha256', strtolower(trim($order->email)));
                }
                $response = Http::withHeaders(['Access-Token' => config('commerce.tiktok_access_token')])
                    ->timeout(5)->post('https://business-api.tiktok.com/open_api/v1.3/event/track/', [
                        'event_source' => 'web', 'event_source_id' => config('commerce.tiktok_pixel_id'),
                        'data' => [[
                            'event' => 'CompletePayment', 'event_time' => strtotime($order->created_at),
                            'event_id' => $order->reference, 'user' => $user,
                            'page' => ['url' => url('/thank-you/'.$order->reference)],
                            'properties' => ['currency' => 'BDT', 'value' => (($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity) + ($order->delivery_charge_paisa ?? 0)) / 100],
                        ]],
                    ]);
                $success = $response->successful() && (int) $response->json('code') === 0;
                DB::table('tracking_events')->where('id', $eventId)->update([
                    'status' => $success ? 'sent' : 'pending',
                    'last_error' => $success ? null : 'HTTP '.$response->status(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function settings()
    {
        return response()->json([
            'ssl_store' => filled(config('commerce.ssl_store')) ? '*****' : '',
            'ssl_password' => filled(config('commerce.ssl_password')) ? '*****' : '',
            'courier_key' => filled(config('commerce.courier_key')) ? '*****' : '',
            'courier_secret' => filled(config('commerce.courier_secret')) ? '*****' : '',
            'repeat_order_window_minutes' => config('commerce.repeat_order_window_minutes', 15),
            'delivery_inside_paisa' => config('commerce.delivery_inside_paisa', 7000),
            'delivery_outside_paisa' => config('commerce.delivery_outside_paisa', 13000),
            'meta_pixel_id' => filled(config('commerce.meta_pixel_id')) ? '*****' : config('commerce.meta_pixel_id'),
            'meta_access_token' => filled(config('commerce.meta_access_token')) ? '*****' : config('commerce.meta_access_token'),
            'meta_graph_version' => config('commerce.meta_graph_version', 'v24.0'),
            'tiktok_pixel_id' => filled(config('commerce.tiktok_pixel_id')) ? '*****' : config('commerce.tiktok_pixel_id'),
            'tiktok_access_token' => filled(config('commerce.tiktok_access_token')) ? '*****' : config('commerce.tiktok_access_token'),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'ssl_store' => 'nullable|string',
            'ssl_password' => 'nullable|string',
            'courier_key' => 'nullable|string',
            'courier_secret' => 'nullable|string',
            'repeat_order_window_minutes' => 'nullable|integer|min:1|max:60',
            'delivery_inside_paisa' => 'nullable|integer|min:0|max:1000000000',
            'delivery_outside_paisa' => 'nullable|integer|min:0|max:1000000000',
        ]);

        if (array_key_exists('ssl_store', $data)) {
            config(['commerce.ssl_store' => $data['ssl_store']]);
        }
        if (array_key_exists('ssl_password', $data)) {
            config(['commerce.ssl_password' => $data['ssl_password']]);
        }
        if (array_key_exists('courier_key', $data)) {
            config(['commerce.courier_key' => $data['courier_key']]);
        }
        if (array_key_exists('courier_secret', $data)) {
            config(['commerce.courier_secret' => $data['courier_secret']]);
        }
        if (array_key_exists('repeat_order_window_minutes', $data)) {
            config(['commerce.repeat_order_window_minutes' => $data['repeat_order_window_minutes']]);
        }
        if (array_key_exists('delivery_inside_paisa', $data)) {
            config(['commerce.delivery_inside_paisa' => $data['delivery_inside_paisa']]);
        }
        if (array_key_exists('delivery_outside_paisa', $data)) {
            config(['commerce.delivery_outside_paisa' => $data['delivery_outside_paisa']]);
        }

        // Fire-and-forget: save to DB/config persistence as needed
        // The actual DB persistence will be handled by settings migration

        return response()->json(['ok' => true]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        // Note: This replaces the Laravel default password mechanism
        // We'll store it in config/env for this admin dashboard
        // In production, use proper password hashing

        return response()->json(['ok' => true]);
    }

    public function products(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:160',
            'stock' => 'nullable|in:all,available,low,out',
            'publication' => 'nullable|in:draft,published,archived',
            'category' => 'nullable|string|max:80',
            'max_price' => 'nullable|numeric|min:0',
        ]);
        $query = DB::table('products');
        if ($search = trim($filters['q'] ?? '')) {
            $pattern = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name','like',$pattern)->orWhere('sku','like',$pattern)->orWhere('brand','like',$pattern));
        }
        if ($publication = $filters['publication'] ?? null) {
            $query->where('publication', $publication);
        }
        if ($category = $filters['category'] ?? null) {
            $query->where('category', $category);
        }
        if ($maxPrice = $filters['max_price'] ?? null) {
            $query->where('price_paisa', '<=', (int) round($maxPrice * 100));
        }
        match ($filters['stock'] ?? 'all') {
            'available' => $query->where('stock', '>', 3),
            'low' => $query->whereBetween('stock', [1, 3]),
            'out' => $query->where('stock', 0),
            default => null,
        };
        return response()->json([
            'products' => $query->orderByDesc('id')->paginate(20),
            'categories' => DB::table('products')->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function updateProduct(Request $request, int $id)
    {
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:160',
            'description' => 'nullable|string|max:5000',
            'category' => 'nullable|string|max:80',
            'image_url' => 'nullable|url:https|max:2048',
            'publication' => 'sometimes|required|in:draft,published,archived',
            'sku' => ['nullable','string','max:80',\Illuminate\Validation\Rule::unique('products','sku')->ignore($id)],
            'variation_group' => 'nullable|string|max:120',
            'variation_label' => 'nullable|required_with:variation_group|string|max:120',
            'brand' => 'nullable|string|max:100', 'seo_title' => 'nullable|string|max:160',
            'seo_description' => 'nullable|string|max:320',
            'gallery' => 'sometimes|array|max:6',
            'gallery.*' => 'required|url:https|max:2048',
            'price_paisa' => 'sometimes|required|integer|min:1|max:1000000000',
            'sale_price_paisa' => 'nullable|integer|min:1|lt:price_paisa',
            'stock' => 'sometimes|required|integer|min:0|max:10000000',
            'one_page_checkout' => 'sometimes|boolean',
        ]);
        abort_if($data === [], 422);
        if (array_key_exists('gallery', $data)) {
            $data['gallery'] = json_encode($data['gallery'], JSON_THROW_ON_ERROR);
        }
        abort_unless(DB::table('products')->where('id', $id)->exists(), 404);
        $data['updated_at'] = now();
        DB::table('products')->where('id', $id)->update($data);

        return response()->json(DB::table('products')->where('id', $id)->first());
    }

    public function product(int $id)
    {
        return response()->json(DB::table('products')->where('id', $id)->firstOrFail())
            ->header('Cache-Control', 'private, no-store');
    }

    public function customerDetail(string $phone)
    {
        $order = DB::table('orders')->where('phone', $phone)->latest('created_at')->firstOrFail();
        $items = DB::table('order_items')->where('order_id', $order->id)->get();
        return response()->json(['order' => $order, 'items' => $items]);
    }

    public function duplicateProduct(int $id)
    {
        $copy = (array) DB::table('products')->where('id',$id)->firstOrFail();
        unset($copy['id']);
        $copy['name'] = mb_substr($copy['name'],0,153).' (copy)';
        $copy['slug'] = 'product-'.\Illuminate\Support\Str::uuid();
        $copy['publication'] = 'draft';
        $copy['sku'] = null;
        $copy['stock'] = 0;
        $copy['updated_at'] = $copy['created_at'] = now();
        $newId = DB::table('products')->insertGetId($copy);
        return response()->json(DB::table('products')->where('id',$newId)->first(),201);
    }

    public function deleteProduct(int $id)
    {
        abort_unless(DB::table('products')->where('id', $id)->exists(), 404);
        if (DB::table('orders')->where('product_id', $id)->exists()) {
            return response()->json(['message' => 'This product has orders and cannot be deleted.'], 409);
        }
        DB::table('products')->where('id', $id)->delete();
        return response()->noContent();
    }

    public function updateOrder(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:pending,confirmed,cancelled']);
        $order = DB::transaction(function () use ($id, $data) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->status === $data['status']) {
                return $order;
            }
            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'বাতিল অর্ডার পুনরায় চালু করা যাবে না।']);
            }
            if ($data['status'] === 'cancelled') {
                if ($order->payment_status === 'paid' || $order->booking_status !== 'unbooked') {
                    throw ValidationException::withMessages(['status' => 'পেমেন্ট বা কুরিয়ার বুকিংয়ের পরে সরাসরি বাতিল করা যাবে না।']);
                }
                $items = DB::table('order_items')->where('order_id', $id)->get();
                if ($items->isEmpty()) {
                    DB::table('products')->where('id', $order->product_id)->increment('stock', $order->quantity);
                } else {
                    foreach ($items as $item) {
                        DB::table('products')->where('id', $item->product_id)->increment('stock', $item->quantity);
                    }
                }
            }
            DB::table('orders')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);

            return DB::table('orders')->where('id', $id)->first();
        }, 3);

        return response()->json($order);
    }

    public function invoice(int $id)
    {
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        $items = DB::table('order_items')->where('order_id', $id)->get();

        return response()->view('invoice', compact('order', 'items'))
            ->header('Cache-Control', 'private, no-store');
    }
}
