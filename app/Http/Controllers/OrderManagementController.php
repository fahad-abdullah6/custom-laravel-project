<?php
namespace App\Http\Controllers;

use App\Services\StockHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderManagementController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:160', 'status' => 'nullable|in:pending,confirmed,processing,shipped,delivered,cancelled,returned']);
        $query = DB::table('orders');
        if ($term = trim($filters['q'] ?? '')) {
            $pattern = '%'.addcslashes($term, '%_\\').'%';
            $query->where(fn ($query) => $query->where('customer', 'like', $pattern)->orWhere('phone', 'like', $pattern)->orWhere('id', (int) ltrim($term, '#')));
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }
        return $query->latest('id')->paginate(20);
    }

    public function show(int $id)
    {
        return response()->json([
            'order' => DB::table('orders')->where('id', $id)->firstOrFail(),
            'items' => DB::table('order_items')->where('order_id', $id)->get(),
            'history' => DB::table('order_history')->where('order_id', $id)->latest('id')->get(),
        ]);
    }

    public static function log(int $id, string $action, string $details): void
    {
        DB::table('order_history')->insert([
            'order_id' => $id, 'user_id' => auth()->id(), 'action' => $action,
            'details' => $details, 'created_at' => now(),
        ]);
    }

    public function save(Request $request, int $id)
    {
        $data = $request->validate([
            'customer' => 'required|string|max:120', 'phone' => 'required|regex:/^(?:\\+?88)?01[3-9][0-9]{8}$/',
            'address' => 'required|string|max:1000', 'notes' => 'nullable|string|max:5000',
            'discount_paisa' => 'required|integer|min:0', 'delivery_charge_paisa' => 'required|integer|min:0|max:1000000',
        ]);
        DB::transaction(function () use ($id, $data) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            abort_unless(in_array($order->status, ['pending', 'confirmed', 'processing'], true) && $order->booking_status === 'unbooked' && $order->payment_status === 'unpaid', 422, 'Only unpaid, unbooked orders can be edited.');
            $gross = ($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity) + $order->discount_paisa;
            abort_if($data['discount_paisa'] > $gross, 422, 'Discount exceeds item value.');
            DB::table('orders')->where('id', $id)->update($data + ['subtotal_paisa' => $gross - $data['discount_paisa'], 'updated_at' => now()]);
            self::log($id, 'edited', 'Customer, delivery, discount and notes updated.');
        }, 3);
        return $this->show($id);
    }

    public function manual(Request $request)
    {
        $request->merge(['payment_method' => 'cod']);
        $response = app(ShopController::class)->placeCartOrder($request);
        $location = $response->headers->get('Location');
        $reference = basename(parse_url($location, PHP_URL_PATH));
        $order = DB::table('orders')->where('reference', $reference)->firstOrFail();
        self::log($order->id, 'manual_order', 'Created by staff.');
        return response()->json(['id' => $order->id], 201);
    }

    public function bulk(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'integer|distinct', 'status' => 'required|in:confirmed,processing,shipped,delivered,cancelled']);
        DB::transaction(function () use ($data) {
            sort($data['ids']);
            foreach ($data['ids'] as $id) {
                app(AdminCommerceController::class)->updateOrder(Request::create('/', 'PATCH', ['status' => $data['status']]), $id);
            }
        }, 3);
        return response()->json(['message' => count($data['ids']).' orders updated.']);
    }

    public function returned(Request $request, int $id)
    {
        $data = $request->validate(['note' => 'required|string|max:1000']);
        DB::transaction(function () use ($id, $data) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->returned_at) {
                return;
            }
            abort_unless(in_array($order->status, ['shipped', 'delivered'], true), 422, 'Return requires a shipped or delivered order.');
            $items = DB::table('order_items')->where('order_id', $id)->orderBy('product_id')->get();
            if ($items->isEmpty()) {
                $items = collect([(object) ['product_id' => $order->product_id, 'quantity' => $order->quantity]]);
            }
            foreach ($items as $item) {
                DB::table('products')->where('id', $item->product_id)->increment('stock', $item->quantity);
                StockHistory::record($item->product_id, $item->quantity, 'return', 'Order #'.$id);
            }
            DB::table('orders')->where('id', $id)->update(['status' => 'returned', 'returned_at' => now(), 'updated_at' => now()]);
            self::log($id, 'returned', $data['note']);
        }, 3);
        return $this->show($id);
    }

    public function refund(Request $request, int $id)
    {
        $data = $request->validate(['amount_paisa' => 'required|integer|min:1', 'reference' => 'required|string|max:200']);
        DB::transaction(function () use ($id, $data) {
            $order = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->refund_reference === $data['reference']) {
                return;
            }
            abort_unless($order->returned_at && ($order->payment_status === 'paid' || $order->payment_method === 'cod'), 422, 'Receive the return before recording a refund.');
            $total = ($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity) + $order->delivery_charge_paisa;
            abort_if($data['amount_paisa'] + $order->refunded_paisa > $total, 422, 'Refund exceeds order total.');
            DB::table('orders')->where('id', $id)->update([
                'refunded_paisa' => $order->refunded_paisa + $data['amount_paisa'], 'refund_reference' => $data['reference'], 'updated_at' => now(),
            ]);
            self::log($id, 'refund_recorded', $data['reference'].' · '.number_format($data['amount_paisa'] / 100, 2).' BDT');
        }, 3);
        return $this->show($id);
    }
}
