<?php
/**
 * Copy this file to config.php on the server and fill in real values.
 * config.php is never committed and is left in place during deploys.
 */
return [
    'app' => [
        'name' => 'Italy Volleyball Trip',
        'env' => 'production', // local | production
        'url' => 'https://spvcitaly.ignitemp.com',
        'timezone' => 'America/Edmonton',
        'session_name' => 'spvc_italy_sess',
        'setup_token' => 'change-this-setup-token',
        'debug' => false,
    ],
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cpaneluser_italy',
        'user' => 'cpaneluser_italy',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'stripe' => [
        'publishable_key' => '',
        'secret_key' => '',
        'webhook_secret' => '',
        'currency' => 'cad',
        // Local development only. Never enable this on the public site.
        'simulate' => false,
    ],
    'openrouter' => [
        'api_key' => '',
        'base_url' => 'https://openrouter.ai/api/v1',
        'text_model' => 'openai/gpt-4o-mini',
        'image_model' => 'openai/gpt-4o-mini',
        'timeout_seconds' => 25,
    ],
    'uploads' => [
        'max_bytes' => 8 * 1024 * 1024,
        'min_width' => 200,
        'min_height' => 200,
        'max_width' => 6000,
        'max_height' => 6000,
        'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
    ],
    'mosaic' => [
        'default_rows' => 18,
        'default_cols' => 30,
        'tile_price_cents' => 2500,
        'text_max_chars' => 90,
        'reservation_minutes' => 30,
        'tile_pixel_size' => 400,
        'export_tile_size' => 160,
        'poll_seconds' => 8,
        'live_idle_seconds' => 60,
        'live_idle_message' => 'Buy a Tile',
        'live_idle_linger_seconds' => 20,
    ],
    'fundraising' => [
        'goal_cents' => 2500000,
        'journey_km_price_cents' => 100,
    ],
    'privacy' => [
        'original_retention_days' => 365,
        'contact_retention_days' => 730,
    ],
    'contact' => [
        'email' => 'fundraising@example.com',
        'phone' => '',
        'facebook' => '',
        'instagram' => '',
    ],
    'mail' => [
        'from' => 'noreply@spvcitaly.ignitemp.com',
        'notify' => 'fundraising@example.com',
    ],
];
