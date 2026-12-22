@extends('admin.layout')
@section('title', $lead->exists ? 'Edit ' . $lead->name : 'Add lead')
@section('crumb')<a href="{{ route('admin.leads.index') }}">Leads</a>@endsection
@section('content')
<form method="post" action="{{ $lead->exists ? route('admin.leads.update', $lead) : route('admin.leads.store') }}" class="card" data-warn>@csrf @if ($lead->exists) @method('put') @endif
<div class="two">
@php($fields = ['name' => ['Name', null], 'email' => ['Email', null], 'phone' => ['Phone', null], 'whatsapp' => ['WhatsApp, if different', null], 'service_id' => ['Service', $services], 'project_category' => ['Planning', array_combine(\App\Models\Lead::CATEGORIES, \App\Models\Lead::CATEGORIES)], 'project_location' => ['Project location', null], 'project_area' => ['Area (sq. ft.)', null], 'budget' => ['Budget', null], 'timeline' => ['Timeline', null], 'priority' => ['Priority', \App\Models\Lead::PRIORITIES], 'lead_source_id' => ['Source', $sources]] + ($lead->exists ? [] : ['assigned_to' => ['Assigned to', $users]]))
@foreach ($fields as $name => $field)
  <div class="field @error($name) invalid @enderror"><label for="l_{{ $name }}">{{ $field[0] }}</label>
  @if ($field[1] !== null)<select id="l_{{ $name }}" name="{{ $name }}">@if ($name !== 'priority')<option value="">Choose</option>@endif @foreach ($field[1] as $v => $l)<option value="{{ $v }}" @if ((string) old($name, $lead->$name) === (string) $v) selected @endif>{{ $l }}</option>@endforeach</select>
  @else<input id="l_{{ $name }}" name="{{ $name }}" value="{{ old($name, $lead->$name) }}">@endif
  @error($name)<small class="err">{{ $message }}</small>@enderror</div>
@endforeach
</div>
<div class="field"><label for="l_message">Message</label><textarea id="l_message" name="message" rows="5">{{ old('message', $lead->message) }}</textarea></div>
<button class="btn">Save</button>
</form>
@endsection
