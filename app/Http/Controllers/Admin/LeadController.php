<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\LeadSource;
use App\Models\Service;
use App\Models\User;
use App\Services\Crm\LeadService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    private const SORTS = ['created_at' => 'Date', 'name' => 'Name', 'status' => 'Stage', 'priority' => 'Priority'];

    private $leads;

    public function __construct(LeadService $leads)
    {
        $this->leads = $leads;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Lead::class);
        $counts = Lead::visibleTo($request->user())->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.leads.index', [
            'leads' => $this->filtered($request)->with(['service', 'source', 'assignee'])->paginate(25)->withQueryString(),
            'counts' => $counts,
            'sorts' => self::SORTS,
        ] + $this->options());
    }

    private function filtered(Request $request)
    {
        $query = Lead::visibleTo($request->user());
        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like) {
                foreach (['name', 'email', 'phone', 'reference', 'project_location', 'message'] as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }
        foreach (['status', 'priority', 'service_id', 'lead_source_id'] as $column) {
            if ($request->filled($column)) {
                $query->where($column, (string) $request->query($column));
            }
        }
        if ($request->query('assigned_to') === 'none') {
            $query->whereNull('assigned_to');
        } elseif ($request->filled('assigned_to')) {
            $query->where('assigned_to', (int) $request->query('assigned_to'));
        }
        foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
            if (preg_match('/^\d{4}-\d\d-\d\d$/', (string) $request->query($key))) {
                $query->whereDate('created_at', $operator, $request->query($key));
            }
        }
        $sort = isset(self::SORTS[$request->query('sort')]) ? $request->query('sort') : 'created_at';
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction)->orderBy('id', 'desc');
    }

    public function board(Request $request)
    {
        $this->authorize('viewAny', Lead::class);
        $columns = [];
        foreach (Lead::STATUSES as $status => $label) {
            $query = Lead::visibleTo($request->user())->where('status', $status);
            $columns[$status] = [
                'label' => $label,
                'total' => (clone $query)->count(),
                'leads' => $query->with(['service', 'assignee'])->latest('updated_at')->limit(50)->get(),
            ];
        }

        return view('admin.leads.board', compact('columns'));
    }

    public function create()
    {
        $this->authorize('create', Lead::class);

        return view('admin.leads.form', ['lead' => new Lead(['priority' => 'normal'])] + $this->options());
    }

    public function store(Request $request)
    {
        $this->authorize('create', Lead::class);
        $data = $this->validated($request);
        if (!$request->user()->can('leads.view_all')) {
            $data['assigned_to'] = $request->user()->id;
        }
        $lead = $this->leads->create($data);

        return redirect()->route('admin.leads.show', $lead)->with('success', 'Lead added.');
    }

    public function show(Lead $lead)
    {
        $this->authorize('view', $lead);
        $lead->load(['service', 'source', 'assignee', 'client', 'duplicateOf', 'project', 'activities.user', 'followUps.assignee', 'documents', 'statusHistory.user']);

        return view('admin.leads.show', ['lead' => $lead] + $this->options());
    }

    public function edit(Lead $lead)
    {
        $this->authorize('update', $lead);

        return view('admin.leads.form', ['lead' => $lead] + $this->options());
    }

    public function update(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);
        $data = $this->validated($request);
        unset($data['assigned_to']);
        $lead->update($data);
        if ($lead->wasChanged()) {
            $this->leads->log($lead, 'system', 'Details changed.');
        }

        return redirect()->route('admin.leads.show', $lead)->with('success', 'Lead saved.');
    }

    public function status(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Lead::STATUSES))], 'reason' => 'nullable|string|max:500']);
        $this->leads->changeStatus($lead, $data['status'], $data['reason'] ?? null);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'Stage changed to ' . $lead->statusLabel() . '.');
    }

    public function assign(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);
        $data = $request->validate(['assigned_to' => ['nullable', Rule::in(array_keys(User::options()))]]);
        $to = isset($data['assigned_to']) ? (int) $data['assigned_to'] : null;
        if (!$request->user()->can('leads.view_all') && $to !== $request->user()->id) {
            abort(403);
        }
        $this->leads->assign($lead, $to);

        return back()->with('success', 'Assignment saved.');
    }

    public function activity(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);
        $data = $request->validate(['type' => ['required', Rule::in(array_keys(Lead::ACTIVITY_TYPES))], 'body' => 'required|string|max:5000', 'happened_at' => 'nullable|date|before_or_equal:now']);
        $this->leads->log($lead, $data['type'], $data['body'], $data['happened_at'] ?? null);
        if ($data['type'] !== 'note' && !$lead->first_contacted_at) {
            $lead->update(['first_contacted_at' => $data['happened_at'] ?? now()]);
        }

        return back()->with('success', Lead::ACTIVITY_TYPES[$data['type']] . ' saved.');
    }

    public function convert(Request $request, Lead $lead)
    {
        $this->authorize('update', $lead);
        $project = $this->leads->convert($lead);

        return $request->user()->can('projects.view') && !$project->trashed()
            ? redirect()->route('admin.resource.edit', ['projects', $project->id])->with('success', 'Project ' . $project->reference . ' is ready.')
            : back()->with('success', 'Project ' . $project->reference . ' is ready.');
    }

    public function bulk(Request $request)
    {
        $this->authorize('viewAny', Lead::class);
        $data = $request->validate([
            'ids' => 'required|array|max:200',
            'ids.*' => 'integer',
            'action' => 'required|in:assign,priority,delete',
            'assigned_to' => ['required_if:action,assign', 'nullable', Rule::in(array_keys(User::options()))],
            'priority' => ['required_if:action,priority', 'nullable', Rule::in(array_keys(Lead::PRIORITIES))],
        ]);
        $leads = Lead::visibleTo($request->user())->whereIn('id', $data['ids'])->get();
        foreach ($leads as $lead) {
            $this->authorize($data['action'] === 'delete' ? 'delete' : 'update', $lead);
        }
        if ($data['action'] === 'assign') {
            abort_unless($request->user()->can('leads.view_all'), 403);
        }
        foreach ($leads as $lead) {
            if ($data['action'] === 'assign') {
                $this->leads->assign($lead, (int) $data['assigned_to']);
            } elseif ($data['action'] === 'priority') {
                $lead->update(['priority' => $data['priority']]);
            } else {
                $this->remove($lead);
            }
        }

        return back()->with('success', $leads->count() . ' leads updated.');
    }

    public function destroy(Lead $lead)
    {
        $this->authorize('delete', $lead);
        $this->remove($lead);

        return redirect()->route('admin.leads.index')->with('success', 'Lead deleted.');
    }

    private function remove(Lead $lead): void
    {
        $lead->delete();
        ActivityLog::record('deleted', $lead, 'Deleted lead ' . $lead->reference . ' (' . $lead->name . ')');
    }

    public function export(Request $request)
    {
        $this->authorize('leads.export');
        $query = $this->filtered($request)->with(['service', 'source', 'assignee']);
        ActivityLog::record('exported', null, 'Exported leads to CSV');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Lets Excel read UTF-8.
            fputcsv($out, ['Reference', 'Date', 'Name', 'Email', 'Phone', 'Service', 'Planning', 'Location', 'Area (sq. ft.)', 'Budget', 'Stage', 'Priority', 'Source', 'Campaign', 'Assigned to', 'Lost reason', 'Message']);
            foreach ($query->lazy(500) as $lead) {
                fputcsv($out, array_map([self::class, 'csvSafe'], [
                    $lead->reference, $lead->created_at->format('Y-m-d H:i'), $lead->name, $lead->email, $lead->phone, optional($lead->service)->name, $lead->project_category, $lead->project_location,
                    $lead->project_area, $lead->budget, $lead->statusLabel(), $lead->priority, optional($lead->source)->name, $lead->utm_campaign, optional($lead->assignee)->name, $lead->lost_reason, $lead->message,
                ]));
            }
            fclose($out);
        }, 'leads-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Text from the public form must not run as a formula in Excel. */
    public static function csvSafe($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:190',
            'email' => 'nullable|email|max:190|required_without:phone',
            'phone' => 'nullable|string|max:30|required_without:email',
            'whatsapp' => 'nullable|string|max:30',
            'service_id' => 'nullable|exists:services,id',
            'project_category' => ['nullable', Rule::in(Lead::CATEGORIES)],
            'project_location' => 'nullable|string|max:190',
            'project_area' => 'nullable|numeric|min:0|max:99999999',
            'budget' => 'nullable|string|max:190',
            'timeline' => 'nullable|string|max:190',
            'message' => 'nullable|string|max:5000',
            'priority' => ['required', Rule::in(array_keys(Lead::PRIORITIES))],
            'lead_source_id' => 'nullable|exists:lead_sources,id',
            'assigned_to' => ['nullable', Rule::in(array_keys(User::options()))],
        ]);
    }

    private function options(): array
    {
        return [
            'services' => Service::orderBy('position')->pluck('name', 'id')->all(),
            'sources' => LeadSource::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            'users' => User::options(),
        ];
    }
}
