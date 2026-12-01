@extends('layout')
@section('title', 'Upcoming meetings')
@section('content')
    <h1>Upcoming meetings</h1>
    <p class="muted">Meetings in the next {{ $days }} days. Pick one to register with your email; you don't need a Webex account.</p>

    @if ($error)
        <p class="msg error" role="alert">{{ $error }}</p>
    @elseif (empty($meetings))
        <p>No upcoming meetings.</p>
    @else
        <ul class="cards">
            @foreach ($meetings as $meeting)
                <li>
                    <h3><a href="{{ route('meetings.show', $meeting['id']) }}">{{ $meeting['title'] ?? 'Untitled meeting' }}</a></h3>
                    <div class="muted">{{ \App\Services\WebexClient::displayTime($meeting['start'] ?? null, $meeting['timezone'] ?? null) }}</div>
                    @unless (\App\Services\WebexClient::registrationEnabled($meeting))
                        <span class="tag">Registration not enabled</span>
                    @endunless
                </li>
            @endforeach
        </ul>
    @endif
@endsection
