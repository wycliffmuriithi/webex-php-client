<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around the Webex REST API, acting for one host account.
 *
 * Two ways to authenticate, both ending in a refresh token in WEBEX_REFRESH_TOKEN:
 * - Integration (default): the host signs in once (AdminController::connect).
 * - Service App (when WEBEX_HOST_EMAIL is set): an org admin authorizes the app
 *   in Control Hub and the token comes from the portal's Org Authorizations.
 *   Every meeting call then carries hostEmail.
 *
 * Each instance trades the refresh token for an access token, cached until
 * shortly before it expires.
 */
class WebexClient
{
    private const TOKEN_CACHE_KEY = 'webex.access_token';

    /** A replacement refresh token Webex returned, if it differs from the env var. */
    public const ROTATED_TOKEN_CACHE_KEY = 'webex.rotated_refresh_token';

    /** Safety cap on followed "next" links per listing (100 items per page). */
    private const MAX_PAGES = 20;

    private readonly ?string $clientId;

    private readonly ?string $clientSecret;

    private readonly ?string $refreshToken;

    private readonly ?string $hostEmail;

    private readonly string $baseUrl;

    private readonly string $scopes;

    public function __construct()
    {
        $config = config('services.webex');
        $this->clientId = $config['client_id'] ?? null;
        $this->clientSecret = $config['client_secret'] ?? null;
        $this->refreshToken = $config['refresh_token'] ?? null;
        $this->hostEmail = $config['host_email'] ?? null;
        $this->baseUrl = rtrim($config['base_url'] ?? 'https://webexapis.com/v1', '/');
        $this->scopes = $config['scopes'] ?? '';
    }

    // ----- Setup state ---------------------------------------------------

    /** @return list<string> env var names that still need a value */
    public function missingSettings(): array
    {
        return array_keys(array_filter([
            'WEBEX_CLIENT_ID' => blank($this->clientId),
            'WEBEX_CLIENT_SECRET' => blank($this->clientSecret),
            'WEBEX_REFRESH_TOKEN' => blank($this->refreshToken),
        ]));
    }

    /** True when the app can call the API. */
    public function isReady(): bool
    {
        return $this->missingSettings() === [];
    }

    /** Service App mode: tokens come from Control Hub, calls carry hostEmail. */
    public function isServiceApp(): bool
    {
        return filled($this->hostEmail);
    }

    public function hostEmail(): ?string
    {
        return $this->hostEmail;
    }

    /** True when the one-time host sign-in can run (integration mode, ID and secret set). */
    public function canAuthorize(): bool
    {
        return ! $this->isServiceApp() && filled($this->clientId) && filled($this->clientSecret);
    }

    /**
     * A refresh token Webex issued in place of WEBEX_REFRESH_TOKEN. This app has
     * no database, so an admin must copy it into the env var.
     */
    public function rotatedRefreshToken(): ?string
    {
        $token = Cache::get(self::ROTATED_TOKEN_CACHE_KEY);

        return is_string($token) && $token !== '' ? $token : null;
    }

    // ----- OAuth -----------------------------------------------------------

