<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_credentials_send_purchase_and_retry_a_failed_provider(): void
    {
        config([
            'commerce.meta_pixel_id' => 'demo-meta-pixel',
            'commerce.meta_access_token' => 'demo-meta-token',
            'commerce.tiktok_pixel_id' => 'demo-tiktok-pixel',
            'commerce.tiktok_access_token' => 'demo-tiktok-token',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/*' => Http::response(['events_received' => 1]),
            'business-api.tiktok.com/*' => Http::sequence()
                ->push(['code' => 500], 500)->push(['code' => 0]),
        ]);
        DB::table('products')->insert([
            'name' => 'Cup', 'slug' => 'cup', 'price_paisa' => 15000, 'stock' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/')->assertOk()->assertSee('demo-meta-pixel')->assertSee('demo-tiktok-pixel');
        $this->get('/products/cup')->assertOk()->assertSee('ViewContent');

        $this->post('/products/cup/order', [
            'quantity' => 1, 'customer' => 'Buyer', 'phone' => '01712345678',
            'address' => 'Dhaka', 'payment_method' => 'cod',
        ])->assertRedirect();
        $order = DB::table('orders')->first();
        $this->get('/thank-you/'.$order->reference)->assertOk()->assertSee("'Purchase'", false);
        $this->assertDatabaseHas('tracking_events', ['provider' => 'meta', 'status' => 'sent']);
        $this->assertDatabaseHas('tracking_events', ['provider' => 'tiktok', 'status' => 'pending']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'graph.facebook.com')
            && $request['data'][0]['event_id'] === $order->reference
            && $request['data'][0]['custom_data']['value'] === 150.0);

        $this->travel(2)->minutes();
        $this->artisan('tracking:send')->assertExitCode(0);
        $this->assertDatabaseHas('tracking_events', ['provider' => 'tiktok', 'status' => 'sent']);
        Http::assertSentCount(3);
    }
}
