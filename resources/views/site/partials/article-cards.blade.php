        <div class="card-list">
          @foreach ($articles as $item)
          <article><a href="{{ url($item->publicPath()) }}">
            <div class="card-photo"><x-img :src="$item->featured_image" :alt="$item->image_alt ?: $item->title" sizes="(max-width:600px) 100vw, 400px"/></div>
            <small>{{ $item->published_at ? $item->published_at->format('j F Y') : '' }} · {{ $item->reading_minutes }} min read</small>
            <h3>{{ $item->title }}</h3><p>{{ $item->excerpt }}</p></a></article>
          @endforeach
        </div>
