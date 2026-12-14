<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminSettingsController extends Controller
{
    public function index()
    {
        $settings = DB::table('settings')->orderBy('key')->get()->keyBy('key');
        return response()->json($settings);
    }

    public function update(Request $request, string $key)
    {
        $data = $request->validate([
            'value' => 'nullable',
        ]);

        $value = $data['value'] ?? null;

        // Handle numeric values
        if ($value !== null && is_numeric($value)) {
            $value = (int) $value;
        }

        DB::table('settings')
            ->upsert(
                [['key' => $key, 'value' => json_encode($value), 'updated_at' => now()]],
                ['key'],
                ['value', 'updated_at']
            );

        return response()->json(['ok' => true]);
    }

    public function deliveryCharges()
    {
        $inside = DB::table('settings')->where('key', 'delivery_inside_paisa')->value('value');
        $outside = DB::table('settings')->where('key', 'delivery_outside_paisa')->value('value');

        $insidePrice = $inside !== null ? (int) $inside : 7000;
        $outsidePrice = $outside !== null ? (int) $outside : 13000;

        return response()->json([
            'delivery_inside_paisa' => $insidePrice,
            'delivery_outside_paisa' => $outsidePrice,
        ]);
    }
}