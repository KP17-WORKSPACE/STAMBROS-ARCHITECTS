@extends('admin.layout')
@section('title', 'Leads')
@section('actions')
  @can('leads.export')<a class="btn ghost" href="{{ route('admin.leads.export', request()->query()) }}">Export CSV</a>@endcan
  <a class="btn ghost" href="{{ route('admin.leads.board') }}">Pipeline</a>
  @can('create', \App\Models\Lead::class)<a class="btn" href="{{ route('admin.leads.create') }}">Add lead</a>@endcan
@endsection
@section('content')
<nav class="tabs" aria-label="Stages"><a href="{{ route('admin.leads.index') }}" @if (!request('status')) aria-current="page" @endif>All ({{ $counts->sum() }})</a>@foreach (\App\Models\Lead::STATUSES as $v => $l)<a href="{{ route('admin.leads.index', ['status' => $v]) }}" @if (request('status') === $v) aria-current="page" @endif>{{ $l }} ({{ $counts[$v] ?? 0 }})</a>@endforeach</nav>
<form class="bar filters" method="get">
  @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
  <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, phone, email, place" aria-label="Search">
  @foreach (['priority' => ['Priority', \App\Models\Lead::PRIORITIES], 'service_id' => ['Service', $services], 'lead_source_id' => ['Source', $sources], 'assigned_to' => ['Assigned', ['none' => 'Nobody'] + $users]] as $name => $filter)
  <select name="{{ $name }}" aria-label="{{ $filter[0] }}"><option value="">{{ $filter[0] }}: any</option>@foreach ($filter[1] as $v => $l)<option value="{{ $v }}" @if ((string) request($name) === (string) $v) selected @endif>{{ $l }}</option>@endforeach</select>
  @endforeach
  <input type="date" name="from" value="{{ request('from') }}" aria-label="From date"><input type="date" name="to" value="{{ request('to') }}" aria-label="To date">
  <button class="btn ghost">Filter</button>
</form>
<form method="post" action="{{ route('admin.leads.bulk') }}" data-bulk>@csrf
<div class="table"><table>
  <thead><tr><th><input type="checkbox" data-all aria-label="Select all"></th>@foreach (['name' => 'Name', 'status' => 'Stage', 'priority' => 'Priority', 'created_at' => 'Date'] as $column => $label)<th><a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'dir' => request('sort') === $column && request('dir') !== 'asc' ? 'asc' : 'desc', 'page' => null]) }}">{{ $label }}</a></th>@endforeach<th>Service</th><th>Source</th><th>Assigned</th></tr></thead>
  <tbody>@forelse ($leads as $lead)<tr><td><input type="checkbox" name="ids[]" value="{{ $lead->id }}" aria-label="Select {{ $lead->name }}"></td><td><a href="{{ route('admin.leads.show', $lead) }}"><strong>{{ $lead->name }}</strong></a><br><small>{{ $lead->phone ?: $lead->email }}</small></td><td>@include('admin.partials.badge', ['text' => $lead->statusLabel()])</td><td>{{ \App\Models\Lead::PRIORITIES[$lead->priority] }}</td><td>{{ $lead->created_at->format('j M Y') }}</td><td>{{ optional($lead->service)->name }}</td><td>{{ optional($lead->source)->name }}</td><td>{{ optional($lead->assignee)->name }}</td></tr>@empty<tr><td colspan="8" class="empty">{{ request()->query() ? 'No leads match.' : 'No leads yet. Website enquiries appear here automatically.' }}</td></tr>@endforelse</tbody>
</table></div>
@if ($leads->isNotEmpty() && auth()->user()->can('leads.manage'))
<div class="bar"><select name="action" aria-label="Action for selected leads">@can('leads.view_all')<option value="assign">Assign to</option>@endcan<option value="priority">Set priority</option>@can('leads.delete')<option value="delete">Delete</option>@endcan</select>
<select name="assigned_to" data-for="assign" aria-label="Person">@foreach ($users as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select><select name="priority" data-for="priority" aria-label="Priority">@foreach (\App\Models\Lead::PRIORITIES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select><button class="btn ghost">Apply to selected</button></div>
@endif
</form>
{{ $leads->links() }}
@endsection
