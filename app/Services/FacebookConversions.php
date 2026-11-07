<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class FacebookConversions
{
    private const GRAPH_VERSION = 'v21.0';

    public static function enabled(): bool
    {
        return Setting::get('fb_capi_enabled') === '1'
            && filled(Setting::get('fb_pixel_id'))
            && filled(Setting::get('fb_capi_token'));
    }

    /**
     * Server side Purchase. The event id is the order number, the same one the browser pixel sends,
     * so Meta counts the sale once.
     */
    public function purchase(Order $order, ?string $ip, ?string $userAgent, ?string $sourceUrl): void
    {
        if (! self::enabled()) {
            return;
        }

        $event = [
            'event_name' => 'Purchase',
            'event_time' => $order->created_at->timestamp,
            'event_id' => $order->order_number,
            'action_source' => 'website',
            'event_source_url' => $sourceUrl,
            'user_data' => array_filter([
                'ph' => [hash('sha256', '88'.Customer::normalizePhone($order->phone))],
                'fn' => [hash('sha256', mb_strtolower(trim(strtok((string) $order->customer_name, ' '))))],
                'ct' => [hash('sha256', mb_strtolower(str_replace(' ', '', (string) $order->city)))],
                'country' => [hash('sha256', 'bd')],
                'external_id' => $order->customer_id ? [hash('sha256', (string) $order->customer_id)] : null,
                'client_ip_address' => $ip,
                'client_user_agent' => $userAgent,
            ]),
            'custom_data' => [
                'currency' => 'BDT',
                'value' => $order->total,
                'order_id' => $order->order_number,
                'content_type' => 'product',
                'content_ids' => $order->items->pluck('product_id')->filter()->map(fn ($id) => (string) $id)->values()->all(),
                'num_items' => (int) $order->items->sum('quantity'),
            ],
        ];

        $payload = ['data' => [$event]];

        if ($testCode = Setting::get('fb_capi_test_code')) {
            $payload['test_event_code'] = $testCode;
        }

        try {
            $response = Http::timeout(8)
                ->asJson()
                ->post('https://graph.facebook.com/'.self::GRAPH_VERSION.'/'.Setting::get('fb_pixel_id').'/events?access_token='.urlencode((string) Setting::get('fb_capi_token')), $payload);

            if ($response->failed()) {
                Log::warning('Facebook Conversions API rejected a purchase.', ['order' => $order->order_number, 'status' => $response->status()]);
            }
        } catch (Throwable $e) {
            Log::warning('Facebook Conversions API unreachable.', ['order' => $order->order_number, 'error' => class_basename($e)]);
        }
    }
}
