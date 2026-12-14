<?php
namespace App\Http\Controllers;

use App\Services\PurchaseTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketingController extends Controller
{
    public function retry(int $id)
    {
        $event = DB::table('tracking_events')->where('id', $id)->firstOrFail();
        abort_if($event->status === 'sending', 409, 'This event is already sending.');
        if ($event->status !== 'sent') {
            DB::table('tracking_events')->where('id', $id)->where('status', '!=', 'sending')
                ->update(['status' => 'pending', 'attempts' => 0, 'last_error' => null, 'updated_at' => now()]);
            app(PurchaseTracking::class)->sendPending($event->order_id);
        }
        return response()->json(['message' => 'Retry processed. Check event status.']);
    }

    public function feed()
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"></rss>');
        $channel = $xml->addChild('channel');
        $channel->addChild('title', htmlspecialchars(config('app.name'), ENT_XML1));
        $channel->addChild('link', htmlspecialchars(url('/'), ENT_XML1));
        foreach (DB::table('products')->where('publication', 'published')->orderBy('id')->cursor() as $product) {
            $item = $channel->addChild('item');
            foreach ([
                'id' => $product->sku ?: $product->id, 'title' => $product->name,
                'description' => strip_tags($product->description ?: $product->name),
                'link' => url('/products/'.$product->slug), 'image_link' => $product->image_url,
                'availability' => $product->stock > 0 ? 'in stock' : 'out of stock',
                'condition' => 'new', 'price' => number_format($product->price_paisa / 100, 2, '.', '').' BDT',
                'brand' => $product->brand ?: config('app.name'),
            ] as $key => $value) {
                $item->addChild('g:'.$key, htmlspecialchars((string) $value, ENT_XML1), 'http://base.google.com/ns/1.0');
            }
            if ($product->sale_price_paisa) {
                $item->addChild('g:sale_price', number_format($product->sale_price_paisa / 100, 2, '.', '').' BDT', 'http://base.google.com/ns/1.0');
            }
        }
        return response($xml->asXML(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function overview()
    {
        return response()->json([
            'feed_url' => url('/feeds/products.xml'),
            'published' => DB::table('products')->where('publication', 'published')->count(),
            'missing_images' => DB::table('products')->where('publication', 'published')->where(fn ($query) => $query->whereNull('image_url')->orWhere('image_url', ''))->count(),
            'meta_configured' => filled(config('commerce.meta_pixel_id')) && filled(config('commerce.meta_access_token')),
            'tiktok_configured' => filled(config('commerce.tiktok_pixel_id')) && filled(config('commerce.tiktok_access_token')),
            'pending' => DB::table('tracking_events')->where('status', '!=', 'sent')->count(),
        ]);
    }
}
