{{-- $name (HTML name), $rows, $fields [key => [label, type]] --}}
@php($rows = is_array($rows) || $rows instanceof \Illuminate\Support\Collection ? $rows : [])
<div class="repeater" data-repeater="{{ $name }}">
  <div class="rows">
    @foreach ($rows as $i => $row)
      @include('admin.partials.repeater-row', ['i' => $i])
    @endforeach
  </div>
  <template>@include('admin.partials.repeater-row', ['i' => '__i__', 'row' => []])</template>
  <button class="btn ghost" type="button" data-add>Add</button>
</div>
