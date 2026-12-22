@component('mail::message')
# Thank you for your enquiry

We have received it and will contact you soon to talk about your project.

If it is urgent, call us:
@foreach (array_filter(array_map('trim', explode("\n", (string) setting('phones')))) as $phone)
- {{ $phone }}
@endforeach

{{ setting('site_name') }}
@endcomponent
