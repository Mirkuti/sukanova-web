<?php

/*
 * Vercel's entry point.
 *
 * Every request that is not a static file in public/ is routed here by
 * vercel.json, and this hands it to Laravel's own front controller.
 *
 * Before that, one thing has to be settled. A Vercel function's
 * filesystem is read-only apart from /tmp, and Laravel writes four
 * caches into bootstrap/cache while it boots — the package manifest
 * first, from RegisterFacades. The build generates them, but they do not
 * survive into the function, so the first request found an empty
 * read-only directory and PackageManifest threw:
 *
 *     The /var/task/user/bootstrap/cache directory must be present
 *     and writable.
 *
 * That happens during bootstrapping, before the view system exists, so
 * Laravel could not even render its own error page: the response was a
 * 500 with an empty body and nothing in it to explain why.
 *
 * Laravel reads each cache location from the environment, so pointing
 * them at the one writable directory is enough. They are rebuilt on each
 * cold start, which costs a few milliseconds and cannot go stale — the
 * alternative, committing the generated files, is faster but silently
 * wrong the first time a dependency changes.
 */

$cache = '/tmp/bootstrap-cache';

if (! is_dir($cache)) {
    mkdir($cache, 0o755, true);
}

foreach ([
    'APP_PACKAGES_CACHE' => $cache.'/packages.php',
    'APP_SERVICES_CACHE' => $cache.'/services.php',
    'APP_CONFIG_CACHE' => $cache.'/config.php',
    'APP_ROUTES_CACHE' => $cache.'/routes.php',
    'APP_EVENTS_CACHE' => $cache.'/events.php',
] as $key => $path) {
    // All three, because Laravel's Env repository reads the adapters in
    // order and putenv() alone is not always consulted.
    putenv("$key=$path");
    $_ENV[$key] = $path;
    $_SERVER[$key] = $path;
}

// TEMPORARY, REMOVE. Names the exception behind the 500 without turning
// on APP_DEBUG, which would publish the whole stack trace and config.
set_exception_handler(static function (Throwable $e): void {
    header('Content-Type: text/plain; charset=utf-8', true, 500);
    echo get_class($e), ': ', $e->getMessage(), "\n";
});

require __DIR__.'/../public/index.php';
