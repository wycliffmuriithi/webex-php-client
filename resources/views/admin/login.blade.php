@extends('layout')
@section('title', 'Admin login')
@section('content')
    <h1>Admin login</h1>
    <form class="stack" method="post" action="{{ route('admin.login') }}">
        @csrf
        <label>Password
            <input type="password" name="password" required autocomplete="current-password" autofocus>
            @error('password')<span class="field-error">{{ $message }}</span>@enderror
        </label>
        <div><button type="submit">Log in</button></div>
    </form>
@endsection
