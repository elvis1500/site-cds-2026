/* Cidade dos Sims — índice do artigo (isolado do menu e dos módulos globais). */
(function () {
  'use strict';

  var toc = document.getElementById('cds-toc');
  if (!toc) return;

  var content = document.querySelector('.cds-single-content');
  var headings = content ? Array.prototype.slice.call(content.querySelectorAll('h2, h3')) : [];
  var wrap = toc.closest('.cds-toc-wrap');
  var configuredMin = parseInt(wrap ? wrap.getAttribute('data-toc-min') : '3', 10);
  var minHeadings = isFinite(configuredMin) ? Math.max(2, configuredMin) : 3;

  if (headings.length < minHeadings) {
    if (wrap && wrap.parentNode) wrap.parentNode.removeChild(wrap);
    return;
  }

  function slugify(value) {
    var map = {
      'à':'a','á':'a','â':'a','ã':'a','ä':'a','å':'a',
      'è':'e','é':'e','ê':'e','ë':'e','ì':'i','í':'i','î':'i','ï':'i',
      'ò':'o','ó':'o','ô':'o','õ':'o','ö':'o','ù':'u','ú':'u','û':'u','ü':'u',
      'ç':'c','ñ':'n'
    };
    return 'h-' + String(value || '').trim().toLowerCase()
      .replace(/[àáâãäåèéêëìíîïòóôõöùúûüçñ]/g, function (char) { return map[char] || char; })
      .replace(/[^a-z0-9\s-]/g, '')
      .replace(/\s+/g, '-')
      .replace(/-+/g, '-');
  }

  var usedIds = Object.create(null);
  var list = document.createElement('ul');
  list.className = 'cds-toc-list';

  headings.forEach(function (heading, index) {
    var baseId = heading.id || slugify(heading.textContent) || ('cds-h-' + index);
    var id = baseId;
    var suffix = 1;
    var existing = document.getElementById(id);

    while (usedIds[id] || (existing && existing !== heading)) {
      id = baseId + '-' + suffix++;
      existing = document.getElementById(id);
    }

    usedIds[id] = true;
    heading.id = id;

    var item = document.createElement('li');
    item.className = 'cds-toc-item' + (heading.tagName === 'H3' ? ' cds-toc-h3' : '');

    var link = document.createElement('a');
    link.setAttribute('href', '#' + encodeURIComponent(id));
    link.textContent = heading.textContent.trim();

    item.appendChild(link);
    list.appendChild(item);
  });

  while (toc.firstChild) toc.removeChild(toc.firstChild);
  toc.appendChild(list);
  if (wrap) wrap.classList.remove('cds-hidden');

  var titleLabel = wrap ? wrap.querySelector('.cds-toc-title-label') : null;
  if (titleLabel && !titleLabel.querySelector('.cds-toc-count')) {
    var count = document.createElement('span');
    count.className = 'cds-toc-count';
    count.textContent = headings.length + (headings.length === 1 ? ' tópico' : ' tópicos');
    titleLabel.appendChild(count);
  }

  var links = Array.prototype.slice.call(toc.querySelectorAll('a'));
  var toggle = wrap ? wrap.querySelector('button.cds-toc-title') : null;

  function setExpanded(expanded) {
    if (!toggle || !wrap) return;

    wrap.classList.toggle('cds-toc-closed', !expanded);
    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    toggle.setAttribute('aria-label', expanded ? 'Recolher índice do artigo' : 'Expandir índice do artigo');
    toc.setAttribute('aria-hidden', expanded ? 'false' : 'true');

    if ('inert' in toc) {
      toc.inert = !expanded;
    } else {
      links.forEach(function (link) {
        if (!expanded) {
          if (!Object.prototype.hasOwnProperty.call(link.dataset, 'cdsTocTabindex')) {
            link.dataset.cdsTocTabindex = link.getAttribute('tabindex') || '';
          }
          link.setAttribute('tabindex', '-1');
        } else if (Object.prototype.hasOwnProperty.call(link.dataset, 'cdsTocTabindex')) {
          var previous = link.dataset.cdsTocTabindex;
          if (previous) link.setAttribute('tabindex', previous);
          else link.removeAttribute('tabindex');
          delete link.dataset.cdsTocTabindex;
        }
      });
    }
  }

  if (toggle) {
    setExpanded(false);
    toggle.addEventListener('click', function () {
      setExpanded(toggle.getAttribute('aria-expanded') !== 'true');
    });
  } else {
    toc.setAttribute('aria-hidden', 'false');
    if ('inert' in toc) toc.inert = false;
  }

  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  links.forEach(function (link) {
    link.addEventListener('click', function (event) {
      var rawHash = (link.getAttribute('href') || '').slice(1);
      var targetId = rawHash;
      try { targetId = decodeURIComponent(rawHash); } catch (error) {}
      var target = document.getElementById(targetId);
      if (!target) return;

      event.preventDefault();
      target.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
      try { history.replaceState(null, '', '#' + encodeURIComponent(target.id)); } catch (error) {}
    });
  });

  var progress = wrap ? wrap.querySelector('.cds-toc-progress span') : null;
  var updateTimer = null;
  function updateToc() {
    if (updateTimer) window.clearTimeout(updateTimer);
    updateTimer = window.setTimeout(function () {
      var current = '';
      headings.forEach(function (heading) {
        if (heading.getBoundingClientRect().top < window.innerHeight * 0.35) current = heading.id;
      });

      links.forEach(function (link) {
        var active = link.getAttribute('href') === '#' + encodeURIComponent(current);
        link.classList.toggle('active', active);
        if (active) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
      });

      if (progress && content) {
        var rect = content.getBoundingClientRect();
        var total = rect.height - window.innerHeight;
        var done = Math.min(1, Math.max(0, -rect.top / (total > 0 ? total : 1)));
        progress.style.height = (done * 100) + '%';
      }
    }, 60);
  }

  updateToc();
  window.addEventListener('scroll', updateToc, { passive: true });
})();
