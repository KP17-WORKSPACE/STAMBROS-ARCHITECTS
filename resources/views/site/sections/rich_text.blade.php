    <section class="section-pad">
      <div class="container prose">
        @if (!empty($c['heading']))<h2>{{ fmt($c['heading']) }}</h2>@endif
        {!! clean_html($c['body'] ?? '') !!}
      </div>
    </section>
