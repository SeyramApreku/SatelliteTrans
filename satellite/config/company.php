<?php
// AI assistance ~10% · Student work ~90%. Business facts from the public company and contact pages.
defined('ST_APP') || exit;
return [
    'name' => 'Satellite Trans',
    'website' => 'https://satellitetransghana.com/',
    'phone' => '+233 24 457 5212',
    'email' => 'info@satellitetransghana.com',
    'address' => 'Plot 30F, Aflao–Dahwenya Road, Community 25, Tema, Ghana',
    'owner_contact' => '', // Supply the approved representative in the private submission.
    'vehicles' => ['Box truck','Flatbed truck','Tanker truck','Tractor-trailer'],
    'fleet_specs' => [
        'Box truck' => ['capacity' => 'Up to 5 tonnes', 'max_tonnes' => 5, 'best_for' => 'Furniture, cartons, retail stock', 'icon' => 'boxes', 'base_ghs' => 850, 'per_km_ghs' => 14, 'sample_route' => ['Tema','Accra']],
        'Flatbed truck' => ['capacity' => 'Up to 15 tonnes', 'max_tonnes' => 15, 'best_for' => 'Machinery, building materials', 'icon' => 'plant', 'base_ghs' => 1400, 'per_km_ghs' => 20, 'sample_route' => ['Tema','Kumasi']],
        'Tanker truck' => ['capacity' => '10,000 – 30,000 L', 'max_tonnes' => 30, 'best_for' => 'Fuel, water, bulk liquids', 'icon' => 'liquid', 'base_ghs' => 1800, 'per_km_ghs' => 24, 'sample_route' => ['Tema','Takoradi']],
        'Tractor-trailer' => ['capacity' => '20 – 40 ft / 30 tonnes', 'max_tonnes' => 30, 'best_for' => 'Containers, full long-haul loads', 'icon' => 'haul', 'base_ghs' => 2200, 'per_km_ghs' => 28, 'sample_route' => ['Tema','Tamale']],
    ],
    // Instant (fixed-price) bookings: how many days a customer has to pay before the price lapses.
    'instant_pay_days' => 2,
    'categories' => ['General cargo','Machinery & equipment','Construction materials','Packaged goods','Liquids','Other'],
];
