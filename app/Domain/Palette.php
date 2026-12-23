<?php

namespace App\Domain;

/**
 * The brand palette, sampled from the app icon and ported verbatim from
 * lib/core/theme/app_theme.dart.
 *
 *   #B40E0E  brand red    (49.7% of the icon)
 *   #F3A71E  gold         (4.0%)
 *   #FDF0DE  cream        (2.2%)
 *   #8BB431  leaf green   (1.2%)
 *
 * Views pull colours from here or from the CSS variables in
 * public/css/app.css, which carry the same values. Changing a colour is a
 * two-file edit, and both files say so.
 */
final class Palette
{
    // Brand, straight from the icon.
    public const RED = '#B40E0E';
    public const GOLD = '#F3A71E';
    public const CREAM = '#FDF0DE';
    public const LEAF = '#8BB431';

    /** Darker red for gradient ends and pressed states. */
    public const RED_DARK = '#8A0A0A';

    /** Deeper gold, for text on cream where plain gold would be too pale. */
    public const GOLD_DEEP = '#C77F0A';

    /** Darker leaf, for text/icons that must stay legible on white. */
    public const LEAF_DEEP = '#5F8A1E';

    // Surfaces.
    public const CANVAS = '#FBF7F2';
    public const SURFACE = '#FFFFFF';
    public const INK = '#2A1412';

    // Text.
    public const TEXT_PRIMARY = '#2A1412';
    public const TEXT_SECONDARY = '#7A6A64';
    public const TEXT_MUTED = '#A2928C';

    // Semantic, kept in the brand family.
    public const DANGER = self::RED;
    public const WARNING = '#E07B10';
    public const SUCCESS = self::LEAF_DEEP;
    public const INFO = '#4A7FA8';

    /** Neutral used when a sensor has no reading. */
    public const OFFLINE = '#B3A7A2';

    // Tints, for tile backgrounds.
    public const RED_TINT = '#F9E7E6';
    public const GOLD_TINT = '#FDF0DE';
    public const LEAF_TINT = '#EFF5E3';
    public const NEUTRAL_TINT = '#F4EFE9';

    /** Hairline border for cards and dividers. */
    public const BORDER = '#EDE4DA';

    /**
     * The nav bar accent, 6.98:1 on white, so it carries an 11.5px label as
     * well as an icon. Same value the Flutter CurvedNavBar uses.
     */
    public const NAV_ACCENT = self::RED;
}
