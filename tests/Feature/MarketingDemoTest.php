<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketingDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_tracking_records_events_without_external_requests(): void
    {
        Http::fake();
        config(['commerce.tracking_mode' => 'demo']);
        $product = DB::table('products')->insertGetId(['name'=>'Cup','slug'=>'cup','price_paisa'=>10000,'stock'=>2]);
        $this->post('/checkout', [
            'customer'=>'Buyer','phone'=>'01712345678','address'=>'Dhaka',
            'items'=>[['id'=>$product,'quantity'=>1]],
        ])->assertRedirect();
        $this->assertDatabaseCount('tracking_events',2);
        $this->assertSame(2, DB::table('tracking_events')->where('status','demo')->count());
        Http::assertNothingSent();
    }
}
