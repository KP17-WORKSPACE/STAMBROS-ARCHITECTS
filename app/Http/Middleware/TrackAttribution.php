<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/** Remembers where a visitor came from, in an encrypted first-party cookie, for the enquiry record. */
class TrackAttribution
{
    public const COOKIE = 'visit_source';

    private const UTM = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && !$request->ajax()) {
            $stored = self::read($request);
            $utm = [];
            foreach (self::UTM as $key) {
                $value = $request->query($key);
                if (is_string($value) && $value !== '') {
                    $utm[$key] = Str::limit($value, 190, '');
                }
            }
            $referrer = (string) $request->headers->get('referer');
            $external = $referrer !== '' && parse_url($referrer, PHP_URL_HOST) !== $request->getHost();

            if (!$stored || $utm || $external) {
                $touch = $utm + [
                    'landing_url' => Str::limit($request->fullUrl(), 500, ''),
                    'referrer_url' => $external ? Str::limit($referrer, 500, '') : null,
                    'at' => now()->toDateTimeString(),
                ];
                $stored = ['first' => $stored['first'] ?? $touch, 'last' => $touch];
                Cookie::queue(self::COOKIE, json_encode($stored), config('site.attribution_days') * 1440);
            }
        }

        return $next($request);
    }

    public static function read(Request $request): array
    {
        $data = json_decode((string) $request->cookie(self::COOKIE), true);

        return is_array($data) && isset($data['first'], $data['last']) ? $data : [];
    }
}
