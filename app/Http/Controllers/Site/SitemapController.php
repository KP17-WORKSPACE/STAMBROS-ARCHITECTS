<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Seo\Sitemap;

class SitemapController extends Controller
{
    public function sitemap(Sitemap $sitemap)
    {
        return response()->view('site.sitemap', ['entries' => $sitemap->entries()])->header('Content-Type', 'application/xml; charset=utf-8');
    }

    public function robots()
    {
        // A test or staging copy must never be indexed.
        $body = app()->environment('production')
            ? setting('robots_txt', "User-agent: *\nDisallow: /admin\nDisallow: /preview") . "\n\nSitemap: " . site_url('/sitemap.xml') . "\n"
            : "User-agent: *\nDisallow: /\n";

        return response($body)->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
