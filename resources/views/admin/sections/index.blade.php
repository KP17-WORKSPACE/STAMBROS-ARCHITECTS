@extends('admin.layout')
@section('title', $page->isHome() ? 'Homepage' : 'Sections of ' . $page->title)
@section('crumb')@if (!$page->isHome())<a href="{{ route('admin.resource.edit', ['pages', $page->id]) }}">{{ $page->title }}</a>@endif @endsection
@php($pending = $sections->whereNotNull('draft_content')->count())
@section('actions')
  <a class="btn ghost" target="_blank" href="{{ route('admin.preview', ['pages', $page->id]) }}">Preview</a>
  @if ($pending) @can('pages.manage')<form method="post" action="{{ route('admin.sections.publish', $page) }}">@csrf<button class="btn">Publish {{ $pending }} {{ $pending === 1 ? 'change' : 'changes' }}</button></form>@endcan @endif
@endsection
@section('content')
<div class="table"><table>
  <thead><tr><th>Section</th><th>Shown</th><th>Changes</th><th></th></tr></thead>
  <tbody>
  @forelse ($sections as $section)
    <tr><td><a href="{{ route('admin.sections.edit', $section) }}"><strong>{{ $section->name }}</strong></a></td>
      <td>@include('admin.partials.badge', ['text' => $section->is_visible ? 'Yes' : 'No'])</td>
      <td>@if ($section->draft_content !== null)@include('admin.partials.badge', ['text' => 'Unpublished draft'])@endif</td>
      <td class="right">
        @can('pages.manage')
        <form method="post" action="{{ route('admin.sections.move', $section) }}">@csrf<button class="link" name="direction" value="up" @if ($loop->first) disabled @endif>Up</button> <button class="link" name="direction" value="down" @if ($loop->last) disabled @endif>Down</button></form>
        <form method="post" action="{{ route('admin.sections.toggle', $section) }}">@csrf<button class="link">{{ $section->is_visible ? 'Hide' : 'Show' }}</button></form>
        @endcan
        <a href="{{ route('admin.sections.edit', $section) }}">Edit</a></td></tr>
  @empty<tr><td colspan="4" class="empty">No sections yet. Add the first one below.</td></tr>
  @endforelse
  </tbody></table></div>
<p class="help">Showing, hiding and reordering take effect at once. Text and image changes wait until you publish them.</p>
@can('pages.manage')
<form class="bar" method="post" action="{{ route('admin.sections.store', $page) }}">@csrf<select name="type" aria-label="Section type">@foreach (config('sections') as $type => $definition)<option value="{{ $type }}">{{ $definition['label'] }}</option>@endforeach</select><button class="btn ghost">Add section</button></form>
@endcan
@if ($page->isHome())
<form method="post" action="{{ route('admin.home.seo') }}" class="stack">@csrf @method('put')
  @include('admin.resource.seo', ['record' => $page])
  @can('pages.manage')<button class="btn">Save search settings</button>@endcan
</form>
@endif
@include('admin.partials.checklist')
@endsection
