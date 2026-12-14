<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class StockHistory
{
    public static function record(int $productId, int $quantity, string $reason, ?string $note = null, ?string $requestKey = null, ?int $cost = null): void
    {
        DB::table('stock_movements')->insert([
            'product_id' => $productId, 'quantity' => $quantity,
            'balance' => DB::table('products')->where('id', $productId)->value('stock'),
            'reason' => $reason, 'note' => $note, 'user_id' => auth()->id(),
            'request_key' => $requestKey, 'cost_paisa' => $cost, 'created_at' => now(),
        ]);
    }
}
