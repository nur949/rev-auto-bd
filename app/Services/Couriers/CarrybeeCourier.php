<?php

namespace App\Services\Couriers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CarrybeeCourier implements Courier
{
    private const DEFAULT_BASE_URL = 'https://api.carrybee.co';

    public function label(): string
    {
        return 'Carrybee';
    }

    public function isConfigured(): bool
    {
        return filled(Setting::get('carrybee_api_key'));
    }

    public function book(Order $order): array
    {
        $order->loadMissing('items');
        $secret = Setting::get('carrybee_secret_key');

        try {
            $response = Http::timeout(20)
                ->retry(1, 500, throw: false)
                ->acceptJson()
                ->withToken((string) Setting::get('carrybee_api_key'))
                ->withHeaders(filled($secret) ? ['Secret-Key' => (string) $secret] : [])
                ->post($this->baseUrl().'/api/v1/orders', [
                    'merchant_order_id' => $order->order_number,
                    'invoice' => $order->order_number,
                    'recipient_name' => Str::limit($order->customer_name, 100, ''),
                    'recipient_phone' => Customer::normalizePhone($order->phone),
                    'recipient_address' => Str::limit(trim($order->address.', '.$order->city, ', '), 250, ''),
                    'recipient_city' => (string) Setting::get('carrybee_city', $order->city ?: 'Dhaka'),
                    'amount_to_collect' => $order->total,
                    'cod_amount' => $order->total,
                    'item_quantity' => max(1, (int) $order->items->sum('quantity')),
                    'item_weight' => (float) Setting::get('carrybee_item_weight', 0.5),
                    'item_description' => Str::limit($order->items->pluck('product_name')->implode(', '), 250),
                    'note' => Str::limit((string) $order->note, 250, ''),
                ]);
        } catch (ConnectionException) {
            throw new CourierException('Could not reach Carrybee. Try again in a minute.');
        }

        // Carrybee has returned the consignment under different keys across API versions.
        $json = $response->json();
        $consignment = is_array($json) ? ($json['data']['consignment_id']
            ?? $json['consignment']['consignment_id']
            ?? $json['consignment_id']
            ?? $json['data']['tracking_id']
            ?? null) : null;

        if (! $response->successful() || ! is_scalar($consignment) || (string) $consignment === '') {
            throw CourierException::fromResponse('Carrybee', $response);
        }

        $tracking = $json['data']['tracking_code']
            ?? $json['consignment']['tracking_code']
            ?? $json['data']['tracking_id']
            ?? $consignment;

        return [
            'consignment_id' => (string) $consignment,
            'tracking_code' => is_scalar($tracking) ? (string) $tracking : (string) $consignment,
            'status' => is_scalar($json['data']['status'] ?? null) ? (string) $json['data']['status'] : 'pending',
        ];
    }

    public function trackingUrl(Order $order): ?string
    {
        return null;
    }

    private function baseUrl(): string
    {
        return rtrim((string) Setting::get('carrybee_base_url', self::DEFAULT_BASE_URL), '/');
    }
}
