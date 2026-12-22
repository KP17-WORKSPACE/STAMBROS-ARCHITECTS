<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Registry;
use App\Admin\Resource;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Seo\Checklist;
use App\Services\Seo\RedirectService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ResourceController extends Controller
{
    public const SEO_RULES = [
        'seo.title' => 'nullable|string|max:255',
        'seo.description' => 'nullable|string|max:500',
        'seo.focus_keyword' => 'nullable|string|max:255',
        'seo.related_keywords' => 'nullable|string|max:1000',
        'seo.canonical_url' => 'nullable|url|max:500',
        'seo.is_indexable' => 'boolean',
        'seo.is_followable' => 'boolean',
        'seo.og_title' => 'nullable|string|max:255',
        'seo.og_description' => 'nullable|string|max:500',
        'seo.og_image' => 'nullable|string|max:500',
        'seo.schema_type' => 'nullable|in:BlogPosting,Article',
    ];

    public function index(Request $request, string $key)
    {
        $resource = $this->resource($key, 'view');
        $trash = $resource->softDeletes() && $request->boolean('trash');
        $query = $resource->query();
        if ($trash) {
            $query->onlyTrashed();
        }
        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($resource, $like) {
                foreach ($resource->search as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }
        foreach ($resource->filters() as $column => $filter) {
            if (isset($filter[1][$request->query($column)])) {
                $query->where($column, $request->query($column));
            }
        }
        if ($resource->isPublishable() && in_array($request->query('state'), ['draft', 'published'], true)) {
            $query->where('status', $request->query('state'));
        }
        $records = $query->orderBy(...$resource->sort)->orderBy('id')->paginate(25)->withQueryString();

        return view('admin.resource.index', compact('resource', 'key', 'records', 'trash'));
    }

    public function create(string $key)
    {
        $resource = $this->resource($key, 'manage');

        return $this->form($key, $resource, new $resource->model());
    }

    public function edit(string $key, int $id)
    {
        $resource = $this->resource($key, 'view');

        return $this->form($key, $resource, $resource->query()->findOrFail($id));
    }

    private function form(string $key, Resource $resource, Model $record)
    {
        return view('admin.resource.form', [
            'resource' => $resource,
            'key' => $key,
            'record' => $record,
            'groups' => $resource->groups($record),
            'checklist' => $record->exists && $resource->hasSeo() ? Checklist::for($record) : [],
        ]);
    }

    public function store(Request $request, string $key)
    {
        $resource = $this->resource($key, 'manage');

        return $this->save($request, $key, $resource, new $resource->model());
    }

    public function update(Request $request, string $key, int $id)
    {
        $resource = $this->resource($key, 'manage');

        return $this->save($request, $key, $resource, $resource->query()->findOrFail($id));
    }

    private function save(Request $request, string $key, Resource $resource, Model $record)
    {
        if ($reason = $resource->editBlocked($record)) {
            return back()->withInput()->with('error', $reason);
        }

        $fields = $resource->allFields($record);
        $input = $request->all();
        $rules = $names = [];
        foreach ($fields as $field) {
            $name = $field['name'];
            if ($field['type'] === 'toggle') {
                $input[$name] = $request->boolean($name);
            }
            if ($field['type'] === 'relation') {
                $input[$name] = array_values(array_filter((array) ($input[$name] ?? [])));
                $rules[$name . '.*'] = \Illuminate\Validation\Rule::in(array_keys($field['options']));
            }
            if ($field['type'] === 'repeater') {
                $input[$name] = self::cleanRows($input[$name] ?? [], $field['fields']);
                $rules[$name . '.*.*'] = 'nullable|string|max:5000';
            }
            $input += [$name => null];
            $rules[$name] = $resource->rulesFor($field);
            $names[$name] = strtolower($field['label']);
        }
        if ($resource->hasSeo()) {
            $input['seo']['is_indexable'] = $request->boolean('seo.is_indexable');
            $input['seo']['is_followable'] = $request->boolean('seo.is_followable');
            $rules += self::SEO_RULES;
        }

        $validator = Validator::make($input, $rules, ['slug.regex' => 'Use only small letters, numbers and single hyphens.', 'url.regex' => 'Start with #, / or https://'], $names);
        $validator->after(function ($v) use ($resource, $record, $input) {
            if ($v->errors()->isEmpty()) {
                foreach ($resource->problems($record, $input) as $field => $message) {
                    $v->errors()->add($field, $message);
                }
            }
        });
        $valid = $validator->validate();

        $isNew = !$record->exists;
        $oldPath = !$isNew && method_exists($record, 'publicPath') && $record->hasPublicPage() ? $record->publicPath() : null;

        DB::transaction(function () use ($resource, $record, $fields, $valid, $oldPath) {
            $data = Arr::only($valid, array_column($fields, 'name'));
            $relations = array_column(array_filter($fields, function ($field) {
                return $field['type'] === 'relation';
            }), 'name');
            foreach ($fields as $field) {
                // An editor "empty paragraph" is no text.
                if ($field['type'] === 'richtext' && trim(strip_tags((string) ($data[$field['name']] ?? ''), '<img><oembed><iframe>'), " \t\n\r\0\x0B\u{a0}") === '') {
                    $data[$field['name']] = null;
                }
            }
            if (array_key_exists('slug', $data) && !$data['slug']) {
                $data['slug'] = Resource::uniqueSlug($record, $data['title'] ?? $data['name'] ?? '');
            }
            $record->fill($resource->beforeSave($record, Arr::except($data, $relations)))->save();
            foreach ($relations as $relation) {
                $record->$relation()->sync($data[$relation] ?? []);
            }
            if ($resource->hasSeo()) {
                $record->seo()->updateOrCreate([], $valid['seo'] ?? []);
                $record->load('seo');
            }
            $resource->afterSave($record, $data);
            if ($oldPath && $oldPath !== $record->publicPath()) {
                app(RedirectService::class)->moved($oldPath, $record->publicPath(), 'Address changed in the admin');
            }
        });

        $redirect = redirect()->route('admin.resource.edit', [$key, $record->getKey()])
            ->with('success', $resource->label . ($isNew ? ' created.' : ' saved.'));
        if ($resource->hasSeo() && $resource->isPublishable() && $record->status === 'published') {
            $missing = collect(Checklist::for($record->fresh()))->where('ok', false)->where('critical', true)->pluck('label');
            if ($missing->isNotEmpty()) {
                $redirect->with('warning', 'Published, but important for search: ' . $missing->implode('; ') . '.');
            }
        }

        return $redirect;
    }

    /** Keep only known columns and drop rows left empty. */
    public static function cleanRows($rows, array $fields): array
    {
        $clean = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $row = array_map(function ($value) {
                return is_scalar($value) ? trim((string) $value) : '';
            }, Arr::only((array) $row, array_keys($fields)));
            if (implode('', $row) !== '') {
                $clean[] = $row;
            }
        }

        return $clean;
    }

    public function destroy(string $key, int $id)
    {
        $resource = $this->resource($key, 'manage');
        $record = $resource->query()->findOrFail($id);
        $reason = $resource->deleteBlocked($record) ?: (!empty($record->is_system) ? 'This page is needed by the website.' : null);
        if ($reason) {
            return back()->with('error', 'Not deleted. ' . $reason);
        }
        $path = method_exists($record, 'publicPath') && $record->hasPublicPage() ? $record->publicPath() : null;
        $record->delete();

        $response = redirect()->route('admin.resource.index', $key)
            ->with('success', $resource->label . ' deleted.' . ($resource->softDeletes() ? ' You can restore it from Deleted.' : ''));

        return $path ? $response->with('warning', 'The page ' . $path . ' was public. Add a redirect if another page replaces it.') : $response;
    }

    public function restore(string $key, int $id)
    {
        $resource = $this->resource($key, 'manage');
        abort_unless($resource->softDeletes(), 404);
        $record = $resource->query()->onlyTrashed()->findOrFail($id);
        $record->restore();
        ActivityLog::record('restored', $record);

        return redirect()->route('admin.resource.edit', [$key, $id])->with('success', $resource->label . ' restored.');
    }

    private function resource(string $key, string $ability): Resource
    {
        $resource = Registry::find($key);
        $this->authorize($resource->permission . '.' . $ability);

        return $resource;
    }
}
