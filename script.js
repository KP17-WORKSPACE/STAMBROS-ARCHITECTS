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
document.getElementById('year').textContent = new Date().getFullYear();

function prepareEmail(form, subject) {
  const data = new FormData(form);
  const lines = [];
  for (const [key, value] of data.entries()) {
    if (String(value).trim()) lines.push(`${key}: ${value}`);
  }
  const body = encodeURIComponent(lines.join('\n'));
  // Replace this address with the verified Stambros business email before launch.
  window.location.href = `mailto:REPLACE_WITH_OFFICIAL_EMAIL?subject=${encodeURIComponent(subject)}&body=${body}`;
}
document.getElementById('project-form')?.addEventListener('submit', event => {
  event.preventDefault();
  if (!event.currentTarget.reportValidity()) return;
  prepareEmail(event.currentTarget, 'Project enquiry — Stambros Architects');
});
document.getElementById('contact-form')?.addEventListener('submit', event => {
  event.preventDefault();
  if (!event.currentTarget.reportValidity()) return;
  prepareEmail(event.currentTarget, 'Website enquiry — Stambros Architects');
});
