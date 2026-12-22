@php($seo = $record->seo)
@php($path = $record->exists ? $record->publicPath() : '')
@php($texts = ['title' => ['Search title', 60], 'description' => ['Search description', 160]])
<section class="card" id="seo"><h2>Search engines and sharing</h2>
  <div class="serp" data-serp data-title="{{ ($record->title ?? $record->name) ? ($record->title ?? $record->name) . ' | ' . setting('site_name') : '' }}"><small>{{ parse_url(config('app.url'), PHP_URL_HOST) }}{{ $path }}</small><b></b><p></p></div>
  @foreach ($texts as $n => $info)
  <div class="field"><label for="seo_{{ $n }}">{{ $info[0] }} <span class="help" data-count="seo_{{ $n }}" data-max="{{ $info[1] }}"></span></label>
    @if ($n === 'title')<input id="seo_title" name="seo[title]" value="{{ old('seo.title', $seo->title ?? '') }}" maxlength="255">@else<textarea id="seo_description" name="seo[description]" rows="3" maxlength="500">{{ old('seo.description', $seo->description ?? '') }}</textarea>@endif
  </div>
  @endforeach
  <div class="two">
    <div class="field"><label for="seo_fk">Focus keyword (planning note)</label><input id="seo_fk" name="seo[focus_keyword]" value="{{ old('seo.focus_keyword', $seo->focus_keyword ?? '') }}"></div>
    <div class="field"><label for="seo_rk">Related keywords</label><input id="seo_rk" name="seo[related_keywords]" value="{{ old('seo.related_keywords', $seo->related_keywords ?? '') }}" maxlength="1000"></div>
  </div>
  <div class="bar">
    <label class="check"><input type="hidden" name="seo[is_indexable]" value="0"><input type="checkbox" name="seo[is_indexable]" value="1" @if (old('seo.is_indexable', $seo->is_indexable ?? true)) checked @endif> Show in search results</label>
    <label class="check"><input type="hidden" name="seo[is_followable]" value="0"><input type="checkbox" name="seo[is_followable]" value="1" @if (old('seo.is_followable', $seo->is_followable ?? true)) checked @endif> Follow links on this page</label>
  </div>
  <details @if (optional($seo)->og_title || optional($seo)->og_image || optional($seo)->canonical_url || $errors->has('seo.*')) open @endif><summary>Social sharing and advanced</summary>
    <div class="field"><label for="seo_ot">Sharing title</label><input id="seo_ot" name="seo[og_title]" value="{{ old('seo.og_title', $seo->og_title ?? '') }}"></div>
    <div class="field"><label for="seo_od">Sharing description</label><textarea id="seo_od" name="seo[og_description]" rows="2">{{ old('seo.og_description', $seo->og_description ?? '') }}</textarea></div>
    <div class="field"><label for="seo_oi">Sharing image</label>@include('admin.partials.input', ['type' => 'image', 'id' => 'seo_oi', 'name' => 'seo[og_image]', 'value' => old('seo.og_image', $seo->og_image ?? ''), 'field' => []])</div>
    <div class="field"><label for="seo_cu">Canonical address</label><input id="seo_cu" name="seo[canonical_url]" value="{{ old('seo.canonical_url', $seo->canonical_url ?? '') }}"><small class="help">Leave empty. Fill it only when this text is a copy of another page.</small></div>
    @if ($record instanceof \App\Models\Article)
    <div class="field"><label for="seo_st">Structured data type</label><select id="seo_st" name="seo[schema_type]">@foreach (['BlogPosting' => 'Blog post', 'Article' => 'Article'] as $v => $l)<option value="{{ $v }}" @if (old('seo.schema_type', $seo->schema_type ?? '') === $v) selected @endif>{{ $l }}</option>@endforeach</select></div>
    @endif
  </details>
</section>
