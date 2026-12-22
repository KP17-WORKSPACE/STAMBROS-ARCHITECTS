<div class="row">
  @foreach ($fields as $key => $sub)
    @php($inputId = \Illuminate\Support\Str::slug($name . '-' . $key, '_') . '_' . $i)
    <div class="field"><label for="{{ $inputId }}">{{ $sub[0] }}</label>@include('admin.partials.input', ['type' => $sub[1], 'id' => $inputId, 'name' => $name . '[' . $i . '][' . $key . ']', 'value' => $row[$key] ?? '', 'field' => ['rows' => 2]])</div>
  @endforeach
  <div class="bar"><button class="link" type="button" data-up>Move up</button><button class="link danger" type="button" data-remove>Remove</button></div>
</div>
