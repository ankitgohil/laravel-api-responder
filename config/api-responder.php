<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | JSON Response Keys
    |--------------------------------------------------------------------------
    |
    | Customize the top-level keys used in standardized JSON API responses.
    |
    */
    'keys' => [
        'status' => 'status',
        'message' => 'message',
        'data' => 'data',
        'errors' => 'errors',
        'meta' => 'meta',
    ],

    /*
    |--------------------------------------------------------------------------
    | Include HTTP Status Code
    |--------------------------------------------------------------------------
    |
    | When enabled, an "http_code" key containing the integer HTTP status code
    | will be included in the JSON response payload.
    |
    */
    'include_http_code' => false,

    /*
    |--------------------------------------------------------------------------
    | Include Timestamp
    |--------------------------------------------------------------------------
    |
    | When enabled, a "timestamp" key containing an ISO-8601 UTC timestamp
    | will be included in the JSON response payload.
    |
    */
    'include_timestamp' => false,
];
