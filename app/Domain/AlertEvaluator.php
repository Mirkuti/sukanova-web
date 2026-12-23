<?php

namespace App\Domain;

/**
 * Decides which alerts a reading warrants.
 *
 * Port of domain/services/alert_evaluator.dart, with one structural
 * change the web forces. In the app this class is long-lived inside the
 * provider and keeps _criticalSent / _readySent as fields; a PHP request
 * dies at the end of the response, so there is nowhere for a field to
 * live. The two flags are passed in and handed back instead, and the
 * caller persists them (FermentationService puts them in the session).
 * The rule is unchanged: an alert fires once on crossing a threshold and
 * re-arms only after the value comes back.
 */
final class AlertEvaluator
{
    /**
     * Notification ids, stable per alert kind so a repeat replaces the
     * previous entry instead of stacking a new one.
     */
    public const CRITICAL_ID = 1;
    // 2 was the temperature warning, which no longer notifies.
    public const READY_ID = 3;

    public function __construct(
        private bool $criticalSent = false,
        private bool $readySent = false,
    ) {
    }

    /**
     * Returns the alerts $reading should raise under $config.
     * Empty when nothing has changed enough to be worth telling the user.
     *
     * @return FermentationAlert[]
     */
    public function evaluate(SensorReading $reading, SystemConfig $config): array
    {
        $alerts = [];

        // ── Temperature: critical ─────────────────────────────────────────
        if ($reading->temperature > $config->temperatureCritical) {
            if (! $this->criticalSent) {
                $this->criticalSent = true;
                $alerts[] = new FermentationAlert(
                    id: self::CRITICAL_ID,
                    title: '🌡️ CRITICAL: Temperature Alert!',
                    message: sprintf(
                        'Temperature is %.1f°C — exceeds %.0f°C! Acetobacter bacteria are at risk. Check cooling immediately.',
                        $reading->temperature,
                        $config->temperatureCritical,
                    ),
                    severity: AlertSeverity::Critical,
                    value: $reading->temperature,
                    threshold: $config->temperatureCritical,
                );
            }
        } else {
            // Back in range — re-arm the critical alert.
            $this->criticalSent = false;
        }

        // ── Temperature: warning band — deliberately silent ───────────────
        //
        // The 32–35°C band raises no alert. It used to, and because it never
        // got a "don't nag" flag like the two below, it re-fired on every
        // reading — roughly 720 log entries an hour while the temperature
        // sat in the band, which is ambient for much of the year here.
        //
        // The band is still surfaced, just passively: the dashboard turns
        // the banner and the Warmth tile amber between 32–35°C. Only the
        // critical threshold is worth interrupting the user for.

        // ── Readiness: ready to bottle ────────────────────────────────────
        //
        // Judged on readinessPercent, not maturityPercent. Maturity carries
        // a temperature penalty that caps it at 75% above 35°C, and this
        // user's ambient runs 34–37°C, so against a 90% target the alert
        // could never fire — and it is the only prompt before bottling.
        // Readiness is pH only and matches the firmware's own dispense
        // lock, so the site and the hardware agree.
        if ($reading->readinessPercent() >= $config->readyTargetPercent) {
            if (! $this->readySent) {
                $this->readySent = true;
                $alerts[] = new FermentationAlert(
                    id: self::READY_ID,
                    title: '✅ Vinegar is Ready for Bottling!',
                    message: sprintf(
                        'Readiness reached %.1f%%. pH: %.2f. Activate the pump to begin bottling.',
                        $reading->readinessPercent(),
                        $reading->ph,
                    ),
                    severity: AlertSeverity::Success,
                    value: $reading->readinessPercent(),
                    threshold: $config->readyTargetPercent,
                );
            }
        } else {
            $this->readySent = false;
        }

        return $alerts;
    }

    /** The flags after the last evaluate(), for the caller to persist. */
    public function state(): array
    {
        return ['critical_sent' => $this->criticalSent, 'ready_sent' => $this->readySent];
    }

    public static function fromState(?array $state): self
    {
        return new self(
            criticalSent: (bool) ($state['critical_sent'] ?? false),
            readySent: (bool) ($state['ready_sent'] ?? false),
        );
    }

    /**
     * Clears the "already told them" flags. Used when the data source
     * reconnects and history should not suppress a fresh alert.
     */
    public function reset(): void
    {
        $this->criticalSent = false;
        $this->readySent = false;
    }
}
