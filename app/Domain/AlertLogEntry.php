<?php

namespace App\Domain;

use DateTimeImmutable;

/**
 * A recorded alert, as stored in Firebase and shown on the notifications
 * page. Port of domain/entities/alert_log_entry.dart plus the
 * data/models/alert_log_entry_model.dart serialization.
 */
final class AlertLogEntry
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $message,
        public readonly AlertSeverity $severity,
        /** The reading that triggered the alert, and the limit it crossed. */
        public readonly float $value,
        public readonly float $threshold,
        public readonly DateTimeImmutable $timestamp,
        public readonly bool $read = false,
    ) {
    }

    /**
     * The id is the Firebase push key, which lives on the parent node
     * rather than inside the record, so it is passed in separately.
     */
    public static function fromArray(string $id, array $map): self
    {
        $ts = $map['timestamp'] ?? null;

        return new self(
            id: $id,
            title: (string) ($map['title'] ?? 'Alert'),
            message: (string) ($map['message'] ?? ''),
            severity: AlertSeverity::fromName($map['severity'] ?? null),
            value: SensorReading::toFloat($map['value'] ?? null, 0.0),
            threshold: SensorReading::toFloat($map['threshold'] ?? null, 0.0),
            timestamp: is_numeric($ts)
                ? (new DateTimeImmutable())->setTimestamp((int) ((int) $ts / 1000))
                : new DateTimeImmutable(),
            read: (bool) ($map['read'] ?? false),
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'severity' => $this->severity->value,
            'value' => $this->value,
            'threshold' => $this->threshold,
            'timestamp' => $this->timestamp->getTimestamp() * 1000,
            'read' => $this->read,
        ];
    }
}
