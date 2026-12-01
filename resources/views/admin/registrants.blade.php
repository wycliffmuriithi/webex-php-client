@extends('layout')
@section('title', 'Registrants')
@section('content')
    <p><a href="{{ route('admin.index') }}">&larr; Admin</a></p>
    <h1>{{ $meeting['title'] ?? 'Meeting' }}</h1>
    <p class="muted">{{ \App\Services\WebexClient::displayTime($meeting['start'] ?? null, $meeting['timezone'] ?? null) }}
        &middot; <a href="{{ route('admin.attendance', $meeting['id']) }}">Attendance</a></p>

    @unless (\App\Services\WebexClient::registrationEnabled($meeting))
        <p class="msg note">Registration is not enabled for this meeting in Webex, so nobody can register for it.</p>
    @endunless

    <h2>Registrants ({{ count($registrants) }})</h2>
    @include('admin._registrant-table', ['people' => $registrants, 'showStatus' => true, 'empty' => 'Nobody has registered yet.'])
@endsection
