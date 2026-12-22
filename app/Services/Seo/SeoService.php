<?php

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Support\Video;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Builds the head metadata and JSON-LD of every public page in one place. */
class SeoService
{
    public function forModel(Model $model, array $crumbs = [], bool $preview = false): array
    {
        $seo = $model->seo;
        $name = $model->title ?? $model->name;
        $isHome = $model instanceof Page && $model->isHome();
        $text = $model->excerpt ?? $model->summary ?? $model->description ?? null;

        $data = $this->make([
            'title' => $seo->title ?? null ?: $name . ' | ' . setting('site_name'),
            'description' => $seo->description ?? null ?: Str::limit(plain($text), 157),
            'canonical' => $seo->canonical_url ?? null ?: site_url($model->publicPath()),
            'index' => !$preview && (!$seo || $seo->is_indexable),
            'follow' => !$seo || $seo->is_followable,
            'og_title' => $seo->og_title ?? null,
            'og_description' => $seo->og_description ?? null,
            'og_image' => $seo->og_image ?? null ?: $model->featured_image ?? null,
            'og_type' => $model instanceof Article ? 'article' : 'website',
            'keywords' => $isHome ? ($seo->related_keywords ?? null) : null,
        ], $crumbs);

        $data['schemas'] = array_merge($data['schemas'], $this->schemasFor($model, $data));

        return $data;
    }

    /** Metadata of a page without its own record, such as a list. */
    public function make(array $data, array $crumbs = []): array
    {
        $title = $data['title'];
        $description = $data['description'] ?? '';
        $image = $data['og_image'] ?? null ?: setting('default_share_image');
        $index = $data['index'] ?? true;
        $follow = $data['follow'] ?? true;

        return [
            'title' => $title,
            'description' => $description,
            'keywords' => $data['keywords'] ?? null,
            'canonical' => $data['canonical'],
            'robots' => ($index ? 'index' : 'noindex') . ', ' . ($follow ? 'follow' : 'nofollow')
                . ($index ? ', max-image-preview:large, max-snippet:-1, max-video-preview:-1' : ''),
            'og_type' => $data['og_type'] ?? 'website',
            'og_title' => $data['og_title'] ?? null ?: $title,
            'og_description' => $data['og_description'] ?? null ?: $description,
            'og_image' => media_url($image),
            'schemas' => array_values(array_filter([$this->breadcrumbs($crumbs)])),
        ];
    }

    private function breadcrumbs(array $crumbs): ?array
    {
        $items = [['name' => setting('site_name'), 'item' => site_url('/')]];
        foreach ($crumbs as $name => $path) {
            $items[] = ['name' => $name, 'item' => site_url($path)];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(function ($item, $i) {
                return ['@type' => 'ListItem', 'position' => $i + 1] + $item;
            }, $items, array_keys($items)),
        ];
    }

