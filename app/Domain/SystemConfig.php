<?php

namespace App\Domain;

/**
 * User-tunable thresholds that drive the alert rules.
 *
 * Port of lib/features/fermentation/domain/entities/system_config.dart.
 * The snake_case keys in fromArray/toArray are the Firebase field names —
 * the phone writes the same node, so the spellings must match exactly.
 */
final class SystemConfig
{
    public function __construct(
        public readonly float $temperatureWarning = 32.0,
        public readonly float $temperatureCritical = 35.0,
        public readonly float $readyTargetPercent = 90.0,
        public readonly int $readingIntervalSeconds = 5,
        /**
         * Brix of the raw juice before fermentation, read by hand on the
         * refractometer and typed in. 0 means not entered yet, which is what
         * SensorReading::estimatedSugarBrix treats as unknown.
         */
        public readonly float $startingBrix = 0.0,
    ) {
    }

    /**
     * A null map means the node does not exist yet — fall back to defaults
     * rather than failing, so a fresh database still works.
     */
    public static function fromArray(?array $map): self
    {
        if ($map === null) {
            return new self();
        }

        return new self(
            temperatureWarning: SensorReading::toFloat($map['temperature_warning'] ?? null, 32.0),
            temperatureCritical: SensorReading::toFloat($map['temperature_critical'] ?? null, 35.0),
            readyTargetPercent: SensorReading::toFloat($map['ready_target_percent'] ?? null, 90.0),
            readingIntervalSeconds: (int) ($map['reading_interval_seconds'] ?? 5),
            startingBrix: SensorReading::toFloat($map['starting_brix'] ?? null, 0.0),
        );
    }

    public function toArray(): array
    {
        return [
            'temperature_warning' => $this->temperatureWarning,
            'temperature_critical' => $this->temperatureCritical,
            'ready_target_percent' => $this->readyTargetPercent,
            'reading_interval_seconds' => $this->readingIntervalSeconds,
            'starting_brix' => $this->startingBrix,
        ];
    }

    public function with(
        ?float $temperatureWarning = null,
        ?float $temperatureCritical = null,
        ?float $readyTargetPercent = null,
        ?int $readingIntervalSeconds = null,
        ?float $startingBrix = null,
    ): self {
        return new self(
            temperatureWarning: $temperatureWarning ?? $this->temperatureWarning,
            temperatureCritical: $temperatureCritical ?? $this->temperatureCritical,
            readyTargetPercent: $readyTargetPercent ?? $this->readyTargetPercent,
            readingIntervalSeconds: $readingIntervalSeconds ?? $this->readingIntervalSeconds,
            startingBrix: $startingBrix ?? $this->startingBrix,
        );
    }
}
