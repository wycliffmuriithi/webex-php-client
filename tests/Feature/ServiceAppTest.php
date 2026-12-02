<?php

namespace Tests\Feature;

use App\Services\WebexClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Service App mode (WEBEX_HOST_EMAIL set) and refresh-token rotation. */
class ServiceAppTest extends WebexTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.webex.host_email' => 'host@example.com']);
    }

    public function test_every_meeting_call_carries_host_email(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants*' => Http::response(['id' => 'r1', 'status' => 'approved']),
            self::API.'/meetings/series1*' => Http::response($this->meeting()),
            self::API.'/meetings?*' => Http::response(['items' => [['id' => 's1', 'start' => '2026-11-01T09:00:00Z']]]),
            self::API.'/meetingParticipants*' => Http::response(['items' => []]),
        ]);

        $this->get('/')->assertOk();
        $this->get('/meetings/series1')->assertOk();
        $this->post('/meetings/series1/register', [
            'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com',
        ])->assertRedirect('/meetings/series1');
        $this->asAdmin()->get('/admin/meetings/series1/attendance')->assertOk();

        $apiCalls = Http::recorded(fn (Request $r) => ! str_ends_with($r->url(), '/access_token'));
        $this->assertNotEmpty($apiCalls);
        foreach ($apiCalls as [$request]) {
            $this->assertStringContainsString('hostEmail=host%40example.com', $request->url(), $request->url());
        }

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && str_starts_with($r->url(), self::API.'/meetings/series1/registrants?hostEmail=')
            && $r['email'] === 'ada@example.com');
    }

    public function test_integration_mode_sends_no_host_email(): void
    {
        config(['services.webex.host_email' => null]);
        $this->fakeWebex([self::API.'/meetings*' => Http::response(['items' => []])]);

        $this->get('/')->assertOk();

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'hostEmail'));
    }

    public function test_admin_shows_service_app_mode_and_steps(): void
    {
        config(['services.webex.refresh_token' => null]);

        $this->asAdmin()->get('/admin')->assertOk()
            ->assertSee('Service App')
            ->assertSee('host@example.com')
            ->assertSee('Org Authorizations')
            ->assertDontSee(route('admin.webex.connect'));
    }

    public function test_host_sign_in_is_refused_in_service_app_mode(): void
    {
        $this->asAdmin()->get('/admin/webex/connect')
            ->assertRedirect('/admin')
            ->assertSessionHasErrors('webex');
    }

    public function test_rotated_refresh_token_is_used_and_shown_to_admin(): void
    {
        Http::fake([
            self::API.'/access_token' => Http::response([
                'access_token' => 'access-token', 'expires_in' => 1209599, 'refresh_token' => 'new-refresh-token',
            ]),
            self::API.'/meetings*' => Http::response(['items' => []]),
        ]);

        $this->get('/')->assertOk();
        $this->assertSame('new-refresh-token', Cache::get(WebexClient::ROTATED_TOKEN_CACHE_KEY));

        $this->asAdmin()->get('/admin')->assertOk()
            ->assertSee('Webex issued a new refresh token')
            ->assertSee('new-refresh-token');

        // The next refresh on this instance uses the replacement.
        Cache::forget('webex.access_token');
        $this->get('/')->assertOk();
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/access_token')
            && $r['refresh_token'] === 'new-refresh-token');
    }

    public function test_same_refresh_token_shows_no_notice(): void
    {
        Http::fake([
            self::API.'/access_token' => Http::response([
                'access_token' => 'access-token', 'expires_in' => 1209599, 'refresh_token' => 'refresh-token',
            ]),
            self::API.'/meetings*' => Http::response(['items' => []]),
        ]);

        $this->asAdmin()->get('/admin')->assertOk()->assertDontSee('Webex issued a new refresh token');
    }
}
