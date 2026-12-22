@extends('admin.layout')
@section('title', $resource->plural)
@section('actions')
  @can($resource->permission . '.manage')<a class="btn" href="{{ route('admin.resource.create', $key) }}">Add {{ strtolower($resource->label) }}</a>@endcan
@endsection
@section('content')
@if ($resource->help)<p class="help">{{ $resource->help }}</p>@endif
<form class="bar filters" method="get">
  <input type="search" name="q" value="{{ request('q') }}" placeholder="Search" aria-label="Search">
  @if ($resource->isPublishable())<select name="state" aria-label="Status"><option value="">Any status</option><option value="published" @if (request('state') === 'published') selected @endif>Published</option><option value="draft" @if (request('state') === 'draft') selected @endif>Draft</option></select>@endif
  @foreach ($resource->filters() as $column => $filter)
    <select name="{{ $column }}" aria-label="{{ $filter[0] }}"><option value="">{{ $filter[0] }}: any</option>@foreach ($filter[1] as $id => $label)<option value="{{ $id }}" @if ((string) request($column) === (string) $id) selected @endif>{{ $label }}</option>@endforeach</select>
  @endforeach
  <button class="btn ghost">Filter</button>
  @if ($resource->softDeletes())<span class="grow"></span>@if ($trash)<a href="{{ route('admin.resource.index', $key) }}">Back to list</a>@else<a href="{{ route('admin.resource.index', [$key, 'trash' => 1]) }}">Deleted</a>@endif @endif
</form>
<div class="table"><table>
  <thead><tr>@foreach ($resource->columns() as $heading => $column)<th>{{ $heading }}</th>@endforeach<th></th></tr></thead>
  <tbody>
  @forelse ($records as $record)
    <tr>
      @foreach ($resource->columns() as $column)
        @php($cell = is_string($column) ? $record->$column : $column($record))
        <td>@if (is_array($cell))@include('admin.partials.badge', ['text' => $cell['badge']])@elseif ($loop->first && !$trash)<a href="{{ route('admin.resource.edit', [$key, $record->id]) }}"><strong>{{ $cell }}</strong></a>@else{{ \Illuminate\Support\Str::limit($cell, 80) }}@endif</td>
      @endforeach
      <td class="right">
        @if ($trash)
          @can($resource->permission . '.manage')<form method="post" action="{{ route('admin.resource.restore', [$key, $record->id]) }}">@csrf<button class="link">Restore</button></form>@endcan
        @else
          @if ($key === 'pages')<a href="{{ route('admin.sections.index', $record) }}">Sections</a>@endif
          <a href="{{ route('admin.resource.edit', [$key, $record->id]) }}">Edit</a>
        @endif
      </td>
    </tr>
  @empty
    <tr><td colspan="20" class="empty">{{ request()->query() ? 'Nothing matches.' : 'Nothing here yet.' }}</td></tr>
  @endforelse
  </tbody>
</table></div>
{{ $records->links() }}
@endsection
