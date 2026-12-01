<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class PublicPagesTest extends WebexTestCase
{
    public function test_health_endpoint_reports_ok(): void
    {
        $this->get('/health')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_home_page_loads_without_webex_settings(): void
    {
        config(['services.webex.client_id' => null, 'services.webex.refresh_token' => null]);

        $this->get('/')->assertOk()->assertSee('not connected to Webex yet');
    }

    public function test_home_page_lists_upcoming_meetings(): void
    {
        $this->fakeWebex([
            self::API.'/meetings*' => Http::response(['items' => [
                $this->meeting(['id' => 'later', 'title' => 'Later one', 'start' => '2026-12-20T09:00:00Z']),
                $this->meeting(['id' => 'closed', 'title' => 'No sign-up', 'registration' => null]),
            ]]),
        ]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['No sign-up', 'Registration not enabled', 'Later one']);

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), self::API.'/meetings?')
            && $r['meetingType'] === 'meetingSeries'
            && $r->hasHeader('Authorization', 'Bearer access-token'));
    }

    public function test_meeting_list_follows_pagination(): void
    {
        $this->fakeWebex([
            self::API.'/meetings*' => Http::sequence()
                ->push(['items' => [$this->meeting(['title' => 'Page one'])]], 200,
                    ['Link' => '<'.self::API.'/meetings?cursor=abc>; rel="next"'])
                ->push(['items' => [$this->meeting(['title' => 'Page two'])]]),
        ]);

        $this->get('/')->assertSee('Page one')->assertSee('Page two');
    }

    public function test_webex_error_is_shown_on_home_page(): void
    {
        $this->fakeWebex([self::API.'/meetings*' => Http::response(['message' => 'Something broke'], 500)]);

        $this->get('/')->assertOk()->assertSee('Webex: Something broke');
    }

    public function test_expired_refresh_token_tells_admin_to_reconnect(): void
    {
        Http::fake([self::API.'/access_token' => Http::response(['message' => 'invalid_grant'], 400)]);

        $this->get('/')->assertOk()->assertSee('reconnect the host account');
    }

    public function test_meeting_page_shows_registration_form(): void
    {
        $this->fakeWebex([self::API.'/meetings/series1' => Http::response($this->meeting())]);

        $this->get('/meetings/series1')->assertOk()
            ->assertSee('Quarterly review')
            ->assertSee('name="email"', false);
    }

    public function test_meeting_without_registration_says_so(): void
    {
        $this->fakeWebex([self::API.'/meetings/series1' => Http::response($this->meeting(['registration' => null]))]);

        $this->get('/meetings/series1')->assertOk()
            ->assertSee('Registration is not enabled')
            ->assertDontSee('name="email"', false);
    }

    public function test_unknown_meeting_is_404(): void
    {
        $this->fakeWebex([self::API.'/meetings/nope' => Http::response(['message' => 'Not found'], 404)]);

        $this->get('/meetings/nope')->assertNotFound();
    }

    public function test_registering_sends_the_attendee_to_webex(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants' => Http::response(['id' => 'r1', 'status' => 'approved']),
            self::API.'/meetings/series1' => Http::response($this->meeting()),
        ]);

        $this->post('/meetings/series1/register', [
            'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com',
        ])->assertRedirect('/meetings/series1')->assertSessionHas('status');

        Http::assertSent(fn (Request $r) => $r->method() === 'POST'
            && $r->url() === self::API.'/meetings/series1/registrants'
            && $r['email'] === 'ada@example.com'
            && $r['firstName'] === 'Ada'
            && $r['sendEmail'] === true);
    }

    public function test_pending_registration_mentions_approval(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants' => Http::response(['id' => 'r1', 'status' => 'pending']),
            self::API.'/meetings/series1' => Http::response($this->meeting()),
        ]);

        $this->post('/meetings/series1/register', [
            'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com',
        ])->assertSessionHas('status', fn ($s) => str_contains($s, "host's approval"));
    }

    public function test_registration_validates_input(): void
    {
        $this->fakeWebex();

        $this->post('/meetings/series1/register', ['first_name' => '', 'email' => 'not-an-email'])
            ->assertSessionHasErrors(['first_name', 'last_name', 'email']);

        Http::assertNothingSent();
    }

    public function test_registration_error_from_webex_is_shown(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants' => Http::response(['message' => 'Job title is required'], 400),
            self::API.'/meetings/series1' => Http::response($this->meeting()),
        ]);

        $this->from('/meetings/series1')->post('/meetings/series1/register', [
            'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com',
        ])->assertRedirect('/meetings/series1')
            ->assertSessionHasErrors(['webex' => 'Registration failed. Webex: Job title is required']);
    }

    public function test_registration_refused_when_not_enabled(): void
    {
        $this->fakeWebex([self::API.'/meetings/series1' => Http::response($this->meeting(['registration' => null]))]);

        $this->post('/meetings/series1/register', [
            'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com',
        ])->assertSessionHasErrors('webex');

        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/registrants'));
    }

    public function test_registration_is_rate_limited(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants' => Http::response(['status' => 'approved']),
            self::API.'/meetings/series1' => Http::response($this->meeting()),
        ]);
        $form = ['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/meetings/series1/register', $form)->assertRedirect();
        }
        $this->post('/meetings/series1/register', $form)->assertStatus(429);
    }
}
