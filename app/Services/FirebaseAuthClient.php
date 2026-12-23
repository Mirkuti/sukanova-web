<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Firebase Authentication over its REST API.
 *
 * The app calls FirebaseAuth.signInWithEmailAndPassword through the SDK.
 * There is no PHP SDK here, so this posts to the same Identity Toolkit
 * endpoints the SDK posts to. What comes back is an ID token, which is
 * then used as the `auth` parameter on every Realtime Database call, so
 * the site reads the database as the signed-in user and the existing
 * database rules apply unchanged.
 */
class FirebaseAuthClient
{
    public function __construct(private readonly string $apiKey)
    {
    }

    private const BASE = 'https://identitytoolkit.googleapis.com/v1/accounts';
    private const TOKEN_URL = 'https://securetoken.googleapis.com/v1/token';
    private const TIMEOUT = 12;

    /**
     * Returns ['ok' => true, 'user' => [...]] or ['ok' => false, 'error' =>
     * '<message the user should see>'].
     *
     * The error strings mirror what the app shows. Firebase returns machine
     * codes like INVALID_LOGIN_CREDENTIALS; showing those to a grower is
     * useless, so they are mapped to the app's own wording here.
     */
    public function signIn(string $email, string $password): array
    {
        $response = Http::timeout(self::TIMEOUT)
            ->asJson()
            ->post(self::BASE.':signInWithPassword?key='.$this->apiKey, [
                'email' => $email,
                'password' => $password,
                'returnSecureToken' => true,
            ]);

        if ($response->failed()) {
            return ['ok' => false, 'error' => $this->friendlyError($response->json('error.message'))];
        }

        $body = $response->json();

        return [
            'ok' => true,
            'user' => [
                'uid' => $body['localId'] ?? '',
                'email' => $body['email'] ?? $email,
                'id_token' => $body['idToken'] ?? '',
                'refresh_token' => $body['refreshToken'] ?? '',
                // expiresIn is seconds-as-string; store the absolute moment
                // so a refresh check is a comparison, not arithmetic.
                'expires_at' => time() + (int) ($body['expiresIn'] ?? 3600),
            ],
        ];
    }

    /** Sends the password-reset email. */
    public function sendPasswordReset(string $email): array
    {
        $response = Http::timeout(self::TIMEOUT)
            ->asJson()
            ->post(self::BASE.':sendOobCode?key='.$this->apiKey, [
                'requestType' => 'PASSWORD_RESET',
                'email' => $email,
            ]);

        if ($response->failed()) {
            return ['ok' => false, 'error' => $this->friendlyError($response->json('error.message'))];
        }

        return ['ok' => true];
    }

    /**
     * Trades the refresh token for a fresh ID token. Firebase ID tokens
     * last an hour; without this the database calls start failing mid
     * session and the user is bounced to the login page for no reason they
     * can see.
     */
    public function refresh(string $refreshToken): array
    {
        $response = Http::timeout(self::TIMEOUT)
            ->asForm()
            ->post(self::TOKEN_URL.'?key='.$this->apiKey, [
                'grant_type' => 'refresh_token',
                'refresh_token' => $refreshToken,
            ]);

        if ($response->failed()) {
            return ['ok' => false, 'error' => 'Session expired. Please sign in again.'];
        }

        $body = $response->json();

        return [
            'ok' => true,
            'id_token' => $body['id_token'] ?? '',
            'refresh_token' => $body['refresh_token'] ?? $refreshToken,
            'expires_at' => time() + (int) ($body['expires_in'] ?? 3600),
        ];
    }

    private function friendlyError(?string $code): string
    {
        return match ($code) {
            'EMAIL_NOT_FOUND', 'INVALID_PASSWORD', 'INVALID_LOGIN_CREDENTIALS' =>
                'Wrong email or password.',
            'USER_DISABLED' => 'This account has been disabled.',
            'TOO_MANY_ATTEMPTS_TRY_LATER' =>
                'Too many attempts. Please wait a moment and try again.',
            'INVALID_EMAIL' => 'Enter a valid email.',
            'MISSING_PASSWORD' => 'Enter your password.',
            default => 'Could not sign in. Check your connection and try again.',
        };
    }
}
