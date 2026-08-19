<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Session cookie
    |--------------------------------------------------------------------------
    |
    | Value of the WorkosCursorSessionToken cookie from cursor.com/dashboard.
    | Leave empty if you bind a custom TokenResolver (e.g. from the database).
    |
    */
    'session_token' => env('CURSOR_SESSION_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | HTTP
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('CURSOR_USAGE_TIMEOUT', 20),

    'user_agent' => env('CURSOR_USAGE_USER_AGENT', 'laravel-cursor-usage'),

    'base_url' => env('CURSOR_USAGE_BASE_URL', 'https://cursor.com'),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => filter_var(env('CURSOR_USAGE_CACHE', true), FILTER_VALIDATE_BOOL),
        'store' => env('CURSOR_USAGE_CACHE_STORE'),
        'key' => env('CURSOR_USAGE_CACHE_KEY', 'cursor-usage.summary'),
        'ttl' => (int) env('CURSOR_USAGE_CACHE_TTL', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | Display
    |--------------------------------------------------------------------------
    */
    'timezone' => env('CURSOR_USAGE_TIMEZONE'),

    'events_page_size' => (int) env('CURSOR_USAGE_EVENTS_PAGE_SIZE', 100),

];
