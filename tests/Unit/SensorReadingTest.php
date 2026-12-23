<?php

namespace Tests\Unit;

use App\Domain\MaturityStage;
use App\Domain\SensorReading;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The web app and the phone read the same Firebase data, so they must
 * agree about what it means. These are the Flutter suite's own reference
 * figures, ported one for one from test/features/fermentation/domain/
 * sugar_estimate_test.dart and dispense_lock_test.dart. If one side
 * drifts, this fails.
 */
class SensorReadingTest extends TestCase
{
    private function reading(float $ph = 4.5, float $temperature = 25): SensorReading
    {
        return new SensorReading(ph: $ph, temperature: $temperature);
    }

    public function test_the_spec_reference_case_ph_236_from_12_brix_leaves_13(): void
    {
        $r = $this->reading(ph: 2.36);

        $this->assertEqualsWithDelta(6.36, $r->acidityPercent(), 0.01);
        $this->assertEqualsWithDelta(1.34, $r->estimatedSugarBrix(12.0), 0.05);
        $this->assertSame('1.3', number_format($r->estimatedSugarBrix(12.0), 1));
    }

    public function test_returns_minus_one_when_starting_brix_was_never_entered(): void
    {
        $this->assertSame(-1.0, $this->reading(ph: 2.36)->estimatedSugarBrix(0));
        $this->assertSame(-1.0, $this->reading(ph: 2.36)->estimatedSugarBrix(-3));
    }

    public function test_sugar_never_reads_below_zero_or_above_where_it_started(): void
    {
        // Very sour: the arithmetic would run negative without the clamp.
        $this->assertSame(0.0, $this->reading(ph: 2.0)->estimatedSugarBrix(5.0));
        // Fresh juice: no acid yet, so nothing has been eaten.
        $this->assertEqualsWithDelta(12.0, $this->reading(ph: 6.5)->estimatedSugarBrix(12.0), 0.2);
    }

    public function test_sugar_falls_as_the_batch_sours(): void
    {
        $early = $this->reading(ph: 4.0)->estimatedSugarBrix(14.0);
        $later = $this->reading(ph: 3.2)->estimatedSugarBrix(14.0);
        $sour = $this->reading(ph: 2.8)->estimatedSugarBrix(14.0);

        $this->assertGreaterThan($later, $early);
        $this->assertGreaterThan($sour, $later);
    }

    public function test_at_the_unlock_point_sugar_still_reads_high(): void
    {
        // Worth pinning because a panel will ask. At pH 3.175 the batch is
        // 95% ready and the dispenser unlocks, yet from a 10 Brix start the
        // Sugar tile still reads 9.7 — the sugar curve collapses only in
        // the last stretch, below about pH 3.0.
        $this->assertEqualsWithDelta(9.75, $this->reading(ph: 3.175)->estimatedSugarBrix(10.0), 0.05);
    }

    public function test_ph_30_reports_100_percent_and_is_ready_for_bottling(): void
    {
        $r = $this->reading(ph: 3.0);

        $this->assertEqualsWithDelta(100.0, $r->maturityPercent(), 0.01);
        $this->assertTrue($r->isReadyForBottling());
    }

    public function test_maturity_is_not_capped_at_sixty(): void
    {
        // The Flutter bug this mirrors: phScore * 0.6 meant the score could
        // never pass 60, so the 90% ready threshold was unreachable.
        $this->assertGreaterThan(60.0, $this->reading(ph: 3.5)->maturityPercent());
    }

    public function test_no_ph_reading_is_zero_not_a_partial_score(): void
    {
        $this->assertSame(0.0, $this->reading(ph: 0)->maturityPercent());
        $this->assertFalse($this->reading(ph: 0)->isReadyForBottling());
        $this->assertFalse($this->reading(ph: 0)->hasPhReading());
    }

