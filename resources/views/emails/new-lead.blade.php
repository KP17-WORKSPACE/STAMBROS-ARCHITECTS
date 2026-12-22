@component('mail::message')
# New website enquiry {{ $lead->reference }}

@component('mail::table')
| | |
|:--|:--|
@foreach (['Name' => $lead->name, 'Email' => $lead->email, 'Phone' => $lead->phone, 'Planning' => $lead->project_category, 'Service' => optional($lead->service)->name, 'Area (sq. ft.)' => $lead->project_area, 'Location' => $lead->project_location, 'Source' => optional($lead->source)->name] as $label => $value)
@if ($value)
| **{{ $label }}** | {{ str_replace(['|', "\n"], ' ', $value) }} |
@endif
@endforeach
@endcomponent

{!! nl2br(e($lead->message)) !!}

@component('mail::button', ['url' => route('admin.leads.show', $lead)])
Open the lead
@endcomponent
@endcomponent
