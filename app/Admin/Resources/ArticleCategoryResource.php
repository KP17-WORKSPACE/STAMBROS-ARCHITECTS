<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Model;

class ArticleCategoryResource extends Resource
{
    public $model = ArticleCategory::class;
    public $label = 'Category';
    public $plural = 'Journal categories';
    public $permission = 'journal';
    public $search = ['name'];
    public $sort = ['position', 'asc'];
    public $help = 'A category page appears on the site once it has a published article.';

    public function columns(): array
    {
        return [
            'Name' => 'name',
            'Order' => 'position',
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Category' => [
                $this->field('name', 'Name', 'text', ['required' => true]),
                $this->slugField($record),
                $this->field('description', 'Introduction', 'textarea'),
                $this->field('position', 'Display order', 'number', ['required' => true, 'default' => 0]),
            ],
        ];
    }
}
