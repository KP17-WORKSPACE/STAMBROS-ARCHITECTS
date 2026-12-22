<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Services\Crm\LeadService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FollowUpController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Lead::class);
        $base = FollowUp::visibleTo($request->user())->with(['lead', 'assignee'])->orderBy('due_at');
        if ($request->boolean('mine')) {
            $base->where('assigned_to', $request->user()->id);
        }

        return view('admin.followups', ['groups' => [
            'Overdue' => (clone $base)->overdue()->get(),
            'Later today' => (clone $base)->dueToday()->where('due_at', '>=', now())->get(),
            'Upcoming' => (clone $base)->upcoming()->limit(100)->get(),
        ]]);
    }

    public function store(Request $request, Lead $lead, LeadService $leads)
    {
        $this->authorize('update', $lead);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(FollowUp::TYPES))],
            'due_at' => 'required|date|after:now',
            'assigned_to' => ['required', Rule::in(array_keys(User::options()))],
            'notes' => 'nullable|string|max:2000',
        ], [], ['due_at' => 'date and time', 'assigned_to' => 'person']);
        $followUp = $lead->followUps()->create($data + ['created_by' => $request->user()->id]);
        $leads->log($lead, 'system', FollowUp::TYPES[$data['type']] . ' planned for ' . $followUp->due_at->format('j M Y, g:i a') . '.');

        return back()->with('success', 'Follow-up planned.');
    }

    public function complete(Request $request, FollowUp $followUp, LeadService $leads)
    {
        abort_unless($followUp->lead, 404);
        $this->authorize('update', $followUp->lead);
        $data = $request->validate(['outcome' => 'nullable|string|max:2000']);
        if (!$followUp->completed_at) {
            $followUp->update(['completed_at' => now(), 'outcome' => $data['outcome'] ?? null]);
            $leads->log($followUp->lead, isset(Lead::ACTIVITY_TYPES[$followUp->type]) ? $followUp->type : 'note', FollowUp::TYPES[$followUp->type] . ' done.' . (!empty($data['outcome']) ? ' ' . $data['outcome'] : ''));
        }

        return back()->with('success', 'Follow-up completed.');
    }
}
