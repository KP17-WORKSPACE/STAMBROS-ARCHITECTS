@extends('admin.layout')
@section('title', 'Media library')
@section('content')
@can('media.manage')
<section class="card"><form class="bar" method="post" enctype="multipart/form-data" action="{{ route('admin.media.store') }}">@csrf<input type="file" name="files[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required aria-label="Images"><select name="folder_id" aria-label="Folder"><option value="">No folder</option>@foreach ($folders as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select><button class="btn">Upload</button></form>
<form class="bar" method="post" action="{{ route('admin.media.folder') }}">@csrf<input name="name" required maxlength="100" placeholder="New folder name" aria-label="New folder name"><button class="btn ghost">Add folder</button></form></section>
@endcan
<form class="bar filters" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search" aria-label="Search"><select name="folder" aria-label="Folder"><option value="">Any folder</option>@foreach ($folders as $id => $name)<option value="{{ $id }}" @if ((string) request('folder') === (string) $id) selected @endif>{{ $name }}</option>@endforeach</select><button class="btn ghost">Filter</button></form>
@if ($media->isEmpty())<p class="empty">No images yet.</p>@endif
<div class="grid big">@foreach ($media as $item)
  <details class="card"><summary><img src="{{ $item->thumbUrl() }}" alt="{{ $item->alt }}" loading="lazy"><small>{{ $item->original_name }}</small>@if (!$item->alt)@include('admin.partials.badge', ['text' => 'No alt text'])@endif</summary>
    <p class="help">{{ $item->width }} × {{ $item->height }}, {{ number_format($item->size / 1024) }} KB</p>
    @can('media.manage')
    <form method="post" action="{{ route('admin.media.update', $item) }}">@csrf @method('put')
      @foreach (['title' => 'Title', 'alt' => 'Alt text', 'caption' => 'Caption'] as $f => $l)<div class="field"><label for="m{{ $item->id }}{{ $f }}">{{ $l }}</label><input id="m{{ $item->id }}{{ $f }}" name="{{ $f }}" value="{{ $item->$f }}"></div>@endforeach
      <div class="field"><label for="m{{ $item->id }}folder">Folder</label><select id="m{{ $item->id }}folder" name="folder_id"><option value="">No folder</option>@foreach ($folders as $id => $name)<option value="{{ $id }}" @if ($item->folder_id === $id) selected @endif>{{ $name }}</option>@endforeach</select></div><button class="btn ghost">Save</button></form>
    <form method="post" action="{{ route('admin.media.destroy', $item) }}" data-confirm="Delete this image? It cannot be restored.">@csrf @method('delete')<button class="link danger">Delete</button></form>
    @endcan
  </details>@endforeach</div>
{{ $media->links() }}
@endsection
