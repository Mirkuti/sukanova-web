<?php

namespace App\Services;

use App\Domain\AlertEvaluator;
use App\Domain\AlertLogEntry;
use App\Domain\HistoryCharts;
use App\Domain\SensorReading;
use App\Domain\SystemConfig;
use DateTimeImmutable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Turns Firebase nodes into domain objects and back.
 *
 * This is the repository layer: the controllers below it never see a URL
 * or a raw array, and the domain above it never sees Firebase. Same split
 * as data/repositories/fermentation_repository_impl.dart.
 */
class FermentationService
{
    public function __construct(private readonly FirebaseRtdb $db)
    {
    }

    private function path(string $key): string
    {
        return config('sukanova.paths.'.$key);
    }

    public function currentReading(): ?SensorReading
    {
        $raw = $this->db->get($this->path('current'));

        return is_array($raw) ? SensorReading::fromArray($raw) : null;
    }

    public function config(): SystemConfig
    {
        $raw = $this->db->get($this->path('config'));

        return SystemConfig::fromArray(is_array($raw) ? $raw : null);
    }

    public function saveConfig(SystemConfig $config): void
    {
        $this->db->put($this->path('config'), $config->toArray());
    }

    /**
     * Newest first, which is the order the notifications page shows them.
     *
     * @return AlertLogEntry[]
     */
    public function alerts(): array
    {
        $raw = $this->db->get($this->path('alerts'));
        if (! is_array($raw)) {
            return [];
        }

        $entries = [];
        foreach ($raw as $id => $value) {
            if (is_array($value)) {
                $entries[] = AlertLogEntry::fromArray((string) $id, $value);
            }
        }

        usort($entries, fn ($a, $b) => $b->timestamp <=> $a->timestamp);

        return $entries;
    }

    public function unreadCount(): int
    {
        return count(array_filter($this->alerts(), fn (AlertLogEntry $a) => ! $a->read));
    }

    public function markAlertRead(string $id): void
    {
        $this->db->put($this->path('alerts').'/'.$id.'/read', true);
    }

    public function deleteAlert(string $id): void
    {
        $this->db->delete($this->path('alerts').'/'.$id);
    }

    public function clearAlerts(): void
    {
        $this->db->delete($this->path('alerts'));
    }

    public function logAlert(array $record): void
    {
        $this->db->push($this->path('alerts'), $record);
    }

    /**
     * The last 24 hours of readings, oldest first so a chart reads left to
     * right.
     *
     * The range is filtered by Firebase rather than here, so a database
     * holding months of readings still only ships a day of them. That
     * needs `.indexOn: "timestamp"` on fermentation/history — see the
     * README; without it the query still works but Firebase sorts the
     * whole node on every call.
     *
     * @return SensorReading[]
     */
    public function last24Hours(): array
    {
        $hours = (int) config('sukanova.history_hours', 24);
        $cutoffMs = (time() - $hours * 3600) * 1000;

        try {
            $raw = $this->db->orderByChildStartAt($this->path('history'), 'timestamp', $cutoffMs);
        } catch (RuntimeException) {
            // No index on the node: Firebase rejects the ordered query
            // outright on some rule sets. Fall back to reading the node and
            // filtering here, which is slower but still correct.
            $raw = $this->db->get($this->path('history'));
            if (is_array($raw)) {
                $raw = array_filter(
                    $raw,
                    fn ($v) => is_array($v) && ($v['timestamp'] ?? 0) >= $cutoffMs,
                );
            }
        }

        if (! is_array($raw)) {
            return [];
        }

        $readings = [];
        foreach ($raw as $value) {
            if (is_array($value)) {
                $reading = SensorReading::fromArray($value);
                if ($reading !== null) {
                    $readings[] = $reading;
                }
            }
        }

        usort(
            $readings,
            fn (SensorReading $a, SensorReading $b) => ($a->timestamp?->getTimestamp() ?? 0)
                <=> ($b->timestamp?->getTimestamp() ?? 0),
        );

        return $readings;
    }

    public function historyCharts(): HistoryCharts
    {
        return HistoryCharts::from($this->last24Hours());
    }

    /**
     * Runs the alert rules over a reading and writes anything they raise.
     *
     * The "already told them" flags live in Firebase, beside the log they
     * guard, rather than in the session.
     *
     * They used to live in the session, and that was wrong in a way that
     * showed. A session is per browser, it is destroyed by signing out
     * and created fresh by signing in, so every login began with the
     * flags clear. The batch sits above the ready threshold for days at a
     * time by design, so as far as the rules could tell, the first
     * dashboard load after each login had just crossed it — and wrote
     * another "Ready for Bottling" entry. Hence a notification already
     * waiting the moment you signed in, and a log filling with the same
     * alert over and over.
     *
     * The flag describes the batch, not the reader, so it is kept where
     * the batch is. One read per evaluation; a write only when a flag
     * actually changes.
     */
    public function evaluateAndLog(SensorReading $reading, SystemConfig $config): array
    {
        // Nothing is alerted on a reading nobody is sending.
        //
        // An alert is a statement about right now — "your vinegar is
        // ready, go and bottle it". Firebase keeps the last reading
        // forever, so with the device unplugged the rules went on seeing
        // pH 2.97 and went on announcing it. The same reasoning already
        // governs the hero and the tiles: a stale reading is not a
        // measurement of the present, so it cannot justify telling
        // anybody anything.
        //
        // The flags are deliberately left as they are. Coming back online
        // still ready is not a new crossing, so it is not news.
        if (! $reading->isDeviceConnected()) {
            return [];
        }

        try {
            $before = $this->db->get($this->path('alert_state'));
        } catch (RuntimeException $e) {
            // Not knowing what has already been sent, saying nothing is
            // the safe failure: a missed alert is recoverable, a repeated
            // one teaches the user to ignore alerts.
            Log::warning('Alert state unreadable, skipping evaluation: '.$e->getMessage());

            return [];
        }

        $evaluator = AlertEvaluator::fromState(is_array($before) ? $before : null);
        $alerts = $evaluator->evaluate($reading, $config);
        $after = $evaluator->state();

        foreach ($alerts as $alert) {
            $this->logAlert([
                'title' => $alert->title,
                'message' => $alert->message,
                'severity' => $alert->severity->value,
                'value' => $alert->value,
                'threshold' => $alert->threshold,
                'timestamp' => (new DateTimeImmutable())->getTimestamp() * 1000,
                'read' => false,
            ]);
        }

        // Only on a change, so the ordinary case — nothing crossed,
        // nothing re-armed — costs one read and no write. The dashboard
        // polls every few seconds; an unconditional write here would be a
        // write every few seconds, forever.
        if (! is_array($before) || $before !== $after) {
            $this->db->put($this->path('alert_state'), $after);
        }

        return $alerts;
    }
}
