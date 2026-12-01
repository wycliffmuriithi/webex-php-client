<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets a request through only after the ADMIN_PASSWORD login. */
class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (blank(config('services.admin.password'))) {
            return response()->view('admin.disabled', status: 503);
        }

        if (! $request->session()->get('admin')) {
            return redirect()->guest(route('admin.login'));
        }

        return $next($request);
    }
}
