<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\Seo\Checklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Sections of the homepage and other pages. Edits stay a draft until published. */
class PageSectionController extends Controller
{
    public function home()
    {
        $this->authorize('pages.view');

        return $this->index(Page::home() ?? abort(404));
    }

    public function homeSeo(Request $request)
    {
        $this->authorize('pages.manage');
        $request->merge(['seo' => ['is_indexable' => $request->boolean('seo.is_indexable'), 'is_followable' => $request->boolean('seo.is_followable')] + (array) $request->input('seo')]);
        $data = $request->validate(ResourceController::SEO_RULES);
        Page::home()->seo()->updateOrCreate([], $data['seo']);
        ActivityLog::record('updated', Page::home(), 'Changed the search settings of the homepage');

        return back()->with('success', 'Search settings saved.');
    }

    public function index(Page $page)
    {
        $this->authorize('pages.view');

        return view('admin.sections.index', ['page' => $page, 'sections' => $page->sections, 'checklist' => Checklist::for($page)]);
    }

    public function edit(PageSection $section)
    {
        $this->authorize('pages.view');

        return view('admin.sections.edit', ['section' => $section, 'definition' => $section->definition(), 'content' => $section->contentFor(true)]);
    }

    public function store(Request $request, Page $page)
    {
        $this->authorize('pages.manage');
        $data = $request->validate(['type' => ['required', Rule::in(array_keys(config('sections')))]]);
        $section = $page->sections()->create([
            'type' => $data['type'],
            'name' => config('sections.' . $data['type'] . '.label'),
            'content' => [],
            'position' => (int) $page->sections()->max('position') + 1,
            'is_visible' => false,
        ]);

        return redirect()->route('admin.sections.edit', $section)->with('success', 'Section added. It stays hidden until you show it.');
    }

    public function update(Request $request, PageSection $section)
    {
        $this->authorize('pages.manage');
        $fields = $section->definition()['fields'];
        $rules = $names = [];
        $input = (array) $request->input('content', []);
        foreach ($fields as $name => $field) {
            if ($field[1] === 'repeater') {
                $input[$name] = ResourceController::cleanRows($input[$name] ?? [], $field['fields']);
                $rules[$name] = 'array|max:50';
                $rules["$name.*.*"] = 'nullable|string|max:5000';
            } else {
                $rules[$name] = 'nullable|string|max:' . (['richtext' => 200000, 'textarea' => 5000, 'lines' => 2000][$field[1]] ?? 500);
            }
            $names[$name] = strtolower($field[0]);
        }
        $content = validator($input, $rules, [], $names)->validate();
        $section->update(['draft_content' => $content]);
        if ($request->input('action') === 'publish') {
            $this->publishSections([$section]);

            return back()->with('success', 'Section published.');
        }

        return back()->with('success', 'Draft saved. Visitors still see the published version.');
    }

    public function publish(Page $page)
    {
        $this->authorize('pages.manage');
        $count = $this->publishSections($page->sections->whereNotNull('draft_content'));

        return back()->with('success', $count . ($count === 1 ? ' section' : ' sections') . ' published.');
    }

    public function discard(PageSection $section)
    {
        $this->authorize('pages.manage');
        $section->update(['draft_content' => null]);

        return back()->with('success', 'Draft removed.');
    }

    public function toggle(PageSection $section)
    {
        $this->authorize('pages.manage');
        $section->update(['is_visible' => !$section->is_visible]);

        return back()->with('success', $section->name . ($section->is_visible ? ' is shown.' : ' is hidden.'));
    }

    public function move(Request $request, PageSection $section)
    {
        $this->authorize('pages.manage');
        DB::transaction(function () use ($request, $section) {
            $ids = $section->page->sections->modelKeys();
            $from = array_search($section->id, $ids, true);
            $to = $from + ($request->input('direction') === 'up' ? -1 : 1);
            if (isset($ids[$to])) {
                [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
                foreach ($ids as $position => $id) {
                    PageSection::whereKey($id)->update(['position' => $position + 1]);
                }
            }
        });

        return back();
    }

    public function destroy(PageSection $section)
    {
        $this->authorize('pages.manage');
        $page = $section->page;
        if ($page->isHome()) {
            return back()->with('error', 'Homepage sections cannot be deleted. Hide the section instead.');
        }
        $section->delete();

        return redirect()->route('admin.sections.index', $page)->with('success', 'Section deleted.');
    }

    private function publishSections(iterable $sections): int
    {
        $count = 0;
        foreach ($sections as $section) {
            $section->update(['content' => $section->draft_content, 'draft_content' => null]);
            ActivityLog::record('published', $section, 'Published section "' . $section->name . '"');
            $count++;
        }

        return $count;
    }
}
