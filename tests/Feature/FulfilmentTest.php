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
}
