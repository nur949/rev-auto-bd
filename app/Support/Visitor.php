<?php

namespace App\Support;

use Illuminate\Http\Request;

class Visitor
{
    /**
     * The storefront keeps a random id in localStorage and sends it on every API call, so one browser can be
     * blocked without blocking everyone behind the same mobile network IP.
     */
    public static function deviceId(Request $request): ?string
    {
        $id = (string) $request->header('X-Device-Id');

        return preg_match('/^[A-Za-z0-9-]{16,64}$/', $id) === 1 ? $id : null;
    }
}
