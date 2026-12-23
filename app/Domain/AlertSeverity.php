<?php

namespace App\Domain;

/**
 * How urgent an alert is. Colour and icon are chosen here rather than in
 * a view so every list renders them the same way, but the names match the
 * Dart enum exactly because they are what Firebase stores.
 */
enum AlertSeverity: string
{
    case Critical = 'critical';
    case Warning = 'warning';
    case Success = 'success';

    /** Unknown or missing severities fall back to warning, as the app does. */
    public static function fromName(?string $name): self
    {
        return self::tryFrom((string) $name) ?? self::Warning;
    }

    public function color(): string
    {
        return match ($this) {
            self::Critical => Palette::RED,
            self::Warning => Palette::WARNING,
            self::Success => Palette::LEAF_DEEP,
        };
    }

    public function tint(): string
    {
        return match ($this) {
            self::Critical => Palette::RED_TINT,
            self::Warning => Palette::GOLD_TINT,
            self::Success => Palette::LEAF_TINT,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Critical => 'error',
            self::Warning => 'warning',
            self::Success => 'check_circle',
        };
    }
}
