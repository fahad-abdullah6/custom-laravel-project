<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class PurchaseTracking
{
    public function record(int $orderId): void
    {
        $order = DB::table('orders')->where('id', $orderId)->firstOrFail();
        foreach (['meta', 'tiktok'] as $provider) {
            if (! $this->configured($provider)) {
                continue;
            }
            DB::table('tracking_events')->insertOrIgnore([
                'order_id' => $orderId, 'provider' => $provider,
                'event_id' => $order->reference, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->sendPending($orderId);
    }

    public function sendPending(?int $orderId = null): void
    {
        DB::table('tracking_events')->where('status', 'sending')
            ->where('updated_at', '<', now()->subMinutes(10))
            ->update(['status' => 'pending', 'updated_at' => now()]);

        $query = DB::table('tracking_events')->where('status', 'pending')->where('attempts', '<', 10);
        if ($orderId !== null) {
            $query->where('order_id', $orderId);
        } else {
            $query->where('updated_at', '<=', now()->subMinute());
        }
        foreach ($query->orderBy('id')->limit(50)->get() as $event) {
            if (! $this->configured($event->provider)) {
                continue;
            }
            $claimed = DB::table('tracking_events')->where('id', $event->id)
                ->where('status', 'pending')->update([
                    'status' => 'sending', 'attempts' => $event->attempts + 1, 'updated_at' => now(),
                ]);
            if (! $claimed) {
                continue;
            }
            try {
                if (config('commerce.tracking_mode') === 'demo') {
                    DB::table('tracking_events')->where('id', $event->id)->update([
                        'status' => 'demo', 'last_error' => null, 'updated_at' => now(),
                    ]);
                    continue;
                }
                $order = DB::table('orders')->where('id', $event->order_id)->firstOrFail();
                $response = $event->provider === 'meta'
                    ? $this->sendMeta($order, $event->event_id)
                    : $this->sendTikTok($order, $event->event_id);
                $success = $response->successful() && ($event->provider === 'meta'
                    ? (int) $response->json('events_received') > 0
                    : (int) $response->json('code') === 0);
                DB::table('tracking_events')->where('id', $event->id)->update([
                    'status' => $success ? 'sent' : 'pending',
                    'last_error' => $success ? null : 'HTTP '.$response->status(), 'updated_at' => now(),
                ]);
            } catch (Throwable $exception) {
                DB::table('tracking_events')->where('id', $event->id)->update([
                    'status' => 'pending', 'last_error' => 'Transport error', 'updated_at' => now(),
                ]);
            }
        }
    }

    private function configured(string $provider): bool
    {
        return config('commerce.tracking_mode') === 'demo' || filled(config("commerce.{$provider}_pixel_id"))
            && filled(config("commerce.{$provider}_access_token"));
    }

    private function sendMeta(object $order, string $eventId)
    {
        $user = ['ph' => [hash('sha256', substr($order->phone, -11))]];
        if ($order->email) {
            $user['em'] = [hash('sha256', strtolower(trim($order->email)))];
        }
        return Http::timeout(5)->post('https://graph.facebook.com/'.config('commerce.meta_graph_version').'/'.config('commerce.meta_pixel_id').'/events', [
            'access_token' => config('commerce.meta_access_token'),
            'data' => [[
                'event_name' => 'Purchase', 'event_time' => strtotime($order->created_at),
                'event_id' => $eventId, 'action_source' => 'website',
                'event_source_url' => url('/thank-you/'.$order->reference),
                'user_data' => $user,
                'custom_data' => ['currency' => 'BDT', 'value' => $this->amount($order)],
            ]],
        ]);
    }

    private function sendTikTok(object $order, string $eventId)
    {
        $user = ['phone' => hash('sha256', substr($order->phone, -11))];
        if ($order->email) {
            $user['email'] = hash('sha256', strtolower(trim($order->email)));
        }
        return Http::withHeaders(['Access-Token' => config('commerce.tiktok_access_token')])
            ->timeout(5)->post('https://business-api.tiktok.com/open_api/v1.3/event/track/', [
                'event_source' => 'web', 'event_source_id' => config('commerce.tiktok_pixel_id'),
                'data' => [[
                    'event' => 'CompletePayment', 'event_time' => strtotime($order->created_at),
                    'event_id' => $eventId, 'user' => $user,
                    'page' => ['url' => url('/thank-you/'.$order->reference)],
                    'properties' => ['currency' => 'BDT', 'value' => $this->amount($order)],
                ]],
            ]);
    }

    private function amount(object $order): float
    {
        return (($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity)
            + ($order->delivery_charge_paisa ?? 0)) / 100;
    }
}
