<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Author;
use Illuminate\Database\Eloquent\Model;

class AuthorResource extends Resource
{
    public $model = Author::class;
    public $label = 'Author';
    public $plural = 'Authors';
    public $permission = 'journal';
    public $search = ['name'];
    public $sort = ['name', 'asc'];

    public function columns(): array
    {
        return [
            'Name' => 'name',
            'Designation' => 'designation',
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Author' => [
                $this->field('name', 'Name', 'text', ['required' => true]),
                $this->slugField($record),
                $this->field('designation', 'Designation'),
                $this->field('photo', 'Photo', 'image', ['max' => 500]),
                $this->field('biography', 'Biography', 'textarea'),
            ],
        ];
    }
}
