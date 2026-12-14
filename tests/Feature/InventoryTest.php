<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_retry_records_once_and_damage_cannot_oversell(): void
    {
        $id = DB::table('products')->insertGetId(['name' => 'Cup', 'slug' => 'cup', 'price_paisa' => 10000, 'stock' => 2]);
        $this->actingAs(User::factory()->create());
        $data = ['quantity' => 5, 'reason' => 'purchase', 'note' => 'Supplier invoice 10', 'request_key' => (string) Str::uuid()];
        $this->postJson('/admin/inventory/'.$id.'/adjust', $data)->assertOk()->assertJsonPath('stock', 7);
        $this->postJson('/admin/inventory/'.$id.'/adjust', $data)->assertOk()->assertJsonPath('stock', 7);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->postJson('/admin/inventory/'.$id.'/adjust', array_replace($data, [
            'quantity' => -8, 'reason' => 'damage', 'request_key' => (string) Str::uuid(),
        ]))->assertStatus(422);
        $this->assertDatabaseHas('products', ['id' => $id, 'stock' => 7]);
        $this->patchJson('/admin/products/'.$id, ['stock' => 9])->assertOk();
        $this->assertDatabaseHas('stock_movements', ['product_id' => $id, 'quantity' => 2, 'reason' => 'product_edit', 'balance' => 9]);
    }
}
