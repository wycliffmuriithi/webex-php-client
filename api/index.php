<?php

/*
| Vercel entry point (vercel-php runtime).
|
| Vercel's filesystem is read-only except /tmp, and the repo ships no .env.
| These defaults make Laravel run with zero dashboard configuration. Any value
| set in the Vercel project's Environment Variables takes precedence.
*/

$defaults = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'LOG_CHANNEL' => 'stderr',
    'SESSION_DRIVER' => 'cookie',
    // File cache under /tmp: keeps the Webex access token and rate limits per instance.
    'CACHE_STORE' => 'file',
    'CACHE_FILE_PATH' => '/tmp/cache',
    'QUEUE_CONNECTION' => 'sync',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'VIEW_COMPILED_PATH' => '/tmp/views',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
];

// The build step (composer script "vercel") writes a .env holding APP_KEY.
// If that is missing too, fall back to a per-instance key so the app still boots.
if (! getenv('APP_KEY') && ! is_file(__DIR__.'/../.env')) {
    $defaults['APP_KEY'] = 'base64:'.base64_encode(random_bytes(32));
}

foreach ($defaults as $key => $value) {
    if (getenv($key) === false) {
        putenv("{$key}={$value}");
        $_ENV[$key] = $_SERVER[$key] = $value;
    }
}

if (! is_dir('/tmp/views')) {
    @mkdir('/tmp/views', 0755, true);
}

require __DIR__.'/../public/index.php';
