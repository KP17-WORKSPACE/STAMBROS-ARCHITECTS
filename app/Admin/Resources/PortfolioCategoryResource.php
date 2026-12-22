<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\PortfolioCategory;
use Illuminate\Database\Eloquent\Model;

class PortfolioCategoryResource extends Resource
{
    public $model = PortfolioCategory::class;
    public $label = 'Portfolio category';
    public $plural = 'Portfolio categories';
    public $permission = 'portfolio';
    public $search = ['name'];
    public $sort = ['position', 'asc'];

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
                $this->field('description', 'Description', 'textarea'),
                $this->field('position', 'Display order', 'number', ['required' => true, 'default' => 0]),
            ],
        ];
    }

    public function deleteBlocked(Model $record): ?string
    {
        return $record->projects()->exists() ? 'Move its projects to another category first.' : null;
    }
}
