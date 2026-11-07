<?php

namespace App\Services;

use App\Models\Setting;
use App\Services\Couriers\CourierException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class BdCourierFraudCheck
{
    private const ENDPOINT = 'https://bdcourier.com/api/courier-check';

    private const CACHE_SECONDS = 6 * 60 * 60;

    public function isConfigured(): bool
    {
        return filled(Setting::get('bdcourier_api_key'));
    }

    /**
     * @return array{rows: list<array{slug: string, name: string, total: int, success: int, cancelled: int, ratio: float}>, summary: array{slug: string, name: string, total: int, success: int, cancelled: int, ratio: float}|null}
     *
     * @throws CourierException
     */
    public function check(string $phone): array
    {
        if (! $this->isConfigured()) {
            throw new CourierException('Add the BD Courier API key in Settings to run fraud checks.');
        }

        // Only successful lookups are cached; the closure throws on failure so errors are retried next time.
        return Cache::remember('fraud-check.'.$phone, self::CACHE_SECONDS, fn (): array => $this->fetch($phone));
    }

    /**
     * @return array{rows: list<array{slug: string, name: string, total: int, success: int, cancelled: int, ratio: float}>, summary: array{slug: string, name: string, total: int, success: int, cancelled: int, ratio: float}|null}
     */
    private function fetch(string $phone): array
    {
        try {
            $response = Http::timeout(20)
                ->retry(1, 500, throw: false)
                ->acceptJson()
                ->withToken((string) Setting::get('bdcourier_api_key'))
                ->post(self::ENDPOINT, ['phone' => $phone]);
        } catch (ConnectionException) {
            throw new CourierException('Could not reach BD Courier. Try again in a minute.');
        }

        $json = $response->json();
        $data = is_array($json) ? ($json['courierData'] ?? $json['data'] ?? null) : null;

        if (! $response->successful() || ! is_array($data)) {
            throw CourierException::fromResponse('BD Courier', $response);
        }

        $rows = [];
        $summary = null;

        foreach ($data as $slug => $stats) {
            if (! is_array($stats)) {
                continue;
            }

            $row = $this->row((string) $slug, $stats);

            if ($row['slug'] === 'summary') {
                $summary = $row;
            } else {
                $rows[] = $row;
            }
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * @param  array<string, mixed>  $stats
     * @return array{slug: string, name: string, total: int, success: int, cancelled: int, ratio: float}
     */
    private function row(string $slug, array $stats): array
    {
        $total = (int) ($stats['total_parcel'] ?? $stats['total'] ?? 0);
        $success = (int) ($stats['success_parcel'] ?? $stats['success'] ?? 0);
        $ratio = $stats['success_ratio'] ?? null;
        $name = is_string($stats['name'] ?? null) ? $stats['name'] : ucfirst($slug);

        return [
            'slug' => strtolower(preg_replace('/[^a-z]/i', '', $slug)),
            'name' => mb_substr($name, 0, 40),
            'total' => $total,
            'success' => $success,
            'cancelled' => (int) ($stats['cancelled_parcel'] ?? $stats['cancel'] ?? $stats['cancelled'] ?? 0),
            'ratio' => is_numeric($ratio) ? round((float) $ratio, 2) : ($total > 0 ? round($success / $total * 100, 2) : 0.0),
        ];
    }
}
