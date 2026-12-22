<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ends the session of a blocked account at its next click, and keeps admin pages out of caches. */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
