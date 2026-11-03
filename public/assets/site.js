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

// Filtrer les articles sur place, tout en conservant les liens sans JavaScript.
const blogList = document.querySelector('.blog-list');
if (blogList && window.fetch && window.AbortController) {
  const results = blogList.querySelector('#blog-results');
  const feedback = blogList.querySelector('.blog-feedback');
  let pendingRequest;
  history.scrollRestoration = 'manual';

  async function loadArticles(url, pushHistory) {
    pendingRequest?.abort();
    const request = new AbortController();
    pendingRequest = request;
    // Conserver la hauteur évite que le navigateur remonte quand il y a moins de cartes.
    results.style.minHeight = `${results.getBoundingClientRect().height}px`;
    results.setAttribute('aria-busy', 'true');
    feedback.classList.remove('is-error');
    feedback.textContent = '';

    try {
      const response = await fetch(url, {signal: request.signal});
      if (!response.ok) throw new Error('Blog unavailable');
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const nextResults = page.querySelector('#blog-results');
      const nextFilters = page.querySelector('.blog-list .filters');
      if (!nextResults || !nextFilters) throw new Error('Invalid blog response');
      if (request.signal.aborted) return;

      const restoreFocus = results.contains(document.activeElement);
      results.replaceChildren(...nextResults.childNodes);
      blogList.querySelectorAll('.filters a').forEach(link => {
        const active = Array.from(nextFilters.querySelectorAll('a')).some(next =>
          next.href === link.href && next.hasAttribute('aria-current'));
        if (active) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
      });
      if (pushHistory) history.pushState(null, '', url);
      document.title = page.title;
      for (const selector of ['link[rel="canonical"]', 'meta[property="og:url"]', 'meta[property="og:title"]', 'meta[property="og:description"]', 'meta[name="description"]', 'meta[name="twitter:title"]', 'meta[name="twitter:description"]']) {
        const current = document.querySelector(selector);
        const next = page.querySelector(selector);
        const attribute = selector.startsWith('link') ? 'href' : 'content';
        if (current && next) current.setAttribute(attribute, next.getAttribute(attribute));
      }
      if (restoreFocus) results.focus({preventScroll: true});
      const count = results.querySelectorAll('.article-card').length;
      feedback.textContent = count ? `${count} article${count > 1 ? 's' : ''} affiché${count > 1 ? 's' : ''}.` : 'Aucun article dans cette catégorie.';
    } catch (error) {
      if (error.name !== 'AbortError') {
        feedback.classList.add('is-error');
        feedback.textContent = 'Impossible de charger les articles. Merci de réessayer.';
      }
    } finally {
      if (pendingRequest === request) {
        results.removeAttribute('aria-busy');
        pendingRequest = null;
      }
    }
  }

  blogList.addEventListener('click', event => {
    const link = event.target.closest('.filters a, .pagination a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (link.href !== location.href || pendingRequest) loadArticles(link.href, true);
  });
  window.addEventListener('popstate', () => loadArticles(location.href, false));
}
