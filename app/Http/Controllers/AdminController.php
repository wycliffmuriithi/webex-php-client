<?php

namespace App\Http\Controllers;

use App\Services\WebexClient;
use App\Services\WebexException;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Admin pages behind ADMIN_PASSWORD: Webex setup, registrants and attendance. */
class AdminController extends Controller
{
    /** Window of meetings listed on the admin dashboard. */
    private const PAST_DAYS = 30;

    private const FUTURE_DAYS = 60;

    /** Oldest ended sessions considered for attendance. */
    private const ATTENDANCE_LOOKBACK_DAYS = 365;

    // ----- Login -----------------------------------------------------------

    public function loginForm(): View
    {
        return view(blank(config('services.admin.password')) ? 'admin.disabled' : 'admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $expected = (string) config('services.admin.password');
        $given = (string) $request->input('password', '');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            return back()->withErrors(['password' => 'Wrong password.']);
        }

        $request->session()->regenerate();
        $request->session()->put('admin', true);

        return redirect()->intended(route('admin.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('meetings.index');
    }

    // ----- Dashboard and Webex setup --------------------------------------

    public function index(WebexClient $webex): View
    {
        $meetings = [];
        $error = null;

        if ($webex->isReady()) {
            try {
                $now = CarbonImmutable::now();
                $meetings = $webex->meetings($now->subDays(self::PAST_DAYS), $now->addDays(self::FUTURE_DAYS));
            } catch (WebexException $e) {
                $error = $e->getMessage();
            }
        }

        return view('admin.index', [
            'missing' => $webex->missingSettings(),
            'serviceApp' => $webex->isServiceApp(),
            'hostEmail' => $webex->hostEmail(),
            'rotatedToken' => $webex->rotatedRefreshToken(),
            'canConnect' => $webex->canAuthorize(),
            'callbackUrl' => route('admin.webex.callback'),
            'meetings' => $meetings,
            'error' => $error,
            'pastDays' => self::PAST_DAYS,
            'futureDays' => self::FUTURE_DAYS,
        ]);
    }

    /** Step 1 of the one-time host sign-in: send the admin to Webex. */
    public function connect(Request $request, WebexClient $webex): RedirectResponse
    {
        if (! $webex->canAuthorize()) {
            return redirect()->route('admin.index')->withErrors(['webex' => $webex->isServiceApp()
                ? 'This site uses a Service App (WEBEX_HOST_EMAIL is set); its tokens come from Org Authorizations on the developer portal, not from this sign-in.'
                : 'Set WEBEX_CLIENT_ID and WEBEX_CLIENT_SECRET first.']);
        }

        $state = Str::random(40);
        $request->session()->put('webex_oauth_state', $state);

        return redirect()->away($webex->authorizeUrl(route('admin.webex.callback'), $state));
    }

    /** Step 2: Webex sends the admin back with a code; show the refresh token to save. */
    public function callback(Request $request, WebexClient $webex): View|RedirectResponse
    {
        $expected = $request->session()->pull('webex_oauth_state');
        if (! is_string($expected) || ! hash_equals($expected, (string) $request->query('state', ''))) {
            abort(403, 'Sign-in check failed. Start again from the admin page.');
        }

        if ($request->filled('error')) {
            return redirect()->route('admin.index')->withErrors([
                'webex' => 'Webex sign-in was not completed: '.$request->query('error_description', $request->query('error')),
            ]);
        }

        try {
            $tokens = $webex->exchangeCode((string) $request->query('code'), route('admin.webex.callback'));
        } catch (WebexException $e) {
            return redirect()->route('admin.index')->withErrors(['webex' => $e->getMessage()]);
        }

        return view('admin.connected', [
            'refreshToken' => $tokens['refresh_token'] ?? '',
            'expiresInDays' => (int) floor(($tokens['refresh_token_expires_in'] ?? 0) / 86400),
        ]);
    }

    // ----- Registrants and attendance -------------------------------------

    public function registrants(WebexClient $webex, string $meetingId): View
    {
        [$meeting, $registrants] = $this->meetingAndRegistrants($webex, $meetingId);

        return view('admin.registrants', ['meeting' => $meeting, 'registrants' => $registrants]);
    }

    public function attendance(WebexClient $webex, string $meetingId): View
    {
        [$meeting, $registrants] = $this->meetingAndRegistrants($webex, $meetingId);

        $from = CarbonImmutable::now()->subDays(self::ATTENDANCE_LOOKBACK_DAYS);
        if (filled($meeting['start'] ?? null) && CarbonImmutable::parse($meeting['start'])->greaterThan($from)) {
            $from = CarbonImmutable::parse($meeting['start'])->subDay();
        }

        try {
            $sessions = $from->isFuture() ? [] : $webex->endedSessions($meetingId, $from);
            foreach ($sessions as &$session) {
                $session['participants'] = $webex->participants($session['id']);
            }
            unset($session);
        } catch (WebexException $e) {
            abort(502, $e->getMessage());
        }

        return view('admin.attendance', [
            'meeting' => $meeting,
            'sessions' => $sessions,
            ...self::compareAttendance($registrants, $sessions),
        ]);
    }

    /**
     * Matches registrants to participants by email (case-insensitive), across
     * all ended sessions.
     *
     * @return array{attended: array, absent: array, unregistered: array}
     */
    public static function compareAttendance(array $registrants, array $sessions): array
    {
        $joined = [];
        foreach ($sessions as $session) {
            foreach ($session['participants'] ?? [] as $participant) {
                $email = Str::lower(trim($participant['email'] ?? ''));
                if ($email !== '') {
                    $joined[$email] ??= $participant;
                }
            }
        }

        $attended = $absent = [];
        $registeredEmails = [];
        foreach ($registrants as $registrant) {
            $email = Str::lower(trim($registrant['email'] ?? ''));
            $registeredEmails[$email] = true;
            if (isset($joined[$email])) {
                $attended[] = $registrant;
            } else {
                $absent[] = $registrant;
            }
        }

        $unregistered = array_values(array_diff_key($joined, $registeredEmails));

        return compact('attended', 'absent', 'unregistered');
    }

    private function meetingAndRegistrants(WebexClient $webex, string $meetingId): array
    {
        try {
            return [$webex->meeting($meetingId), $webex->registrants($meetingId)];
        } catch (WebexException $e) {
            abort($e->getCode() === 404 ? 404 : 502, $e->getMessage());
        }
    }
}
