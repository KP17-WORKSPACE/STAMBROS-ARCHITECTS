@extends('admin.layout')
@section('title', 'Activity log')
@section('content')
<div class="table"><table><thead><tr><th>When</th><th>Who</th><th>What</th><th>Fields</th></tr></thead><tbody>
@forelse ($logs as $log)<tr><td>{{ $log->created_at->format('j M Y, g:i a') }}</td><td>{{ optional($log->user)->name ?: 'Deleted user' }}</td><td>{{ $log->description }}</td><td>{{ implode(', ', $log->changes['fields'] ?? []) }}</td></tr>@empty<tr><td colspan="4" class="empty">Nothing here yet.</td></tr>@endforelse
</tbody></table></div>{{ $logs->links() }}
@endsection
