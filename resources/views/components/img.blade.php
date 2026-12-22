@props(['src', 'alt' => '', 'sizes' => '100vw', 'lazy' => true])
@php($media = $src && !\Illuminate\Support\Str::startsWith($src, 'http') ? \App\Models\Media::byPath($src) : null)
@if ($src)<img src="{{ media_url($src) }}" alt="{{ $alt }}"@if ($media && $media->variants) srcset="{{ $media->srcset() }}" sizes="{{ $sizes }}"@endif
@if ($media && $media->width) width="{{ $media->width }}" height="{{ $media->height }}"@endif
@if ($lazy) loading="lazy"@endif>@endif
