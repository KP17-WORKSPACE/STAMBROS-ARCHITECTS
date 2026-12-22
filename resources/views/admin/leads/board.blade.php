@extends('admin.layout')
@section('title', 'Pipeline')
@section('actions')<a class="btn ghost" href="{{ route('admin.leads.index') }}">List</a>@endsection
@section('content')
<p class="help">Drag a card to another stage, or open the lead to change it.</p>
<div class="board" data-board>
@foreach ($columns as $status => $column)
  <section data-status="{{ $status }}"><h2>{{ $column['label'] }} <span>{{ $column['total'] }}</span></h2>
    @foreach ($column['leads'] as $lead)
    <article class="card" @can('update', $lead) draggable="true" @endcan data-url="{{ route('admin.leads.status', $lead) }}"><a href="{{ route('admin.leads.show', $lead) }}"><strong>{{ $lead->name }}</strong></a><small>{{ optional($lead->service)->name ?: $lead->project_category }}</small><small>{{ optional($lead->assignee)->name ?: 'Not assigned' }}</small>@if (in_array($lead->priority, ['high', 'urgent'], true))@include('admin.partials.badge', ['text' => \App\Models\Lead::PRIORITIES[$lead->priority]])@endif</article>
    @endforeach
    @if ($column['total'] > $column['leads']->count())<a href="{{ route('admin.leads.index', ['status' => $status]) }}">Show all {{ $column['total'] }}</a>@endif
  </section>
@endforeach
</div>
@endsection
