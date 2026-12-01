@extends('layout')
@section('title', 'Admin disabled')
@section('content')
    <h1>Admin is turned off</h1>
    <p>Set the <code>ADMIN_PASSWORD</code> environment variable (in Vercel: Project &rarr; Settings &rarr; Environment Variables), then redeploy.</p>
@endsection
