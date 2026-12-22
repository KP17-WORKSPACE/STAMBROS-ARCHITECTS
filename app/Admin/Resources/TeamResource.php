<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TeamResource extends Resource
{
    public $model = TeamMember::class;
    public $label = 'Team member';
    public $plural = 'Team members';
    public $permission = 'team';
    public $search = ['name'];
    public $sort = ['position', 'asc'];

    public function columns(): array
    {
        return [
            'Name' => 'name',
            'Designation' => 'designation',
            'Active' => self::yesNo('is_active'),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Team member' => [
                $this->field('name', 'Name', 'text', ['required' => true]),
                $this->field('designation', 'Designation'),
                $this->field('photo', 'Photo', 'image', ['max' => 500, 'help' => 'People without a photo are not shown on the website.']),
                $this->field('biography', 'Biography', 'textarea'),
                $this->field('qualification', 'Qualification'),
                $this->field('experience', 'Experience'),
                $this->field('social_links', 'Social links', 'repeater', ['fields' => ['label' => ['Name', 'text'], 'url' => ['Link', 'text']]]),
                $this->field('user_id', 'Login account', 'select', ['options' => User::options()]),
                $this->field('position', 'Display order', 'number', ['required' => true, 'default' => 0]),
                $this->field('is_active', 'Active', 'toggle', ['default' => true]),
            ],
        ];
    }
}
