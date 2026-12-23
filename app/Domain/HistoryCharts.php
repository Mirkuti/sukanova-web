<?php

namespace App\Domain;

/** The two precomputed series the Analytics page shows. */
final class HistoryCharts
{
    public function __construct(
        public readonly ChartSeries $ph,
        public readonly ChartSeries $temperature,
    ) {
    }

    public static function empty(): self
    {
        return new self(ChartSeries::empty(), ChartSeries::empty());
    }

    /** @param SensorReading[] $readings */
    public static function from(array $readings): self
    {
        if ($readings === []) {
            return self::empty();
        }

        return new self(
            ph: ChartSeries::from($readings, fn (SensorReading $r) => $r->ph),
            temperature: ChartSeries::from($readings, fn (SensorReading $r) => $r->temperature),
        );
    }
}
