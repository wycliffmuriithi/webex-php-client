<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class AdminPagesTest extends WebexTestCase
{
    public function test_admin_is_off_without_a_password(): void
    {
        config(['services.admin.password' => null]);

        $this->get('/admin')->assertStatus(503)->assertSee('ADMIN_PASSWORD');
        $this->get('/admin/login')->assertOk()->assertSee('ADMIN_PASSWORD');
        $this->post('/admin/login', ['password' => ''])->assertSessionHasErrors('password');
    }

    public function test_admin_pages_require_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/meetings/series1/registrants')->assertRedirect('/admin/login');
        $this->get('/admin/meetings/series1/attendance')->assertRedirect('/admin/login');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/admin/login', ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->assertNull(session('admin'));
    }

    public function test_correct_password_logs_in_and_out(): void
    {
        $this->post('/admin/login', ['password' => 'secret-pass'])->assertRedirect('/admin');
        $this->assertTrue(session('admin'));

        $this->post('/admin/logout')->assertRedirect('/');
        $this->assertNull(session('admin'));
    }

    public function test_dashboard_shows_setup_state_and_callback_url(): void
    {
        config(['services.webex.refresh_token' => null]);

        $this->asAdmin()->get('/admin')->assertOk()
            ->assertSee('WEBEX_REFRESH_TOKEN')
            ->assertSee(url('/admin/webex/callback'))
            ->assertSee(route('admin.webex.connect'));
    }

    public function test_dashboard_lists_meetings_with_admin_links(): void
    {
        $this->fakeWebex([self::API.'/meetings*' => Http::response(['items' => [$this->meeting()]])]);

        $this->asAdmin()->get('/admin')->assertOk()
            ->assertSee('Connected to Webex')
            ->assertSee(route('admin.registrants', 'series1'))
            ->assertSee(route('admin.attendance', 'series1'));
    }

    public function test_connect_redirects_to_webex_with_state(): void
    {
        $response = $this->asAdmin()->get('/admin/webex/connect');

        $state = session('webex_oauth_state');
        $this->assertNotEmpty($state);
        $location = $response->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(self::API.'/authorize?', $location);
        $this->assertStringContainsString('state='.$state, $location);
        $this->assertStringContainsString('redirect_uri='.rawurlencode(url('/admin/webex/callback')), $location);
        $this->assertStringContainsString('meeting%3Aschedules_write', $location);
    }

    public function test_callback_rejects_a_bad_state(): void
    {
        $this->asAdmin()->withSession(['admin' => true, 'webex_oauth_state' => 'good'])
            ->get('/admin/webex/callback?code=abc&state=bad')
            ->assertForbidden();
    }

    public function test_callback_shows_the_refresh_token_once(): void
    {
        Http::fake([self::API.'/access_token' => Http::response([
            'access_token' => 'a', 'expires_in' => 1209599,
            'refresh_token' => 'the-refresh-token', 'refresh_token_expires_in' => 7776000,
        ])]);

        $this->withSession(['admin' => true, 'webex_oauth_state' => 'good'])
            ->get('/admin/webex/callback?code=abc&state=good')
            ->assertOk()->assertSee('the-refresh-token')->assertSee('90 days');

        Http::assertSent(fn (Request $r) => $r['grant_type'] === 'authorization_code'
            && $r['code'] === 'abc'
            && $r['redirect_uri'] === url('/admin/webex/callback'));
        $this->assertNull(session('webex_oauth_state'));
    }

    public function test_registrants_page_lists_registrants(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants*' => Http::response(['items' => [
                ['firstName' => 'Ada', 'lastName' => 'Lovelace', 'email' => 'ada@example.com', 'status' => 'approved'],
                ['firstName' => 'Alan', 'lastName' => 'Turing', 'email' => 'alan@example.com', 'status' => 'pending'],
            ]]),
            self::API.'/meetings/series1' => Http::response($this->meeting()),
        ]);

        $this->asAdmin()->get('/admin/meetings/series1/registrants')->assertOk()
            ->assertSee('Registrants (2)')
            ->assertSee('ada@example.com')
            ->assertSee('pending');
    }

    public function test_attendance_page_compares_registrants_and_participants(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants*' => Http::response(['items' => [
                ['firstName' => 'Ada', 'lastName' => 'Lovelace', 'email' => 'Ada@Example.com'],
                ['firstName' => 'Alan', 'lastName' => 'Turing', 'email' => 'alan@example.com'],
            ]]),
            self::API.'/meetings/series1' => Http::response($this->meeting(['start' => '2026-11-01T09:00:00Z'])),
            self::API.'/meetings?*' => Http::response(['items' => [
                ['id' => 'series1_20261101T090000Z', 'start' => '2026-11-01T09:00:00Z', 'timezone' => 'UTC'],
            ]]),
            self::API.'/meetingParticipants*' => Http::response(['items' => [
                ['displayName' => 'Ada L', 'email' => 'ada@example.com'],
                ['displayName' => 'Grace H', 'email' => 'grace@example.com'],
            ]]),
        ]);

        $this->asAdmin()->get('/admin/meetings/series1/attendance')->assertOk()
            ->assertSee('15 minutes')
            ->assertSee('Registered and attended (1)')
            ->assertSee('Registered but did not attend (1)')
            ->assertSee('Attended without registering (1)')
            ->assertSee('grace@example.com');

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), self::API.'/meetings?')
            && $r['meetingSeriesId'] === 'series1' && $r['state'] === 'ended');
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), self::API.'/meetingParticipants')
            && $r['meetingId'] === 'series1_20261101T090000Z');
    }

    public function test_attendance_before_first_session_shows_none(): void
    {
        $this->fakeWebex([
            self::API.'/meetings/series1/registrants*' => Http::response(['items' => []]),
            self::API.'/meetings/series1' => Http::response($this->meeting(['start' => now()->addWeek()->toIso8601String()])),
        ]);

        $this->asAdmin()->get('/admin/meetings/series1/attendance')->assertOk()->assertSee('No ended sessions yet');
    }

    public function test_compare_attendance_matches_emails_case_insensitively(): void
    {
        $result = AdminController::compareAttendance(
            [['email' => 'A@x.com'], ['email' => 'b@x.com']],
            [['participants' => [['email' => 'a@X.com'], ['email' => 'a@x.com'], ['email' => 'c@x.com']]]],
        );

        $this->assertSame(['A@x.com'], array_column($result['attended'], 'email'));
        $this->assertSame(['b@x.com'], array_column($result['absent'], 'email'));
        $this->assertSame(['c@x.com'], array_column($result['unregistered'], 'email'));
    }
}