    public function authorizeUrl(string $redirectUri, string $state): string
    {
        return $this->baseUrl.'/authorize?'.http_build_query([
            'client_id' => $this->clientId,
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'scope' => $this->scopes,
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{access_token: string, expires_in: int, refresh_token: string, refresh_token_expires_in: int} */
    public function exchangeCode(string $code, string $redirectUri): array
    {
        return $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ]);
    }

    // ----- Meetings --------------------------------------------------------

    /** Meeting series with an occurrence between $from and $to, soonest first. */
    public function meetings(CarbonInterface $from, CarbonInterface $to): array
    {
        $meetings = $this->getAll('/meetings', [
            'meetingType' => 'meetingSeries',
            'from' => self::isoTime($from),
            'to' => self::isoTime($to),
            'max' => 100,
        ]);

        usort($meetings, fn ($a, $b) => strcmp($a['start'] ?? '', $b['start'] ?? ''));

        return $meetings;
    }

    public function meeting(string $meetingId): array
    {
        return $this->send(fn () => $this->api()->get(
            $this->url('/meetings/'.rawurlencode($meetingId), $this->hostQuery()),
        ))->json();
    }

    /**
     * Webex only includes the "registration" object on meetings that have
     * registration turned on.
     */
    public static function registrationEnabled(array $meeting): bool
    {
        return ! empty($meeting['registration']);
    }

    public function register(string $meetingId, string $firstName, string $lastName, string $email): array
    {
        return $this->send(fn () => $this->api()->post(
            $this->url('/meetings/'.rawurlencode($meetingId).'/registrants', $this->hostQuery()),
            ['firstName' => $firstName, 'lastName' => $lastName, 'email' => $email, 'sendEmail' => true],
        ))->json();
    }

    public function registrants(string $meetingId): array
    {
        return $this->getAll('/meetings/'.rawurlencode($meetingId).'/registrants', ['max' => 100]);
    }

    /** Ended sessions of a meeting series, most recent first. */
    public function endedSessions(string $seriesId, CarbonInterface $from): array
    {
        $sessions = $this->getAll('/meetings', [
            'meetingType' => 'meeting',
            'meetingSeriesId' => $seriesId,
            'state' => 'ended',
            'from' => self::isoTime($from),
            'to' => self::isoTime(CarbonImmutable::now()),
            'max' => 100,
        ]);

        usort($sessions, fn ($a, $b) => strcmp($b['start'] ?? '', $a['start'] ?? ''));

        return $sessions;
    }

    /** People who joined one ended session (pass a session ID, not the series ID). */
    public function participants(string $sessionId): array
    {
        return $this->getAll('/meetingParticipants', ['meetingId' => $sessionId, 'max' => 100]);
    }

    // ----- Formatting helpers for views -----------------------------------

    /** Formats a Webex timestamp in the meeting's own time zone. */
    public static function displayTime(?string $iso, ?string $timezone = null): string
    {
        if (blank($iso)) {
            return '—';
        }

        try {
            $time = CarbonImmutable::parse($iso);
            if (filled($timezone)) {
                $time = $time->setTimezone($timezone);
            }

            return $time->format('D j M Y, H:i T');
        } catch (\Throwable) {
            return $iso;
        }
    }

    // ----- Internals -------------------------------------------------------

    private function accessToken(): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        if (! $this->isReady()) {
            throw new WebexException('This site is not connected to Webex yet.');
        }

        $refreshToken = $this->rotatedRefreshToken() ?? $this->refreshToken;
        $data = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $refreshToken]);
        $token = $data['access_token'] ?? null;
        if (! is_string($token) || $token === '') {
            throw new WebexException('Webex did not return an access token.');
        }

        // Webex may hand back a different refresh token. Keep using it on this
        // instance and surface it on /admin so it can be saved to the env var.
        $newRefresh = $data['refresh_token'] ?? null;
        if (is_string($newRefresh) && $newRefresh !== '' && $newRefresh !== $this->refreshToken) {
            Cache::forever(self::ROTATED_TOKEN_CACHE_KEY, $newRefresh);
            Log::warning('Webex returned a new refresh token; update WEBEX_REFRESH_TOKEN (shown on /admin).');
        }

        // Refresh five minutes early; Webex access tokens normally last 14 days.
        Cache::put(self::TOKEN_CACHE_KEY, $token, max(60, (int) ($data['expires_in'] ?? 3600) - 300));

        return $token;
    }

    private function tokenRequest(array $params): array
    {
        $response = $this->send(fn () => Http::asForm()->acceptJson()->timeout(20)->post(
            $this->url('/access_token'),
            $params + ['client_id' => $this->clientId, 'client_secret' => $this->clientSecret],
        ), isTokenRequest: true);

        return $response->json() ?? [];
    }

    private function api(): PendingRequest
    {
        return Http::withToken($this->accessToken())->acceptJson()->timeout(20);
    }

    /** hostEmail for Service App calls; nothing in integration mode. */
    private function hostQuery(): array
    {
        return $this->isServiceApp() ? ['hostEmail' => $this->hostEmail] : [];
    }

    private function url(string $path, array $query = []): string
    {
        return $this->baseUrl.$path.($query ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
    }

    /** Fetches every page of a list endpoint by following the Link: rel="next" header. */
    private function getAll(string $path, array $query): array
    {
        $items = [];
        $url = $this->url($path, $query + $this->hostQuery());

        for ($page = 0; $url !== null && $page < self::MAX_PAGES; $page++) {
            $response = $this->send(fn () => $this->api()->get($url));
            array_push($items, ...($response->json('items') ?? []));
            $url = self::nextLink($response);
        }

        return $items;
    }

    private static function nextLink(Response $response): ?string
    {
        return preg_match('/<([^>]+)>\s*;\s*rel="next"/', $response->header('Link'), $m) ? $m[1] : null;
    }

    /** Runs a request and turns failures into a WebexException with a readable message. */
    private function send(Closure $request, bool $isTokenRequest = false): Response
    {
        try {
            /** @var Response $response */
            $response = $request();
        } catch (ConnectionException) {
            throw new WebexException('Could not reach Webex. Please try again.', 0);
        }

        if ($response->successful()) {
            return $response;
        }

        $status = $response->status();
        $detail = $response->json('message')
            ?? $response->json('errors.0.description')
            ?? $response->json('error_description')
            ?? "HTTP {$status}";

        if ($status === 401) {
            Cache::forget(self::TOKEN_CACHE_KEY);
        }

        if ($isTokenRequest) {
            throw new WebexException(
                "Webex refused the sign-in ({$detail}). An admin needs to reconnect the host account (see /admin).",
                $status,
            );
        }

        throw new WebexException("Webex: {$detail}", $status);
    }

    private static function isoTime(CarbonInterface $time): string
    {
        return $time->copy()->utc()->format('Y-m-d\TH:i:s\Z');
    }
}
