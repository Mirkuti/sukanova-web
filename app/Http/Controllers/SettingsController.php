<?php

namespace App\Http\Controllers;

use App\Domain\SystemConfig;
use App\Services\FermentationService;
use Illuminate\Http\Request;
use RuntimeException;

/** The tunable thresholds. Port of settings_page.dart. */
class SettingsController extends Controller
{
    public function __construct(private readonly FermentationService $fermentation)
    {
    }

    public function index()
    {
        try {
            $config = $this->fermentation->config();
            $unread = $this->fermentation->unreadCount();
            $error = null;
        } catch (RuntimeException $e) {
            $config = new SystemConfig();
            $unread = 0;
            $error = $e->getMessage();
        }

        return view('settings', [
            'config' => $config,
            'unread' => $unread,
            'error' => $error,
        ]);
    }

    public function save(Request $request)
    {
        // The ranges are the slider bounds from the app, enforced here as
        // well because a form post is not a slider and can carry anything.
        $data = $request->validate([
            'temperature_critical' => ['required', 'numeric', 'between:25,45'],
            'ready_target_percent' => ['required', 'numeric', 'between:50,100'],
            'starting_brix' => ['required', 'numeric', 'between:0,30'],
            'reading_interval_seconds' => ['required', 'integer', 'between:1,300'],
        ]);

        $current = $this->fermentation->config();

        $this->fermentation->saveConfig($current->with(
            // temperature_warning is not on the form: the 32–35°C band is
            // shown on the dashboard but never notifies, so there is
            // nothing to tune. Carried through unchanged.
            temperatureCritical: (float) $data['temperature_critical'],
            readyTargetPercent: (float) $data['ready_target_percent'],
            readingIntervalSeconds: (int) $data['reading_interval_seconds'],
            startingBrix: (float) $data['starting_brix'],
        ));

        return back()->with('status', 'Settings saved');
    }

    /** Clears the "seen" flag so the coachmark tour runs again. */
    public function replayTour(Request $request)
    {
        $request->session()->forget('tour_seen');

        return redirect()->route('dashboard')->with('replay_tour', true);
    }
}
