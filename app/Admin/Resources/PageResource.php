<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PageResource extends Resource
{
    public $model = Page::class;
    public $label = 'Page';
    public $plural = 'Pages';
    public $permission = 'pages';
    public $search = ['title', 'slug'];
    public $help = 'Create a page here, then add its sections. The homepage has its own screen.';

    public function columns(): array
    {
        return [
            'Title' => 'title',
            'Address' => function (Page $p) {
                return $p->publicPath();
            },
            'Type' => function (Page $p) {
                return Page::TEMPLATES[$p->template] ?? $p->template;
            },
            'Status' => self::statusColumn(),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Page' => [
                $this->field('title', 'Title (H1)', 'text', ['required' => true]),
                $this->slugField($record, [Rule::notIn(self::RESERVED)]),
                $this->field('template', 'Type', 'select', ['options' => Page::TEMPLATES, 'required' => true]),
                $this->field('excerpt', 'Introduction', 'textarea', ['max' => 500]),
            ],
            'Service and location (landing pages)' => [
                $this->field('service_id', 'Service', 'select', ['options' => $this->optionsOf(Service::class)]),
                $this->field('location', 'Location', 'text', ['help' => 'Only create a location page when you have something specific to say about work there.']),
            ],
            'Image' => $this->imageFields('featured_image', 'Sharing image'),
        ];
    }

    private const RESERVED = ['services', 'projects', 'journal', 'admin', 'preview', 'enquiry', 'storage', 'css', 'js', 'vendor', 'index'];

    public function query(): Builder
    {
        return parent::query()->where('template', '!=', 'home');
    }
}
