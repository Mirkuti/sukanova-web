<?php

namespace App\Http\Middleware;

use App\Services\FirebaseAuthClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for every page behind the login, and the place the Firebase ID
 * token is kept fresh.
 *
 * The app has AuthGate listening to authStateChanges; a web request has
 * no listener, so the check happens here on the way in. Tokens last an
 * hour, so this also refreshes one that is close to expiry — without
 * that, a user who left a tab open comes back to failing database reads
 * and gets bounced to the login screen with no explanation.
 */
class EnsureSignedIn
{
    public function __construct(private readonly FirebaseAuthClient $auth)
    {
    }

    /** Refresh this many seconds before the token actually expires. */
    private const REFRESH_MARGIN = 120;

    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();

        if (! $session->has('firebase.id_token')) {
            return redirect()->route('login');
        }

        $expiresAt = (int) $session->get('firebase.expires_at', 0);

        if ($expiresAt - self::REFRESH_MARGIN <= time()) {
            $refreshed = $this->auth->refresh((string) $session->get('firebase.refresh_token'));

            if (! ($refreshed['ok'] ?? false)) {
                $session->forget('firebase');

                return redirect()->route('login')
                    ->withErrors(['email' => 'Session expired. Please sign in again.']);
            }

            $session->put('firebase.id_token', $refreshed['id_token']);
            $session->put('firebase.refresh_token', $refreshed['refresh_token']);
            $session->put('firebase.expires_at', $refreshed['expires_at']);
        }

        return $next($request);
    }
}
