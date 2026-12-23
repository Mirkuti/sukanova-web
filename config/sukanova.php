<?php

/*
|--------------------------------------------------------------------------
| SukaNova
|--------------------------------------------------------------------------
|
| The Firebase project the ESP32 writes to and the phone app reads. These
| values come from lib/firebase_options.dart in the Flutter project — the
| web entry, since this is a web client.
|
| The Firebase web API key is not a secret. It identifies the project in
| Auth REST calls and is designed to ship in browser bundles; what guards
| the data is Firebase Auth plus the Realtime Database rules, not this
| string. The database secret below IS a secret and is optional — leave it
| unset and the site reads the database as the signed-in user instead.
|
*/

return [

    'firebase' => [
        'api_key' => env('FIREBASE_API_KEY', 'AIzaSyAtRsQa55vK78-bJu2gOkJxNM1YAitn1u4'),
        'project_id' => env('FIREBASE_PROJECT_ID', 'vinegar-fermentation-e5198'),
        'auth_domain' => env('FIREBASE_AUTH_DOMAIN', 'vinegar-fermentation-e5198.firebaseapp.com'),
        'database_url' => env(
            'FIREBASE_DATABASE_URL',
            'https://vinegar-fermentation-e5198-default-rtdb.asia-southeast1.firebasedatabase.app',
        ),

        /*
         | Legacy database secret. Optional, and normally left empty: when it
         | is set every request authenticates as a database admin, which
         | bypasses the Realtime Database rules entirely. Set it only if the
         | rules refuse the signed-in user's token and you understand that
         | trade. Never commit a value here — put it in .env.
         */
        'database_secret' => env('FIREBASE_DATABASE_SECRET'),
    ],

    /*
    | Realtime Database paths. Identical to the constants in
    | data/datasources/fermentation_remote_data_source.dart; the ESP32 and
    | the phone write these exact nodes.
    */
    'paths' => [
        'current' => 'fermentation/current',
        'history' => 'fermentation/history',
        'alerts' => 'fermentation/notification_alert_log',
        'config' => 'fermentation/system_configuration',
        'calibration' => 'fermentation/sensor_calibration_values',
        // Which alerts have already been raised for the crossing the batch
        // is currently in. Shared, because the log it guards is shared —
        // see FermentationService::evaluateAndLog(). The phone does not
        // write this node; it keeps the same flags in memory.
        'alert_state' => 'fermentation/alert_state',
    ],

    /*
    | The browser polls for a fresh reading on this interval. The app gets
    | pushes over a Firebase socket; a server-rendered page cannot, so it
    | asks instead. Floored at 3s so a misconfigured reading_interval of 1
    | cannot turn into a request storm against Firebase.
    */
    'poll_floor_seconds' => 3,

    /* How far back the Analytics page charts. Matches fetchLast24Hours(). */
    'history_hours' => 24,

];
