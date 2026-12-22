<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ProjectResource extends Resource
{
    public $model = Project::class;
    public $label = 'Client project';
    public $plural = 'Client projects';
    public $permission = 'projects';
    public $search = ['title', 'reference', 'location'];
    public $with = ['client', 'manager'];
    public $help = 'Internal projects. Nothing here is visible on the website.';

    public function columns(): array
    {
        return [
            'Reference' => 'reference',
            'Title' => 'title',
            'Client' => function (Project $p) {
                return optional($p->client)->name;
            },
            'Manager' => function (Project $p) {
                return optional($p->manager)->name;
            },
            'Progress' => function (Project $p) {
                return $p->progress . '%';
            },
            'Status' => function (Project $p) {
                return ['badge' => self::STATUSES[$p->status] ?? $p->status];
            },
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Project' => [
                $this->field('title', 'Title', 'text', ['required' => true]),
                $this->field('client_id', 'Client', 'select', ['options' => $this->optionsOf(Client::class), 'required' => true]),
                $this->field('category', 'Category'),
                $this->field('type', 'Type'),
                $this->field('location', 'Location'),
                $this->field('area_sqft', 'Area (sq. ft.)', 'number'),
                $this->field('budget', 'Budget (₹)', 'number'),
                $this->field('description', 'Description', 'textarea'),
            ],
            'Planning' => [
                $this->field('status', 'Status', 'select', ['options' => self::STATUSES, 'required' => true]),
                $this->field('progress', 'Progress (%)', 'number', ['required' => true, 'default' => 0, 'rules' => ['integer', 'max:100']]),
                $this->field('manager_id', 'Project manager', 'select', ['options' => User::options()]),
                $this->field('members', 'Team', 'relation', ['options' => User::options()]),
                $this->field('start_date', 'Start date', 'date'),
                $this->field('expected_end_date', 'Expected completion', 'date', ['rules' => ['after_or_equal:start_date']]),
                $this->field('actual_end_date', 'Actual completion', 'date', ['rules' => ['after_or_equal:start_date']]),
                $this->field('internal_notes', 'Internal notes', 'textarea'),
            ],
        ];
    }

    public const STATUSES = ['planning' => 'Planning', 'in_progress' => 'In progress', 'on_hold' => 'On hold', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];

    public function filters(): array
    {
        return ['status' => ['Status', self::STATUSES]];
    }

    public function afterSave(Model $record, array $data): void
    {
        if (!$record->reference) {
            $record->update(['reference' => 'P-' . str_pad($record->id, 5, '0', STR_PAD_LEFT)]);
        }
    }
}
