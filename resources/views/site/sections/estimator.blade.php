    <section class="estimator section-pad" id="estimate">
      <div class="container estimator-grid">
        <div><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2><p>{{ fmt($c['text'] ?? '') }}</p>@if (!empty($c['fine_print']))<p class="fine-print">{{ fmt($c['fine_print']) }}</p>@endif</div>
        {{-- Without JavaScript this reloads the page with the answers, which the contact form picks up. --}}
        <form class="estimate-form" id="project-form" method="get" action="{{ url()->current() }}#contact">
          <div class="form-title"><span>{{ $c['form_title'] ?? '' }}</span><span>01 — 04</span></div>
          <label>What are you planning?<select name="project_category" required><option value="">Select project type</option>@foreach (\App\Models\Lead::CATEGORIES as $option)<option>{{ $option }}</option>@endforeach</select></label>
          <label>Which service do you need?<select name="service" required><option value="">Select a service</option>@foreach (\App\Models\Service::published()->orderBy('position')->pluck('name') as $option)<option>{{ $option }}</option>@endforeach</select></label>
          <div class="form-two"><label>Approx. area (sq. ft.)<input name="project_area" type="number" min="1" placeholder="e.g. 1200"></label><label>Project location<input name="project_location" maxlength="190" placeholder="City / Area"></label></div>
          <label>Tell us a little more<textarea name="message" rows="3" maxlength="3000" placeholder="Your requirements, timeline or budget range"></textarea></label>
          <button class="btn btn-dark" type="submit">{{ $c['button_label'] ?? 'Continue to contact' }} <span>↗</span></button>
          @if (!empty($c['hint']))<p class="form-hint">{{ $c['hint'] }}</p>@endif
        </form>
      </div>
    </section>
