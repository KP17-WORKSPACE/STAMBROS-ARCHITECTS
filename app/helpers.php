<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

if (!function_exists('setting')) {
    /** Read a site setting. An empty stored value counts as "not set". */
    function setting(string $key, $default = null)
    {
        $value = Setting::cached()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }
}

if (!function_exists('fmt')) {
    /**
     * Safe inline formatting for headings and short texts typed in the admin:
     * line break = new line, *text* = accent (em), **text** = bold.
     */
    function fmt(?string $text): HtmlString
    {
        $html = e(str_replace("\r\n", "\n", (string) $text), false);
        $html = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $html);
        $html = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $html);

        return new HtmlString(str_replace("\n", '<br>', $html));
    }
}

if (!function_exists('plain')) {
    /** The same text without formatting marks, for titles and metadata. */
    function plain(?string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace('*', '', strip_tags((string) $text))));
    }
}

if (!function_exists('media_url')) {
    /** URL of a stored image: a path on the public disk, or an absolute URL. */
    function media_url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : Storage::disk('public')->url($path);
    }
}

if (!function_exists('site_url')) {
    /** Preferred (canonical) absolute URL of a path, independent of the request host. */
    function site_url(string $path = '/'): string
    {
        return rtrim(config('app.url'), '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('site_link')) {
    /** Link typed in the admin. "#contact" points to the homepage section when used on another page. */
    function site_link(?string $url): string
    {
        $url = trim((string) $url);
        // Only ordinary link types; blocks javascript: and data: URLs.
        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) && !preg_match('/^(https?|mailto|tel):/i', $url)) {
            return '#';
        }
        if (Str::startsWith($url, '#') && !request()->routeIs('home')) {
            return $url === '#top' ? url('/') : url('/') . '/' . $url;
        }

        return $url === '' ? '#' : $url;
    }
}

if (!function_exists('asset_v')) {
    /** Asset URL with a version, so browsers fetch a changed file. */
    function asset_v(string $path): string
    {
        $file = public_path($path);

        return asset($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}

if (!function_exists('clean_html')) {
    /** Sanitised rich text: article markup only, no scripts, styles or event handlers. */
    function clean_html(?string $html): string
    {
        if ((string) $html === '') {
            return '';
        }

        return \Illuminate\Support\Facades\Cache::remember('html:v1:' . sha1($html), 86400, function () use ($html) {
            return app(\App\Support\HtmlCleaner::class)->clean($html);
        });
    }
}
