<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI invoice scan
    |--------------------------------------------------------------------------
    |
    | env() is read only here. Everywhere else, use config('invoice_scan.*').
    | When "enabled" is false or "api_key" is empty, the scan panel is hidden
    | and the form works by hand as before.
    |
    */

    'enabled' => (bool) env('INVOICE_SCAN_ENABLED', true),

    'api_key' => env('ANTHROPIC_API_KEY'),

    'api_url' => 'https://api.anthropic.com/v1/messages',

    'api_version' => '2023-06-01',

    // If the API says "model not found", change ANTHROPIC_MODEL in .env.
    // A cheaper option to test: claude-haiku-5-5
    'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),

    // Thinking tokens count against max_tokens, so keep room for them.
    'max_tokens' => 4000,

    // Low effort: fast and cheap. Enough for reading one invoice.
    'effort' => 'low',

    'timeout_seconds' => 60,

    // Private disk. Never a public disk.
    'disk' => env('INVOICE_SCAN_DISK', 'local'),

    'max_upload_kb' => 10240,

    'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],

    // Longest side in pixels. Images are scaled down, never up.
    'max_image_edge' => 1600,

    'jpeg_quality' => 85,

    'rate_per_minute' => 10,

    'rate_per_day' => 200,

    'prune_after_days' => 7,

];
