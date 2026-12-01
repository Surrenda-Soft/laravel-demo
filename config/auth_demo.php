<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Local Demo Mock Mode
    |--------------------------------------------------------------------------
    |
    | When `AUTH_DEMO_MOCK=true` AND `APP_ENV=local`, clicking an unconfigured
    | OAuth button (Google, Apple, or Facebook) runs a simulated local login
    | instead of failing on missing `.env` keys.
    |
    | `AuthProviderStatus::isMockModeAllowed()` enforces BOTH checks so mock
    | mode can NEVER accidentally run in production or staging.
    |
    */
    'mock_enabled' => env('AUTH_DEMO_MOCK', false),

    /*
    |--------------------------------------------------------------------------
    | Supported Social Providers
    |--------------------------------------------------------------------------
    |
    | Central allowlist of OAuth provider slugs supported by this demo.
    | Controllers validate incoming `{provider}` route parameters against
    | this list so arbitrary strings are rejected cleanly.
    |
    */
    'providers' => ['google', 'apple', 'facebook'],

];
