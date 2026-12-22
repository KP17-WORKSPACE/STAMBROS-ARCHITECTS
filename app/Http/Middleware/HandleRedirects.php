<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;

/** Redirect manager plus one preferred address per page (host, https, no index.php or trailing slash). */
class HandleRedirects
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = Redirect::normalise($request->getPathInfo());
        $redirect = Redirect::where('from_path', $path)->where('is_active', true)->first();
        if ($redirect) {
            Redirect::whereKey($redirect->id)->toBase()->increment('hits');
            abort_if($redirect->status_code === 410, 410);

            return redirect($redirect->to_url, $redirect->status_code);
        }

        $query = $request->getQueryString() ? '?' . $request->getQueryString() : '';
        if (app()->environment('production') && config('site.enforce_host')
            && $request->getSchemeAndHttpHost() !== rtrim(config('app.url'), '/')) {
            return redirect()->away(site_url($path) . $query, 301);
        }
        $raw = $request->getPathInfo();
        if ($raw !== '/' && substr($raw, -1) === '/') {
            return redirect()->away(site_url($path) . $query, 301);
        }

        return $next($request);
    }
}
