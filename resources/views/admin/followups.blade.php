@extends('admin.layout')
@section('title', 'Follow-ups')
@section('actions')<a class="btn ghost" href="{{ route('admin.followups.index', request('mine') ? [] : ['mine' => 1]) }}">{{ request('mine') ? 'Show everyone' : 'Show only mine' }}</a>@endsection
@section('content')
@foreach ($groups as $title => $items)
<section class="card"><h2>{{ $title }} ({{ $items->count() }})</h2>
  @if ($items->isEmpty())<p class="help">None.</p>@endif
  <ul class="list">@foreach ($items as $item)<li><a href="{{ route('admin.leads.show', $item->lead_id) }}">{{ \App\Models\FollowUp::TYPES[$item->type] }} with {{ $item->lead->name }}</a> <small>{{ $item->due_at->format('j M Y, g:i a') }}, {{ optional($item->assignee)->name }}</small>@if ($item->notes)<p>{{ $item->notes }}</p>@endif @can('update', $item->lead)<form class="bar" method="post" action="{{ route('admin.followups.complete', $item) }}">@csrf<input name="outcome" placeholder="Result (optional)" aria-label="Result"><button class="btn ghost">Mark done</button></form>@endcan</li>@endforeach</ul>
</section>
@endforeach
@endsection
