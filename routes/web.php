<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\SettingsController;
use App\Http\Middleware\EnsureSignedIn;
use Illuminate\Support\Facades\Route;

/*
| The three tabs of the app shell plus the two pages it pushes. Mirrors
| MainNavigation: Dashboard / Analytics / Settings in the nav bar, with
| Notifications reached from the dashboard header.
*/

Route::get('/', fn () => redirect()->route('dashboard'));

Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'signIn'])->name('login.submit');
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.forgot');

Route::middleware(EnsureSignedIn::class)->group(function () {
    Route::post('/logout', [AuthController::class, 'signOut'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/live', [DashboardController::class, 'live'])->name('live');

    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');

    Route::get('/notifications', [NotificationsController::class, 'index'])->name('notifications');
    Route::post('/notifications/{id}/read', [NotificationsController::class, 'markRead'])
        ->name('notifications.read');
    Route::delete('/notifications/{id}', [NotificationsController::class, 'destroy'])
        ->name('notifications.destroy');
    Route::delete('/notifications', [NotificationsController::class, 'clear'])
        ->name('notifications.clear');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
    Route::post('/settings', [SettingsController::class, 'save'])->name('settings.save');
    Route::post('/settings/replay-tour', [SettingsController::class, 'replayTour'])
        ->name('settings.replay-tour');
});
