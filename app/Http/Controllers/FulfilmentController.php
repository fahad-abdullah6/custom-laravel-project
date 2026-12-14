<?php

namespace App\Http\Controllers;

use App\Services\PurchaseTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class FulfilmentController extends Controller
{
    public function payment(string $reference)
    {
        $order = DB::table('orders')->where('reference', $reference)->where('payment_method', 'online')->firstOrFail();
        abort_unless(config('commerce.ssl_store') && config('commerce.ssl_password'), 503);
        abort_unless($order->payment_status === 'unpaid', 409);
        abort_if($order->status === 'cancelled', 409);
        $host = config('commerce.ssl_host');
        $transaction = substr(str_replace('-', '', $order->reference), 0, 30);
        $callback = rtrim(config('app.url'), '/').'/payments/';
        $totalPaisa = ($order->subtotal_paisa ?? $order->quantity * $order->unit_price_paisa)
            + ($order->delivery_charge_paisa ?? 0);
        $result = Http::asForm()->timeout(15)->post('https://'.$host.'/gwprocess/v4/api.php', [
            'store_id' => config('commerce.ssl_store'), 'store_passwd' => config('commerce.ssl_password'),
            'tran_id' => $transaction, 'value_a' => $order->reference, 'total_amount' => number_format($totalPaisa / 100, 2, '.', ''),
            'currency' => 'BDT', 'success_url' => $callback.'confirm', 'ipn_url' => $callback.'confirm',
            'fail_url' => $callback.'incomplete', 'cancel_url' => $callback.'incomplete',
            'product_name' => $order->product_name, 'product_category' => 'Retail', 'product_profile' => 'general',
            'cus_name' => $order->customer, 'cus_phone' => $order->phone, 'cus_email' => $order->email,
            'cus_add1' => $order->address, 'cus_city' => $order->city, 'cus_country' => 'Bangladesh',
            'shipping_method' => 'Courier', 'ship_name' => $order->customer, 'ship_add1' => $order->address,
            'ship_city' => $order->city, 'ship_country' => 'Bangladesh', 'num_of_item' => $order->quantity,
        ]);
        $url = $result->json('GatewayPageURL');
        abort_unless($result->successful() && $result->json('status') === 'SUCCESS' && is_string($url)
            && parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_HOST) === $host, 502);

        return redirect()->away($url);
    }

    public function confirm(Request $request)
    {
        $input = $request->validate(['val_id' => 'required|string|max:120', 'tran_id' => 'required|string|size:30', 'value_a' => 'required|uuid']);
        $order = DB::table('orders')->where('payment_method', 'online')->where('reference', $input['value_a'])->firstOrFail();
        abort_if($order->status === 'cancelled', 409);
        $transaction = substr(str_replace('-', '', $order->reference), 0, 30);
        abort_unless($transaction === $input['tran_id'], 422);
        abort_unless(config('commerce.ssl_password') && config('commerce.ssl_store'), 503);
        $verified = Http::timeout(15)->get('https://'.config('commerce.ssl_host').'/validator/api/validationserverAPI.php', [
            'val_id' => $input['val_id'], 'store_id' => config('commerce.ssl_store'),
            'store_passwd' => config('commerce.ssl_password'), 'format' => 'json',
        ]);
        abort_unless($verified->successful() && in_array($verified->json('status'), ['VALID', 'VALIDATED'], true)
            && $verified->json('tran_id') === $transaction
            && $verified->json('currency') === 'BDT' && is_numeric($verified->json('amount'))
            && (int) round($verified->json('amount') * 100) ===
                ($order->subtotal_paisa ?? $order->quantity * $order->unit_price_paisa)
                    + ($order->delivery_charge_paisa ?? 0), 422);
        DB::table('orders')->where('id', $order->id)->update(['payment_status' => 'paid', 'updated_at' => now()]);
        app(PurchaseTracking::class)->record($order->id);

        return response('পেমেন্ট নিশ্চিত হয়েছে।');
    }

    public function courierStatus(int $id)
    {
        abort_unless(config('commerce.courier_key') && config('commerce.courier_secret'), 422, 'Configure Steadfast credentials in Settings.');
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        try {
            $response = Http::withHeaders(['Api-Key' => config('commerce.courier_key'), 'Secret-Key' => config('commerce.courier_secret')])
                ->timeout(15)->get('https://portal.packzy.com/api/v1/status_by_invoice/ORD-'.$id);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            return response()->json(['message' => 'Courier connection failed. Try checking again.'], 502);
        }
        $status = $response->json('delivery_status');
        if ($response->successful() && $response->json('status') == 200 && is_string($status)) {
            DB::table('orders')->where('id', $id)->update([
                'booking_status' => 'booked', 'courier_status' => mb_substr($status, 0, 100), 'courier_error' => null, 'updated_at' => now(),
            ]);
            return response()->json(['message' => 'Courier status updated.']);
        }
        if ($response->status() === 404 && (int) $response->json('status') === 404 && $order->booking_status === 'pending_confirmation') {
            DB::table('orders')->where('id', $id)->update(['booking_status' => 'unbooked', 'courier_error' => null, 'updated_at' => now()]);
            return response()->json(['message' => 'Courier confirms no consignment. Booking can be retried.']);
        }
        return response()->json(['message' => 'Courier could not confirm the consignment. Check the merchant portal using invoice ORD-'.$id.'.'], 422);
    }

    public function book(int $id)
    {
        abort_unless(config('commerce.courier_key') && config('commerce.courier_secret'), 503);
        $order = DB::table('orders')->where('id', $id)->firstOrFail();
        abort_if($order->status === 'cancelled', 409);
        abort_if($order->payment_method === 'online' && $order->payment_status !== 'paid', 409);
        $claimed = DB::table('orders')->where('id', $id)->where('booking_status', 'unbooked')
            ->update(['booking_status' => 'pending_confirmation', 'updated_at' => now()]);
        abort_unless($claimed, 409);
        try {
        $result = Http::withHeaders(['Api-Key' => config('commerce.courier_key'), 'Secret-Key' => config('commerce.courier_secret')])
            ->timeout(15)->post('https://portal.packzy.com/api/v1/create_order', [
                'invoice' => 'ORD-'.$id, 'recipient_name' => $order->customer, 'recipient_address' => $order->address,
                'recipient_phone' => substr($order->phone, -11),
                'cod_amount' => $order->payment_method === 'cod'
                    ? (($order->subtotal_paisa ?? $order->unit_price_paisa * $order->quantity)
                        + ($order->delivery_charge_paisa ?? 0)) / 100 : 0,
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            DB::table('orders')->where('id', $id)->update(['courier_error' => 'Connection interrupted. Check courier status before retrying.', 'updated_at' => now()]);
            return back()->with('message', 'Courier response was interrupted. Use Check courier status to reconcile the booking.');
        }
        $tracking = $result->json('consignment.tracking_code');
        if (!$result->successful() || $result->json('status') != 200 || !is_string($tracking) || $tracking === '') {
            DB::table('orders')->where('id', $id)->update(['courier_error' => 'Provider response HTTP '.$result->status().'. Check courier status before retrying.', 'updated_at' => now()]);
            return back()->with('message', 'Courier booking needs reconciliation. Use Check courier status.');
        }
        DB::table('orders')->where('id', $id)->update(['booking_status' => 'booked', 'tracking_code' => $tracking, 'courier_error' => null, 'updated_at' => now()]);

        return back();
    }
}
