<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Scalekit Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Scalekit OAuth 2.0 / OIDC authentication
    |
    */

    'env_url' => env('SCALEKIT_ENVIRONMENT_URL', ''),
    'client_id' => env('SCALEKIT_CLIENT_ID', ''),
    'client_secret' => env('SCALEKIT_CLIENT_SECRET', ''),
    'redirect_uri' => env('SCALEKIT_REDIRECT_URI', 'http://localhost:8000/auth/callback'),
    'scopes' => env('SCALEKIT_SCOPES', 'openid profile email offline_access'),
];
