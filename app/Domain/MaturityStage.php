<?php

namespace App\Domain;

/**
 * How far along the ferment is, as a coarse stage.
 *
 * Port of lib/features/fermentation/domain/entities/maturity_stage.dart.
 * Carries the label but no colour: colour is a presentation concern and
 * lives in MaturityStageUi, the same split the Flutter app uses.
 */
enum MaturityStage: string
{
    case Initial = 'initial';
    case EarlyFermentation = 'earlyFermentation';
    case ActiveFermentation = 'activeFermentation';
    case Maturing = 'maturing';
    case Ready = 'ready';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'Initial Stage',
            self::EarlyFermentation => 'Early Fermentation',
            self::ActiveFermentation => 'Active Fermentation',
            self::Maturing => 'Maturing',
            self::Ready => 'Ready for Bottling',
        };
    }

    /** Hex colour, mirroring presentation/view_models/maturity_stage_ui.dart. */
    public function color(): string
    {
        return match ($this) {
            self::Initial => Palette::OFFLINE,
            self::EarlyFermentation => Palette::INFO,
            self::ActiveFermentation => Palette::GOLD,
            self::Maturing => Palette::GOLD_DEEP,
            self::Ready => Palette::LEAF_DEEP,
        };
    }

    /** Material Symbols name, mirroring the Flutter icon choice. */
    public function icon(): string
    {
        return match ($this) {
            self::Initial => 'hourglass_empty',
            self::EarlyFermentation => 'trending_up',
            self::ActiveFermentation => 'local_fire_department',
            self::Maturing => 'schedule',
            self::Ready => 'check_circle',
        };
    }
}
