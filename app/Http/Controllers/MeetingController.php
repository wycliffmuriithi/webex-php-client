<?php

namespace App\Http\Controllers;

use App\Services\WebexClient;
use App\Services\WebexException;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public pages: attendees (no Webex account needed) browse meetings and register. */
class MeetingController extends Controller
{
    /** How far ahead the public list looks. */
    private const UPCOMING_DAYS = 60;

    public function index(WebexClient $webex): View
    {
        $meetings = [];
        $error = null;

        if (! $webex->isReady()) {
            $error = 'Meetings are unavailable: this site is not connected to Webex yet.';
        } else {
            try {
                $now = CarbonImmutable::now();
                $meetings = $webex->meetings($now, $now->addDays(self::UPCOMING_DAYS));
            } catch (WebexException $e) {
                $error = 'Could not load meetings. '.$e->getMessage();
            }
        }

        return view('meetings.index', ['meetings' => $meetings, 'error' => $error, 'days' => self::UPCOMING_DAYS]);
    }

    public function show(WebexClient $webex, string $meetingId): View
    {
        return view('meetings.show', ['meeting' => $this->findMeeting($webex, $meetingId)]);
    }

    public function register(Request $request, WebexClient $webex, string $meetingId): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
        ]);

        $meeting = $this->findMeeting($webex, $meetingId);

        if (! WebexClient::registrationEnabled($meeting)) {
            return back()->withErrors(['webex' => 'Registration is not enabled for this meeting.']);
        }

        try {
            $registrant = $webex->register($meetingId, $data['first_name'], $data['last_name'], $data['email']);
        } catch (WebexException $e) {
            return back()->withInput()->withErrors(['webex' => 'Registration failed. '.$e->getMessage()]);
        }

        $status = $registrant['status'] ?? null;
        $message = $status === 'pending'
            ? "Thanks! {$data['email']} is registered and waiting for the host's approval. Webex will email you once approved."
            : "Thanks! {$data['email']} is registered. Webex will email the joining details.";

        return redirect()->route('meetings.show', $meetingId)->with('status', $message);
    }

    private function findMeeting(WebexClient $webex, string $meetingId): array
    {
        try {
            return $webex->meeting($meetingId);
        } catch (WebexException $e) {
            abort($e->getCode() === 404 ? 404 : 502, $e->getMessage());
        }
    }
}
