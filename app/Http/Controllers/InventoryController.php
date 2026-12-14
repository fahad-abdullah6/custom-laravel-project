<?php
namespace App\Http\Controllers;

use App\Services\StockHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function history(int $id)
    {
        abort_unless(DB::table('products')->where('id', $id)->exists(), 404);
        return DB::table('stock_movements')->where('product_id', $id)->latest('id')->paginate(30);
    }

    public function adjust(Request $request, int $id)
    {
        $data = $request->validate([
            'quantity' => 'required|integer|between:-10000000,10000000|not_in:0',
            'reason' => 'required|in:adjustment,purchase,damage',
            'note' => 'required|string|max:1000',
            'request_key' => 'required|uuid',
            'cost_paisa' => 'nullable|integer|min:0|max:1000000000',
        ]);
        abort_if($data['reason'] === 'purchase' && $data['quantity'] < 1, 422, 'Purchase quantity must be positive.');
        abort_if($data['reason'] === 'damage' && $data['quantity'] > 0, 422, 'Damage must reduce stock.');
        DB::transaction(function () use ($id, $data) {
            $product = DB::table('products')->where('id', $id)->lockForUpdate()->first();
            abort_unless($product, 404);
            $prior = DB::table('stock_movements')->where('request_key', $data['request_key'])->first();
            if ($prior) {
                abort_unless($prior->product_id === $id && $prior->quantity === $data['quantity'], 409, 'This request was already used.');
                return;
            }
            $balance = $product->stock + $data['quantity'];
            abort_if($balance < 0 || $balance > 10000000, 422, 'Stock must stay between 0 and 10,000,000.');
            DB::table('products')->where('id', $id)->update(['stock' => $balance, 'updated_at' => now()]);
            StockHistory::record($id, $data['quantity'], $data['reason'], $data['note'], $data['request_key'], $data['cost_paisa'] ?? null);
        }, 3);
        return response()->json(['message' => 'Stock updated.', 'stock' => DB::table('products')->where('id', $id)->value('stock')]);
    }
}
