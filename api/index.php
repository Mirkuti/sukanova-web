<?php

/*
 * TEMPORARY DIAGNOSTIC — this is not the real entry point.
 *
 * The deployment answers every PHP route with 500 and an empty body,
 * even with display_errors on, which can mean one of two very different
 * things: Laravel is fataling and the runtime is discarding the output
 * buffer, or this file is never executed at all.
 *
 * So: report, before loading anything. If this text comes back, the
 * entry point runs and Laravel is the problem. If it does not, the
 * problem is the build or the routing and Laravel is innocent.
 */

header('Content-Type: text/plain; charset=utf-8');

$base = dirname(__DIR__);

$report = [
    'entry point' => 'running',
    'php' => PHP_VERSION,
    'cwd' => getcwd(),
    '__DIR__' => __DIR__,
    'base' => $base,
];

foreach ([
    'vendor/autoload.php',
    'bootstrap/app.php',
    'public/index.php',
    'artisan',
    'composer.json',
    'storage/framework',
] as $path) {
    $full = $base.'/'.$path;
    $report['exists: '.$path] = file_exists($full)
        ? (is_dir($full) ? 'dir' : filesize($full).' bytes')
        : 'MISSING';
}

$report['env APP_KEY'] = getenv('APP_KEY') ? 'set ('.strlen((string) getenv('APP_KEY')).' chars)' : 'MISSING';
$report['env REDIS_URL'] = getenv('REDIS_URL') ? 'set' : 'MISSING';
$report['env REDIS_CLIENT'] = getenv('REDIS_CLIENT') ?: 'MISSING';
$report['env VIEW_COMPILED_PATH'] = getenv('VIEW_COMPILED_PATH') ?: 'MISSING';
$report['/tmp writable'] = is_writable('/tmp') ? 'yes' : 'no';

foreach ($report as $k => $v) {
    printf("%-34s %s\n", $k, $v);
}

// Now try to boot Laravel, reporting whatever goes wrong rather than
// letting the runtime swallow it.
echo "\n--- booting Laravel ---\n";

register_shutdown_function(static function (): void {
    $e = error_get_last();
    if ($e === null) {
        return;
    }
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
    printf("\nFATAL %d: %s\n  at %s:%d\n", $e['type'], $e['message'], $e['file'], $e['line']);
});

try {
    require $base.'/vendor/autoload.php';
    echo "autoloader: ok\n";

    $app = require $base.'/bootstrap/app.php';
    echo "application: ok (".get_class($app).")\n";

    // bootstrap/cache is where PackageManifest wants to write. On a
    // read-only filesystem that write is a likely first failure, and it
    // would leave the providers unregistered — which is exactly what
    // "Target class [view] does not exist" means.
    $cache = $base.'/bootstrap/cache';
    printf(
        "bootstrap/cache: %s, writable=%s, contents=[%s]\n",
        is_dir($cache) ? 'dir' : 'MISSING',
        is_writable($cache) ? 'yes' : 'no',
        is_dir($cache) ? implode(', ', array_diff(scandir($cache) ?: [], ['.', '..'])) : '-',
    );

    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    echo "kernel: ok\n";

    // One bootstrapper at a time, so the first real failure is named
    // instead of being hidden behind the error page it cannot render.
    foreach ((new ReflectionClass($kernel))->getProperty('bootstrappers')->getValue($kernel) as $bootstrapper) {
        try {
            $app->bootstrapWith([$bootstrapper]);
            echo "  bootstrap ok:   $bootstrapper\n";
        } catch (Throwable $e) {
            printf("  BOOTSTRAP FAILED: %s\n    %s: %s\n    at %s:%d\n",
                $bootstrapper, get_class($e), $e->getMessage(), $e->getFile(), $e->getLine());
            break;
        }
    }

    $request = Illuminate\Http\Request::capture();
    $response = $kernel->handle($request);
    echo 'handled: HTTP '.$response->getStatusCode().', '.strlen((string) $response->getContent())." bytes\n";
} catch (Throwable $e) {
    printf(
        "\nTHROWN %s: %s\n  at %s:%d\n\n%s\n",
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString(),
    );
}
