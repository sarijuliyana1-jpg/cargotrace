<?php

return [
    /*
    | Group scenario parameters (given by the lecturer). Change them in .env, or the delay
    | threshold can be changed live by an administrator on the "Configuration" page.
    */
    'delay_threshold_hours' => (int) env('CARGOTRACE_DELAY_THRESHOLD', 12),

    // Severity bands for a late shipment (hours late): 0-6 LOW, >6-24 MEDIUM, >24 HIGH.
    'severity_bands' => ['low_max' => 6, 'medium_max' => 24],

    'default_map_center' => ['lat' => 1.2644, 'lng' => 103.8200],

    'group_scenario' => [
        'name' => env('CARGOTRACE_GROUP_NAME', 'Group A'),
        'route' => env('CARGOTRACE_GROUP_ROUTE', 'Southeast Asia to Europe'),
        'primary_exception' => env('CARGOTRACE_GROUP_EXCEPTION', 'CUSTOMS_HOLD'),
        'kpi' => env('CARGOTRACE_GROUP_KPI', 'On-time delivery rate'),
    ],

    // Currencies a shipment's declared cargo value can be stated in (ISO 4217 codes). Values are informational:
    // CargoTrace does not process payments (out of scope) and does not convert between currencies.
    'default_currency' => env('CARGOTRACE_CURRENCY', 'IDR'),
    'currencies' => ['IDR', 'USD', 'EUR', 'SGD', 'MYR', 'JPY', 'CNY', 'AUD', 'GBP'],

    // External services (no API key is required for these two providers).
    'weather' => [
        'url' => env('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast'),
        'timeout' => (int) env('WEATHER_API_TIMEOUT', 5),
        'api_key' => env('WEATHER_API_KEY'), // reserved for providers that need a key
    ],
    'geocoding' => [
        'url' => env('GEOCODING_URL', 'https://nominatim.openstreetmap.org/search'),
        'timeout' => (int) env('GEOCODING_TIMEOUT', 5),
        // Nominatim usage policy: identify your application with a User-Agent.
        'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace-UAS/1.0 (student project)'),
    ],
];
