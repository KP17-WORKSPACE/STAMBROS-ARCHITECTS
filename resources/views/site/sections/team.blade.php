@php($members = \App\Models\TeamMember::where('is_active', true)->whereNotNull('photo')->orderBy('position')->get())
    <section class="team section-pad" id="team">
      <div class="container team-grid">
        <div class="team-photo"><x-img :src="$c['image'] ?? ''" :alt="$c['image_alt'] ?? ''" sizes="(max-width:760px) 100vw, 640px"/>@if (!empty($c['caption']))<span>{{ $c['caption'] }}</span>@endif</div>
        <div class="team-copy"><p class="eyebrow">{{ $c['eyebrow'] ?? '' }}</p><h2>{{ fmt($c['heading'] ?? '') }}</h2><p>{{ fmt($c['text'] ?? '') }}</p>@if (!empty($c['text2']))<p>{{ fmt($c['text2']) }}</p>@endif @if (!empty($c['link_label']))<a class="text-link" href="{{ site_link($c['link_url'] ?? '') }}">{{ $c['link_label'] }} <span>↗</span></a>@endif</div>
      </div>
      @if ($members->isNotEmpty())
      <div class="container project-row">
        @foreach ($members as $member)
        <div class="project-card"><x-img :src="$member->photo" :alt="$member->name" sizes="400px"/><span class="project-overlay"><small>{{ $member->designation }}</small><strong>{{ $member->name }}</strong></span></div>
        @endforeach
      </div>
      @endif
    </section>
