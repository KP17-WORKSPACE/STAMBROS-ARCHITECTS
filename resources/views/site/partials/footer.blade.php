  <footer class="site-footer"><div class="container footer-inner"><span>© <span id="year">{{ date('Y') }}</span> {{ setting('footer_copyright') }}</span><div>@foreach (\App\Models\MenuItem::forLocation('footer') as $item)<a href="{{ site_link($item['url']) }}">{{ $item['label'] }}</a>@endforeach</div><span>{{ setting('footer_tagline') }}</span></div></footer>
  @if (setting('whatsapp_number'))
  <a class="whatsapp-float" href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp_number')) }}" aria-label="Contact {{ setting('site_name') }} on WhatsApp" rel="noopener noreferrer" target="_blank">↗</a>
  @endif
