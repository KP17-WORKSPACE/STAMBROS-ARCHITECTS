@extends('admin.layout')
@php($can = auth()->user()->can('update', $lead))
@section('title', $lead->name)
@section('crumb')<a href="{{ route('admin.leads.index') }}">Leads</a> / {{ $lead->reference }}@endsection
@section('actions')
  @if ($lead->project && auth()->user()->can('projects.view'))<a class="btn" href="{{ route('admin.resource.edit', ['projects', $lead->project->id]) }}">Open project {{ $lead->project->reference }}</a>
  @elseif (!$lead->project && $lead->status === 'won' && $can)<form method="post" action="{{ route('admin.leads.convert', $lead) }}">@csrf<button class="btn">Convert to project</button></form>@endif
  @if ($can)<a class="btn ghost" href="{{ route('admin.leads.edit', $lead) }}">Edit</a>@endif
@endsection
@section('content')
@if ($lead->duplicateOf)<p class="flash warning">Same email or phone as <a href="{{ route('admin.leads.show', $lead->duplicateOf) }}">{{ $lead->duplicateOf->reference }} {{ $lead->duplicateOf->name }}</a>.</p>@endif
<div class="split">
<div>
  <section class="card"><h2>Enquiry</h2>
    @if ($lead->message)<p class="pre">{{ $lead->message }}</p>@endif
    <dl>@foreach (['Email' => $lead->email, 'Phone' => $lead->phone, 'WhatsApp' => $lead->whatsapp, 'Service' => optional($lead->service)->name, 'Planning' => $lead->project_category, 'Location' => $lead->project_location, 'Area' => $lead->project_area ? number_format($lead->project_area) . ' sq. ft.' : null, 'Budget' => $lead->budget, 'Timeline' => $lead->timeline, 'Received' => $lead->created_at->format('j M Y, g:i a'), 'Client' => optional($lead->client)->name, 'Lost because' => $lead->lost_reason] as $l => $v)@if ($v)<dt>{{ $l }}</dt><dd>@if ($l === 'Email')<a href="mailto:{{ $v }}">{{ $v }}</a>@elseif ($l === 'Phone')<a href="tel:{{ preg_replace('/[^\d+]/', '', $v) }}">{{ $v }}</a>@else{{ $v }}@endif</dd>@endif @endforeach</dl>
  </section>
  <section class="card"><h2>Timeline</h2>
    @if ($can)<form method="post" action="{{ route('admin.leads.activity', $lead) }}">@csrf<div class="bar"><select name="type" aria-label="Kind">@foreach (\App\Models\Lead::ACTIVITY_TYPES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select><input type="datetime-local" name="happened_at" aria-label="When (empty for now)"></div><textarea name="body" rows="3" required placeholder="What happened?" aria-label="What happened?">{{ old('body') }}</textarea><button class="btn ghost">Add to timeline</button></form>@endif
    <ul class="list">@foreach ($lead->activities as $a)<li><strong>{{ \App\Models\Lead::ACTIVITY_TYPES[$a->type] ?? 'Update' }}</strong> <small>{{ ($a->happened_at ?: $a->created_at)->format('j M Y, g:i a') }}{{ $a->user ? ', ' . $a->user->name : '' }}</small><p class="pre">{{ $a->body }}</p></li>@endforeach</ul>
  </section>
  @include('admin.partials.documents', ['type' => 'leads', 'owner' => $lead, 'canManage' => $can])
</div>
<div class="aside">
  <section class="card"><h2>Stage</h2><p>@include('admin.partials.badge', ['text' => $lead->statusLabel()]) {{ \App\Models\Lead::PRIORITIES[$lead->priority] }} priority</p>
    @if ($can)<form method="post" action="{{ route('admin.leads.status', $lead) }}">@csrf<div class="field"><label for="st">Move to</label><select id="st" name="status">@foreach (\App\Models\Lead::STATUSES as $v => $l)<option value="{{ $v }}" @if ($lead->status === $v) selected @endif>{{ $l }}</option>@endforeach</select></div><div class="field"><label for="rs">Reason (needed for Lost)</label><input id="rs" name="reason" maxlength="500"></div><button class="btn wide">Change stage</button></form>@endif
  </section>
  <section class="card"><h2>Assigned to</h2>
    @if ($can)<form class="bar" method="post" action="{{ route('admin.leads.assign', $lead) }}">@csrf<select name="assigned_to" aria-label="Assigned to">@can('leads.view_all')<option value="">Nobody</option>@endcan @foreach (auth()->user()->can('leads.view_all') ? $users : [auth()->id() => auth()->user()->name] as $v => $l)<option value="{{ $v }}" @if ($lead->assigned_to == $v) selected @endif>{{ $l }}</option>@endforeach</select><button class="btn ghost">Save</button></form>@else<p>{{ optional($lead->assignee)->name ?: 'Nobody' }}</p>@endif
  </section>
  <section class="card"><h2>Follow-ups</h2>
    <ul class="list">@foreach ($lead->followUps as $f)<li><strong>{{ \App\Models\FollowUp::TYPES[$f->type] }}</strong> <small>{{ $f->due_at->format('j M Y, g:i a') }}, {{ optional($f->assignee)->name }}</small> @if ($f->completed_at)@include('admin.partials.badge', ['text' => 'Done'])@elseif ($f->isOverdue())@include('admin.partials.badge', ['text' => 'Overdue'])@endif @if ($f->notes)<p>{{ $f->notes }}</p>@endif @if ($can && !$f->completed_at)<form class="bar" method="post" action="{{ route('admin.followups.complete', $f) }}">@csrf<input name="outcome" placeholder="Result" aria-label="Result"><button class="btn ghost">Done</button></form>@endif</li>@endforeach</ul>
    @if ($can)<form method="post" action="{{ route('admin.followups.store', $lead) }}">@csrf<div class="field"><label for="ft">Plan a follow-up</label><select id="ft" name="type">@foreach (\App\Models\FollowUp::TYPES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div><div class="field"><label for="fd">When</label><input id="fd" type="datetime-local" name="due_at" required value="{{ old('due_at') }}"></div><div class="field"><label for="fa">Who</label><select id="fa" name="assigned_to">@foreach ($users as $v => $l)<option value="{{ $v }}" @if (($lead->assigned_to ?: auth()->id()) == $v) selected @endif>{{ $l }}</option>@endforeach</select></div><div class="field"><label for="fn">Notes</label><textarea id="fn" name="notes" rows="2"></textarea></div><button class="btn wide">Plan follow-up</button></form>@endif
  </section>
  <section class="card"><h2>Where it came from</h2><dl>@foreach (['Source' => optional($lead->source)->name, 'Campaign' => $lead->utm_campaign, 'Medium' => $lead->utm_medium, 'First page' => $lead->first_touch['landing_url'] ?? null, 'First visit' => $lead->first_touch['at'] ?? null, 'Latest page' => $lead->landing_url, 'Referrer' => $lead->referrer_url] as $l => $v)@if ($v)<dt>{{ $l }}</dt><dd>{{ $v }}</dd>@endif @endforeach</dl></section>
  <section class="card"><h2>Stage history</h2><ul class="list">@foreach ($lead->statusHistory as $h)<li>{{ \App\Models\Lead::STATUSES[$h->to_status] }} <small>{{ $h->created_at->format('j M Y, g:i a') }}{{ $h->user ? ', ' . $h->user->name : '' }}</small>@if ($h->reason)<p>{{ $h->reason }}</p>@endif</li>@endforeach</ul></section>
  @can('delete', $lead)<form method="post" action="{{ route('admin.leads.destroy', $lead) }}" data-confirm="Delete this lead?">@csrf @method('delete')<button class="link danger">Delete lead</button></form>@endcan
</div>
</div>
@endsection
