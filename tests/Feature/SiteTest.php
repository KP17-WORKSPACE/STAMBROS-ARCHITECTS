<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use DOMDocument;
use DOMXPath;
use Tests\SeededTestCase;

class SiteTest extends SeededTestCase
{
    private function text(string $html): string
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $html);
        $xpath = new DOMXPath($dom);
        foreach (iterator_to_array($xpath->query('//script|//form|//*[@class="form-hint"]')) as $node) {
            $node->parentNode->removeChild($node);
        }

        return preg_replace('/\s+/u', '', $dom->getElementsByTagName('body')[0]->textContent);
    }

    public function test_homepage_shows_the_text_of_the_original_design()
    {
        $original = file_get_contents(base_path('index.html'));
        $page = $this->get('/')->assertOk()->getContent();
        $this->assertSame($this->text($original), $this->text($page));
        $this->assertSame(1, substr_count($page, '<h1'));
    }

    public function test_homepage_metadata_and_schema()
    {
        config(['app.url' => 'https://stambrosgroup.com']);
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('<link rel="canonical" href="https://stambrosgroup.com/">', $html);
        $this->assertSame(1, substr_count($html, '<title>'));
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $types = array_map(function ($json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data);

            return is_array($data['@type']) ? $data['@type'][0] : $data['@type'];
        }, $m[1]);
        sort($types);
        $this->assertSame(['Architect', 'BreadcrumbList', 'WebSite'], $types);
    }

    public function test_service_page_exists_only_with_text()
    {
        $this->get('/services/interior-design')->assertNotFound();
        $service = Service::where('slug', 'interior-design')->first();
        $service->update(['body' => '<p>Real text</p><script>alert(1)</script><p onclick="x()">Safe</p>', 'faqs' => [['question' => 'Q?', 'answer' => 'A']], 'benefits' => [['title' => 'B', 'text' => 'T']], 'process' => [['title' => 'S', 'text' => 'T']]]);
        $response = $this->get('/services/interior-design')->assertOk()->assertSee('Real text')->assertSee('FAQPage');
        $this->assertStringNotContainsString('alert(1)', $response->getContent());
        $this->assertStringNotContainsString('onclick', $response->getContent());
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
        $this->get('/')->assertSee('/services/interior-design');
    }

    public function test_article_lifecycle_toc_category_and_sitemap()
    {
        $article = Article::create(['title' => 'Planning a home', 'slug' => 'planning-a-home', 'body' => '<h1>Not allowed</h1><h2>First step</h2><p>x</p><h2>First step</h2><p>y</p>', 'status' => 'draft']);
        $category = ArticleCategory::where('slug', 'architecture')->first();
        $article->categories()->attach($category);
        $this->get('/journal/planning-a-home')->assertNotFound();
        $this->get('/journal/category/architecture')->assertNotFound();
        $this->get('/journal')->assertOk()->assertSee('noindex');

        $article->update(['status' => 'published', 'published_at' => now()->addDay()]);
        $this->get('/journal/planning-a-home')->assertNotFound();
        $this->assertStringNotContainsString('planning-a-home', $this->get('/sitemap.xml')->getContent());

        $this->travel(2)->days();
        $html = $this->get('/journal/planning-a-home')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('id="first-step-2"', $html);
        $this->assertStringContainsString('BlogPosting', $html);
        $this->get('/journal/category/architecture')->assertOk()->assertSee('Planning a home');
        $this->get('/journal?page=9')->assertNotFound();
        $sitemap = $this->get('/sitemap.xml')->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($sitemap));
        $this->assertStringContainsString('/journal/planning-a-home', $sitemap);
        $this->assertStringContainsString('/journal/category/architecture', $sitemap);

        $article->seo()->create(['is_indexable' => false]);
        $this->get('/journal/planning-a-home')->assertOk()->assertSee('noindex');
        $this->assertStringNotContainsString('planning-a-home', $this->get('/sitemap.xml')->getContent());
    }

    public function test_private_client_name_is_not_shown()
    {
        $project = PortfolioProject::first();
        $project->update(['body' => '<p>Text</p>', 'client_name' => 'Secret Client']);
        $this->get($project->publicPath())->assertOk()->assertDontSee('Secret Client');
        $project->update(['show_client' => true]);
        $this->get($project->publicPath())->assertSee('Secret Client');
        $this->get('/projects')->assertOk()->assertSee($project->title);
    }

    public function test_pages_render_every_section_type()
    {
        $page = Page::create(['title' => 'About us', 'slug' => 'about', 'status' => 'published']);
        foreach (array_keys(config('sections')) as $i => $type) {
            $page->sections()->create(['type' => $type, 'name' => $type, 'content' => [], 'position' => $i, 'is_visible' => true]);
        }
        $this->get('/about')->assertOk();
        $page->update(['status' => 'draft']);
        $this->get('/about')->assertNotFound();
        $this->get('/home')->assertNotFound();
    }

    public function test_robots_blocks_everything_outside_production()
    {
        $this->assertStringContainsString("Disallow: /\n", $this->get('/robots.txt')->getContent());
        $this->app['env'] = 'production';
        $body = $this->get('/robots.txt')->getContent();
        $this->assertStringContainsString('Disallow: /admin', $body);
        $this->assertStringContainsString('Sitemap: ', $body);
    }

    public function test_redirects_and_preferred_host()
    {
        $this->get('/index.html')->assertRedirect('/')->assertStatus(301);
        \App\Models\Redirect::create(['from_path' => '/gone', 'status_code' => 410]);
        $this->get('/gone')->assertStatus(410);
        config(['app.url' => 'https://stambrosgroup.com']);
        $this->app['env'] = 'production';
        $this->get('http://www.stambrosgroup.com/services?x=1')->assertStatus(301)->assertHeader('Location', 'https://stambrosgroup.com/services?x=1');
    }
}
