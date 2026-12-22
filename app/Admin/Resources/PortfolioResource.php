<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Article;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class PortfolioResource extends Resource
{
    public $model = PortfolioProject::class;
    public $label = 'Portfolio project';
    public $plural = 'Portfolio';
    public $permission = 'portfolio';
    public $search = ['title', 'location'];
    public $sort = ['position', 'asc'];
    public $with = ['category'];
    public $help = 'Public case studies. Nothing from the internal client project is published automatically. A project gets its own page once it is published and has page text.';

    public function columns(): array
    {
        return [
            'Title' => 'title',
            'Category' => function (PortfolioProject $p) {
                return optional($p->category)->name;
            },
            'Order' => 'position',
            'On homepage' => self::yesNo('is_featured'),
            'Own page' => function (PortfolioProject $p) {
                return ['badge' => $p->hasPublicPage() ? 'Yes' : 'No'];
            },
            'Status' => self::statusColumn(),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Card' => array_merge([
                $this->field('title', 'Title', 'text', ['required' => true]),
                $this->field('card_label', 'Small line above the title', 'text'),
                $this->field('portfolio_category_id', 'Category', 'select', ['options' => $this->optionsOf(PortfolioCategory::class)]),
            ], $this->imageFields(), [
                $this->field('position', 'Display order', 'number', ['required' => true, 'default' => 0]),
                $this->field('is_featured', 'Show on homepage', 'toggle', ['help' => 'The first five by display order are shown.']),
            ]),
            'Project page' => [
                $this->slugField($record),
                $this->field('summary', 'Summary', 'textarea', ['max' => 500]),
                $this->field('body', 'Description', 'richtext'),
                $this->field('design_approach', 'Design approach', 'richtext'),
                $this->field('challenges', 'Challenges', 'richtext'),
                $this->field('solutions', 'Solutions', 'richtext'),
                $this->field('images', 'Gallery', 'repeater', ['fields' => ['path' => ['Image', 'image'], 'alt' => ['Alt text', 'text'], 'caption' => ['Caption', 'text']]]),
                $this->field('before_image', 'Before image', 'image', ['max' => 500]),
                $this->field('after_image', 'After image', 'image', ['max' => 500]),
                $this->field('video_url', 'Video link (YouTube or Vimeo)', 'text', ['max' => 500, 'rules' => ['url']]),
            ],
            'Facts' => [
                $this->field('location', 'Location'),
                $this->field('area_sqft', 'Area (sq. ft.)', 'number'),
                $this->field('year', 'Year', 'number', ['rules' => ['integer', 'between:1950,2100']]),
                $this->field('project_status', 'Project status', 'select', ['options' => ['Completed' => 'Completed', 'Ongoing' => 'Ongoing', 'Concept' => 'Concept']]),
                $this->field('client_name', 'Client name'),
                $this->field('show_client', 'Client agreed to be named', 'toggle', ['help' => 'The name stays private while this is off.']),
            ],
            'Related' => [
                $this->field('services', 'Services involved', 'relation', ['options' => $this->optionsOf(Service::class)]),
                $this->field('articles', 'Related articles', 'relation', ['options' => $this->optionsOf(Article::class, 'title')]),
                $this->field('project_id', 'Internal project (not shown)', 'select', ['options' => $this->optionsOf(Project::class, 'title')]),
            ],
        ];
    }

    public function filters(): array
    {
        return ['portfolio_category_id' => ['Category', $this->optionsOf(PortfolioCategory::class)]];
    }

    public function beforeSave(Model $record, array $data): array
    {
        unset($data['images']);

        return $data;
    }

    public function afterSave(Model $record, array $data): void
    {
        $record->images()->delete();
        foreach ($data['images'] ?? [] as $i => $image) {
            if (!empty($image['path'])) {
                $record->images()->create(['path' => $image['path'], 'alt' => $image['alt'] ?? null, 'caption' => $image['caption'] ?? null, 'position' => $i]);
            }
        }
    }
}
