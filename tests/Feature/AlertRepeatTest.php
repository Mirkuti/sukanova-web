<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * An alert fires once per crossing, not once per sign-in.
 *
 * The batch sits above the ready threshold for days at a time, which is
 * the normal state of a finished batch rather than an edge case. While
 * the "already told them" flags lived in the session, every fresh login
 * read them as clear, decided the threshold had just been crossed, and
 * wrote another "Ready for Bottling" entry — so there was a notification
 * waiting the moment you signed in, every time.
 */
class AlertRepeatTest extends TestCase
{
    /** pH 2.97 is past the ready threshold, so the rule wants to fire. */
    private const READY = ['ph' => 2.97, 'temperature' => 28.0];

    /** Alert state as Firebase holds it, or null for a fresh database. */
    private ?array $alertState = null;

    /** Every POST to the alert log, in order. */
    private array $logged = [];

    /** When true the reading is older than STALE_AFTER_SECONDS. */
    private bool $stale = false;

    private function fakeFirebase(): void
    {
        $this->logged = [];

        Http::fake(function (Request $request) {
            $url = $request->url();

            if (str_contains($url, 'fermentation/current.json')) {
                $age = $this->stale ? 600 : 0;

                return Http::response(self::READY + ['timestamp' => (time() - $age) * 1000]);
            }

            if (str_contains($url, 'fermentation/alert_state.json')) {
                if ($request->method() === 'PUT') {
                    // Firebase keeps what the site writes; so does this.
                    $this->alertState = $request->data();

                    return Http::response($request->data());
                }

                return Http::response($this->alertState);
            }

            if (str_contains($url, 'fermentation/notification_alert_log.json')) {
                if (in_array($request->method(), ['POST', 'PUT'], true)) {
                    $this->logged[] = $request->data();

                    return Http::response(['name' => 'generated-'.count($this->logged)]);
                }

                return Http::response(null);
            }

            return Http::response(null);
        });
    }

    /** A fresh sign-in: a new session, as signOut() then signIn() leaves. */
    private function signInAndOpenDashboard(): void
    {
        $this->flushSession();
        $this->withSession(['firebase' => [
            'uid' => 'uid-1',
            'email' => 'grower@example.com',
            'id_token' => 'token-abc',
            'refresh_token' => 'refresh-abc',
            'expires_at' => time() + 3600,
        ]]);

        $this->get('/dashboard')->assertOk();
    }

    public function test_a_ready_batch_is_announced_once_however_often_you_sign_in(): void
    {
        $this->fakeFirebase();

        $this->signInAndOpenDashboard();
        $this->assertCount(1, $this->logged, 'the first sign-in should raise it');
        $this->assertStringContainsString('Ready for Bottling', $this->logged[0]['title']);

        // Three more logins, each with a session that knows nothing.
        $this->signInAndOpenDashboard();
        $this->signInAndOpenDashboard();
        $this->signInAndOpenDashboard();

        $this->assertCount(
            1,
            $this->logged,
            'signing in again is not a new crossing and must not log again',
        );
    }

    public function test_the_poll_does_not_log_it_again_either(): void
    {
        $this->fakeFirebase();

        $this->signInAndOpenDashboard();
        $this->assertCount(1, $this->logged);

        // The dashboard polls /live every few seconds; each one evaluates.
        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/live')->assertOk();
        }

        $this->assertCount(1, $this->logged, 'polling is not a crossing');
    }

    public function test_an_offline_device_raises_nothing_at_all(): void
    {
        // Firebase keeps the last reading forever. With the device
        // unplugged the rules still saw pH 2.97 and went on announcing
        // "Ready for Bottling" — four of them, a minute apart, for a
        // batch nobody was measuring.
        $this->stale = true;
        $this->fakeFirebase();

        $this->signInAndOpenDashboard();
        $this->getJson('/live')->assertOk();
        $this->getJson('/live')->assertOk();

        $this->assertSame([], $this->logged, 'a disconnected device cannot raise an alert');
        $this->assertNull($this->alertState, 'and must not write alert state either');
    }

    public function test_it_fires_again_after_the_batch_drops_back_and_returns(): void
    {
        $this->fakeFirebase();

        $this->signInAndOpenDashboard();
        $this->assertCount(1, $this->logged);

        // A new batch: pH back up, well below the threshold. That re-arms.
        $this->alertState = ['critical_sent' => false, 'ready_sent' => false];

        $this->signInAndOpenDashboard();

        $this->assertCount(2, $this->logged, 'a genuine new crossing must be announced');
    }
}
