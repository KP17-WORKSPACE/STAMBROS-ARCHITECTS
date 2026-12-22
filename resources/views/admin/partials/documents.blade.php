<section class="card" id="documents"><h2>Files</h2>
  @if ($owner->documents->isNotEmpty())
  <ul class="list">@foreach ($owner->documents as $document)<li><a href="{{ route('admin.documents.show', $document) }}">{{ $document->original_name }}</a> <small>{{ \App\Http\Controllers\Admin\DocumentController::CATEGORIES[$document->category] ?? '' }}, {{ number_format($document->size / 1024) }} KB, {{ $document->created_at->format('j M Y') }}</small>@if ($canManage)<form method="post" action="{{ route('admin.documents.destroy', $document) }}" data-confirm="Delete this file? It cannot be restored.">@csrf @method('delete')<button class="link danger">Delete</button></form>@endif</li>@endforeach</ul>
  @else<p class="help">No files yet. Files here are private.</p>@endif
  @if ($canManage)
  <form class="bar" method="post" enctype="multipart/form-data" action="{{ route('admin.documents.store', [$type, $owner->id]) }}">@csrf
    <select name="category" aria-label="Kind of file">@foreach (\App\Http\Controllers\Admin\DocumentController::CATEGORIES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
    <input type="file" name="files[]" multiple required aria-label="Files"><button class="btn ghost">Add files</button></form>
  @endif
</section>
