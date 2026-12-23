<?php

namespace Tests\Unit;

use App\Domain\AlertEvaluator;
use App\Domain\AlertSeverity;
use App\Domain\SensorReading;
use App\Domain\SystemConfig;
use PHPUnit\Framework\TestCase;

/**
 * The alert rules, including the two that were real bugs in the app:
 * the warm band that nagged 720 times an hour, and the ready alert that
 * could never fire because it was judged on maturity.
 */
class AlertEvaluatorTest extends TestCase
{
    private function config(float $critical = 35.0, float $target = 90.0): SystemConfig
    {
        return new SystemConfig(temperatureCritical: $critical, readyTargetPercent: $target);
    }

    public function test_critical_temperature_fires_once_and_re_arms(): void
    {
        $e = new AlertEvaluator();
        $hot = new SensorReading(ph: 5.0, temperature: 38);

        $first = $e->evaluate($hot, $this->config());
        $this->assertCount(1, $first);
        $this->assertSame(AlertSeverity::Critical, $first[0]->severity);
        $this->assertSame(AlertEvaluator::CRITICAL_ID, $first[0]->id);

        // Still hot: must not nag.
        $this->assertCount(0, $e->evaluate($hot, $this->config()));

        // Back in range, then hot again: fires a second time.
        $e->evaluate(new SensorReading(ph: 5.0, temperature: 30), $this->config());
        $this->assertCount(1, $e->evaluate($hot, $this->config()));
    }

    public function test_the_warm_band_is_silent(): void
    {
        // 32-35C raises nothing. It used to, and with no don't-nag flag it
        // re-fired on every reading - roughly 720 log entries an hour at
        // this user's ambient. The dashboard shows the band instead.
        $e = new AlertEvaluator();

        foreach ([32.5, 33.0, 34.0, 35.0] as $t) {
            $this->assertCount(0, $e->evaluate(new SensorReading(ph: 5.0, temperature: $t), $this->config()));
        }
    }

    public function test_ready_alert_fires_on_readiness_not_maturity(): void
    {
        // The bug this pins: at 36C the temperature penalty caps maturity
        // at 75%, so against a 90% target the alert could never fire - and
        // it is the only prompt before bottling.
        $e = new AlertEvaluator();
        $hotAndReady = new SensorReading(ph: 2.4, temperature: 36);

        $this->assertLessThan(90.0, $hotAndReady->maturityPercent());
        $this->assertSame(100.0, $hotAndReady->readinessPercent());

        $alerts = $e->evaluate($hotAndReady, $this->config());

        // 36C also trips the critical alert, so two fire. What matters is
        // that the ready one is among them at all.
        $ready = array_values(array_filter(
            $alerts,
            fn ($a) => $a->id === AlertEvaluator::READY_ID,
        ));

        $this->assertCount(1, $ready);
        $this->assertSame(AlertSeverity::Success, $ready[0]->severity);
    }

    public function test_ready_alert_does_not_nag_either(): void
    {
        $e = new AlertEvaluator();
        $ready = new SensorReading(ph: 2.5, temperature: 28);

        $this->assertCount(1, $e->evaluate($ready, $this->config()));
        $this->assertCount(0, $e->evaluate($ready, $this->config()));
    }

    public function test_no_ph_reading_raises_nothing(): void
    {
        $e = new AlertEvaluator();
        $this->assertCount(0, $e->evaluate(new SensorReading(ph: 0, temperature: 28), $this->config()));
    }

    public function test_both_alerts_can_fire_on_one_reading(): void
    {
        $e = new AlertEvaluator();
        $alerts = $e->evaluate(new SensorReading(ph: 2.4, temperature: 40), $this->config());

        $this->assertCount(2, $alerts);
    }

    public function test_flags_survive_a_round_trip_through_the_session(): void
    {
        // A PHP request dies at the end of the response, so the don't-nag
        // flags are carried in the session rather than in a field. If that
        // hand-off broke, every poll would log a duplicate alert.
        $hot = new SensorReading(ph: 5.0, temperature: 38);

        $first = new AlertEvaluator();
        $this->assertCount(1, $first->evaluate($hot, $this->config()));

        $second = AlertEvaluator::fromState($first->state());
        $this->assertCount(0, $second->evaluate($hot, $this->config()));
    }

    public function test_reset_re_arms_everything(): void
    {
        $e = new AlertEvaluator();
        $hot = new SensorReading(ph: 5.0, temperature: 38);

        $e->evaluate($hot, $this->config());
        $e->reset();

        $this->assertCount(1, $e->evaluate($hot, $this->config()));
    }
}
