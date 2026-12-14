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
        $query = DB::table('orders')->whereNotNull('phone')
            ->selectRaw('MAX(customer) as name, phone, COUNT(*) as orders, MAX(created_at) as last_order, SUM(COALESCE(subtotal_paisa, quantity * unit_price_paisa)) as spent_paisa')
            ->groupBy('phone');
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('customer', 'like', '%'.addcslashes($search, '%_\\').'%')
                    ->orWhere('phone', 'like', '%'.addcslashes($search, '%_\\').'%');
            });
        }
        return response()->json($query->orderByDesc('last_order')->paginate(20))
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

    public function trackingEvents()
    {
        return response()->json(DB::table('tracking_events')
            ->select('id', 'order_id', 'provider', 'status', 'attempts', 'last_error', 'updated_at')
            ->latest('id')->paginate(30));
    }

    public function products(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:160',
            'stock' => 'nullable|in:all,available,low,out',
            'publication' => 'nullable|in:draft,published,archived',
            'category' => 'nullable|string|max:80',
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
        DB::transaction(function () use ($id, $data) {
            $product = DB::table('products')->where('id', $id)->lockForUpdate()->first();
            abort_unless($product, 404);
            DB::table('products')->where('id', $id)->update($data + ['updated_at' => now()]);
            if (array_key_exists('stock', $data) && (int) $data['stock'] !== (int) $product->stock) {
                \App\Services\StockHistory::record($id, (int) $data['stock'] - $product->stock, 'product_edit');
            }
        }, 3);

        return response()->json(DB::table('products')->where('id', $id)->first());
    }

    public function product(int $id)
    {
        return response()->json(DB::table('products')->where('id', $id)->firstOrFail())
            ->header('Cache-Control', 'private, no-store');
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
        $data = $request->validate(['status' => 'required|in:pending,confirmed,processing,shipped,delivered,cancelled']);
        $order = DB::transaction(function () use ($id, $data) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->status === $data['status']) {
                return $order;
            }
            if (in_array($order->status, ['cancelled', 'returned', 'delivered'], true)) {
                throw ValidationException::withMessages(['status' => 'বাতিল অর্ডার পুনরায় চালু করা যাবে না।']);
            }
            $allowed = [
                'pending' => ['confirmed', 'cancelled'], 'confirmed' => ['processing', 'shipped', 'cancelled'],
                'processing' => ['shipped', 'cancelled'], 'shipped' => ['delivered'],
            ];
            abort_unless(in_array($data['status'], $allowed[$order->status] ?? [], true), 422, 'Invalid order status transition.');
            if ($data['status'] === 'cancelled') {
                if ($order->payment_status === 'paid' || $order->booking_status !== 'unbooked') {
                    throw ValidationException::withMessages(['status' => 'পেমেন্ট বা কুরিয়ার বুকিংয়ের পরে সরাসরি বাতিল করা যাবে না।']);
                }
                $items = DB::table('order_items')->where('order_id', $id)->get();
                if ($items->isEmpty()) {
                    DB::table('products')->where('id', $order->product_id)->increment('stock', $order->quantity);
                    \App\Services\StockHistory::record($order->product_id, $order->quantity, 'cancellation', 'Order #'.$id);
                } else {
                    foreach ($items as $item) {
                        DB::table('products')->where('id', $item->product_id)->increment('stock', $item->quantity);
                        \App\Services\StockHistory::record($item->product_id, $item->quantity, 'cancellation', 'Order #'.$id);
                    }
                }
            }
            DB::table('orders')->where('id', $id)->update(['status' => $data['status'], 'updated_at' => now()]);
            OrderManagementController::log($id, 'status', $order->status.' → '.$data['status']);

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
