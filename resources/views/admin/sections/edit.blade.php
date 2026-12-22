@extends('admin.layout')
@section('title', $section->name)
@section('crumb')<a href="{{ $section->page->isHome() ? route('admin.home.edit') : route('admin.sections.index', $section->page) }}">{{ $section->page->isHome() ? 'Homepage' : $section->page->title }}</a>@endsection
@section('actions')<a class="btn ghost" target="_blank" href="{{ route('admin.preview', ['pages', $section->page_id]) }}">Preview saved draft</a>@endsection
@section('content')
@if ($section->draft_content !== null)<p class="flash warning">You are editing a draft that visitors cannot see yet.</p>@endif
@if (!empty($definition['note']))<p class="help">{{ $definition['note'] }}</p>@endif
<form method="post" action="{{ route('admin.sections.update', $section) }}" class="card" data-warn>@csrf @method('put')
  @foreach ($definition['fields'] as $name => $field)
    <div class="field @error($name) invalid @enderror">
      @if ($field[1] === 'repeater')
        <span class="label">{{ $field[0] }}</span>
        @include('admin.partials.repeater', ['name' => "content[$name]", 'rows' => old("content.$name", $content[$name] ?? []), 'fields' => $field['fields']])
      @else
        <label for="c_{{ $name }}">{{ $field[0] }}</label>
        @include('admin.partials.input', ['type' => $field[1], 'id' => 'c_' . $name, 'name' => "content[$name]", 'value' => old("content.$name", $content[$name] ?? ''), 'field' => []])
        @if ($field[1] === 'lines')<small class="help">New line = line break. *word* = accent style. **word** = bold.</small>@endif
      @endif
      @error($name)<small class="err">{{ $message }}</small>@enderror
    </div>
  @endforeach
  @can('pages.manage')<div class="bar"><button class="btn ghost" name="action" value="draft">Save draft</button><button class="btn" name="action" value="publish">Save and publish</button></div>@endcan
</form>
@can('pages.manage')
<div class="bar">
  @if ($section->draft_content !== null)<form method="post" action="{{ route('admin.sections.discard', $section) }}" data-confirm="Remove the draft and go back to the published text?">@csrf<button class="link">Remove draft</button></form>@endif
  @unless ($section->page->isHome())<form method="post" action="{{ route('admin.sections.destroy', $section) }}" data-confirm="Delete this section?">@csrf @method('delete')<button class="link danger">Delete section</button></form>@endunless
</div>
@endcan
@endsection
@push('scripts')<script src="{{ asset('vendor/ckeditor.js') }}"></script><script src="{{ asset_v('js/editor.js') }}"></script>@endpush
