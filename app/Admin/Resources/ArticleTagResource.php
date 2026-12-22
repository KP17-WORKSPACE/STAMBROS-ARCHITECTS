<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\ArticleTag;
use Illuminate\Database\Eloquent\Model;

class ArticleTagResource extends Resource
{
    public $model = ArticleTag::class;
    public $label = 'Tag';
    public $plural = 'Journal tags';
    public $permission = 'journal';
    public $search = ['name'];
    public $sort = ['name', 'asc'];

    public function columns(): array
    {
        return [
            'Name' => 'name',
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Tag' => [
                $this->field('name', 'Name', 'text', ['required' => true]),
                $this->slugField($record),
            ],
        ];
    }
}