    public function test_temperature_still_holds_maturity_back(): void
    {
        $this->assertEqualsWithDelta(75.0, $this->reading(ph: 3.0, temperature: 36)->maturityPercent(), 0.01);
        $this->assertEqualsWithDelta(90.0, $this->reading(ph: 3.0, temperature: 18)->maturityPercent(), 0.01);
    }

    public function test_readiness_unlocks_at_ph_3175_the_firmware_threshold(): void
    {
        $this->assertEqualsWithDelta(95.0, $this->reading(ph: 3.175)->readinessPercent(), 0.1);
        $this->assertTrue($this->reading(ph: 3.175)->isReadyForBottling());
        $this->assertFalse($this->reading(ph: 3.2)->isReadyForBottling());
    }

    public function test_ph_350_is_86_percent_and_locked(): void
    {
        $this->assertEqualsWithDelta(85.7, $this->reading(ph: 3.5)->readinessPercent(), 0.1);
        $this->assertFalse($this->reading(ph: 3.5)->isReadyForBottling());
    }

    public function test_temperature_does_not_move_readiness_unlike_maturity(): void
    {
        // The ESP32 lock knows nothing about temperature. If this took the
        // penalty, a hot afternoon would have the site say "not ready"
        // while the physical buttons still worked.
        $hot = $this->reading(ph: 3.0, temperature: 37);

        $this->assertEqualsWithDelta(100.0, $hot->readinessPercent(), 0.01);
        $this->assertTrue($hot->isReadyForBottling());
        $this->assertLessThan(100.0, $hot->maturityPercent());
    }

    public function test_temperature_bands_match_the_dashboard_banners(): void
    {
        $this->assertFalse($this->reading(temperature: 31)->isTemperatureWarning());
        $this->assertTrue($this->reading(temperature: 33)->isTemperatureWarning());
        $this->assertTrue($this->reading(temperature: 35)->isTemperatureWarning());
        $this->assertFalse($this->reading(temperature: 36)->isTemperatureWarning());
        $this->assertTrue($this->reading(temperature: 36)->isTemperatureCritical());
        $this->assertFalse($this->reading(temperature: 35)->isTemperatureCritical());
    }

    public function test_maturity_stage_thresholds(): void
    {
        $this->assertSame(MaturityStage::Initial, $this->reading(ph: 6.4)->maturityStage());
        $this->assertSame(MaturityStage::Ready, $this->reading(ph: 3.0)->maturityStage());
    }

    public function test_a_stale_reading_does_not_count_as_connected(): void
    {
        $now = new DateTimeImmutable('2026-12-02 10:00:00');

        $fresh = new SensorReading(ph: 3.4, timestamp: $now->modify('-5 seconds'));
        $stale = new SensorReading(ph: 3.4, timestamp: $now->modify('-10 minutes'));

        $this->assertTrue($fresh->isDeviceConnected($now));
        $this->assertFalse($stale->isDeviceConnected($now));
        // Firebase keeps the last reading forever; without a timestamp
        // there is nothing to judge it by.
        $this->assertFalse((new SensorReading(ph: 3.4))->isDeviceConnected($now));
    }

    public function test_parses_the_firebase_shape(): void
    {
        $r = SensorReading::fromArray([
            'ph' => 3.42,
            'temperature' => 33.4,
            'density' => 0.0,
            'timestamp' => 1764662400000,
        ]);

        $this->assertNotNull($r);
        $this->assertSame(3.42, $r->ph);
        $this->assertSame(33.4, $r->temperature);
        $this->assertNotNull($r->timestamp);
    }

    public function test_coerces_numbers_firebase_wrote_as_ints_or_strings(): void
    {
        // RTDB returns 33 rather than 33.0 when the value was written whole,
        // which is why every numeric field is coerced rather than cast.
        $r = SensorReading::fromArray(['ph' => 3, 'temperature' => '33.4']);

        $this->assertSame(3.0, $r->ph);
        $this->assertSame(33.4, $r->temperature);
    }
}
