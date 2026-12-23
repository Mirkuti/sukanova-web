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

require __DIR__.'/../public/index.php';
