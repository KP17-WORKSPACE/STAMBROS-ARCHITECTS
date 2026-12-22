@extends('admin.layout')
@section('title', 'Settings')
@section('content')
<form method="post" action="{{ route('admin.settings.update') }}" class="stack" data-warn>@csrf @method('put')
  @foreach ($groups as $title => $fields)
  <section class="card"><h2>{{ $title }}</h2>
    @foreach ($fields as $name => $field)
      @php($value = old($name, setting($name)))
      <div class="field @error($name) invalid @enderror">
      @if ($field[1] === 'toggle')<label class="check"><input type="checkbox" name="{{ $name }}" value="1" @if ($value === '1' || $value === true) checked @endif> {{ $field[0] }}</label>
      @else<label for="s_{{ $name }}">{{ $field[0] }}</label>@include('admin.partials.input', ['type' => $field[1], 'id' => 's_' . $name, 'field' => ['rows' => 3]])@endif
      @if (!empty($field[3]))<small class="help">{{ $field[3] }}</small>@endif
      @error($name)<small class="err">{{ $message }}</small>@enderror
      </div>
    @endforeach
  </section>
  @endforeach
  <button class="btn">Save settings</button>
</form>
@endsection
