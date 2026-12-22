@foreach (['success', 'warning', 'error'] as $type)
  @if (session($type))<p class="flash {{ $type }}" role="status">{{ session($type) }}</p>@endif
@endforeach
@if ($errors->any())
  <div class="flash error" role="alert"><strong>Not saved. Please check:</strong><ul>@foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
