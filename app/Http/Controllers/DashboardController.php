<?php

namespace App\Http\Controllers;

use App\Domain\FriendlyText;
use App\Domain\SensorReading;
use App\Services\FermentationService;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** The dashboard, and the JSON endpoint the page polls for live readings. */
class DashboardController extends Controller
{
    public function __construct(private readonly FermentationService $fermentation)
    {
    }

    public function index()
    {
        try {
            $reading = $this->fermentation->currentReading();
            $config = $this->fermentation->config();
            $alerts = $this->fermentation->alerts();
            $error = null;
        } catch (RuntimeException $e) {
            // The app shows a "Cannot connect right now" card rather than a
            // stack trace; the page does the same, and keeps the nav usable.
            $reading = null;
            $config = $this->safeConfig();
            $alerts = [];
            $error = $e->getMessage();
        }

        if ($reading !== null) {
            $this->fermentation->evaluateAndLog($reading, $config);
        }

        return view('dashboard', [
            'reading' => $reading,
            'config' => $config,
            'alerts' => array_slice($alerts, 0, 3),
            'unread' => count(array_filter($alerts, fn ($a) => ! $a->read)),
            'error' => $error,
            'pollSeconds' => $this->pollSeconds($config->readingIntervalSeconds),
        ]);
    }

    /**
     * Everything the dashboard redraws on a tick, as JSON.
     *
     * Values are formatted here rather than in JavaScript so there is one
     * implementation of every threshold. A second copy of sournessStatus()
     * in JS would be a second thing to keep in step with the firmware.
     */
    public function live(): JsonResponse
    {
        try {
            $reading = $this->fermentation->currentReading();
            $config = $this->fermentation->config();
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 200);
        }

        if ($reading === null) {
            return response()->json(['ok' => true, 'hasReading' => false]);
        }

        $this->fermentation->evaluateAndLog($reading, $config);

        $online = $reading->isDeviceConnected();
        $sugar = $reading->estimatedSugarBrix($config->startingBrix);

        // Progress made from stale data is not progress. Firebase keeps
        // the last reading forever, so an unplugged device must not go on
        // looking like it is still fermenting.
        $hasProgress = $online && $reading->hasPhReading();
        $pct = $hasProgress ? $reading->maturityPercent() : 0.0;

        return response()->json([
            'ok' => true,
            'hasReading' => true,
            'online' => $online,
            'ph' => round($reading->ph, 2),
            'temperature' => round($reading->temperature, 1),
            'acidity' => round($reading->acidityPercent(), 2),
            'sugar' => $sugar,
            'hasProgress' => $hasProgress,
            'maturityPercent' => round($pct, 1),
            'readinessPercent' => round($reading->readinessPercent(), 1),
            'readyForBottling' => $reading->isReadyForBottling(),
            'stage' => $reading->maturityStage()->label(),
            'stageColor' => $reading->maturityStage()->color(),
            'timestamp' => $reading->timestamp?->getTimestamp(),
            'tempWarning' => $reading->isTemperatureWarning(),
            'tempCritical' => $reading->isTemperatureCritical(),
            // The tiles' own wording and colours now travel in 'tiles',
            // which is also what the first render uses. What is left here
            // is the hero's.
            'text' => [
                'headline' => FriendlyText::maturityHeadline($pct),
                'headlineIcon' => FriendlyText::maturityIcon($pct),
                'advice' => FriendlyText::maturityAdvice($pct),
                'maturityColor' => FriendlyText::maturityColor($pct),
                // Shown instead, when there is no progress to report. The
                // two cases read differently: a device that is reporting
                // but has lost its pH probe is a thing the grower can go
                // and fix, a device that is not reporting at all is not.
                'noProgress' => $online ? 'No sensor reading' : 'Waiting for device…',
                'noProgressIcon' => $online ? 'power_off' : 'wifi_off',
                'noProgressWhy' => $online
                    ? 'Reconnect the pH sensor to resume tracking progress.'
                    : 'Progress will resume once the device reconnects.',
            ],
            // The four tiles, decided in one place so the refresh cannot
            // disagree with the first render. The browser writes these
            // back as they arrive; it works none of them out itself.
            'tiles' => \App\Domain\ReadingTiles::all($reading, $online, $config->startingBrix),
            'unread' => $this->fermentation->unreadCount(),
        ]);
    }

    /** Never let a dead config read take the whole page down. */
    private function safeConfig(): \App\Domain\SystemConfig
    {
        try {
            return $this->fermentation->config();
        } catch (RuntimeException) {
            return new \App\Domain\SystemConfig();
        }
    }

    /**
     * The device's own reporting interval, floored so a misconfigured
     * reading_interval_seconds of 1 cannot turn the browser into a request
     * storm against Firebase.
     */
    private function pollSeconds(int $interval): int
    {
        return max((int) config('sukanova.poll_floor_seconds', 3), $interval);
    }
}
