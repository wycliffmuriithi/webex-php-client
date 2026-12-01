@extends('layout')
@section('title', $meeting['title'] ?? 'Meeting')
@section('content')
    <p><a href="{{ route('meetings.index') }}">&larr; All meetings</a></p>
    <h1>{{ $meeting['title'] ?? 'Untitled meeting' }}</h1>
    <p class="muted">
        {{ \App\Services\WebexClient::displayTime($meeting['start'] ?? null, $meeting['timezone'] ?? null) }}
        &ndash; {{ \App\Services\WebexClient::displayTime($meeting['end'] ?? null, $meeting['timezone'] ?? null) }}
    </p>
    @if (filled($meeting['agenda'] ?? null))
        <p>{{ $meeting['agenda'] }}</p>
    @endif

    <h2>Register</h2>
    @if (\App\Services\WebexClient::registrationEnabled($meeting))
        <form class="stack" method="post" action="{{ route('meetings.register', $meeting['id']) }}">
            @csrf
            <label>First name
                <input name="first_name" value="{{ old('first_name') }}" required maxlength="100" autocomplete="given-name">
                @error('first_name')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Last name
                <input name="last_name" value="{{ old('last_name') }}" required maxlength="100" autocomplete="family-name">
                @error('last_name')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Email
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email">
                @error('email')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <div><button type="submit">Register</button></div>
        </form>
        <p class="muted">Webex emails your personal joining link. No Webex account is needed.</p>
    @else
        <p class="msg note">Registration is not enabled for this meeting. The host has to turn on registration for it in Webex before anyone can register here.</p>
    @endif
@endsection
