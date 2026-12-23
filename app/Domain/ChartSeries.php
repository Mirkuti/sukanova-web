<?php

namespace App\Domain;

/**
 * A chart-ready view of the reading history: the point list and the
 * min/avg/max summary, both computed once when history loads.
 *
 * Port of presentation/view_models/chart_series.dart. The downsampling
 * matters as much here as it does on the phone: a device pushing every
 * few seconds makes thousands of points a day, and shipping all of them
 * to Chart.js as JSON costs both bandwidth and render time to draw points
 * that land on the same physical pixel.
 *
 * Stats are computed over EVERY reading so the numbers stay honest; only
 * the plotted geometry is downsampled.
 */
final class ChartSeries
{
    public function __construct(
        /** @var float[] y values to plot, index-aligned with $timestamps. */
        public readonly array $values,
        /** @var int[] Unix seconds for each plotted point. */
        public readonly array $timestamps,
        public readonly float $min,
        public readonly float $avg,
        public readonly float $max,
        /** Raw readings summarised, before downsampling. */
        public readonly int $sampleCount,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }

    public static function empty(): self
    {
        return new self([], [], 0.0, 0.0, 0.0, 0);
    }

    /**
     * Roughly the number of points worth drawing on a phone-width chart.
     * Beyond this, extra points land on the same physical pixel.
     */
    public const MAX_POINTS = 240;

    /**
     * @param  SensorReading[]  $readings
     * @param  callable(SensorReading): float  $extractor
     */
    public static function from(array $readings, callable $extractor): self
    {
        if ($readings === []) {
            return self::empty();
        }

        // Exact stats over the full data set — one pass, not three.
        $min = INF;
        $max = -INF;
        $sum = 0.0;
        foreach ($readings as $r) {
            $v = $extractor($r);
            if ($v < $min) {
                $min = $v;
            }
            if ($v > $max) {
                $max = $v;
            }
            $sum += $v;
        }

        $count = count($readings);

        // Downsample for drawing. Keeping the first and last reading means
        // the chart's time range still matches the data's.
        $step = max(1, (int) ceil($count / self::MAX_POINTS));
        $values = [];
        $timestamps = [];
        for ($i = 0; $i < $count; $i += $step) {
            $values[] = $extractor($readings[$i]);
            $timestamps[] = $readings[$i]->timestamp?->getTimestamp() ?? 0;
        }

        $lastTs = $readings[$count - 1]->timestamp?->getTimestamp() ?? 0;
        if ($step > 1 && end($timestamps) !== $lastTs) {
            $values[] = $extractor($readings[$count - 1]);
            $timestamps[] = $lastTs;
        }

        return new self(
            values: $values,
            timestamps: $timestamps,
            min: $min,
            avg: $sum / $count,
            max: $max,
            sampleCount: $count,
        );
    }

    public function toArray(): array
    {
        return [
            'values' => $this->values,
            'timestamps' => $this->timestamps,
            'min' => $this->min,
            'avg' => $this->avg,
            'max' => $this->max,
            'sampleCount' => $this->sampleCount,
        ];
    }
}
