const $ = (selector, root = document) => root.querySelector(selector);
const token = $('meta[name=csrf-token]')?.content;

document.addEventListener('click', event => {
  const target = event.target;
  const toggle = target.closest('[data-toggle]');
  if (toggle) $(toggle.dataset.toggle).classList.toggle('open');

  const repeater = target.closest('[data-repeater]');
  if (repeater) {
    const row = target.closest('.row');
    if (target.matches('[data-add]')) {
      const html = $('template', repeater).innerHTML.replaceAll('__i__', String(Date.now()));
      $('.rows', repeater).insertAdjacentHTML('beforeend', html);
      $('.rows', repeater).lastElementChild.querySelector('input,textarea')?.focus();
    }
    if (target.matches('[data-remove]')) row.remove();
    if (target.matches('[data-up]') && row.previousElementSibling) row.parentNode.insertBefore(row, row.previousElementSibling);
    if (target.matches('[data-add],[data-remove],[data-up]')) dirty = true;
  }

  const image = target.closest('[data-image]');
  if (image && target.matches('[data-pick]')) openPicker(item => setImage(image, item.path, item.thumb));
  if (image && target.matches('[data-clear]')) setImage(image, '', '');
});

function setImage(field, path, url) {
  $('input', field).value = path;
  $('img', field).hidden = !path;
  if (url) $('img', field).src = url;
  dirty = true;
}

document.addEventListener('submit', event => {
  const message = event.target.dataset.confirm;
  const bulkDelete = event.target.matches('[data-bulk]') && $('[name=action]', event.target)?.value === 'delete';
  if ((message || bulkDelete) && !confirm(message || 'Delete the selected leads?')) event.preventDefault();
});

// Warn before leaving a form with unsaved changes.
let dirty = false;
document.querySelectorAll('form[data-warn]').forEach(form => {
  form.addEventListener('input', () => { dirty = true; });
  form.addEventListener('submit', () => { dirty = false; });
});
window.addEventListener('beforeunload', event => {
  if (dirty && $('form[data-warn]')) event.preventDefault();
});

// Image library dialog, shared by image fields and the text editor.
const picker = $('#picker');
let onPick = null;
let nextUrl = null;
function openPicker(callback) {
  if (!picker) return;
  onPick = callback;
  picker.showModal();
  loadImages();
}
async function loadImages(more = false) {
  const grid = $('.grid', picker);
  const url = more ? nextUrl : `${grid.dataset.url}?q=${encodeURIComponent($('input[type=search]', picker).value)}`;
  const response = await fetch(url, { headers: { Accept: 'application/json' } });
  if (!response.ok) { $('.picker-msg', picker).textContent = 'The images could not be loaded. Reload the page.'; return; }
  const data = await response.json();
  if (!more) grid.replaceChildren();
  $('.picker-msg', picker).textContent = grid.children.length || data.items.length ? '' : 'No images found. Upload one.';
  data.items.forEach(item => grid.append(imageButton(item)));
  nextUrl = data.next;
  $('[data-more]', picker).hidden = !nextUrl;
}
function imageButton(item) {
  const button = document.createElement('button');
  button.type = 'button';
  const img = document.createElement('img');
  img.src = item.thumb;
  img.alt = item.alt || '';
  button.append(img, item.name);
  button.addEventListener('click', () => { picker.close(); onPick?.(item); });
  return button;
}
async function uploadImages(files) {
  const body = new FormData();
  [...files].forEach(file => body.append('files[]', file));
  const url = $('.grid', picker).dataset.upload;
  const response = await fetch(url, { method: 'POST', body, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token } });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || 'The upload failed. The file may be too large.');
  return data.items;
}
if (picker) {
  $('[data-close]', picker).addEventListener('click', () => picker.close());
  $('[data-more]', picker).addEventListener('click', () => loadImages(true));
  let timer;
  $('input[type=search]', picker).addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(loadImages, 250); });
  $('input[type=file]', picker)?.addEventListener('change', async event => {
    const message = $('.picker-msg', picker);
    message.textContent = 'Uploading…';
    try { await uploadImages(event.target.files); await loadImages(); } catch (error) { message.textContent = error.message; }
    event.target.value = '';
  });
}

// Live search-result preview and length hints.
const serp = $('[data-serp]');
if (serp) {
  const refresh = () => {
    $('b', serp).textContent = $('#seo_title').value || serp.dataset.title || 'Search title';
    $('p', serp).textContent = $('#seo_description').value || 'Add a search description.';
    document.querySelectorAll('[data-count]').forEach(hint => {
      const length = document.getElementById(hint.dataset.count).value.length;
      hint.textContent = `${length} characters, about ${hint.dataset.max} fit` + (length > hint.dataset.max ? ' (may be cut off)' : '');
    });
  };
  ['#seo_title', '#seo_description'].forEach(id => $(id).addEventListener('input', refresh));
  refresh();
}

// Lead list: select all, and show only the choice that belongs to the action.
const bulk = $('[data-bulk]');
if (bulk) {
  $('[data-all]', bulk)?.addEventListener('change', event => bulk.querySelectorAll('[name="ids[]"]').forEach(box => { box.checked = event.target.checked; }));
  const action = $('[name=action]', bulk);
  const show = () => bulk.querySelectorAll('[data-for]').forEach(select => {
    select.hidden = select.dataset.for !== action.value;
    select.disabled = select.hidden;
  });
  if (action) { action.addEventListener('change', show); show(); }
}

// Pipeline: drag a card to another stage.
const board = $('[data-board]');
if (board) {
  let card = null;
  board.addEventListener('dragstart', event => { card = event.target.closest('article'); event.dataTransfer.setData('text/plain', ''); });
  board.querySelectorAll('section').forEach(column => {
    column.addEventListener('dragover', event => { event.preventDefault(); column.classList.add('over'); });
    column.addEventListener('dragleave', () => column.classList.remove('over'));
    column.addEventListener('drop', async event => {
      event.preventDefault();
      column.classList.remove('over');
      const from = card?.closest('section');
      if (!card || from === column) return;
      const moved = card;
      let reason = '';
      if (column.dataset.status === 'lost') {
        reason = prompt('Why was this lead lost?');
        if (!reason) return;
      }
      const response = await fetch(moved.dataset.url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify({ status: column.dataset.status, reason }),
      });
      if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        alert(Object.values(data.errors || {}).flat()[0] || 'The stage was not changed. Reload the page.');
        return;
      }
      $('h2', column).after(moved);
      [[from, -1], [column, 1]].forEach(([section, step]) => { const total = $('h2 span', section); total.textContent = Number(total.textContent) + step; });
    });
  });
}