    private function schemasFor(Model $model, array $data): array
    {
        $business = ['@id' => site_url('/') . '#stambros-architects'];
        $base = ['@context' => 'https://schema.org'];
        $schemas = [];

        if ($model instanceof Page && $model->isHome()) {
            $schemas[] = $base + ['@type' => 'WebSite', 'name' => setting('site_name'), 'alternateName' => $this->lines('alternate_names'), 'url' => site_url('/')];
            $schemas[] = $this->business();
        } elseif ($model instanceof Page) {
            $schemas[] = $base + ['@type' => 'WebPage', 'name' => $data['title'], 'description' => $data['description'], 'url' => $data['canonical'], 'about' => $business];
        } elseif ($model instanceof Service) {
            $schemas[] = $base + array_filter(['@type' => 'Service', 'name' => $model->name, 'description' => $data['description'], 'url' => $data['canonical'], 'image' => $data['og_image'], 'provider' => $business + ['@type' => 'LocalBusiness', 'name' => setting('site_name')], 'areaServed' => $this->lines('areas_served')]);
        } elseif ($model instanceof Article) {
            $schemas[] = $base + array_filter([
                '@type' => optional($model->seo)->schema_type === 'Article' ? 'Article' : 'BlogPosting',
                'headline' => Str::limit($model->title, 107),
                'description' => $data['description'],
                'image' => $data['og_image'],
                'datePublished' => optional($model->published_at)->toIso8601String(),
                'dateModified' => optional($model->updated_at)->toIso8601String(),
                'mainEntityOfPage' => $data['canonical'],
                'author' => $model->author ? ['@type' => 'Person', 'name' => $model->author->name] : ['@type' => 'Organization', 'name' => setting('site_name')],
                'publisher' => array_filter(['@type' => 'Organization', 'name' => setting('site_name'), 'url' => site_url('/'), 'logo' => media_url(setting('logo'))]),
            ]);
        } elseif ($model instanceof PortfolioProject) {
            $schemas[] = $base + array_filter(['@type' => 'CreativeWork', 'name' => $model->title, 'description' => $data['description'], 'url' => $data['canonical'], 'image' => $data['og_image'], 'creator' => $business + ['@type' => 'LocalBusiness', 'name' => setting('site_name')], 'locationCreated' => $model->location ? ['@type' => 'Place', 'name' => $model->location] : null]);
        }

        $faqs = array_filter((array) ($model->faqs ?? []), function ($faq) {
            return !empty($faq['question']) && !empty($faq['answer']);
        });
        if ($faqs) {
            $schemas[] = $base + ['@type' => 'FAQPage', 'mainEntity' => array_map(function ($faq) {
                return ['@type' => 'Question', 'name' => $faq['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']]];
            }, array_values($faqs))];
        }

        // Google requires an upload date and thumbnail; without a thumbnail there is no valid VideoObject.
        $video = Video::embedUrl($model->video_url ?? null);
        if ($video && $data['og_image'] && $model->published_at) {
            $schemas[] = $base + ['@type' => 'VideoObject', 'name' => $model->title, 'description' => $data['description'] ?: $model->title, 'thumbnailUrl' => $data['og_image'], 'uploadDate' => $model->published_at->toIso8601String(), 'embedUrl' => $video];
        }

        return $schemas;
    }

    /** The company, built only from what is entered in Settings. */
    private function business(): array
    {
        $services = Service::published()->orderBy('position')->get();
        $geo = setting('latitude') && setting('longitude')
            ? ['@type' => 'GeoCoordinates', 'latitude' => setting('latitude'), 'longitude' => setting('longitude')] : null;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => ['Architect', 'LocalBusiness'],
            '@id' => site_url('/') . '#stambros-architects',
            'name' => setting('site_name'),
            'alternateName' => $this->lines('alternate_names'),
            'url' => site_url('/'),
            'logo' => media_url(setting('logo')),
            'image' => media_url(setting('default_share_image')),
            'description' => setting('business_description'),
            'slogan' => plain(setting('slogan')),
            'telephone' => array_map(function ($phone) {
                return preg_replace('/[^\d+]/', '', $phone);
            }, $this->lines('phones')),
            'email' => setting('email'),
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => setting('street_address'),
                'addressLocality' => setting('locality'),
                'addressRegion' => setting('region'),
                'postalCode' => setting('postal_code'),
                'addressCountry' => 'IN',
            ]),
            'geo' => $geo,
            'founder' => setting('founder_name') ? ['@type' => 'Person', 'name' => setting('founder_name'), 'jobTitle' => setting('founder_title')] : null,
            'areaServed' => $this->lines('areas_served'),
            'hasOfferCatalog' => $services->isEmpty() ? null : [
                '@type' => 'OfferCatalog',
                'name' => 'Architectural Services',
                'itemListElement' => $services->map(function (Service $service) {
                    return ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $service->name]];
                })->all(),
            ],
            'sameAs' => $this->lines('social_links'),
        ]);
    }

    private function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", (string) setting($key)))));
    }
}
