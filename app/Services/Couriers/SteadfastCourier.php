<?php

namespace App\Services\Couriers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SteadfastCourier implements Courier
{
    private const BASE_URL = 'https://portal.packzy.com/api/v1';

    public function label(): string
    {
        return 'Steadfast';
    }

    public function isConfigured(): bool
    {
        return filled(Setting::get('steadfast_api_key')) && filled(Setting::get('steadfast_secret_key'));
    }

    public function book(Order $order): array
    {
        try {
            $response = Http::timeout(20)
                ->retry(1, 500, throw: false)
                ->acceptJson()
                ->withHeaders([
                    'Api-Key' => (string) Setting::get('steadfast_api_key'),
                    'Secret-Key' => (string) Setting::get('steadfast_secret_key'),
                ])
                ->post(self::BASE_URL.'/create_order', [
                    'invoice' => $order->order_number,
                    'recipient_name' => Str::limit($order->customer_name, 100, ''),
                    'recipient_phone' => Customer::normalizePhone($order->phone),
                    'recipient_address' => Str::limit(trim($order->address.', '.$order->city, ', '), 250, ''),
                    'cod_amount' => $order->total,
                    'note' => Str::limit((string) $order->note, 250, ''),
                ]);
        } catch (ConnectionException) {
            throw new CourierException('Could not reach Steadfast. Try again in a minute.');
        }

        $consignment = $response->json('consignment');

        if (! $response->successful() || ! is_array($consignment) || blank($consignment['consignment_id'] ?? null)) {
            throw CourierException::fromResponse('Steadfast', $response);
        }

        return [
            'consignment_id' => (string) $consignment['consignment_id'],
            'tracking_code' => (string) ($consignment['tracking_code'] ?? $consignment['consignment_id']),
            'status' => (string) ($consignment['status'] ?? 'in_review'),
        ];
    }

    public function trackingUrl(Order $order): ?string
    {
        return $order->tracking_code ? 'https://steadfast.com.bd/t/'.rawurlencode($order->tracking_code) : null;
    }
}
