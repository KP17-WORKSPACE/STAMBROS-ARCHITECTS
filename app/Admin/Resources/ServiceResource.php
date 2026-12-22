<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\Article;
use App\Models\PortfolioProject;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class ServiceResource extends Resource
{
    public $model = Service::class;
    public $label = 'Service';
    public $plural = 'Services';
    public $permission = 'services';
    public $search = ['name', 'summary'];
    public $sort = ['position', 'asc'];
    public $help = 'A service gets its own page as soon as it is published and has page text. Until then its homepage card opens the contact section.';

    public function columns(): array
    {
        return [
            'Name' => 'name',
            'Order' => 'position',
            'On homepage' => self::yesNo('is_featured'),
            'Own page' => function (Service $s) {
                return ['badge' => $s->hasPublicPage() ? 'Yes' : 'No'];
            },
            'Status' => self::statusColumn(),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Card on the homepage' => [
                $this->field('name', 'Name', 'text', ['required' => true]),
                $this->field('card_heading', 'Card heading', 'textarea', ['max' => 255, 'rows' => 2, 'help' => 'Optional. Use a new line to control where the heading breaks.']),
                $this->field('icon', 'Icon character', 'text', ['max' => 20]),
                $this->field('summary', 'Short description', 'textarea', ['max' => 500]),
                $this->field('position', 'Display order', 'number', ['required' => true, 'default' => 0]),
                $this->field('is_featured', 'Show on homepage', 'toggle', ['default' => true]),
            ],
            'Service page' => array_merge([
                $this->slugField($record),
                $this->field('body', 'Page text', 'richtext'),
            ], $this->imageFields(), [
                $this->field('benefits', 'Benefits', 'repeater', ['fields' => ['title' => ['Title', 'text'], 'text' => ['Text', 'textarea']]]),
                $this->field('process', 'How we work (steps)', 'repeater', ['fields' => ['title' => ['Step', 'text'], 'text' => ['Text', 'textarea']]]),
                $this->faqField(),
                $this->field('gallery', 'Gallery', 'repeater', ['fields' => ['path' => ['Image', 'image'], 'alt' => ['Alt text', 'text'], 'caption' => ['Caption', 'text']]]),
                $this->field('cta_heading', 'Closing call to action: heading'),
                $this->field('cta_text', 'Closing call to action: text', 'text', ['max' => 500]),
            ]),
            'Related' => [
                $this->field('portfolioProjects', 'Related projects', 'relation', ['options' => $this->optionsOf(PortfolioProject::class, 'title')]),
                $this->field('articles', 'Related articles', 'relation', ['options' => $this->optionsOf(Article::class, 'title')]),
            ],
        ];
    }
}
