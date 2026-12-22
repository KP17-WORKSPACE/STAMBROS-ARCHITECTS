<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\Seo\SeoService;
use App\Support\Toc;

/** Lists and detail pages of services, projects and journal articles. */
class ContentController extends Controller
{
    private $seo;

    public function __construct(SeoService $seo)
    {
        $this->seo = $seo;
    }

    public function services()
    {
        $services = Service::published()->orderBy('position')->get();

        return view('site.services', compact('services') + $this->listing('Services', '/services', 'What we do: architecture, interiors, landscape and turnkey projects by ' . setting('site_name') . '.', $services->isNotEmpty()));
    }

    public function service(string $slug)
    {
        return $this->renderService(Service::withPage()->where('slug', $slug)->firstOrFail());
    }

    public function renderService(Service $service, bool $preview = false)
    {
        $crumbs = ['Services' => '/services', $service->name => $service->publicPath()];

        return view('site.service', [
            'service' => $service,
            'projects' => $service->portfolioProjects()->withPage()->orderBy('position')->limit(3)->get(),
            'articles' => $service->articles()->published()->latest('published_at')->limit(3)->get(),
            'others' => Service::withPage()->where('id', '!=', $service->id)->orderBy('position')->get(),
            'crumbs' => $crumbs,
            'seo' => $this->seo->forModel($service, $crumbs, $preview),
            'preview' => $preview,
        ]);
    }

    public function projects()
    {
        $categories = PortfolioCategory::with(['projects' => function ($q) {
            $q->withPage()->orderBy('position');
        }])->orderBy('position')->get()->filter(function ($category) {
            return $category->projects->isNotEmpty();
        });

        return view('site.projects', compact('categories') + $this->listing('Projects', '/projects', 'Selected architecture and interior projects by ' . setting('site_name') . '.', $categories->isNotEmpty()));
    }

    public function project(string $slug)
    {
        return $this->renderProject(PortfolioProject::withPage()->where('slug', $slug)->firstOrFail());
    }

    public function renderProject(PortfolioProject $project, bool $preview = false)
    {
        $crumbs = ['Projects' => '/projects', $project->title => $project->publicPath()];

        return view('site.project', [
            'project' => $project,
            'services' => $project->services()->withPage()->orderBy('position')->get(),
            'articles' => $project->articles()->published()->latest('published_at')->limit(3)->get(),
            'related' => PortfolioProject::withPage()->where('id', '!=', $project->id)
                ->where('portfolio_category_id', $project->portfolio_category_id)->orderBy('position')->limit(3)->get(),
            'crumbs' => $crumbs,
            'seo' => $this->seo->forModel($project, $crumbs, $preview),
            'preview' => $preview,
        ]);
    }

    public function journal(?string $slug = null)
    {
        $category = $slug ? ArticleCategory::where('slug', $slug)->firstOrFail() : null;
        $articles = Article::published()->with(['categories', 'author'])
            ->when($category, function ($q) use ($category) {
                $q->whereHas('categories', function ($q) use ($category) {
                    $q->whereKey($category->id);
                });
            })->latest('published_at')->latest('id')->paginate(12);
        abort_if($articles->isEmpty() && ($category || $articles->currentPage() > 1), 404);

        $page = $articles->currentPage();
        $path = ($category ? $category->publicPath() : '/journal') . ($page > 1 ? '?page=' . $page : '');
        if ($category) {
            $crumbs = ['Journal' => '/journal', $category->name => $category->publicPath()];
            $seo = $this->seo->forModel($category, $crumbs);
        } else {
            $listing = $this->listing('Journal', '/journal', 'Ideas and guides on architecture, interiors and building from ' . setting('site_name') . '.', $articles->isNotEmpty());
            $crumbs = $listing['crumbs'];
            $seo = $listing['seo'];
        }
        if ($page > 1) {
            $seo['title'] = 'Page ' . $page . ': ' . $seo['title'];
            $seo['canonical'] = site_url($path);
        }
        $categories = ArticleCategory::whereHas('articles', function ($q) {
            $q->published();
        })->orderBy('position')->orderBy('name')->get();

        return view('site.journal', compact('articles', 'category', 'categories', 'crumbs', 'seo'));
    }

    public function article(string $slug)
    {
        return $this->renderArticle(Article::published()->where('slug', $slug)->firstOrFail());
    }

    public function renderArticle(Article $article, bool $preview = false)
    {
        [$body, $toc] = Toc::build(clean_html($article->body));
        $related = $article->related()->published()->limit(3)->get();
        if ($related->isEmpty()) {
            $related = Article::published()->where('id', '!=', $article->id)
                ->whereHas('categories', function ($q) use ($article) {
                    $q->whereIn('article_categories.id', $article->categories->modelKeys());
                })->latest('published_at')->limit(3)->get();
        }
        $crumbs = ['Journal' => '/journal'];
        if ($category = $article->categories->first()) {
            $crumbs[$category->name] = $category->publicPath();
        }
        $crumbs[$article->title] = $article->publicPath();

        return view('site.article', [
            'article' => $article,
            'body' => $body,
            'toc' => $article->show_toc && count($toc) > 1 ? $toc : [],
            'related' => $related,
            'services' => $article->services()->withPage()->get(),
            'projects' => $article->portfolioProjects()->withPage()->get(),
            'crumbs' => $crumbs,
            'seo' => $this->seo->forModel($article, $crumbs, $preview),
            'preview' => $preview,
        ]);
    }

    /** An empty list stays reachable but out of search results. */
    private function listing(string $name, string $path, string $description, bool $index): array
    {
        $crumbs = [$name => $path];

        return ['crumbs' => $crumbs, 'seo' => $this->seo->make([
            'title' => $name . ' | ' . setting('site_name'),
            'description' => $description,
            'canonical' => site_url($path),
            'index' => $index,
        ], $crumbs)];
    }
}
