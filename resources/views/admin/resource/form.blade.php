@extends('admin.layout')
@php($canManage = auth()->user()->can($resource->permission . '.manage'))
@section('title', $record->exists ? ($record->title ?? $record->name ?? $record->label ?? $resource->label) : 'Add ' . strtolower($resource->label))
@section('crumb')<a href="{{ route('admin.resource.index', $key) }}">{{ $resource->plural }}</a>@endsection
@section('actions')
  @if ($record->exists)
    @if ($key === 'pages')<a class="btn ghost" href="{{ route('admin.sections.index', $record) }}">Edit sections</a>@endif
    @if (in_array($key, ['pages', 'services', 'portfolio', 'articles'], true))<a class="btn ghost" target="_blank" href="{{ route('admin.preview', [$key, $record->id]) }}">Preview</a>@endif
    @if (method_exists($record, 'publicPath') && $record->hasPublicPage())<a class="btn ghost" target="_blank" href="{{ url($record->publicPath()) }}">View on website</a>@endif
  @endif
@endsection
@section('content')
<form method="post" action="{{ $record->exists ? route('admin.resource.update', [$key, $record->id]) : route('admin.resource.store', $key) }}" class="split" data-warn>
  @csrf
  @if ($record->exists) @method('put') @endif
  <div>
    @foreach ($groups as $title => $fields)
      @continue($title === 'Publishing')
      <section class="card"><h2>{{ $title }}</h2>@foreach ($fields as $field)@include('admin.resource.field')@endforeach</section>
    @endforeach
    @if ($resource->hasSeo())@include('admin.resource.seo')@endif
  </div>
  <div class="aside">
    <section class="card">
      <h2>{{ $resource->isPublishable() ? 'Publishing' : 'Save' }}</h2>
      @foreach ($groups['Publishing'] ?? [] as $field)@include('admin.resource.field')@endforeach
      @if ($canManage)<button class="btn wide">Save</button>@else<p class="help">You can view this but not change it.</p>@endif
    </section>
    @include('admin.partials.checklist')
  </div>
</form>
@if ($record->exists && in_array($key, ['clients', 'projects'], true))
  @include('admin.partials.documents', ['type' => $key, 'owner' => $record, 'canManage' => $canManage])
@endif
@if ($record->exists && $canManage)
<form method="post" action="{{ route('admin.resource.destroy', [$key, $record->id]) }}" data-confirm="Delete this {{ strtolower($resource->label) }}?">@csrf @method('delete')<button class="link danger">Delete</button></form>
@endif
@endsection
@push('scripts')<script src="{{ asset('vendor/ckeditor.js') }}"></script><script src="{{ asset_v('js/editor.js') }}"></script>@endpush
