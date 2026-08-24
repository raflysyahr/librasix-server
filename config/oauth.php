<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OAuth Client
    |--------------------------------------------------------------------------
    |
    | Identitas client resmi untuk aplikasi mobile (Android).
    | Nilai ini dikirim oleh app saat /oauth/authorize & /api/oauth/token.
    |
    */
    'client_id' => env('OAUTH_CLIENT_ID', 'librasix-mobile'),

    /*
    |--------------------------------------------------------------------------
    | Redirect URI Allowlist
    |--------------------------------------------------------------------------
    |
    | Hanya URI yang terdaftar di sini yang boleh menerima authorization code.
    | Format: comma-separated di .env, contoh:
    |   OAUTH_REDIRECT_URIS=https://library.app/oauth/callback,https://staging.library.app/oauth/callback
    |
    */
    'redirect_uris' => array_filter(array_map('trim', explode(',', env('OAUTH_REDIRECT_URIS', '')))),

    /*
    |--------------------------------------------------------------------------
    | PKCE
    |--------------------------------------------------------------------------
    |
    | PKCE (RFC 7636) wajib untuk public client (mobile). Mobile app tidak bisa
    | menyimpan client secret dengan aman, jadi code_challenge adalah penggantinya.
    |
    */
    'pkce_required' => env('OAUTH_PKCE_REQUIRED', true),
    'pkce_method'   => 'S256',

    /*
    |--------------------------------------------------------------------------
    | Token TTL (detik)
    |--------------------------------------------------------------------------
    */
    'code_ttl'      => (int) env('OAUTH_CODE_TTL', 300),        // 5 menit — authorization code
    'access_ttl'    => (int) env('OAUTH_ACCESS_TTL', 3600),     // 1 jam — access token
    'refresh_ttl'   => (int) env('OAUTH_REFRESH_TTL', 7776000), // 90 hari — refresh token

];
