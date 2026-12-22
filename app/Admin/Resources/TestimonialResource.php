<?php

namespace App\Admin\Resources;

use App\Admin\Resource;
use App\Models\PortfolioProject;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

class TestimonialResource extends Resource
{
    public $model = Testimonial::class;
    public $label = 'Testimonial';
    public $plural = 'Testimonials';
    public $permission = 'testimonials';
    public $search = ['client_name', 'content'];
    public $sort = ['position', 'asc'];
    public $help = 'Enter only real reviews from clients who agreed to be quoted. To show them, add a Testimonials section to a page.';

    public function columns(): array
    {
        return [
            'Client' => 'client_name',
            'Approved' => self::yesNo('is_approved'),
            'Featured' => self::yesNo('is_featured'),
        ];
    }

    public function fields(Model $record): array
    {
        return [
            'Testimonial' => [
                $this->field('client_name', 'Client name', 'text', ['required' => true]),
                $this->field('client_designation', 'Designation or place'),
                $this->field('photo', 'Photo', 'image', ['max' => 500]),
                $this->field('content', 'What the client said', 'textarea', ['required' => true]),
                $this->field('rating', 'Rating (1 to 5, only if given)', 'number', ['rules' => ['integer', 'between:1,5']]),
                $this->field('source', 'Where it came from'),
                $this->field('portfolio_project_id', 'Project', 'select', ['options' => $this->optionsOf(PortfolioProject::class, 'title')]),
                $this->field('position', 'Display order', 'number', ['required' => true, 'default' => 0]),
                $this->field('is_approved', 'Client approved publication', 'toggle'),
                $this->field('is_featured', 'Show on the website', 'toggle'),
            ],
        ];
    }
}
