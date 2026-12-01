<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Shared setup: a fully configured app with Webex faked. */
abstract class WebexTestCase extends TestCase
{
    protected const API = 'https://webexapis.com/v1';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.webex.client_id' => 'client-id',
            'services.webex.client_secret' => 'client-secret',
            'services.webex.refresh_token' => 'refresh-token',
            'services.webex.base_url' => self::API,
            'services.admin.password' => 'secret-pass',
        ]);

        Http::preventStrayRequests();
    }

    /** Fakes the token endpoint plus the given URL patterns. */
    protected function fakeWebex(array $routes = []): void
    {
        Http::fake([
            self::API.'/access_token' => Http::response(['access_token' => 'access-token', 'expires_in' => 1209599]),
            ...$routes,
        ]);
    }

    protected function meeting(array $overrides = []): array
    {
        return [
            'id' => 'series1',
            'title' => 'Quarterly review',
            'start' => '2026-12-10T09:00:00Z',
            'end' => '2026-12-10T10:00:00Z',
            'timezone' => 'UTC',
            'registration' => ['autoAcceptRequest' => true],
            ...$overrides,
        ];
    }

    protected function asAdmin(): static
    {
        return $this->withSession(['admin' => true]);
    }
}
