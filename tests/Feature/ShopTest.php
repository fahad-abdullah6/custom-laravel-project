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
        $this->post('/products/'.$slug.'/order', $details)->assertSessionHasErrors('quantity');
        $this->assertDatabaseCount('orders', 1);
        $this->actingAs(User::firstOrFail())->getJson('/admin/data')->assertOk()
            ->assertJsonPath('stats.total', 1)->assertJsonPath('stats.value', 155)
            ->assertJsonPath('stats.low', 1)->assertJsonPath('stats.pending', 1)
            ->assertJsonPath('stats.days.6.count', 1)->assertJsonCount(7, 'stats.days');
    }
}
