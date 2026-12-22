@extends('admin.layout')
@section('title', 'Notifications')
@section('content')
<section class="card"><ul class="list">@forelse ($notifications as $n)<li><a href="{{ $n->data['url'] ?? '#' }}">@if (!$n->read_at)<strong>{{ $n->data['text'] ?? '' }}</strong>@else{{ $n->data['text'] ?? '' }}@endif</a> <small>{{ $n->created_at->diffForHumans() }}</small></li>@empty<li class="help">No notifications yet.</li>@endforelse</ul></section>
{{ $notifications->links() }}
@endsection
