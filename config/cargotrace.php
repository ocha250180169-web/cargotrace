<?php

return [
    'http_timeout' => (int) env('CARGOTRACE_HTTP_TIMEOUT', 8),
    'delay_thresholds' => [
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_MAX', 6),
        'medium_max_hours' => (int) env('CARGOTRACE_DELAY_MEDIUM_MAX', 24),
    ],
    'scenario' => [
        'group_name' => env('CARGOTRACE_GROUP_NAME', 'CargoTrace UAS Group'),
        'delay_threshold_hours' => (int) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 12),
        'main_route' => env('CARGOTRACE_MAIN_ROUTE', 'Southeast Asia -> Europe'),
        'main_exception' => env('CARGOTRACE_MAIN_EXCEPTION', 'CUSTOMS_HOLD'),
        'kpi' => env('CARGOTRACE_KPI', 'on_time_delivery_rate'),
    ],
    'news' => [
        'feed_url' => env('CARGOTRACE_NEWS_FEED_URL', 'https://www.supplychaindive.com/feeds/news/'),
        'cache_minutes' => (int) env('NEWS_CACHE_MINUTES', 30),
        'timeout' => (int) env('CARGOTRACE_HTTP_TIMEOUT', 8),
    ],
];
