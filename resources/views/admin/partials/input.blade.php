{{-- One form control. $type, $id, $name (HTML name), $value, $field (extras) --}}
@switch($type)
  @case('textarea') @case('lines')
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $field['rows'] ?? ($type === 'lines' ? 2 : 4) }}">{{ $value }}</textarea>
    @break
  @case('richtext')
    <textarea id="{{ $id }}" name="{{ $name }}" rows="12" data-editor>{{ $value }}</textarea>
    @break
  @case('image')
    <div class="image-field" data-image>
      <img src="{{ media_url($value) }}" alt="" @if (!$value) hidden @endif>
      <div><input id="{{ $id }}" name="{{ $name }}" value="{{ $value }}" placeholder="Choose an image"><div class="bar"><button class="btn ghost" type="button" data-pick>Choose image</button><button class="link" type="button" data-clear>Remove</button></div></div>
    </div>
    @break
  @default
    <input id="{{ $id }}" name="{{ $name }}" type="{{ ['number' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'password' => 'password'][$type] ?? 'text' }}" value="{{ $value }}" @if ($type === 'number') step="any" min="0" @endif @if ($type === 'password') autocomplete="new-password" @endif>
@endswitch
