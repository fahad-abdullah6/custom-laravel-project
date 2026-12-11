<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FulfilmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_gateway_validation_and_courier_booking(): void
    {
        config(['commerce.ssl_store' => 'test', 'commerce.ssl_password' => 'test', 'commerce.courier_key' => 'test', 'commerce.courier_secret' => 'test']);
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $this->actingAs($owner)->postJson('/admin/products', ['name' => 'Cup', 'price_paisa' => 15000, 'stock' => 2])->assertCreated();
        $slug = DB::table('products')->value('slug');
        $this->post('/products/'.$slug.'/order', ['quantity' => 2, 'customer' => 'Buyer', 'address' => 'Dhaka', 'city' => 'Dhaka', 'phone' => '01712345678', 'email' => 'buyer@example.com', 'payment_method' => 'online'])->assertSessionHas('payment_reference');
        $order = DB::table('orders')->first();
        $validation = ['status' => 'VALID', 'tran_id' => substr(str_replace('-', '', $order->reference), 0, 30), 'amount' => '300.00', 'currency' => 'BDT'];
        Http::fake([
            '*/gwprocess/*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay']),
            '*/validator/*' => Http::sequence()->push(array_merge($validation, ['amount' => '2.00']))->push($validation)->push($validation),
            '*/create_order' => Http::response(['status' => 200, 'consignment' => ['tracking_code' => 'TRACK123']]),
        ]);
        $this->post('/payments/start/'.$order->reference)->assertRedirect('https://sandbox.sslcommerz.com/pay');
        $this->post('/admin/orders/'.$order->id.'/book')->assertConflict();
        $callback = ['val_id' => 'example', 'tran_id' => $validation['tran_id'], 'value_a' => $order->reference];
        $this->post('/payments/confirm', $callback)->assertUnprocessable();
        $this->assertDatabaseHas('orders', ['payment_status' => 'unpaid']);
        $this->post('/payments/confirm', $callback)->assertOk();
        $this->post('/payments/confirm', $callback)->assertOk();
        $this->post('/admin/orders/'.$order->id.'/book')->assertRedirect();
        $this->assertDatabaseHas('orders', ['tracking_code' => 'TRACK123', 'payment_status' => 'paid']);
        $this->post('/admin/orders/'.$order->id.'/book')->assertConflict();
        Http::assertSentCount(5);
    }

    public function test_cart_payment_uses_all_items_and_delivery_charge(): void
    {
        config(['commerce.ssl_store' => 'demo-store', 'commerce.ssl_password' => 'demo-password']);
        Http::preventStrayRequests();
        $first = DB::table('products')->insertGetId([
            'name' => 'Cup', 'slug' => 'cup', 'price_paisa' => 15000, 'stock' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $second = DB::table('products')->insertGetId([
            'name' => 'Plate', 'slug' => 'plate', 'price_paisa' => 20000, 'stock' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->post('/checkout', [
            'customer' => 'Buyer', 'phone' => '01712345678', 'address' => 'Dhaka',
            'city' => 'Dhaka', 'email' => 'buyer@example.com', 'delivery_area' => 'inside',
            'payment_method' => 'online',
            'items' => [['id' => $first, 'quantity' => 1], ['id' => $second, 'quantity' => 1]],
        ])->assertSessionHas('payment_reference');
        $order = DB::table('orders')->first();
        Http::fake([
            '*/gwprocess/*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay']),
            '*/validator/*' => Http::response([
                'status' => 'VALID', 'tran_id' => substr(str_replace('-', '', $order->reference), 0, 30),
                'currency' => 'BDT', 'amount' => '420.00',
            ]),
        ]);
        $this->post('/payments/start/'.$order->reference)->assertRedirect('https://sandbox.sslcommerz.com/pay');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'gwprocess')
            && $request['total_amount'] === '420.00');
        $this->post('/payments/confirm', [
            'val_id' => 'demo', 'tran_id' => substr(str_replace('-', '', $order->reference), 0, 30),
            'value_a' => $order->reference,
        ])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'paid']);
    }
}
