<?php

namespace App\Domain;

/**
 * Translates technical sensor values into plain, everyday language for
 * non-technical users (small-scale vinegar makers who do not know what pH
 * or percentages mean).
 *
 * Word-for-word port of presentation/view_models/friendly_text.dart. The
 * wording is the product, not decoration — a grower reads "Like store
 * vinegar", not "pH 2.8" — so the strings are copied rather than
 * paraphrased, and the thresholds match the app exactly.
 */
final class FriendlyText
{
    // ─────────────────────────────────────────────────────────────────────
    // SOURNESS  (from pH)
    // ─────────────────────────────────────────────────────────────────────

    public static function sournessStatus(float $ph): string
    {
        if ($ph <= 0) {
            return 'No reading';
        }
        if ($ph >= 5.5) {
            return 'Not sour yet';
        }
        if ($ph >= 4.0) {
            return 'Getting sour';
        }
        if ($ph >= 3.0) {
            return 'Quite sour';
        }
        if ($ph >= 2.4) {
            return 'Sour — ready!';
        }

        return 'Very sour';
    }

    public static function sournessCompare(float $ph): string
    {
        if ($ph <= 0) {
            return '';
        }
        if ($ph >= 5.5) {
            return 'Like fresh juice';
        }
        if ($ph >= 4.0) {
            return 'Like a tomato';
        }
        if ($ph >= 3.0) {
            return 'Like orange juice';
        }
        if ($ph >= 2.4) {
            return 'Like store vinegar';
        }

        return 'Stronger than store vinegar';
    }

    public static function sournessColor(float $ph): string
    {
        if ($ph <= 0) {
            return Palette::OFFLINE;
        }
        if ($ph >= 5.5) {
            return Palette::INFO;
        }
        if ($ph >= 4.0) {
            return Palette::WARNING;
        }
        if ($ph >= 3.0) {
            return Palette::GOLD_DEEP;
        }

        return Palette::LEAF_DEEP;
    }

    public static function sournessExplain(): string
    {
        return "Sourness tells you how much your liquid has turned into vinegar.\n\n"
            ."When you start, the liquid is barely sour.\n\n"
            ."As it ferments, it slowly becomes more and more sour.\n\n"
            .'When it is about as sour as store-bought vinegar, it is ready!';
    }

    // ─────────────────────────────────────────────────────────────────────
    // WARMTH  (from temperature)
    // ─────────────────────────────────────────────────────────────────────

    public static function warmthStatus(float $t): string
    {
        if ($t <= 0) {
            return 'No sensor';
        }
        if ($t < 20) {
            return 'A bit cold';
        }
        if ($t <= 32) {
            return 'Just right';
        }
        if ($t <= 35) {
            return 'Getting warm';
        }

        return 'Too hot!';
    }

    public static function warmthCompare(float $t): string
    {
        if ($t <= 0) {
            return 'Not connected';
        }
        if ($t < 20) {
            return 'Working slowly';
        }
        if ($t <= 32) {
            return 'Perfect for vinegar';
        }
        if ($t <= 35) {
            return 'Keep an eye on it';
        }

        return 'Move somewhere cooler';
    }

    public static function warmthColor(float $t): string
    {
        if ($t <= 0) {
            return Palette::OFFLINE;
        }
        if ($t < 20) {
            return Palette::INFO;
        }
        if ($t <= 32) {
            return Palette::LEAF_DEEP;
        }
        if ($t <= 35) {
            return Palette::WARNING;
        }

        return Palette::RED;
    }

    public static function warmthExplain(): string
    {
        return "The good bacteria that make vinegar like a warm, cozy temperature.\n\n"
            ."Too cold, and they work very slowly.\n\n"
            ."Too hot (above 35°C), and they can die.\n\n"
            .'The best range is about 20–32°C — like a warm room on a sunny day.';
    }

    // ─────────────────────────────────────────────────────────────────────
    // STRENGTH  (from acidity %)
    // ─────────────────────────────────────────────────────────────────────

    public static function strengthStatus(float $pct): string
    {
        if ($pct < 1.0) {
            return 'Weak';
        }
        if ($pct < 3.0) {
            return 'Getting stronger';
        }
        if ($pct < 4.0) {
            return 'Almost there';
        }
        if ($pct <= 6.0) {
            return 'Perfect!';
        }

        return 'Very strong';
    }

    public static function strengthCompare(float $pct): string
    {
        if ($pct < 1.0) {
            return 'Needs more time';
        }
        if ($pct < 4.0) {
            return 'Weaker than store vinegar';
        }
        if ($pct <= 6.0) {
            return 'Like store vinegar';
        }

        return 'Stronger than store vinegar';
    }

    public static function strengthColor(float $pct): string
    {
        if ($pct < 1.0) {
            return Palette::OFFLINE;
        }
        if ($pct < 3.0) {
            return Palette::WARNING;
        }
        if ($pct < 4.0) {
            return Palette::GOLD_DEEP;
        }
        if ($pct <= 6.0) {
            return Palette::LEAF_DEEP;
        }

        return Palette::RED;
    }

