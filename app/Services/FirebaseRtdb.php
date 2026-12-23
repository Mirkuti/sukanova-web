<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The only place in this app that knows Firebase Realtime Database
 * exists — the same role data/datasources/fermentation_remote_data_source
 * .dart plays in the Flutter project.
 *
 * The phone uses the Firebase SDK and holds an open socket. PHP cannot,
 * so this speaks the Realtime Database REST API over plain HTTPS: every
 * node is its own URL with `.json` on the end, GET reads it, PUT replaces
 * it, PATCH merges, POST appends under a generated push key, DELETE
 * removes it. That is the whole protocol.
 */
class FirebaseRtdb
{
    public function __construct(
        private readonly string $databaseUrl,
        /**
         * The signed-in user's Firebase ID token, or the legacy database
         * secret. Null means an unauthenticated read, which only works if
         * the database rules allow it.
         */
        private readonly ?string $authToken = null,
    ) {
    }

    /** Seconds before a Firebase call is abandoned. */
    private const TIMEOUT = 12;

    private function url(string $path): string
    {
        return rtrim($this->databaseUrl, '/').'/'.ltrim($path, '/').'.json';
    }

    private function auth(array $query = []): array
    {
        if ($this->authToken !== null && $this->authToken !== '') {
            $query['auth'] = $this->authToken;
        }

        return $query;
    }

    /**
     * Reads a node. Returns null when it does not exist — Firebase answers
     * 200 with a literal `null` body for a missing path, not a 404, so an
     * absent node is a normal result rather than an error.
     */
    public function get(string $path, array $query = []): mixed
    {
        $response = Http::timeout(self::TIMEOUT)
            ->acceptJson()
            ->get($this->url($path), $this->auth($query));

        if ($response->failed()) {
            throw new RuntimeException(
                'Firebase read failed for '.$path.': '.$this->reason($response->json(), $response->status()),
            );
        }

        return $response->json();
    }

    /** Replaces a node wholesale. */
    public function put(string $path, mixed $value): void
    {
        $response = Http::timeout(self::TIMEOUT)
            ->withQueryParameters($this->auth())
            ->put($this->url($path), $value);

        if ($response->failed()) {
            throw new RuntimeException(
                'Firebase write failed for '.$path.': '.$this->reason($response->json(), $response->status()),
            );
        }
    }

    /** Appends under a generated push key and returns that key. */
    public function push(string $path, array $value): string
    {
        $response = Http::timeout(self::TIMEOUT)
            ->withQueryParameters($this->auth())
            ->post($this->url($path), $value);

        if ($response->failed()) {
            throw new RuntimeException(
                'Firebase push failed for '.$path.': '.$this->reason($response->json(), $response->status()),
            );
        }

        return (string) ($response->json('name') ?? '');
    }

    public function delete(string $path): void
    {
        $response = Http::timeout(self::TIMEOUT)
            ->withQueryParameters($this->auth())
            ->delete($this->url($path));

        if ($response->failed()) {
            throw new RuntimeException(
                'Firebase delete failed for '.$path.': '.$this->reason($response->json(), $response->status()),
            );
        }
    }

    /**
     * Server-side range query. Needs `.indexOn: "timestamp"` on the node in
     * the database rules; without it Firebase still answers but logs an
     * index warning and sorts the whole node in memory on every call.
     */
    public function orderByChildStartAt(string $path, string $child, int|float $startAt): mixed
    {
        return $this->get($path, [
            'orderBy' => json_encode($child),
            'startAt' => $startAt,
        ]);
    }

    private function reason(mixed $body, int $status): string
    {
        if (is_array($body) && isset($body['error'])) {
            return is_string($body['error']) ? $body['error'] : json_encode($body['error']);
        }

        return 'HTTP '.$status;
    }
}
