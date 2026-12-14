<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    public function customer(Request $request)
    {
        $data = $request->validate(['phone' => 'required|string|max:20']);
        $phone = substr(preg_replace('/[^0-9]/', '', $data['phone']), -11);
        abort_unless(preg_match('/^01[3-9][0-9]{8}$/', $phone), 422);
        $query = DB::table('orders')->whereRaw('SUBSTR(phone, -11) = ?', [$phone]);
        return response()->json([
            'orders' => (clone $query)->latest('id')->paginate(20),
            'summary' => (clone $query)->selectRaw('COUNT(*) as orders, SUM(CASE WHEN status NOT IN (?, ?) THEN COALESCE(subtotal_paisa, quantity * unit_price_paisa) ELSE 0 END) as value_paisa', ['cancelled', 'returned'])->first(),
        ]);
    }

    public function sales(Request $request)
    {
        $data = $request->validate([
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
        ]);
        abort_if(\Carbon\Carbon::parse($data['from'])->diffInDays($data['to']) > 366, 422, 'Choose up to one year.');
        $orders = DB::table('orders')->where('created_at', '>=', $data['from'].' 00:00:00')->where('created_at', '<', \Carbon\Carbon::parse($data['to'])->addDay());
        $sales = (clone $orders)->whereNotIn('status', ['cancelled', 'returned']);
        return response()->json([
            'summary' => (clone $sales)->selectRaw('COUNT(*) as orders, COALESCE(SUM(COALESCE(subtotal_paisa, quantity * unit_price_paisa)),0) as value_paisa, COALESCE(SUM(discount_paisa),0) as discounts_paisa, COALESCE(SUM(refunded_paisa),0) as refunds_paisa')->first(),
            'daily' => (clone $sales)->selectRaw('DATE(created_at) as day, COUNT(*) as orders, SUM(COALESCE(subtotal_paisa, quantity * unit_price_paisa)) as value_paisa')->groupByRaw('DATE(created_at)')->orderBy('day')->get(),
            'statuses' => (clone $orders)->selectRaw('status, COUNT(*) as total')->groupBy('status')->get(),
            'products' => DB::table('order_items as i')->joinSub((clone $sales)->select('id'), 'o', 'o.id', '=', 'i.order_id')
                ->selectRaw('i.product_id, MAX(i.product_name) as name, SUM(i.quantity) as units, SUM(i.quantity * i.unit_price_paisa) as value_paisa')
                ->groupBy('i.product_id')->orderByDesc('units')->limit(30)->get(),
            'stock' => DB::table('products')->where('publication', '!=', 'archived')->where('stock', '<=', 3)->orderBy('stock')->limit(100)->get(['id', 'name', 'sku', 'stock']),
        ]);
    }
}
