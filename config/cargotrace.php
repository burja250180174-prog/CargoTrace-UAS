<?php

return [
    'name' => 'CargoTrace',
    'tagline' => 'Global Shipment Visibility & Tracking Platform',

    'roles' => [
        'admin' => 'Administrator',
        'operator' => 'Operator Logistik',
        'customer' => 'Pelanggan',
    ],

    'shipment_statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'DELIVERED',
    ],

    'delay_thresholds' => [
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (int) env('CARGOTRACE_DELAY_MEDIUM_MAX_HOURS', 24),
    ],

    'map' => [
        'provider' => env('MAP_PROVIDER', 'OpenStreetMap'),
        'tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        'default_latitude' => (float) env('MAP_DEFAULT_LATITUDE', -2.5489),
        'default_longitude' => (float) env('MAP_DEFAULT_LONGITUDE', 118.0149),
        'default_zoom' => (int) env('MAP_DEFAULT_ZOOM', 5),
    ],

    'external_apis' => [
        'ca_bundle' => env('EXTERNAL_API_CA_BUNDLE'),
        'geocoding' => [
            'url' => env('GEOCODING_API_URL', 'https://nominatim.openstreetmap.org/search'),
            'api_key' => env('GEOCODING_API_KEY'),
            'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace/1.0 (university-project)'),
            'limit' => (int) env('GEOCODING_RESULTS_LIMIT', 5),
            'connect_timeout' => (int) env('EXTERNAL_API_CONNECT_TIMEOUT', 3),
            'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 8),
            'cache_ttl_minutes' => (int) env('GEOCODING_CACHE_TTL_MINUTES', 30),
        ],
        'weather' => [
            'url' => env('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast'),
            'api_key' => env('WEATHER_API_KEY'),
            'connect_timeout' => (int) env('EXTERNAL_API_CONNECT_TIMEOUT', 3),
            'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 8),
            'cache_ttl_minutes' => (int) env('WEATHER_CACHE_TTL_MINUTES', 15),
            'auto_refresh_minutes' => (int) env('WEATHER_AUTO_REFRESH_MINUTES', 15),
        ],
    ],
];
