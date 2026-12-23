<?php

namespace App\Domain;

/**
 * An alert the domain has decided to raise for a reading.
 *
 * A pure value object: deciding that an alert is warranted is a business
 * rule, while delivering it (logging it to Firebase) is the job of the
 * repository. Port of domain/entities/fermentation_alert.dart.
 */
final class FermentationAlert
{
    public function __construct(
        /** Stable per-kind id, so a repeat replaces rather than stacks. */
        public readonly int $id,
        public readonly string $title,
        public readonly string $message,
        public readonly AlertSeverity $severity,
        public readonly float $value,
        public readonly float $threshold,
    ) {
    }
}
