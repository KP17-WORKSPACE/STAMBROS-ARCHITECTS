<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Describes one admin module: its list columns, form fields and rules.
 * ResourceController turns the description into list, form, save, delete and restore.
 *
 * Field types: text, textarea, richtext, slug, image, number, date, datetime, toggle,
 * select (options), relation (belongsToMany, options), repeater (fields), password.
 */
abstract class Resource
{
    /** @var string Model class */
    public $model;
    /** @var string Singular name, e.g. "Service" */
    public $label;
    /** @var string */
    public $plural;
    /** @var string Permission prefix: "{permission}.view" and "{permission}.manage" */
    public $permission;
    /** @var array Searchable columns */
    public $search = [];
    /** @var array [column, direction] */
    public $sort = ['id', 'desc'];
    /** @var array */
    public $with = [];
    /** @var string Short help above the list */
    public $help = '';

    /** @return array<string, callable|string> heading => attribute name or fn(Model) */
    abstract public function columns(): array;

    /** @return array<string, array> group title => fields */
    abstract public function fields(Model $record): array;

    /** @return array<string, array{0: string, 1: array}> column => [label, options] */
    public function filters(): array
    {
        return [];
    }

    public function beforeSave(Model $record, array $data): array
    {
        return $data;
    }

    public function afterSave(Model $record, array $data): void
    {
    }

    /** Extra checks after the field rules, as [field => message]. */
    public function problems(Model $record, array $data): array
    {
        return [];
    }

    /** Reason a record cannot be deleted, or null. */
    public function deleteBlocked(Model $record): ?string
    {
        return null;
    }

    public function editBlocked(Model $record): ?string
    {
        return null;
    }

    public function query(): Builder
    {
        return ($this->model)::query()->with($this->with);
    }

    public function usesTrait(string $trait): bool
    {
        return in_array($trait, class_uses_recursive($this->model), true);
    }

    public function hasSeo(): bool
    {
        return $this->usesTrait(\App\Models\Concerns\HasSeo::class);
    }

    public function isPublishable(): bool
    {
        return $this->usesTrait(\App\Models\Concerns\Publishable::class);
    }

    public function softDeletes(): bool
    {
        return $this->usesTrait(\Illuminate\Database\Eloquent\SoftDeletes::class);
    }

    /** All fields of the form in one list, including the shared publishing fields. */
    public function allFields(Model $record): array
    {
        return array_merge(...array_values($this->groups($record)));
    }

    public function groups(Model $record): array
    {
        $groups = $this->fields($record);
        if ($this->isPublishable()) {
            $groups['Publishing'] = array_merge([
                $this->field('status', 'Status', 'select', ['options' => ['draft' => 'Draft', 'published' => 'Published'], 'required' => true]),
                $this->field('published_at', 'Publish date', 'datetime', ['help' => 'Leave empty to publish now. A future date schedules it.']),
            ], $groups['Publishing'] ?? []);
        }

        return $groups;
    }

    public function field(string $name, string $label, string $type = 'text', array $extra = []): array
    {
        return $extra + ['name' => $name, 'label' => $label, 'type' => $type, 'required' => false, 'help' => '', 'rules' => []];
    }

    public function rulesFor(array $field): array
    {
        $rules = [$field['required'] ? 'required' : 'nullable'];
        switch ($field['type']) {
            case 'number':
                $rules[] = 'numeric';
                $rules[] = 'min:0';
                break;
            case 'date':
            case 'datetime':
                $rules[] = 'date';
                break;
            case 'toggle':
                $rules = ['boolean'];
                break;
            case 'select':
                $rules[] = \Illuminate\Validation\Rule::in(array_keys($field['options']));
                break;
            case 'relation':
            case 'repeater':
                $rules[] = 'array';
                break;
            case 'richtext':
                $rules[] = 'string';
                $rules[] = 'max:500000';
                break;
            case 'textarea':
                $rules[] = 'string';
                $rules[] = 'max:' . ($field['max'] ?? 5000);
                break;
            case 'slug':
                $rules[] = 'string';
                $rules[] = 'max:190';
                $rules[] = 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/';
                break;
            default:
                $rules[] = 'string';
                $rules[] = 'max:' . ($field['max'] ?? 255);
        }

        return array_merge($rules, $field['rules']);
    }

    /** Shared field for the web address, unique within the table. */
    protected function slugField(Model $record, array $rules = []): array
    {
        return $this->field('slug', 'Web address (slug)', 'slug', [
            'help' => 'Small letters, numbers and hyphens. Leave empty to create it from the name. If you change it, the old address redirects to the new one.',
            'rules' => array_merge([\Illuminate\Validation\Rule::unique($record->getTable(), 'slug')->ignore($record->getKey())], $rules),
        ]);
    }

    protected function imageFields(string $name = 'featured_image', string $label = 'Main image'): array
    {
        return [
            $this->field($name, $label, 'image', ['max' => 500]),
            $this->field('image_alt', 'Image description (alt text)', 'text', ['help' => 'Say what the picture shows, for people who cannot see it and for search engines.']),
        ];
    }

    protected function faqField(): array
    {
        return $this->field('faqs', 'Questions and answers', 'repeater', ['fields' => ['question' => ['Question', 'text'], 'answer' => ['Answer', 'textarea']]]);
    }

    protected function optionsOf(string $model, string $label = 'name'): array
    {
        return $model::query()->orderBy($label)->pluck($label, 'id')->all();
    }

    public static function statusColumn(): callable
    {
        return function (Model $m) {
            return ['badge' => $m->statusLabel()];
        };
    }

    public static function yesNo(string $attribute): callable
    {
        return function (Model $m) use ($attribute) {
            return ['badge' => $m->$attribute ? 'Yes' : 'No'];
        };
    }

    public static function uniqueSlug(Model $record, string $text): string
    {
        $base = Str::limit(Str::slug($text), 170, '') ?: 'item';
        $slug = $base;
        for ($n = 2; $record->newQueryWithoutScopes()->where('slug', $slug)->where('id', '!=', $record->getKey() ?? 0)->exists(); $n++) {
            $slug = $base . '-' . $n;
        }

        return $slug;
    }
}
