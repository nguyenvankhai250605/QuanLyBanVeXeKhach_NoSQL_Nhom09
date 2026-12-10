<?php
return [
    'enabled' => env('NOSQL_ENABLED', false),
    'url' => env('NOSQL_URL', 'http://127.0.0.1:8091'),
    'token' => env('NOSQL_TOKEN', ''),
    'timeout' => (int) env('NOSQL_TIMEOUT', 8),
];
