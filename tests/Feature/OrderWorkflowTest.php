<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_order_discount_lifecycle_and_return_are_consistent(): void
    {
        $id = DB::table('products')->insertGetId(['name'=>'Cup','slug'=>'cup','price_paisa'=>10000,'stock'=>5]);
        $this->actingAs(User::factory()->create());
        $response = $this->postJson('/admin/orders', [
            'customer'=>'Buyer','phone'=>'01712345678','address'=>'Dhaka','delivery_area'=>'inside',
            'items'=>[['id'=>$id,'quantity'=>2]],
        ])->assertCreated();
        $orderId = $response->json('id');
        $this->putJson('/admin/orders/'.$orderId, [
            'customer'=>'Buyer','phone'=>'01712345678','address'=>'Dhaka','notes'=>'Call before delivery',
            'discount_paisa'=>2000,'delivery_charge_paisa'=>5000,
        ])->assertOk()->assertJsonPath('order.subtotal_paisa',18000);
        foreach (['confirmed','processing','shipped','delivered'] as $status) {
            $this->patchJson('/admin/orders/'.$orderId,['status'=>$status])->assertOk();
        }
        $this->postJson('/admin/orders/'.$orderId.'/return',['note'=>'Received unused'])->assertOk();
        $this->postJson('/admin/orders/'.$orderId.'/return',['note'=>'Retry'])->assertOk();
        $this->assertDatabaseHas('products',['id'=>$id,'stock'=>5]);
        $this->postJson('/admin/orders/'.$orderId.'/refund',['amount_paisa'=>23000,'reference'=>'Cash receipt 1'])->assertOk();
        $this->postJson('/admin/orders/'.$orderId.'/refund',['amount_paisa'=>23000,'reference'=>'Cash receipt 1'])->assertOk();
        $this->assertDatabaseHas('orders',['id'=>$orderId,'refunded_paisa'=>23000]);
    }
}
