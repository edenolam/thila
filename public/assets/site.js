const toggle = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#navigation');
if (toggle && navigation) {
  toggle.hidden = false;
  document.documentElement.classList.add('js');
  function closeMenu() { toggle.setAttribute('aria-expanded', 'false'); navigation.classList.remove('open'); }
  toggle.addEventListener('click', () => { const open = toggle.getAttribute('aria-expanded') !== 'true'; toggle.setAttribute('aria-expanded', String(open)); navigation.classList.toggle('open', open); });
  navigation.addEventListener('click', event => { if (event.target.closest('a')) closeMenu(); });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && navigation.classList.contains('open')) { closeMenu(); toggle.focus(); } });
}
if (location.hash === '#contact' && document.querySelector('.contact-form .flash, .contact-form ul')) document.querySelector('#contact').scrollIntoView();

// L’entrée par public reste un simple ancrage et fonctionne sans JavaScript.
document.querySelectorAll('[data-contact-audience]').forEach(link => {
  link.addEventListener('click', () => {
    const message = document.querySelector('#contact_message');
    if (message && !message.value.trim()) message.value = `Bonjour, je vous contacte au sujet de l’offre « ${link.dataset.contactAudience} ».\n\n`;
  });
});
const contactFeedback = document.querySelector('.contact-form [role="alert"], .contact-form [role="status"]');
if (location.hash === '#contact' && contactFeedback) {
  contactFeedback.setAttribute('tabindex', '-1');
  contactFeedback.focus({preventScroll: true});
}
