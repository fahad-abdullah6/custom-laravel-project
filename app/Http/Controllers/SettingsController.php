<?php
namespace App\Http\Controllers;

use App\Services\StoreSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index()
    {
        $values = [];
        foreach (StoreSettings::MAP as $key => $config) {
            $values[$key] = in_array($key, StoreSettings::SECRETS, true) ? '' : config($config);
        }
        $values['configured'] = [];
        foreach (StoreSettings::SECRETS as $key) {
            $values['configured'][$key] = filled(config(StoreSettings::MAP[$key]));
        }
        return response()->json($values)->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'tracking_mode' => 'sometimes|required|in:demo,live',
            'product_layout' => 'sometimes|nullable|in:classic,wide,compact',
            'shop_layout' => 'sometimes|nullable|in:classic,wide,compact',
            'category_layout' => 'sometimes|nullable|in:classic,wide,compact',
            'cart_layout' => 'sometimes|nullable|in:classic,wide,compact',
            'checkout_layout' => 'sometimes|nullable|in:classic,wide,compact',
            'name' => 'required|string|max:120', 'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500', 'description' => 'nullable|string|max:1000',
            'inside_delivery' => 'required|integer|min:0|max:1000000',
            'outside_delivery' => 'required|integer|min:0|max:1000000',
            'repeat_order_window_minutes' => 'required|integer|min:0|max:1440',
            'ssl_store' => 'nullable|string|max:200', 'ssl_password' => 'nullable|string|max:1000',
            'ssl_host' => 'required|in:sandbox.sslcommerz.com,securepay.sslcommerz.com',
            'courier_key' => 'nullable|string|max:1000', 'courier_secret' => 'nullable|string|max:1000',
            'meta_pixel_id' => 'nullable|regex:/^[0-9]+$/|max:80',
            'meta_access_token' => 'nullable|string|max:2000',
            'tiktok_pixel_id' => 'nullable|alpha_num|max:80', 'tiktok_access_token' => 'nullable|string|max:2000',
        ]);
        DB::transaction(function () use ($data) {
            foreach ($data as $key => $value) {
                if (in_array($key, StoreSettings::SECRETS, true) && blank($value)) {
                    continue;
                }
                DB::table('store_settings')->upsert([[
                    'key' => $key, 'value' => in_array($key, StoreSettings::SECRETS, true)
                        ? Crypt::encryptString($value) : json_encode($value, JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]], ['key'], ['value', 'updated_at']);
            }
        });
        StoreSettings::apply();
        return response()->json(['message' => 'Store settings saved.']);
    }
}
