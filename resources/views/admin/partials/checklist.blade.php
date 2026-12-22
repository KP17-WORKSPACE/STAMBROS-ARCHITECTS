@if ($checklist)
<section class="card"><h2>Search checklist</h2>
  <ul class="checks">@foreach ($checklist as $item)<li class="{{ $item['ok'] ? 'ok' : ($item['critical'] ? 'bad' : 'warn') }}">{{ $item['ok'] ? '' : 'Missing: ' }}{{ $item['label'] }}</li>@endforeach</ul>
  <p class="help">Good practice, not a ranking guarantee.</p>
</section>
@endif
