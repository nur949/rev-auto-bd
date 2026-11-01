<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Shipping Zones
    |--------------------------------------------------------------------------
    |
    | Delivery charge (in BDT) for each shipping zone. The customer only picks
    | a district at checkout; the zone and charge follow from it.
    |
    */

    'shipping' => [
        'inside_dhaka' => ['label' => 'Inside Dhaka', 'cost' => 80],
        'nearby_dhaka' => ['label' => 'Near Dhaka', 'cost' => 100],
        'outside_dhaka' => ['label' => 'Outside Dhaka', 'cost' => 130],
    ],

    'inside_dhaka_districts' => ['Dhaka'],

    'nearby_dhaka_districts' => ['Gazipur', 'Narayanganj', 'Munshiganj', 'Manikganj', 'Narsingdi'],

    /*
    |--------------------------------------------------------------------------
    | Districts
    |--------------------------------------------------------------------------
    |
    | All 64 districts, grouped by division for the checkout dropdown.
    |
    */

    'divisions' => [
        'Dhaka' => ['Dhaka', 'Faridpur', 'Gazipur', 'Gopalganj', 'Kishoreganj', 'Madaripur', 'Manikganj', 'Munshiganj', 'Narayanganj', 'Narsingdi', 'Rajbari', 'Shariatpur', 'Tangail'],
        'Chattogram' => ['Bandarban', 'Brahmanbaria', 'Chandpur', 'Chattogram', "Cox's Bazar", 'Cumilla', 'Feni', 'Khagrachhari', 'Lakshmipur', 'Noakhali', 'Rangamati'],
        'Rajshahi' => ['Bogura', 'Chapai Nawabganj', 'Joypurhat', 'Naogaon', 'Natore', 'Pabna', 'Rajshahi', 'Sirajganj'],
        'Khulna' => ['Bagerhat', 'Chuadanga', 'Jashore', 'Jhenaidah', 'Khulna', 'Kushtia', 'Magura', 'Meherpur', 'Narail', 'Satkhira'],
        'Barishal' => ['Barguna', 'Barishal', 'Bhola', 'Jhalokati', 'Patuakhali', 'Pirojpur'],
        'Sylhet' => ['Habiganj', 'Moulvibazar', 'Sunamganj', 'Sylhet'],
        'Rangpur' => ['Dinajpur', 'Gaibandha', 'Kurigram', 'Lalmonirhat', 'Nilphamari', 'Panchagarh', 'Rangpur', 'Thakurgaon'],
        'Mymensingh' => ['Jamalpur', 'Mymensingh', 'Netrokona', 'Sherpur'],
    ],

    'free_shipping_over' => (int) env('SHOP_FREE_SHIPPING_OVER', 5000),

    'currency_symbol' => '৳',

];
