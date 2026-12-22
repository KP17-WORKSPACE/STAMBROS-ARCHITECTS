@can('media.view')
<dialog id="picker">
  <div class="head"><h2>Choose an image</h2><button class="btn ghost" type="button" data-close>Close</button></div>
  <div class="bar"><input type="search" placeholder="Search images" aria-label="Search images">@can('media.manage')<label class="btn">Upload<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden></label>@endcan</div>
  <p class="picker-msg" role="status"></p>
  <div class="grid" data-url="{{ route('admin.media.index') }}" data-upload="{{ route('admin.media.store') }}"></div>
  <button class="btn ghost" type="button" data-more hidden>Show more</button>
</dialog>
@endcan
