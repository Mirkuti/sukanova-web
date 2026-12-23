<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The four signed-in pages, with Firebase faked so a reading can be
 * posed and the rendered result checked against it.
 */
class PagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['firebase' => [
            'uid' => 'uid-1',
            'email' => 'grower@example.com',
            'id_token' => 'token-abc',
            'refresh_token' => 'refresh-abc',
            'expires_at' => time() + 3600,
        ]]);
    }

    /** Fakes the Realtime Database REST surface for one reading. */
    private function fakeDatabase(array $current = [], array $config = [], array $alerts = []): void
    {
        Http::fake([
            '*/fermentation/current.json*' => Http::response($current ?: null),
            '*/fermentation/system_configuration.json*' => Http::response($config ?: null),
            '*/fermentation/notification_alert_log.json*' => Http::response($alerts ?: null),
            '*/fermentation/history.json*' => Http::response(null),
            '*' => Http::response(null),
        ]);
    }

    public function test_the_dashboard_shows_a_live_reading_in_plain_language(): void
    {
        $this->fakeDatabase(
            current: ['ph' => 2.5, 'temperature' => 28.0, 'density' => 0.0, 'timestamp' => time() * 1000],
            config: ['starting_brix' => 12.0],
        );

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Your Vinegar')
            ->assertSee('Live')
            // The reading, then the friendly wording underneath it — the
            // order the tiles use in the app.
            ->assertSee('pH 2.50')
            ->assertSee('Sour — ready!')
            ->assertSee('Just right')
            // pH 2.5 is past the 95% unlock point.
            ->assertSee('Dispenser unlocked');
    }

    public function test_a_sweet_batch_reports_the_dispenser_locked(): void
    {
        $this->fakeDatabase(
            current: ['ph' => 4.0, 'temperature' => 28.0, 'timestamp' => time() * 1000],
        );

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Dispenser locked')
            ->assertSee('stay off until 95%');
    }

    public function test_a_stale_reading_claims_nothing_about_the_dispenser(): void
    {
        // Firebase keeps the last reading forever. Reporting "unlocked"
        // from a ten-minute-old pH would be a guess about hardware the
        // site cannot see.
        $this->fakeDatabase(
            current: ['ph' => 2.4, 'temperature' => 28.0, 'timestamp' => (time() - 600) * 1000],
        );

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Offline')
            ->assertSee('Waiting for a pH reading');
    }

    public function test_no_reading_at_all_shows_the_waiting_state(): void
    {
        $this->fakeDatabase();

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Waiting for your vinegar device');
    }

    public function test_the_hot_banner_is_gated_on_the_device_being_online(): void
    {
        // Stale data used to show "Getting warm" with nothing connected.
        $this->fakeDatabase(
            current: ['ph' => 3.5, 'temperature' => 38.0, 'timestamp' => (time() - 600) * 1000],
        );

        // Neither the banner nor the tile may claim it is hot. The tile
        // stays on screen — it is where the reader looks for the
        // temperature — but with no device it reports no device, not a
        // reading from ten minutes ago.
        $body = $this->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString('move the batch somewhere cooler', $body);
        $this->assertStringNotContainsString('Too hot!', $body);
        $this->assertStringContainsString('Offline', $body);
        $this->assertStringContainsString('No device', $body);
    }

    public function test_an_offline_device_shows_no_readings_at_all(): void
    {
        // Firebase keeps the last reading forever. Leaving "Just right"
        // on screen from a value that stopped arriving an hour ago is a
        // claim about right now that nothing supports.
        $this->fakeDatabase(
            current: ['ph' => 3.1, 'temperature' => 29.0, 'timestamp' => (time() - 600) * 1000],
            config: ['starting_brix' => 12.0],
        );

        $body = $this->get('/dashboard')->assertOk()->getContent();

        // The tiles stay where they are, emptied: an em dash, a caption
        // that says why, and a ring at nothing. Removing them would make
        // the reader hunt for a measurement that simply has no value
        // right now.
        $this->assertStringNotContainsString('Just right', $body);   // warmth, from 29°C
        $this->assertStringNotContainsString('pH 3.1', $body);
        $this->assertSame(4, substr_count($body, '<span class="value">—</span>'));
        $this->assertStringContainsString('No reading', $body);
        $this->assertStringContainsString('No device', $body);
        $this->assertSame(4, substr_count($body, 'ring-label">0%'));
    }

    public function test_an_offline_device_shows_no_progress(): void
    {
        // Firebase keeps the last reading forever, so a device unplugged a
        // week ago still has pH 2.97 sitting in the database. The hero used
        // to read that and announce "Ready to bottle! 100%" with nothing
        // connected. Progress needs a reporting device, not just a row.
        $this->fakeDatabase(
            current: ['ph' => 2.97, 'temperature' => 29.0, 'timestamp' => (time() - 600) * 1000],
            config: ['starting_brix' => 12.0],
        );

        $body = $this->get('/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString('data-field="progress" hidden', $body);
        $this->assertStringNotContainsString('data-field="no-progress" hidden', $body);
        $this->assertStringContainsString('Waiting for device', $body);
        $this->assertStringContainsString('Progress will resume once the device reconnects', $body);
    }

    public function test_the_live_endpoint_reports_no_progress_when_offline(): void
    {
        // The same rule on the refresh path: a device dropping off has to
        // take the figure with it, or the page keeps the last one forever.
        $this->fakeDatabase(
            current: ['ph' => 2.97, 'temperature' => 29.0, 'timestamp' => (time() - 600) * 1000],
        );

        $this->getJson('/live')
            ->assertOk()
            ->assertJson([
                'online' => false,
                'hasProgress' => false,
                'maturityPercent' => 0,
            ]);
    }

    public function test_both_navigations_carry_the_tour_targets(): void
    {
        // The tour's last two steps point at Analytics and Settings. Only
        // one navigation is on screen at a given width, so if either one
        // lacks the attributes those steps have nothing to light up — the
        // bug was the sidebar having none, which stranded the bubble in
        // the corner on every desktop.
        $this->fakeDatabase(
            current: ['ph' => 2.97, 'temperature' => 28.0, 'timestamp' => time() * 1000],
        );

        $body = $this->get('/dashboard')->assertOk()->getContent();

        // Twice each: once in the bottom bar, once in the sidebar.
        $this->assertSame(2, substr_count($body, 'data-tour="nav-analytics"'));
        $this->assertSame(2, substr_count($body, 'data-tour="settings"'));
    }

    public function test_each_reading_sits_in_its_own_tile(): void
    {
        // The raw number lives in the same card as the words describing
        // it, rather than in a separate Numbers list further down.
        $this->fakeDatabase(
            current: ['ph' => 2.97, 'temperature' => 31.5, 'timestamp' => time() * 1000],
            config: ['starting_brix' => 12.0],
        );

        $body = $this->get('/dashboard')->assertOk()->getContent();

        $this->assertStringNotContainsString('<h2>Numbers</h2>', $body);

        // Each number must fall between its own tile's opening tag and
        // the next tile's, which is what "in its own card" means.
        foreach ([
            ['data-explain="ph"', 'pH 2.97'],
            ['data-explain="temperature"', '32°C'],
            ['data-explain="acidity"', '0.4%'],
            ['data-explain="sugar"', '°Brix'],
        ] as [$tile, $number]) {
            $start = strpos($body, $tile);
            $this->assertNotFalse($start, "tile {$tile} missing");
            $end = strpos($body, '<button', $start + 1) ?: strlen($body);
            $this->assertStringContainsString(
                $number,
                substr($body, $start, $end - $start),
                "{$number} is not inside the {$tile} tile",
            );
        }
    }

    public function test_the_sugar_tile_prompts_when_no_starting_brix_is_set(): void
    {
        $this->fakeDatabase(
            current: ['ph' => 3.0, 'temperature' => 28.0, 'timestamp' => time() * 1000],
            config: ['starting_brix' => 0.0],
        );

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Enter starting sugar in Settings');
    }

    public function test_the_live_endpoint_returns_the_formatted_reading(): void
    {
        $this->fakeDatabase(
            current: ['ph' => 3.175, 'temperature' => 30.0, 'timestamp' => time() * 1000],
            config: ['starting_brix' => 10.0],
        );

        $this->getJson('/live')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'hasReading' => true,
                'online' => true,
                'ph' => 3.18,
                'readyForBottling' => true,
            ])
            // 95.0 round-trips through JSON as 95, so compare the number
            // rather than the type.
            ->assertJsonPath('readinessPercent', fn ($v) => abs((float) $v - 95.0) < 0.01);
    }

    public function test_analytics_renders_an_empty_state_with_no_history(): void
    {
        $this->fakeDatabase();

        $this->get('/analytics')
            ->assertOk()
            ->assertSee('Analytics')
            ->assertSee('No historical data for the last 24 hours.');
    }

    public function test_each_page_marks_its_own_place_in_the_navigation(): void
    {
        // Notifications used to extend the layout as 'dashboard', so the
        // rail lit Dashboard while the reader was on Notifications.
        $this->fakeDatabase(
            current: ['ph' => 2.97, 'temperature' => 28.0, 'timestamp' => time() * 1000],
        );

        foreach ([
            // path => [the link the rail marks, how many tabs the bar marks]
            '/dashboard' => ['/dashboard', 1],
            '/analytics' => ['/analytics', 1],
            '/settings' => ['/settings', 1],
            // The bar has no Notifications tab, so there it marks nothing
            // rather than falling back to the first one.
            '/notifications' => ['/notifications', 0],
        ] as $path => [$href, $barTabs]) {
            $body = $this->get($path)->assertOk()->getContent();

            $this->assertSame(1, substr_count($body, 'sidenav-link active'), "{$path}: rail");
            $this->assertSame($barTabs, substr_count($body, 'nav-item active'), "{$path}: bar");

            // And it is the link to this page that carries it.
            $at = strpos($body, 'sidenav-link active');
            $this->assertStringContainsString(
                $href,
                substr($body, max(0, $at - 120), 120),
                "{$path}: the rail marked some other link",
            );
        }
    }

    public function test_notifications_lists_the_alert_log_newest_first(): void
    {
        $this->fakeDatabase(alerts: [
            'a1' => [
                'title' => 'Older alert', 'message' => 'first',
                'severity' => 'warning', 'value' => 33, 'threshold' => 32,
                'timestamp' => (time() - 7200) * 1000, 'read' => true,
            ],
            'a2' => [
                'title' => 'Newer alert', 'message' => 'second',
                'severity' => 'critical', 'value' => 38, 'threshold' => 35,
                'timestamp' => time() * 1000, 'read' => false,
            ],
        ]);

        $response = $this->get('/notifications')->assertOk();

        $body = $response->getContent();
        $this->assertLessThan(
            strpos($body, 'Older alert'),
            strpos($body, 'Newer alert'),
            'newest alert should render first',
        );
    }

    public function test_notifications_empty_state(): void
    {
        $this->fakeDatabase();

        $this->get('/notifications')
            ->assertOk()
            ->assertSee('No notifications yet');
    }

    public function test_settings_shows_the_stored_config(): void
    {
        $this->fakeDatabase(config: [
            'temperature_critical' => 37.0,
            'ready_target_percent' => 95.0,
            'starting_brix' => 12.5,
            'reading_interval_seconds' => 10,
        ]);

        $this->get('/settings')
            ->assertOk()
            ->assertSee('Starting Sugar')
            ->assertSee('12.5')
            ->assertSee('Sign out');
    }

    public function test_saving_settings_writes_them_back_to_firebase(): void
    {
        $this->fakeDatabase(config: ['starting_brix' => 0.0]);

        $this->post('/settings', [
            'temperature_critical' => 36.0,
            'ready_target_percent' => 95,
            'starting_brix' => 11.5,
            'reading_interval_seconds' => 8,
        ])->assertSessionHas('status', 'Settings saved');

        Http::assertSent(function ($request) {
            return $request->method() === 'PUT'
                && str_contains($request->url(), 'system_configuration.json')
                && $request->data()['starting_brix'] === 11.5
                && $request->data()['ready_target_percent'] === 95.0;
        });
    }

    public function test_settings_rejects_an_out_of_range_value(): void
    {
        $this->fakeDatabase();

        $this->post('/settings', [
            'temperature_critical' => 999,
            'ready_target_percent' => 95,
            'starting_brix' => 11.5,
            'reading_interval_seconds' => 8,
        ])->assertSessionHasErrors('temperature_critical');
    }

    public function test_deleting_one_notification_removes_only_that_node(): void
    {
        $this->fakeDatabase();

        $this->delete('/notifications/a2')->assertRedirect();

        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && str_contains($request->url(), 'notification_alert_log/a2.json'));
    }

    public function test_clear_all_removes_the_whole_log(): void
    {
        $this->fakeDatabase();

        $this->delete('/notifications')->assertRedirect(route('notifications'));

        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/fermentation/notification_alert_log.json'));
    }

    public function test_a_firebase_outage_shows_a_banner_rather_than_a_stack_trace(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Permission denied'], 401)]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Cannot connect right now');
    }
}
