<?php

return [
    // Fallback values for admin-editable settings (stored in the `settings` table).
    'defaults' => [
        'accepting_orders' => true,
        'currency' => env('FOODTECH_CURRENCY', 'MAD'),
        'delivery_fee_cents' => (int) env('FOODTECH_DELIVERY_FEE_CENTS', 1500),
        'custom_plate_fee_cents' => (int) env('FOODTECH_CUSTOM_PLATE_FEE_CENTS', 1000),
    ],

    // Interface languages. Arabic switches the whole layout to right-to-left.
    'locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'fr' => ['name' => 'French', 'native' => 'Français', 'dir' => 'ltr'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl'],
    ],

    'stock' => [
        // 'placed' reserves ingredients when the order is placed;
        // 'confirmed' deducts them when the kitchen accepts it.
        'deduct_on' => env('FOODTECH_STOCK_DEDUCT_ON', 'placed'),
    ],

    'delivery' => [
        'average_speed_kmh' => (float) env('FOODTECH_AVG_SPEED_KMH', 25),
        // Map default centre: Tangier city centre.
        'map_center' => [(float) env('FOODTECH_MAP_LAT', 35.7673), (float) env('FOODTECH_MAP_LNG', -5.8000)],
        // A location older than this (seconds) is shown as "stale".
        'stale_after' => 120,

        // Delivery zone: Tangier, Morocco only. Addresses outside this polygon
        // are refused on the map, at checkout and by the server.
        // Points are [latitude, longitude], drawn clockwise around the city
        // (Cap Spartel / Achakar, Medina & port, Malabata, Boukhalef & airport, Gzenaya).
        'zone' => [
            'name' => 'Tangier',
            'polygon' => [
                [35.8050, -5.9550],
                [35.7980, -5.8800],
                [35.7930, -5.8100],
                [35.7880, -5.7600],
                [35.7820, -5.7150],
                [35.7550, -5.6950],
                [35.7200, -5.7200],
                [35.6950, -5.7700],
                [35.6820, -5.8350],
                [35.6880, -5.9000],
                [35.7050, -5.9450],
                [35.7400, -5.9700],
                [35.7750, -5.9750],
            ],
        ],
    ],

    'notifications' => [
        'mail' => (bool) env('FOODTECH_MAIL_NOTIFICATIONS', false),
        // Bell polling interval (seconds) when WebSockets are not available.
        'poll_seconds' => (int) env('FOODTECH_NOTIFICATION_POLL', 15),
    ],

    // Nutrition & ordering assistant. With an API key, the AI converses and calls
    // backend tools (menu, stock, prices, nutrition maths, plans, order proposals);
    // every item, gram, price and macro comes from those tools, never from the model.
    // Without a key, a rule-based assistant answers in the same four languages.
    'ai' => [
        'provider' => env('AI_PROVIDER'),       // anthropic | openai | (empty = rule-based only)
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL'),
        'base_url' => env('AI_BASE_URL'),
        'max_tool_rounds' => (int) env('AI_MAX_TOOL_ROUNDS', 6),
        'timeout' => (int) env('AI_TIMEOUT', 30),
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
