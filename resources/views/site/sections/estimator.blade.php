{{-- After an error, give back only what was typed into this form. --}}
@php($value = function ($name) { return old('form') === 'project' && is_string(old($name)) ? old($name) : ''; })
    <section class="estimator section-pad" id="estimate">
      <div class="container estimator-grid">
        <div><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2><p>{{ fmt($c['text'] ?? '') }}</p>@if (!empty($c['fine_print']))<p class="fine-print">{{ fmt($c['fine_print']) }}</p>@endif</div>
        <form class="estimate-form" id="project-form" method="post" action="{{ route('enquiry.store') }}" data-enquiry>
          <div class="form-title"><span>{{ $c['form_title'] ?? '' }}</span><span>01 — 04</span></div>
          @include('site.partials.form-guard', ['form' => 'project'])
          <label>What are you planning?<select name="project_category" required><option value="">Select project type</option>@foreach (\App\Models\Lead::CATEGORIES as $option)<option @if ($value('project_category') === $option) selected @endif>{{ $option }}</option>@endforeach</select></label>
          <label>Which service do you need?<select name="service" required><option value="">Select a service</option>@foreach (\App\Models\Service::published()->orderBy('position')->pluck('name') as $option)<option @if ($value('service') === $option) selected @endif>{{ $option }}</option>@endforeach</select></label>
          <div class="form-two"><label>Approx. area (sq. ft.)<input name="project_area" type="number" min="1" placeholder="e.g. 1200" value="{{ $value('project_area') }}"></label><label>Project location<input name="project_location" maxlength="190" placeholder="City / Area" value="{{ $value('project_location') }}"></label></div>
          <label>Your name<input name="name" required maxlength="120" autocomplete="name" placeholder="Full name" value="{{ $value('name') }}"></label>
          <div class="form-two"><label>Email address<input name="email" type="email" required maxlength="190" autocomplete="email" placeholder="you@example.com" value="{{ $value('email') }}"></label><label>Phone number<input name="phone" type="tel" maxlength="25" autocomplete="tel" placeholder="+91" value="{{ $value('phone') }}"></label></div>
          <label>Tell us a little more<textarea name="message" rows="3" maxlength="3000" placeholder="Your requirements, timeline or budget range">{{ $value('message') }}</textarea></label>
          <button class="btn btn-dark" type="submit">{{ $c['button_label'] ?? 'Send project enquiry' }} <span>↗</span></button>
          @if (!empty($c['hint']))<p class="form-hint">{{ $c['hint'] }}</p>@endif
        </form>
      </div>
    </section>
