<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shipping Zones
    |--------------------------------------------------------------------------
    |
    | Delivery charge (in BDT) for each shipping zone shown at checkout.
    |
    */

    'shipping' => [
        'inside_dhaka' => ['label' => 'Inside Dhaka', 'cost' => 70],
        'outside_dhaka' => ['label' => 'Outside Dhaka', 'cost' => 130],
    ],

    'free_shipping_over' => (int) env('SHOP_FREE_SHIPPING_OVER', 5000),

    'currency_symbol' => '৳',

];
