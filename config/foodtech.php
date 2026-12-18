<?php

return [
    // Fallback values for admin-editable settings (stored in the `settings` table).
    'defaults' => [
        'accepting_orders' => true,
        'currency' => env('FOODTECH_CURRENCY', 'MAD'),
        'delivery_fee_cents' => (int) env('FOODTECH_DELIVERY_FEE_CENTS', 1500),
        'custom_plate_fee_cents' => (int) env('FOODTECH_CUSTOM_PLATE_FEE_CENTS', 1000),
    ],

    'stock' => [
        // 'placed' reserves ingredients when the order is placed;
        // 'confirmed' deducts them when the kitchen accepts it.
        'deduct_on' => env('FOODTECH_STOCK_DEDUCT_ON', 'placed'),
    ],

    'delivery' => [
        'average_speed_kmh' => (float) env('FOODTECH_AVG_SPEED_KMH', 25),
        // Map default centre (Casablanca) when no pin is set.
        'map_center' => [(float) env('FOODTECH_MAP_LAT', 33.5731), (float) env('FOODTECH_MAP_LNG', -7.5898)],
        // A location older than this (seconds) is shown as "stale".
        'stale_after' => 120,
    ],

    'notifications' => [
        'mail' => (bool) env('FOODTECH_MAIL_NOTIFICATIONS', false),
    ],

    // Hybrid chatbot: the AI only interprets the request; meals always come from the DB.
    'ai' => [
        'provider' => env('AI_PROVIDER'),       // anthropic | openai | (empty = rule-based only)
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL'),
        'base_url' => env('AI_BASE_URL'),
    ],

    'time_slots' => [
        'lunch' => ['label' => 'Lunch', 'window' => '12:00 – 14:00', 'hour' => 12],
        'dinner' => ['label' => 'Dinner', 'window' => '19:00 – 21:00', 'hour' => 19],
    ],

    // Subscription meals become kitchen orders this many days ahead (cron at 05:00).
    'subscriptions' => [
        'generate_days_ahead' => 0,
    ],
];
