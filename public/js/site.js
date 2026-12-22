const menuButton = document.querySelector('.menu-toggle');
const nav = document.querySelector('.main-nav');
menuButton?.addEventListener('click', () => {
  const open = nav.classList.toggle('open');
  menuButton.setAttribute('aria-expanded', String(open));
  menuButton.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
});
nav?.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
  nav.classList.remove('open');
  menuButton?.setAttribute('aria-expanded', 'false');
}));

// Enquiry forms: send in the background, so the page does not reload or move.
// Without JavaScript the forms still work as ordinary forms.
document.querySelectorAll('form[data-enquiry]').forEach(form => {
  const button = form.querySelector('button[type=submit]');
  const label = button.innerHTML;
  let state = '';

  const show = (next, html) => {
    state = next;
    button.classList.toggle('is-sending', next === 'sending');
    button.classList.toggle('is-sent', next === 'sent');
    button.disabled = next !== '';
    button.innerHTML = html;
  };
  const message = (text, type) => {
    form.querySelectorAll('.form-msg').forEach(node => node.remove());
    if (!text) return;
    const node = document.createElement('p');
    node.className = `form-msg after ${type}`;
    node.setAttribute('role', type === 'bad' ? 'alert' : 'status');
    node.textContent = text;
    button.after(node);
  };

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (state) return;
    const body = new FormData(form);
    message('');
    show('sending', '<i class="btn-loader" aria-hidden="true"></i>Sending…');
    let error = 'Your enquiry was not sent. Check your internet connection and try again.';
    try {
      const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
      const data = await response.json().catch(() => ({}));
      if (response.ok && data.message) {
        form.reset();
        show('sent', 'Sent ✓');
        message(data.message, 'ok');
        return;
      }
      error = {
        419: 'This page was open for too long. Reload it and send again.',
        422: Object.values(data.errors || {}).flat()[0],
        429: 'Too many attempts. Please wait a minute and try again.',
      }[response.status] || 'Something went wrong. Please try again, or call us.';
    } catch (e) { /* No connection: keep the message above. */ }
    show('', label);
    message(error, 'bad');
  });

  // Typing again after "Sent" makes the form ready for another enquiry.
  form.addEventListener('input', () => {
    if (state === 'sent') { show('', label); message(''); }
  });
});
