@extends('layout')
@section('title', 'Admin')
@section('content')
    <h1>Admin</h1>

    <h2>Webex connection</h2>
    <p class="muted">
        Mode: <strong>{{ $serviceApp ? 'Service App' : 'Integration' }}</strong>
        @if ($serviceApp) &middot; acting for host <code>{{ $hostEmail }}</code> @endif
        <span>(set <code>WEBEX_HOST_EMAIL</code> to use a Service App; leave it empty for an integration)</span>
    </p>
    @if (empty($missing))
        <p class="msg ok">Connected to Webex{{ $serviceApp ? '' : ' as the host account' }}.</p>
    @else
        <p class="msg note">Still missing:
            @foreach ($missing as $name)<code>{{ $name }}</code>@if (! $loop->last), @endif @endforeach
        </p>
    @endif

    @if ($rotatedToken)
        <div class="msg note">
            <p><strong>Webex issued a new refresh token.</strong> Replace <code>WEBEX_REFRESH_TOKEN</code> in Vercel
               with the value below and redeploy, or the connection may stop working. Treat it like a password.</p>
            <pre>{{ $rotatedToken }}</pre>
        </div>
    @endif

    <details @if (! empty($missing)) open @endif>
        <summary>Setup steps</summary>
        @if ($serviceApp)
            <ol>
                <li>On developer.webex.com, create a <strong>Service App</strong> with meeting scopes for reading and
                    scheduling meetings, registrants and participants (the admin-level meeting scopes, which take a host email).</li>
                <li>A Full Admin of the Webex organisation authorizes it in Control Hub:
                    <strong>Management &rarr; Apps &rarr; Service Apps</strong>.</li>
                <li>Back on the Service App's page on the developer portal, open <strong>Org Authorizations</strong>,
                    enter the client secret and generate tokens.</li>
                <li>In Vercel set <code>WEBEX_CLIENT_ID</code> and <code>WEBEX_CLIENT_SECRET</code> (the Service App's),
                    <code>WEBEX_REFRESH_TOKEN</code> (from Org Authorizations) and <code>WEBEX_HOST_EMAIL</code>
                    (a licensed host in that organisation), then redeploy.</li>
            </ol>
        @else
            <ol>
                <li>Create a Webex integration at developer.webex.com with these scopes:
                    <code>{{ config('services.webex.scopes') }}</code>, and this redirect URI:
                    <pre>{{ $callbackUrl }}</pre>
                    Only this exact domain works, so Vercel preview URLs can't sign in.</li>
                <li>Set <code>WEBEX_CLIENT_ID</code> and <code>WEBEX_CLIENT_SECRET</code> in Vercel and redeploy.</li>
                <li>
                    @if ($canConnect)
                        <a class="button" href="{{ route('admin.webex.connect') }}">Sign in with the host's Webex account</a>
                    @else
                        Sign in with the host's Webex account (available after step 2).
                    @endif
                    Then save the refresh token it shows as <code>WEBEX_REFRESH_TOKEN</code> and redeploy.
                    Repeat this step when the token expires (about every 90 days).
                </li>
            </ol>
        @endif
    </details>

    <h2>Meetings</h2>
    <p class="muted">From {{ $pastDays }} days ago to {{ $futureDays }} days ahead.</p>
    @if ($error)
        <p class="msg error" role="alert">{{ $error }}</p>
    @elseif (! empty($missing))
        <p>Connect Webex to see meetings.</p>
    @elseif (empty($meetings))
        <p>No meetings in this range.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th>Meeting</th><th>Start</th><th>Registration</th><th></th></tr></thead>
                <tbody>
                @foreach ($meetings as $meeting)
                    <tr>
                        <td><a href="{{ route('meetings.show', $meeting['id']) }}">{{ $meeting['title'] ?? 'Untitled' }}</a></td>
                        <td>{{ \App\Services\WebexClient::displayTime($meeting['start'] ?? null, $meeting['timezone'] ?? null) }}</td>
                        <td>{{ \App\Services\WebexClient::registrationEnabled($meeting) ? 'On' : 'Not enabled' }}</td>
                        <td>
                            <a href="{{ route('admin.registrants', $meeting['id']) }}">Registrants</a> &middot;
                            <a href="{{ route('admin.attendance', $meeting['id']) }}">Attendance</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
