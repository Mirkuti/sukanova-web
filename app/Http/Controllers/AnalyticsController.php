<?php

namespace App\Http\Controllers;

use App\Domain\HistoryCharts;
use App\Services\FermentationService;
use RuntimeException;

/** pH and temperature over the last 24 hours. Port of analytics_page.dart. */
class AnalyticsController extends Controller
{
    public function __construct(private readonly FermentationService $fermentation)
    {
    }

    public function index()
    {
        try {
            $charts = $this->fermentation->historyCharts();
            $error = null;
        } catch (RuntimeException $e) {
            $charts = HistoryCharts::empty();
            $error = $e->getMessage();
        }

        return view('analytics', [
            'charts' => $charts,
            'error' => $error,
            'unread' => $this->unreadSafely(),
        ]);
    }

    private function unreadSafely(): int
    {
        try {
            return $this->fermentation->unreadCount();
        } catch (RuntimeException) {
            return 0;
        }
    }
}
