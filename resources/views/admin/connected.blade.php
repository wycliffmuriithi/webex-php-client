@extends('layout')
@section('title', 'Webex connected')
@section('content')
    <h1>Host account signed in</h1>
    <p>Copy this refresh token into the Vercel environment variable <code>WEBEX_REFRESH_TOKEN</code>, then redeploy.
       It is shown only once. Treat it like a password.</p>
    <pre>{{ $refreshToken }}</pre>
    @if ($expiresInDays > 0)
        <p class="muted">It expires in about {{ $expiresInDays }} days; sign in again before then.</p>
    @endif
    <p><a href="{{ route('admin.index') }}">Back to admin</a></p>
@endsection
