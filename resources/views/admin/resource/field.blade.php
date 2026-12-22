@php
    $n = $field['name'];
    $current = array_key_exists('value', $field) ? $field['value'] : ($record->exists || $field['type'] === 'relation' ? $record->$n : ($record->$n ?? $field['default'] ?? null));
    if ($field['type'] === 'relation') {
        $selected = array_map('strval', old() ? (array) old($n, []) : ($record->exists ? $current->modelKeys() : []));
    } elseif ($current instanceof \Carbon\CarbonInterface) {
        $current = $current->format($field['type'] === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i');
    }
    $value = $field['type'] === 'password' ? '' : old($n, $current);
@endphp
<div class="field @error($n) invalid @enderror">
  @if ($field['type'] === 'toggle')
    <label class="check"><input type="hidden" name="{{ $n }}" value="0"><input type="checkbox" name="{{ $n }}" value="1" @if ($value) checked @endif> {{ $field['label'] }}</label>
  @elseif ($field['type'] === 'repeater')
    <span class="label">{{ $field['label'] }}</span>
    @include('admin.partials.repeater', ['name' => $n, 'rows' => $value, 'fields' => $field['fields']])
  @elseif ($field['type'] === 'relation')
    <span class="label">{{ $field['label'] }}</span>
    <div class="options">@forelse ($field['options'] as $id => $label)<label class="check"><input type="checkbox" name="{{ $n }}[]" value="{{ $id }}" @if (in_array((string) $id, $selected, true)) checked @endif> {{ $label }}</label>@empty<span class="help">None yet.</span>@endforelse</div>
  @else
    <label for="f_{{ $n }}">{{ $field['label'] }}@if ($field['required']) <span class="req">required</span>@endif</label>
    @if ($field['type'] === 'select')
      <select id="f_{{ $n }}" name="{{ $n }}">@unless ($field['required'] && $record->exists)<option value="">Choose</option>@endunless @foreach ($field['options'] as $id => $label)<option value="{{ $id }}" @if ((string) $value === (string) $id) selected @endif>{{ $label }}</option>@endforeach</select>
    @else
      @include('admin.partials.input', ['type' => $field['type'], 'id' => 'f_' . $n, 'name' => $n])
    @endif
  @endif
  @if ($field['help'])<small class="help">{{ $field['help'] }}</small>@endif
  @error($n)<small class="err">{{ $message }}</small>@enderror
</div>
