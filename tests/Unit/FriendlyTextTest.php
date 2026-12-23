<?php

namespace Tests\Unit;

use App\Domain\ChartSeries;
use App\Domain\FriendlyText;
use App\Domain\Palette;
use App\Domain\SensorReading;
use App\Domain\SystemConfig;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The wording is the product: a grower reads "Like store vinegar", not
 * "pH 2.8". These pin the band boundaries so an edit cannot quietly shift
 * one, and check the strings against the Dart source.
 */
class FriendlyTextTest extends TestCase
{
    public function test_sourness_bands(): void
    {
        $this->assertSame('No reading', FriendlyText::sournessStatus(0));
        $this->assertSame('Not sour yet', FriendlyText::sournessStatus(5.5));
        $this->assertSame('Getting sour', FriendlyText::sournessStatus(4.0));
        $this->assertSame('Quite sour', FriendlyText::sournessStatus(3.0));
        $this->assertSame('Sour — ready!', FriendlyText::sournessStatus(2.4));
        $this->assertSame('Very sour', FriendlyText::sournessStatus(2.0));
    }

    public function test_sourness_comparisons(): void
    {
        $this->assertSame('Like fresh juice', FriendlyText::sournessCompare(6.0));
        $this->assertSame('Like a tomato', FriendlyText::sournessCompare(4.2));
        $this->assertSame('Like orange juice', FriendlyText::sournessCompare(3.4));
        $this->assertSame('Like store vinegar', FriendlyText::sournessCompare(2.5));
        $this->assertSame('', FriendlyText::sournessCompare(0));
    }

    public function test_warmth_bands_match_the_dashboard_banners(): void
    {
        $this->assertSame('No sensor', FriendlyText::warmthStatus(0));
        $this->assertSame('A bit cold', FriendlyText::warmthStatus(18));
        $this->assertSame('Just right', FriendlyText::warmthStatus(28));
        $this->assertSame('Getting warm', FriendlyText::warmthStatus(34));
        $this->assertSame('Too hot!', FriendlyText::warmthStatus(36));

        // The amber band and the amber banner must agree on their edges.
        $this->assertSame(Palette::WARNING, FriendlyText::warmthColor(34));
        $this->assertSame(Palette::LEAF_DEEP, FriendlyText::warmthColor(32));
        $this->assertSame(Palette::RED, FriendlyText::warmthColor(36));
    }

    public function test_strength_bands(): void
    {
        $this->assertSame('Weak', FriendlyText::strengthStatus(0.5));
        $this->assertSame('Getting stronger', FriendlyText::strengthStatus(2.0));
        $this->assertSame('Almost there', FriendlyText::strengthStatus(3.5));
        $this->assertSame('Perfect!', FriendlyText::strengthStatus(5.0));
        $this->assertSame('Very strong', FriendlyText::strengthStatus(7.0));
    }

    public function test_sugar_prompts_rather_than_showing_a_number(): void
    {
        // -1 is how estimatedSugarBrix signals "never entered".
        $this->assertSame(FriendlyText::SUGAR_PROMPT, FriendlyText::sugarStatus(-1.0));
        $this->assertSame('Nearly all eaten', FriendlyText::sugarStatus(1.0));
        $this->assertSame('Low sugar', FriendlyText::sugarStatus(4.0));
        $this->assertSame('Some sugar', FriendlyText::sugarStatus(8.0));
        $this->assertSame('Lots of sugar', FriendlyText::sugarStatus(14.0));
    }

    public function test_maturity_headlines_and_colours(): void
    {
        $this->assertStringContainsString('Just getting started', FriendlyText::maturityHeadline(10));
        $this->assertStringContainsString('Ready to bottle', FriendlyText::maturityHeadline(95));

        $this->assertSame(Palette::RED, FriendlyText::maturityColor(30));
        $this->assertSame(Palette::GOLD_DEEP, FriendlyText::maturityColor(70));
        $this->assertSame(Palette::LEAF_DEEP, FriendlyText::maturityColor(95));
    }

    public function test_chart_series_keeps_exact_stats_while_downsampling(): void
    {
        // The point of the downsample: stats over every reading, geometry
        // over at most MAX_POINTS of them.
        $readings = [];
        for ($i = 0; $i < 1000; $i++) {
            $readings[] = new SensorReading(
                ph: 3.0 + ($i % 10) / 10,
                timestamp: (new DateTimeImmutable())->setTimestamp(1700000000 + $i * 60),
            );
        }

        $series = ChartSeries::from($readings, fn (SensorReading $r) => $r->ph);

        $this->assertSame(1000, $series->sampleCount);
        $this->assertEqualsWithDelta(3.0, $series->min, 0.0001);
        $this->assertEqualsWithDelta(3.9, $series->max, 0.0001);
        $this->assertLessThanOrEqual(ChartSeries::MAX_POINTS + 1, count($series->values));
        $this->assertSame(count($series->values), count($series->timestamps));
    }

    public function test_empty_history_is_an_empty_series_not_a_crash(): void
    {
        $series = ChartSeries::from([], fn (SensorReading $r) => $r->ph);

        $this->assertTrue($series->isEmpty());
        $this->assertSame(0, $series->sampleCount);
    }

    public function test_system_config_round_trips_the_firebase_keys(): void
    {
        // The phone writes this same node, so the snake_case spellings are
        // load-bearing rather than cosmetic.
        $config = SystemConfig::fromArray([
            'temperature_warning' => 31,
            'temperature_critical' => 37.5,
            'ready_target_percent' => 95,
            'reading_interval_seconds' => 10,
            'starting_brix' => 12.4,
        ]);

        $this->assertSame(31.0, $config->temperatureWarning);
        $this->assertSame(37.5, $config->temperatureCritical);
        $this->assertSame(95.0, $config->readyTargetPercent);
        $this->assertSame(10, $config->readingIntervalSeconds);
        $this->assertSame(12.4, $config->startingBrix);

        $this->assertSame($config->toArray()['starting_brix'], 12.4);
    }

    public function test_missing_config_node_falls_back_to_defaults(): void
    {
        // A fresh database has no config node at all; that must not be an
        // error, it must be the defaults.
        $config = SystemConfig::fromArray(null);

        $this->assertSame(35.0, $config->temperatureCritical);
        $this->assertSame(90.0, $config->readyTargetPercent);
        $this->assertSame(0.0, $config->startingBrix);
    }
}
