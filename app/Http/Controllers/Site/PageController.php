<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Seo\SeoService;

class PageController extends Controller
{
    private $seo;

    public function __construct(SeoService $seo)
    {
        $this->seo = $seo;
    }

    public function home()
    {
        $page = Page::home();
        abort_unless($page, 503, 'Run "php artisan db:seed" first.');

        return $this->render($page);
    }

    public function show(string $slug)
    {
        return $this->render(Page::published()->where('template', '!=', 'home')->where('slug', $slug)->firstOrFail());
    }

    public function render(Page $page, bool $preview = false)
    {
        $sections = $page->sections->where('is_visible', true)->filter(function ($section) {
            return view()->exists('site.sections.' . $section->type);
        });
        $crumbs = $page->isHome() ? [] : [$page->title => $page->publicPath()];
        $seo = $this->seo->forModel($page, $crumbs, $preview);

        return view('site.page', compact('page', 'sections', 'seo', 'crumbs', 'preview'));
    }
}
