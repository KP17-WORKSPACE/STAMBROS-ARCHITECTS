@php($testimonials = \App\Models\Testimonial::where('is_approved', true)->where('is_featured', true)->orderBy('position')->get())
@if ($testimonials->isNotEmpty())
    <section class="values section-pad">
      <div class="container">
        <div class="section-heading"><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2></div>
        <div class="values-grid">
          @foreach ($testimonials as $t)
          <article><h3>{{ $t->client_name }}</h3><p>“{{ $t->content }}”</p><span>{{ $t->client_designation }}</span></article>
          @endforeach
        </div>
      </div>
    </section>
@endif
