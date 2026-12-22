@extends('admin.layout')
@section('content')
@if ($failed)<p class="flash error">{{ $failed }} emails could not be sent in the last week. Check the mail settings on the server.</p>@endif
@if ($tiles)<div class="tiles">@foreach ($tiles as $label => $tile)<a class="card tile" href="{{ $tile[1] }}"><span>{{ $label }}</span><b>{{ $tile[0] }}</b></a>@endforeach</div>@endif
@can('leads.view')
<div class="split even">
  <section class="card"><h2>Follow-ups to do</h2>
    @if ($overdue->isEmpty() && $today->isEmpty())<p class="help">Nothing due today.</p>@endif
    <ul class="list">@foreach ($overdue->concat($today) as $item)<li><a href="{{ route('admin.leads.show', $item->lead_id) }}">{{ \App\Models\FollowUp::TYPES[$item->type] }} with {{ $item->lead->name }}</a> <small>{{ $item->due_at->format('j M, g:i a') }}, {{ optional($item->assignee)->name }}</small> @if ($item->isOverdue())@include('admin.partials.badge', ['text' => 'Overdue'])@endif</li>@endforeach</ul>
    <a href="{{ route('admin.followups.index') }}">All follow-ups</a></section>
  <section class="card"><h2>Latest leads</h2>
    <ul class="list">@forelse ($latest as $lead)<li><a href="{{ route('admin.leads.show', $lead) }}">{{ $lead->name }}</a> <small>{{ optional($lead->service)->name ?: $lead->project_category }} {{ $lead->created_at->diffForHumans() }}</small> @include('admin.partials.badge', ['text' => $lead->statusLabel()])</li>@empty<li class="help">No leads yet. Website enquiries appear here.</li>@endforelse</ul>
    <a href="{{ route('admin.leads.index') }}">All leads</a></section>
</div>
@endcan
@endsection
