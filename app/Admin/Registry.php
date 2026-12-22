<?php

namespace App\Admin;

class Registry
{
    /** URL name => resource class. */
    public const RESOURCES = [
        'pages' => Resources\PageResource::class,
        'services' => Resources\ServiceResource::class,
        'portfolio' => Resources\PortfolioResource::class,
        'portfolio-categories' => Resources\PortfolioCategoryResource::class,
        'articles' => Resources\ArticleResource::class,
        'article-categories' => Resources\ArticleCategoryResource::class,
        'article-tags' => Resources\ArticleTagResource::class,
        'authors' => Resources\AuthorResource::class,
        'testimonials' => Resources\TestimonialResource::class,
        'team' => Resources\TeamResource::class,
        'menu-items' => Resources\MenuItemResource::class,
        'redirects' => Resources\RedirectResource::class,
        'clients' => Resources\ClientResource::class,
        'projects' => Resources\ProjectResource::class,
        'users' => Resources\UserResource::class,
    ];

    public static function find(string $key): Resource
    {
        abort_unless(isset(self::RESOURCES[$key]), 404);

        return app(self::RESOURCES[$key]);
    }

    /** Sidebar: group => [label, route name, parameters, permission]. */
    public static function menu(): array
    {
        $r = function (string $label, string $key) {
            return [$label, 'admin.resource.index', ['resource' => $key], self::find($key)->permission . '.view'];
        };

        return [
            '' => [['Dashboard', 'admin.dashboard', [], null]],
            'Sales' => [
                ['Leads', 'admin.leads.index', [], 'leads.view'],
                ['Pipeline', 'admin.leads.board', [], 'leads.view'],
                ['Follow-ups', 'admin.followups.index', [], 'leads.view'],
                $r('Clients', 'clients'),
                $r('Client projects', 'projects'),
            ],
            'Website' => [
                ['Homepage', 'admin.home.edit', [], 'pages.view'],
                $r('Pages', 'pages'),
                $r('Services', 'services'),
                $r('Portfolio', 'portfolio'),
                $r('Portfolio categories', 'portfolio-categories'),
                $r('Testimonials', 'testimonials'),
                $r('Team members', 'team'),
                $r('Menus', 'menu-items'),
                ['Media library', 'admin.media.index', [], 'media.view'],
            ],
            'Journal' => [
                $r('Articles', 'articles'),
                $r('Categories', 'article-categories'),
                $r('Tags', 'article-tags'),
                $r('Authors', 'authors'),
            ],
            'SEO' => [$r('Redirects', 'redirects')],
            'System' => [
                ['Settings', 'admin.settings.edit', [], 'settings.manage'],
                $r('Users', 'users'),
                ['Activity log', 'admin.activity', [], 'users.view'],
            ],
        ];
    }
}