    public static function strengthExplain(): string
    {
        return "Strength is how much \"punch\" your vinegar has.\n\n"
            ."Store-bought vinegar is usually 4% to 6% strength.\n\n"
            .'When your vinegar reaches that range, it is strong enough to use!';
    }

    // ─────────────────────────────────────────────────────────────────────
    // SUGAR  (estimated in Brix, from acidity)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Shown when the starting Brix has never been entered, which is what
     * estimatedSugarBrix signals by returning -1.
     */
    public const SUGAR_PROMPT = 'Enter starting sugar in Settings';

    public static function sugarStatus(float $brix): string
    {
        if ($brix < 0) {
            return self::SUGAR_PROMPT;
        }
        if ($brix < 2) {
            return 'Nearly all eaten';
        }
        if ($brix < 5) {
            return 'Low sugar';
        }
        if ($brix < 12) {
            return 'Some sugar';
        }

        return 'Lots of sugar';
    }

    /** Low sugar is the goal here, so it takes the healthy green. */
    public static function sugarColor(float $brix): string
    {
        if ($brix < 0) {
            return Palette::OFFLINE;
        }
        if ($brix < 5) {
            return Palette::LEAF_DEEP;
        }
        if ($brix < 12) {
            return Palette::GOLD_DEEP;
        }

        return Palette::GOLD;
    }

    public static function sugarExplain(): string
    {
        return "Sugar is the food the good bacteria eat to make vinegar.\n\n"
            .'Nothing measures the sugar while the batch works. You read the raw '
            .'juice once on the refractometer before you start, and the app works '
            ."out the rest from how sour the batch has become.\n\n"
            .'Every bit of sourness had to come from sugar, so the sourer it '
            ."gets, the less sugar is left.\n\n"
            .'Less sugar left = more finished vinegar.';
    }

    // ─────────────────────────────────────────────────────────────────────
    // OVERALL PROGRESS  (from maturity %)
    // ─────────────────────────────────────────────────────────────────────

    /**
     * The headline, without the emoji the Dart version appends.
     *
     * The site draws a Material Symbol beside it instead — see
     * maturityIcon(). An emoji renders in whatever face the reader's
     * system supplies, at whatever weight, in whatever colour, next to
     * type that was chosen; the icon font is the same one every other
     * glyph on the page comes from.
     */
    public static function maturityHeadline(float $pct): string
    {
        if ($pct < 25) {
            return 'Just getting started';
        }
        if ($pct < 50) {
            return 'Making good progress';
        }
        if ($pct < 75) {
            return 'More than halfway!';
        }
        if ($pct < 90) {
            return 'Almost ready!';
        }

        return 'Ready to bottle!';
    }

    /** The Material Symbol that stands in for the headline's emoji. */
    public static function maturityIcon(float $pct): string
    {
        if ($pct < 25) {
            return 'eco';            // 🌱
        }
        if ($pct < 50) {
            return 'autorenew';      // 🔄
        }
        if ($pct < 75) {
            return 'trending_up';    // 💪
        }
        if ($pct < 90) {
            return 'hourglass_top';  // ⏳
        }

        return 'celebration';        // 🎉
    }

    /**
     * An alert title as written, minus any emoji.
     *
     * The log is shared: the phone writes "✅ Vinegar is Ready for
     * Bottling!" and so does this site's AlertEvaluator, because both
     * have to agree about what an entry says. Dropping the emoji here
     * rather than at the point of writing keeps that agreement and still
     * cleans up every entry already in Firebase. The severity icon beside
     * the row carries the same meaning, in the page's own icon font.
     */
    public static function withoutEmoji(string $text): string
    {
        $stripped = preg_replace(
            '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u',
            '',
            $text,
        );

        // Collapse the gap the emoji leaves behind, at either end or mid-string.
        return trim(preg_replace('/\s{2,}/u', ' ', (string) $stripped));
    }

    public static function maturityAdvice(float $pct): string
    {
        if ($pct < 25) {
            return 'Your vinegar is just beginning. Keep it in a warm spot and '
                .'check back in a few days.';
        }
        if ($pct < 50) {
            return 'Fermentation is working nicely. Just be patient and let it '
                .'keep going.';
        }
        if ($pct < 75) {
            return 'Going well! It is past the halfway point. A little more time '
                .'is needed.';
        }
        if ($pct < 90) {
            return 'Very close now! Start checking it every day.';
        }

        return 'Your vinegar is finished and strong enough. You can bottle it now!';
    }

    public static function maturityColor(float $pct): string
    {
        if ($pct < 50) {
            return Palette::RED;        // early - brand red
        }
        if ($pct < 90) {
            return Palette::GOLD_DEEP;  // ripening - gold
        }

        return Palette::LEAF_DEEP;      // ready - leaf green
    }
}
