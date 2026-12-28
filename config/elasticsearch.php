<?php

return [
    'enabled' => (bool) env('ELASTICSEARCH_ENABLED', true),

    'scheme' => env('ELASTICSEARCH_SCHEME', 'http'),
    'host' => env('ELASTICSEARCH_HOST', 'elasticsearch'),
    'port' => (int) env('ELASTICSEARCH_PORT', 9200),

    'timeout' => (float) env('ELASTICSEARCH_TIMEOUT', 3.0),
    'connect_timeout' => (float) env('ELASTICSEARCH_CONNECT_TIMEOUT', 1.0),
    'retries' => (int) env('ELASTICSEARCH_RETRIES', 1),

    'indices' => [
        'questions' => env('ELASTICSEARCH_QUESTIONS_INDEX', 'questions'),
    ],

    'bulk_size' => (int) env('ELASTICSEARCH_BULK_SIZE', 500),

    'log_channel' => env('ELASTICSEARCH_LOG_CHANNEL', 'elasticsearch'),

    'fallback' => [
        'enabled' => (bool) env('ELASTICSEARCH_FALLBACK_ENABLED', true),
    ],
];
