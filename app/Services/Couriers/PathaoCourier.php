<?php

namespace App\Services\Couriers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PathaoCourier implements Courier
{
    private const DEFAULT_BASE_URL = 'https://api-hermes.pathao.com';

    private const TOKEN_TTL_SECONDS = 3000;

    private const NORMAL_DELIVERY = 48;

    private const PARCEL_ITEM = 2;

    public function label(): string
    {
        return 'Pathao';
    }

    public function isConfigured(): bool
    {
        foreach (['pathao_client_id', 'pathao_client_secret', 'pathao_username', 'pathao_password', 'pathao_store_id', 'pathao_city_id', 'pathao_zone_id'] as $key) {
            if (blank(Setting::get($key))) {
                return false;
            }
        }

        return true;
    }

    public function book(Order $order): array
    {
        $response = $this->createOrder($order, $this->token());

        // A token revoked on Pathao's side stays cached until it expires, so drop it and try once more.
        if ($response->status() === 401) {
            Cache::forget($this->tokenCacheKey());
            $response = $this->createOrder($order, $this->token());
        }

        $data = $response->json('data');

        if (! $response->successful() || ! is_array($data) || blank($data['consignment_id'] ?? null)) {
            throw CourierException::fromResponse('Pathao', $response);
        }

        return [
            'consignment_id' => (string) $data['consignment_id'],
            'tracking_code' => (string) $data['consignment_id'],
            'status' => (string) ($data['order_status'] ?? 'pending'),
        ];
    }

    public function trackingUrl(Order $order): ?string
    {
        if (! $order->consignment_id) {
            return null;
        }

        return 'https://merchant.pathao.com/tracking?'.http_build_query([
            'consignment_id' => $order->consignment_id,
            'phone' => Customer::normalizePhone($order->phone),
        ]);
    }

    private function createOrder(Order $order, string $token): Response
    {
        $order->loadMissing('items');

        try {
            return Http::timeout(20)
                ->retry(1, 500, throw: false)
                ->acceptJson()
                ->withToken($token)
                ->post($this->baseUrl().'/aladdin/api/v1/orders', [
                    'store_id' => (int) Setting::get('pathao_store_id'),
                    'merchant_order_id' => $order->order_number,
                    'recipient_name' => Str::limit($order->customer_name, 100, ''),
                    'recipient_phone' => Customer::normalizePhone($order->phone),
                    'recipient_address' => Str::limit(trim($order->address.', '.$order->city, ', '), 220, ''),
                    'recipient_city' => (int) Setting::get('pathao_city_id'),
                    'recipient_zone' => (int) Setting::get('pathao_zone_id'),
                    'delivery_type' => self::NORMAL_DELIVERY,
                    'item_type' => self::PARCEL_ITEM,
                    'item_quantity' => max(1, (int) $order->items->sum('quantity')),
                    'item_weight' => (float) Setting::get('pathao_item_weight', 0.5),
                    'amount_to_collect' => $order->total,
                    'item_description' => Str::limit($order->items->pluck('product_name')->implode(', '), 250),
                    'special_instruction' => Str::limit((string) $order->note, 250, ''),
                ]);
        } catch (ConnectionException) {
            throw new CourierException('Could not reach Pathao. Try again in a minute.');
        }
    }

    private function token(): string
    {
        return Cache::remember($this->tokenCacheKey(), self::TOKEN_TTL_SECONDS, function (): string {
            try {
                $response = Http::timeout(20)
                    ->retry(1, 500, throw: false)
                    ->acceptJson()
                    ->post($this->baseUrl().'/aladdin/api/v1/issue-token', [
                        'client_id' => (string) Setting::get('pathao_client_id'),
                        'client_secret' => (string) Setting::get('pathao_client_secret'),
                        'username' => (string) Setting::get('pathao_username'),
                        'password' => (string) Setting::get('pathao_password'),
                        'grant_type' => 'password',
                    ]);
            } catch (ConnectionException) {
                throw new CourierException('Could not reach Pathao. Try again in a minute.');
            }

            $token = $response->json('access_token');

            // Throwing here keeps a failed login out of the cache.
            if (! $response->successful() || ! is_string($token) || $token === '') {
                throw new CourierException('Pathao login failed. Check the client and merchant credentials in Settings.');
            }

            return $token;
        });
    }

    /**
     * Changing any credential in Settings gives a new key, so a stale token is never reused.
     */
    private function tokenCacheKey(): string
    {
        return 'pathao.token.'.hash('sha256', implode('|', [
            $this->baseUrl(),
            Setting::get('pathao_client_id'),
            Setting::get('pathao_client_secret'),
            Setting::get('pathao_username'),
            Setting::get('pathao_password'),
        ]));
    }

    private function baseUrl(): string
    {
        return rtrim((string) Setting::get('pathao_base_url', self::DEFAULT_BASE_URL), '/');
    }
}
