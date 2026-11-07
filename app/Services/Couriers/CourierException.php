<?php

namespace App\Services\Couriers;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Carries a message that is safe to show staff: never raw response bodies, headers or credentials.
 */
class CourierException extends RuntimeException
{
    public static function fromResponse(string $courier, Response $response): self
    {
        if (in_array($response->status(), [401, 403], true)) {
            return new self("{$courier} rejected the API keys. Check them in Settings.");
        }

        $reason = self::firstMessage($response->json('errors')) ?? self::firstMessage($response->json('message'));

        return new self($reason
            ? "{$courier}: ".Str::limit(strip_tags($reason), 120)
            : "{$courier} answered with HTTP {$response->status()}.");
    }

    private static function firstMessage(mixed $value): ?string
    {
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if ($message = self::firstMessage($item)) {
                    return $message;
                }
            }
        }

        return null;
    }
}
