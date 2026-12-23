<?php

namespace App\Domain;

/**
 * The four tiles in the readings grid.
 *
 * Port of _MetricGrid and StatTile from the app's dashboard_page.dart.
 * Everything a tile shows is decided here — its icon, its value, its
 * caption, its colour, and how full its ring is — so the first render and
 * the live refresh cannot disagree. The page iterates this; /live
 * serialises the same array and the browser writes it back in place.
 *
 * A tile is never hidden. When the device is offline or a sensor has not
 * reported, the tile stays where it is with an em dash and an empty ring,
 * which is what the app does: the reader learns there is no reading for
 * that measurement, in the place they already look for it.
 */
final class ReadingTiles
{
    /**
     * @return array<string, array{
     *     tourId: string, icon: string, label: string, value: string,
     *     caption: string, color: string, ring: float, on: bool, filled: bool
     * }>
     */
    public static function all(SensorReading $reading, bool $online, float $startingBrix): array
    {
        // A pH reading is the gate for three of the four: acidity and
        // sugar are both computed from it, so without it they are not
        // "zero", they are unknown.
        $hasPh = $online && $reading->hasPhReading();
        $acidity = $reading->acidityPercent();
        $brix = $reading->estimatedSugarBrix($startingBrix);
        $hasTemp = $online && $reading->temperature > 0;
        $hasSugar = $hasPh && $brix >= 0;

        return [
            'sourness' => [
                'tourId' => 'ph',
                'icon' => 'science',
                'label' => 'Sourness',
                'value' => $hasPh ? 'pH '.number_format($reading->ph, 2) : '—',
                'caption' => $hasPh ? FriendlyText::sournessStatus($reading->ph) : 'No reading',
                'color' => FriendlyText::sournessColor($reading->ph),
                // pH runs 6.5 (fresh) down to 3.0 (ready) — inverted so the
                // ring fills as the vinegar matures rather than draining.
                'ring' => $hasPh ? self::clamp((6.5 - $reading->ph) / (6.5 - 3.0)) : 0.0,
                'on' => $hasPh,
                // One tile in the grid is filled with its own colour to
                // break up the row, as in the app's reference design.
                'filled' => true,
            ],
            'warmth' => [
                'tourId' => 'temperature',
                'icon' => 'thermostat',
                'label' => 'Warmth',
                'value' => $hasTemp ? number_format($reading->temperature, 0).'°C' : '—',
                'caption' => $online ? FriendlyText::warmthStatus($reading->temperature) : 'No device',
                'color' => FriendlyText::warmthColor($reading->temperature),
                // 20–32°C is the healthy band; show position within 0–40°C.
                'ring' => $online ? self::clamp($reading->temperature / 40) : 0.0,
                'on' => $hasTemp,
                'filled' => false,
            ],
            'strength' => [
                'tourId' => 'acidity',
                'icon' => 'fitness_center',
                'label' => 'Strength',
                'value' => $hasPh ? number_format($acidity, 1).'%' : '—',
                'caption' => $hasPh ? FriendlyText::strengthStatus($acidity) : 'No reading',
                'color' => FriendlyText::strengthColor($acidity),
                // Store vinegar is 4–6% acidity; treat 6% as a full ring.
                'ring' => $hasPh ? self::clamp($acidity / 6.0) : 0.0,
                'on' => $hasPh,
                'filled' => false,
            ],
            'sugar' => [
                'tourId' => 'sugar',
                'icon' => 'icecream',
                'label' => 'Sugar',
                'value' => $hasSugar ? number_format($brix, 1).' °Brix' : '—',
                // A negative Brix means no starting reading has been typed
                // in, which is a thing the reader can fix — say so instead
                // of claiming the estimate came from somewhere.
                'caption' => $brix < 0 ? FriendlyText::SUGAR_PROMPT : 'Estimated from acidity',
                'color' => FriendlyText::sugarColor($brix),
                // Sugar is eaten as the batch sours, so the ring fills as
                // it falls.
                'ring' => $hasSugar && $startingBrix > 0
                    ? self::clamp(1 - ($brix / $startingBrix))
                    : 0.0,
                'on' => $hasSugar,
                'filled' => false,
            ],
        ];
    }

    private static function clamp(float $v): float
    {
        return round(max(0.0, min(1.0, $v)), 4);
    }
}
