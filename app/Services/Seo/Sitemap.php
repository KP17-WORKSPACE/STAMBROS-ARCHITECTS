<?php

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;

/** Every address search engines should know: published, indexable and canonical. */
class Sitemap
{
    /** @return array<int, array{loc: string, lastmod: ?string, image: ?string}> */
    public function entries(): array
    {
        $entries = [];
        $add = function (string $path, $updated = null, ?string $image = null) use (&$entries) {
            $entries[] = ['loc' => site_url($path), 'lastmod' => $updated ? $updated->toDateString() : null, 'image' => media_url($image)];
        };

        $groups = [
            Page::published()->with(['seo', 'sections'])->orderByRaw("template = 'home' desc")->get(),
            Service::withPage()->with('seo')->orderBy('position')->get(),
            PortfolioProject::withPage()->with('seo')->orderBy('position')->get(),
            Article::published()->with('seo')->latest('published_at')->get(),
            ArticleCategory::with('seo')->get(),
        ];
        foreach ($groups as $records) {
            foreach ($records as $record) {
                $canonical = optional($record->seo)->canonical_url;
                if (!$record->isIndexable() || ($canonical && $canonical !== site_url($record->publicPath()))) {
                    continue;
                }
                $updated = $record->updated_at;
                if ($record instanceof Page) {
                    $updated = $record->sections->max('updated_at') > $updated ? $record->sections->max('updated_at') : $updated;
                }
                $add($record->publicPath(), $updated, $record->featured_image ?? null);
            }
        }

        if (Service::published()->exists()) {
            $add('/services');
        }
        if ($groups[2]->isNotEmpty()) {
            $add('/projects');
        }
        if ($groups[3]->isNotEmpty()) {
            $add('/journal');
        }

        return $entries;
    }
}
