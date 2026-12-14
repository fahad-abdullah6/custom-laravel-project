<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_settings_encrypt_secrets_and_update_delivery(): void
    {
        $this->actingAs(User::factory()->create())->putJson('/admin/settings', [
            'name' => 'My Shop', 'inside_delivery' => 8500, 'outside_delivery' => 15000,
            'repeat_order_window_minutes' => 15, 'ssl_host' => 'sandbox.sslcommerz.com',
            'ssl_password' => 'example-secret',
        ])->assertOk();
        $this->assertNotSame('example-secret', DB::table('store_settings')->where('key', 'ssl_password')->value('value'));
        $this->getJson('/admin/settings')->assertJsonPath('ssl_password', '')->assertJsonPath('configured.ssl_password', true);
        $this->assertSame(8500, config('commerce.inside_delivery'));
        $this->get('/checkout')->assertOk()->assertSee('85.00');
    }
}
