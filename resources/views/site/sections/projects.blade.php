@php($projects = \App\Models\PortfolioProject::published()->where('is_featured', true)->orderBy('position')->limit(5)->get())
@php($card = ['fallback' => $c['card_url'] ?? '#contact', 'action' => $c['card_action'] ?? 'Explore project ↗'])
    <section class="projects section-pad" id="projects">
      <div class="container">
        <div class="section-heading split-heading">
          <div><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2></div>
          <div class="project-intro"><p>{{ fmt($c['text'] ?? '') }}</p>@if (!empty($c['link_label']))<a class="text-link" href="{{ site_link($c['link_url'] ?? '') }}">{{ $c['link_label'] }} <span>↗</span></a>@endif</div>
        </div>
        @if ($projects->isNotEmpty())
        <div class="project-feature">
          @foreach ($projects->take(2) as $project)
            @include('site.partials.project-card', $card + ['class' => $loop->first ? 'project-large' : 'project-tall'])
          @endforeach
        </div>
        @endif
        @if ($projects->count() > 2)
        <div class="project-row">
          @foreach ($projects->slice(2) as $project)
            @include('site.partials.project-card', $card)
          @endforeach
        </div>
        @endif
        @if (!empty($c['note']))
        <p class="portfolio-note">{{ $c['note'] }}</p>
        @endif
      </div>
    </section>
