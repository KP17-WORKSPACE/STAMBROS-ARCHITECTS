<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleTag;
use App\Models\Author;
use App\Models\PortfolioProject;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class ArticleResource extends Resource
{
    public $model = Article::class;
    public $label = 'Article';
    public $plural = 'Articles';
    public $permission = 'journal';
    public $search = ['title', 'excerpt'];
    public $sort = ['id', 'desc'];
    public $with = ['author'];

    public function columns(): array
    {
        return [
            'Title' => 'title',
            'Author' => function (Article $a) {
                return optional($a->author)->name;
            },
            'Date' => function (Article $a) {
                return $a->published_at ? $a->published_at->format('j M Y') : '';
            },
            'Status' => self::statusColumn(),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Article' => array_merge([
                $this->field('title', 'Title (H1)', 'text', ['required' => true]),
                $this->slugField($record),
                $this->field('excerpt', 'Summary', 'textarea', ['max' => 500]),
                $this->field('body', 'Text', 'richtext'),
            ], $this->imageFields(), [
                $this->field('image_caption', 'Image caption', 'text', ['max' => 500]),
                $this->field('video_url', 'Video link (YouTube or Vimeo)', 'text', ['max' => 500, 'rules' => ['url']]),
                $this->faqField(),
                $this->field('show_toc', 'Show table of contents', 'toggle', ['default' => true]),
            ]),
            'Sorting and links' => [
                $this->field('author_id', 'Author', 'select', ['options' => $this->optionsOf(Author::class)]),
                $this->field('categories', 'Categories', 'relation', ['options' => $this->optionsOf(ArticleCategory::class)]),
                $this->field('tags', 'Tags', 'relation', ['options' => $this->optionsOf(ArticleTag::class)]),
                $this->field('services', 'Related services', 'relation', ['options' => $this->optionsOf(Service::class)]),
                $this->field('portfolioProjects', 'Related projects', 'relation', ['options' => $this->optionsOf(PortfolioProject::class, 'title')]),
                $this->field('related', 'Related articles', 'relation', ['options' => array_diff_key($this->optionsOf(Article::class, 'title'), [$record->id => 1])]),
                $this->field('is_featured', 'Featured article', 'toggle'),
            ],
        ];
    }

    public function filters(): array
    {
        return ['author_id' => ['Author', $this->optionsOf(Author::class)]];
    }
}
