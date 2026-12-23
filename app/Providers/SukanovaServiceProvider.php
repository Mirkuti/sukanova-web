<?php

namespace App\Providers;

use App\Services\FermentationService;
use App\Services\FirebaseAuthClient;
use App\Services\FirebaseRtdb;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;

/**
 * Wiring, the counterpart to lib/core/di/injector.dart.
 *
 * FirebaseRtdb is bound per request rather than as a singleton because
 * the token it carries belongs to whoever is signed in right now.
 */
class SukanovaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            FirebaseAuthClient::class,
            fn () => new FirebaseAuthClient(config('sukanova.firebase.api_key')),
        );

        $this->app->bind(FirebaseRtdb::class, function () {
            // Prefer the signed-in user's token so the database rules
            // apply as written. The legacy secret, if configured, is an
            // escape hatch that bypasses those rules entirely — so it is
            // only reached when there is no session token at all.
            $token = Session::get('firebase.id_token')
                ?: config('sukanova.firebase.database_secret');

            return new FirebaseRtdb(
                databaseUrl: config('sukanova.firebase.database_url'),
                authToken: $token ?: null,
            );
        });

        $this->app->bind(
            FermentationService::class,
            fn ($app) => new FermentationService($app->make(FirebaseRtdb::class)),
        );
    }
}
