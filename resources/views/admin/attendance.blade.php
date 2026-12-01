@extends('layout')
@section('title', 'Attendance')
@section('content')
    <p><a href="{{ route('admin.index') }}">&larr; Admin</a></p>
    <h1>{{ $meeting['title'] ?? 'Meeting' }}</h1>
    <p class="muted">Attendance across all ended sessions &middot; <a href="{{ route('admin.registrants', $meeting['id']) }}">Registrants</a></p>

    <p class="msg note">Webex publishes who joined about 15 minutes after a session ends, and only for sessions that have ended.
        Registrants and participants are matched by email.</p>

    @if (empty($sessions))
        <p>No ended sessions yet.</p>
    @else
        <h2>Sessions</h2>
        <ul>
            @foreach ($sessions as $session)
                <li>{{ \App\Services\WebexClient::displayTime($session['start'] ?? null, $session['timezone'] ?? null) }}
                    &mdash; {{ count($session['participants']) }} joined</li>
            @endforeach
        </ul>
    @endif

    <h2>Registered and attended ({{ count($attended) }})</h2>
    @include('admin._registrant-table', ['people' => $attended, 'empty' => 'None.'])

    <h2>Registered but did not attend ({{ count($absent) }})</h2>
    @include('admin._registrant-table', ['people' => $absent, 'empty' => 'None.'])

    <h2>Attended without registering ({{ count($unregistered) }})</h2>
    @include('admin._registrant-table', ['people' => $unregistered, 'empty' => 'None.'])
@endsection
