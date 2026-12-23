<?php

namespace App\Domain;

use DateTimeImmutable;

/**
 * One reading from the fermentation vessel, plus the domain rules that
 * interpret it.
 *
 * An exact port of lib/features/fermentation/domain/entities/
 * sensor_reading.dart. The phone and this site read the same Firebase
 * node, so they must agree about what it means — every constant here is
 * mirrored by a test in tests/Unit/SensorReadingTest.php that uses the
 * Dart suite's own reference figures. If one side drifts, that test fails.
 */
final class SensorReading
{
    public function __construct(
        public readonly float $ph,
        /** 0 when the sensor is absent. */
        public readonly float $temperature = 0.0,
        /** 0 when the sensor is absent. Reserved: no densitometer is fitted. */
        public readonly float $density = 0.0,
        public readonly ?DateTimeImmutable $timestamp = null,
    ) {
    }

    /**
     * Builds from the Firebase shape. RTDB returns numbers as int or float
     * depending on how they were written, so every numeric field is coerced
     * — the same reason data/models/json_parsing.dart exists in the app.
     */
    public static function fromArray(?array $map): ?self
    {
        if ($map === null) {
            return null;
        }

        $ts = $map['timestamp'] ?? null;

        return new self(
            ph: self::toFloat($map['ph'] ?? null, 0.0),
            temperature: self::toFloat($map['temperature'] ?? null, 0.0),
            density: self::toFloat($map['density'] ?? null, 0.0),
            // RTDB stores a server timestamp in milliseconds.
            timestamp: is_numeric($ts)
                ? (new DateTimeImmutable())->setTimestamp((int) ((int) $ts / 1000))
                : null,
        );
    }

    public static function toFloat(mixed $value, float $fallback): float
    {
        if ($value === null) {
            return $fallback;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        return is_numeric($value) ? (float) $value : $fallback;
    }

    // ─── Derived values ───────────────────────────────────────────────────

    /** Grams of sucrose consumed per gram of acetic acid produced. */
    public const SUCROSE_PER_ACID = 342.3 / 240.2; // 1.425, stoichiometric
    public const FERMENT_EFFICIENCY = 0.85;

    /**
     * Sugar still in the batch, in Brix, worked back from how much acid the
     * pH says has been produced.
     *
     * There is no sugar sensor. The operator reads the raw juice once on a
     * handheld refractometer before fermentation and types that in as
     * $startingBrix; this subtracts what the measured acidity implies has
     * since been eaten.
     *
     * Returns -1.0 when $startingBrix has not been entered, which the view
     * shows as a prompt rather than as a number.
     */
    public function estimatedSugarBrix(float $startingBrix): float
    {
        if ($startingBrix <= 0) {
            return -1.0;
        }

        $acidGramsPerLitre = $this->acidityPercent() * 10.0;
        $sugarUsedPerLitre = $acidGramsPerLitre * self::SUCROSE_PER_ACID / self::FERMENT_EFFICIENCY;

        return self::clamp($startingBrix - ($sugarUsedPerLitre / 10.0), 0.0, $startingBrix);
    }

    /** Acidity % (w/v), derived from pH. */
    public function acidityPercent(): float
    {
        if ($this->ph >= 7.0 || $this->ph <= 0) {
            return 0.0;
        }

        $ka = 1.8e-5;                       // acetic acid Ka
        $hConc = 10 ** (-$this->ph);        // [H+] = 10^-pH
        $molarity = ($hConc * $hConc) / $ka; // C ~= [H+]^2 / Ka

        return self::clamp(($molarity * 60.052) / 10.0, 0.0, 15.0);
    }

    /**
     * True when the pH sensor is actually reporting. A disconnected or noisy
     * probe reports 0, which is not a real pH this system can see.
     */
    public function hasPhReading(): bool
    {
        return $this->ph > 0;
    }

    /**
     * Matches the firmware's PH_START and PH_TARGET. The dispense lock on
     * the ESP32 derives its readiness from these, so they must not drift.
     */
    public const PH_START = 6.5;
    public const PH_TARGET = 3.0;

    private function phScore(): float
    {
        return self::clamp((self::PH_START - $this->ph) / (self::PH_START - self::PH_TARGET), 0.0, 1.0);
    }

    /**
     * Readiness on the firmware's own scale: pH only, no temperature
     * penalty. The physical buttons unlock at 95%, so a different formula
     * here would have the site disagree with the hardware in the room.
     */
    public function readinessPercent(): float
    {
        return $this->hasPhReading() ? $this->phScore() * 100.0 : 0.0;
    }

    /** Firmware UNLOCK_PERCENT is 95.0, which is pH 3.175 or lower. */
    public function isReadyForBottling(): bool
    {
        return $this->readinessPercent() >= 95.0;
    }

    /** Overall maturity, 0.0 - 1.0. */
    public function maturityScore(): float
    {
        if (! $this->hasPhReading()) {
            return 0.0;
        }

        $phScore = $this->phScore();

        // density is reserved: the ESP32 still publishes 0.0 for it and no
        // densitometer is fitted, so pH carries the whole score. It used to
        // be multiplied by 0.6 here, which capped maturity at 60% and meant
        // the batch could never reach the 90% ready threshold.
        if ($this->density <= 0) {
            return self::clamp($phScore * $this->tempPenalty(), 0.0, 1.0);
        }

        $densityStart = 1.080;
        $densityTarget = 1.010;
        $densityScore = self::clamp(
            ($densityStart - $this->density) / ($densityStart - $densityTarget),
            0.0,
            1.0,
        );

        $rawScore = ($phScore * 0.60) + ($densityScore * 0.40);

        return self::clamp($rawScore * $this->tempPenalty(), 0.0, 1.0);
    }

    /**
     * Heat and cold both slow the culture, so they hold the score back.
     * Deliberately not applied to readinessPercent() — the firmware's lock
     * knows nothing about temperature.
     */
    private function tempPenalty(): float
    {
        if ($this->temperature <= 0) {
            return 1.0;
        }
        if ($this->temperature > 35.0) {
            return 0.75;
        }
        if ($this->temperature < 20.0) {
            return 0.90;
        }

        return 1.0;
    }

    public function maturityPercent(): float
    {
        return $this->maturityScore() * 100.0;
    }

    public function isTemperatureCritical(): bool
    {
        return $this->temperature > 35.0;
    }

    public function isTemperatureWarning(): bool
    {
        return $this->temperature > 32.0 && $this->temperature <= 35.0;
    }

    public function maturityStage(): MaturityStage
    {
        $score = $this->maturityScore();

        if ($score < 0.25) {
            return MaturityStage::Initial;
        }
        if ($score < 0.50) {
            return MaturityStage::EarlyFermentation;
        }
        if ($score < 0.75) {
            return MaturityStage::ActiveFermentation;
        }
        if ($score < 0.90) {
            return MaturityStage::Maturing;
        }

        return MaturityStage::Ready;
    }

    /**
     * Firebase keeps the last reading forever, so a timestamp older than the
     * staleness window means the device is gone, not that it is quiet. The
     * app uses the same 30 seconds.
     */
    public const STALE_AFTER_SECONDS = 30;

    public function isDeviceConnected(?DateTimeImmutable $now = null): bool
    {
        if ($this->timestamp === null) {
            return false;
        }

        $now ??= new DateTimeImmutable();

        return ($now->getTimestamp() - $this->timestamp->getTimestamp()) <= self::STALE_AFTER_SECONDS;
    }

    public static function clamp(float $value, float $min, float $max): float
    {
        return max($min, min($max, $value));
    }
}
