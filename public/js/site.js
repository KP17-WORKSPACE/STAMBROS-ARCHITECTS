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

// "Continue to contact": carry the planner answers into the contact form.
const planner = document.getElementById('project-form');
const contact = document.getElementById('contact-form');
if (planner && contact) {
  planner.addEventListener('submit', event => {
    event.preventDefault();
    for (const [name, value] of new FormData(planner).entries()) {
      const field = contact.elements[name];
      if (field && (name !== 'message' || String(value).trim())) field.value = value;
    }
    document.getElementById('contact').scrollIntoView();
    contact.elements.name.focus({ preventScroll: true });
  });
}
contact?.addEventListener('submit', () => {
  const button = contact.querySelector('button[type=submit]');
  setTimeout(() => { button.disabled = true; }, 0);
  setTimeout(() => { button.disabled = false; }, 8000);
});
if (contact?.querySelector('.form-msg')) document.getElementById('contact').scrollIntoView();
