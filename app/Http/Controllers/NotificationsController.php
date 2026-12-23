<?php

namespace App\Http\Controllers;

use App\Services\FermentationService;
use Illuminate\Http\Request;
use RuntimeException;

/** The alert log: list, mark read, delete one, clear all. */
class NotificationsController extends Controller
{
    public function __construct(private readonly FermentationService $fermentation)
    {
    }

    public function index()
    {
        try {
            $alerts = $this->fermentation->alerts();
            $error = null;
        } catch (RuntimeException $e) {
            $alerts = [];
            $error = $e->getMessage();
        }

        return view('notifications', [
            'alerts' => $alerts,
            'error' => $error,
            'unread' => count(array_filter($alerts, fn ($a) => ! $a->read)),
        ]);
    }

    public function markRead(string $id)
    {
        $this->fermentation->markAlertRead($id);

        return back();
    }

    /**
     * Deletes one entry. The app offers an Undo in a snackbar; a page
     * reload has no snackbar to put it in, so the row is confirmed before
     * it goes instead — the delete is a write to Firebase that nothing
     * here can take back.
     */
    public function destroy(string $id)
    {
        $this->fermentation->deleteAlert($id);

        return back()->with('status', 'Notification deleted');
    }

    public function clear(Request $request)
    {
        $this->fermentation->clearAlerts();

        return redirect()->route('notifications')->with('status', 'All notifications cleared');
    }
}
