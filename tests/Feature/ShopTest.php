<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_authenticated_owner_can_publish_and_read_orders(): void
    {
        $this->getJson('/admin/data')->assertUnauthorized();
        $this->postJson('/admin/products', [])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson('/admin/products', [
            'name' => 'কাপ', 'price_paisa' => 15500, 'stock' => 1,
        ])->assertCreated();
        $slug = DB::table('products')->value('slug');
        $this->get('/')->assertSee('কাপ');
        $this->get('/products/'.$slug)->assertSee('155.00');
        $this->post('/logout');
        $details = ['quantity' => 1, 'customer' => 'Test Buyer', 'phone' => '01712345678', 'address' => 'Dhaka'];
        $this->post('/products/'.$slug.'/order', $details + ['unit_price_paisa' => 1])->assertSessionHas('message');
        $this->assertDatabaseHas('orders', ['unit_price_paisa' => 15500, 'quantity' => 1]);
        $this->assertDatabaseHas('products', ['stock' => 0]);
        $this->post('/products/'.$slug.'/order', array_replace($details, ['phone' => '01812345678']))->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('orders', 1);
        $this->actingAs(User::firstOrFail())->getJson('/admin/data')->assertOk()
            ->assertJsonPath('stats.total', 1)->assertJsonPath('stats.value', 155)
            ->assertJsonPath('stats.low', 1)->assertJsonPath('stats.pending', 1)
            ->assertJsonPath('stats.days.6.count', 1)->assertJsonCount(7, 'stats.days');
    }

    public function test_cart_checkout_creates_one_order_with_all_items_and_cancellation_restores_stock(): void
    {
        $owner = User::factory()->create();
        $first = DB::table('products')->insertGetId([
            'name' => 'Chair', 'slug' => 'chair', 'price_paisa' => 50000, 'stock' => 3,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $second = DB::table('products')->insertGetId([
            'name' => 'Lamp', 'slug' => 'lamp', 'price_paisa' => 30000, 'stock' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->post('/checkout', [
            'customer' => 'Buyer', 'phone' => '01712345678', 'address' => 'Dhaka',
            'delivery_area' => 'inside',
            'items' => [['id' => $first, 'quantity' => 2], ['id' => $second, 'quantity' => 1]],
        ])->assertRedirect();

        $order = DB::table('orders')->firstOrFail();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertSame(130000, $order->subtotal_paisa);
        $this->assertSame(7000, $order->delivery_charge_paisa);
        $this->get('/thank-you/'.$order->reference)->assertSee('Chair')->assertSee('Lamp');
        $this->post('/checkout', [
            'customer' => 'Buyer', 'phone' => '01712345678', 'address' => 'Dhaka',
            'items' => [['id' => $first, 'quantity' => 2], ['id' => $second, 'quantity' => 1]],
        ])->assertSessionHasErrors('phone');
        $this->assertDatabaseCount('orders', 1);

        $this->actingAs($owner)->patchJson('/admin/orders/'.$order->id, ['status' => 'cancelled'])->assertOk();
        $this->assertDatabaseHas('products', ['id' => $first, 'stock' => 3]);
        $this->assertDatabaseHas('products', ['id' => $second, 'stock' => 2]);
        $this->patchJson('/admin/orders/'.$order->id, ['status' => 'cancelled'])->assertOk();
        $this->assertDatabaseHas('products', ['id' => $first, 'stock' => 3]);
    }

    public function test_checkout_draft_is_completed_with_order(): void
    {
        $productId = DB::table('products')->insertGetId([
            'name' => 'Cup', 'slug' => 'cup', 'price_paisa' => 15000, 'stock' => 2,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->get('/checkout')->assertOk();
        $token = session('checkout_draft_token');
        $this->postJson('/checkout/draft', [
            'token' => $token, 'phone' => '01712345678',
            'items' => [['id' => $productId, 'quantity' => 1]],
        ])->assertNoContent();
        $this->assertDatabaseHas('checkout_drafts', ['token' => $token, 'status' => 'open']);
        $this->post('/checkout', [
            'customer' => 'Buyer', 'phone' => '01712345678', 'address' => 'Dhaka',
            'items' => [['id' => $productId, 'quantity' => 1]],
        ])->assertRedirect();
        $this->assertDatabaseHas('checkout_drafts', ['token' => $token, 'status' => 'completed']);
    }
}
