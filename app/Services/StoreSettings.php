<?php
namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class StoreSettings
{
    public const SECRETS = ['ssl_password', 'courier_key', 'courier_secret', 'meta_access_token', 'tiktok_access_token'];
    public const MAP = [
        'tracking_mode' => 'commerce.tracking_mode',
        'product_layout' => 'store.product_layout',
        'shop_layout' => 'store.shop_layout',
        'category_layout' => 'store.category_layout',
        'cart_layout' => 'store.cart_layout',
        'checkout_layout' => 'store.checkout_layout',
        'name' => 'app.name', 'phone' => 'store.phone', 'address' => 'store.address',
        'description' => 'store.description', 'inside_delivery' => 'commerce.inside_delivery',
        'outside_delivery' => 'commerce.outside_delivery', 'repeat_order_window_minutes' => 'commerce.repeat_order_window_minutes',
        'ssl_store' => 'commerce.ssl_store', 'ssl_password' => 'commerce.ssl_password', 'ssl_host' => 'commerce.ssl_host',
        'courier_key' => 'commerce.courier_key', 'courier_secret' => 'commerce.courier_secret',
        'meta_pixel_id' => 'commerce.meta_pixel_id', 'meta_access_token' => 'commerce.meta_access_token',
        'tiktok_pixel_id' => 'commerce.tiktok_pixel_id', 'tiktok_access_token' => 'commerce.tiktok_access_token',
    ];

    public static function apply(): void
    {
        foreach (DB::table('store_settings')->get() as $setting) {
            if (isset(self::MAP[$setting->key])) {
                config([self::MAP[$setting->key] => in_array($setting->key, self::SECRETS, true)
                    ? Crypt::decryptString($setting->value) : json_decode($setting->value, true)]);
            }
        }
    }
}
