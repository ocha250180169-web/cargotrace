<?php

return [
    'delay_thresholds' => [
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_MAX', 6),
        'medium_max_hours' => (int) env('CARGOTRACE_DELAY_MEDIUM_MAX', 24),
    ],
    'news' => [
        'feed_url' => env('CARGOTRACE_NEWS_FEED_URL', 'https://www.supplychaindive.com/feeds/news/'),
        'cache_minutes' => (int) env('NEWS_CACHE_MINUTES', 30),
        'timeout' => (int) env('CARGOTRACE_HTTP_TIMEOUT', 8),
    ],
];
