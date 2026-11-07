<?php

namespace App\Support;

class Money
{
    /**
     * Whole taka with Indian digit grouping, matching the storefront: ৳1,25,000.
     */
    public static function bdt(int|float|null $amount): string
    {
        $amount = (int) round((float) $amount);
        $digits = (string) abs($amount);

        if (strlen($digits) > 3) {
            $head = substr($digits, 0, -3);
            $digits = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $head).','.substr($digits, -3);
        }

        return ($amount < 0 ? '-' : '').'৳'.$digits;
    }
}
