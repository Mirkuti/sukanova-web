<?php

/*
 * Vercel's entry point.
 *
 * Every request that is not a static file in public/ is routed here by
 * vercel.json, and this hands it straight to Laravel's own front
 * controller. Nothing else belongs in this file: public/index.php works
 * out its paths from its own __DIR__, so it behaves exactly as it does
 * under `php artisan serve`.
 */

// TEMPORARY, REMOVE ONCE THE DEPLOYMENT IS WORKING.
//
// The first deploy returned 500 with an empty body, which means PHP died
// before Laravel could render anything — so neither Laravel's error page
// nor APP_DEBUG can tell us why. This prints the fatal to the response
// instead. It also prints file paths and the failing line to anyone who
// loads the site, so it comes straight back out once the cause is known.
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Checked before the require, because if this is the problem the require
// itself is the fatal and nothing after it runs.
if (! is_file(__DIR__.'/../vendor/autoload.php')) {
    header('Content-Type: text/plain', true, 500);
    exit("vendor/autoload.php is missing: composer install did not run during the build.\n");
}

require __DIR__.'/../public/index.php';
