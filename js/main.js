/* CidadeDosims — main.js  v2.2 */
/* global cdsData */

(function () {
  'use strict';

  // Alias seguro: wp_localize_script injeta cdsData antes deste arquivo,
  // mas plugins de cache podem remover o inline <script>. O fallback {} evita
  // ReferenceError que mataria todos os event listeners (incluindo o menu mobile).
  const cd = (typeof cdsData !== 'undefined') ? cdsData : {};

  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Aplica esquema de cores como atributo para seletores CSS específicos
  if (cd.colorScheme) document.documentElement.setAttribute('data-scheme', cd.colorScheme);

  /* ════════════════════════════════════════════
     UTILITÁRIOS
  ════════════════════════════════════════════ */
  function debounce(fn, ms) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
  }

  function qs(sel, ctx) { return (ctx || document).querySelector(sel); }
  function qsa(sel, ctx) { return [...(ctx || document).querySelectorAll(sel)]; }

  /* ════════════════════════════════════════════
     MENU v5.1.5 — drawer + backdrop + swipe + focus trap + priority nav
  ════════════════════════════════════════════ */
  const menuToggle = qs('#cds-menu-toggle');
  const primaryNav = qs('#cds-primary-nav');
  const header     = qs('.cds-header');
  const MOBILE_MQ  = window.matchMedia('(max-width: 1200px)');
  function isMobile() { return MOBILE_MQ.matches; }

  // Cria backdrop fora do fluxo
  const navBackdrop = document.createElement('div');
  navBackdrop.className = 'cds-nav-backdrop';
  document.body.appendChild(navBackdrop);

  /* Ícones SVG inline (traço Lucide) — espelham src/Assets/Icons.php e
     mantêm a classe .material-symbols-rounded para as regras de CSS
     contextuais. Sem fonte de ícones = sem flash de nome cru. */
  const cdsSvg = (paths, size) =>
    `<svg class="material-symbols-rounded cds-icon-svg" style="font-size:${size}px" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${paths}</svg>`;
  const CDS_SVG_PATHS = {
    menu: '<line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/>',
    close: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
    expand_more: '<path d="m6 9 6 6 6-6"/>',
    light_mode: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
    dark_mode: '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>'
  };

  const ICON_MENU  = cdsSvg(CDS_SVG_PATHS.menu, 24);
  const ICON_CLOSE = cdsSvg(CDS_SVG_PATHS.close, 24);

  /* -- Header scroll shadow -- */
  if (header) {
    const onScroll = () => header.classList.toggle('cds-header-scrolled', window.scrollY > 10);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* -- Drawer open/close -- */
  function isNavOpen() { return !!primaryNav && primaryNav.classList.contains('active'); }

  /* O drawer é fixed: começa exatamente onde o header termina, com ou sem
     topbar, admin bar ou página rolada. Antes usava a altura fixa do header
     e cobria o logo quando a topbar estava visível. */
  function syncDrawerTop() {
    if (!header) return;
    const bottom = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
    document.documentElement.style.setProperty('--cds-drawer-top', `${bottom}px`);
  }

  // Drawer fechado no mobile = fora da ordem de foco e do leitor de tela.
  function syncNavInert() {
    if (!primaryNav) return;
    const hide = isMobile() && !isNavOpen();
    primaryNav.inert = hide;
    if (hide) primaryNav.setAttribute('aria-hidden', 'true');
    else primaryNav.removeAttribute('aria-hidden');
  }

  function openNav() {
    syncDrawerTop();
    primaryNav.classList.add('active');
    navBackdrop.classList.add('active');
    menuToggle.setAttribute('aria-expanded', 'true');
    menuToggle.setAttribute('aria-label', 'Fechar menu');
    menuToggle.innerHTML = ICON_CLOSE;
    document.body.style.overflow = 'hidden';
    syncNavInert();
    const first = primaryNav.querySelector('a, button');
    if (first) setTimeout(() => first.focus({ preventScroll: true }), 50);
  }

  function closeNav() {
    primaryNav.classList.remove('active');
    navBackdrop.classList.remove('active');
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-label', 'Abrir menu');
    menuToggle.innerHTML = ICON_MENU;
    document.body.style.overflow = '';
    closeAllSubMenus();
    syncNavInert();
  }

  function closeAllSubMenus() {
    qsa('.cds-nav-primary li.sub-open').forEach((li) => {
      li.classList.remove('sub-open');
      const ch = qs(':scope > .cds-nav-chevron', li);
      if (ch) ch.setAttribute('aria-expanded', 'false');
    });
  }

  function toggleSubMenu(li) {
    qsa('.cds-nav-primary > ul > li.sub-open').forEach((other) => {
      if (other === li) return;
      other.classList.remove('sub-open');
      const ch = qs(':scope > .cds-nav-chevron', other);
      if (ch) ch.setAttribute('aria-expanded', 'false');
    });
    const isOpen = li.classList.toggle('sub-open');
    const ch = qs(':scope > .cds-nav-chevron', li);
    if (ch) ch.setAttribute('aria-expanded', String(isOpen));
  }

  if (menuToggle && primaryNav) {
    menuToggle.addEventListener('click', () => {
      isNavOpen() ? closeNav() : openNav();
    });

    navBackdrop.addEventListener('click', closeNav);

    const drawerCloseBtn = qs('.cds-drawer-close', primaryNav);
    if (drawerCloseBtn) {
      drawerCloseBtn.addEventListener('click', () => {
        closeNav();
        menuToggle.focus();
      });
    }

    // Escape fecha
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isNavOpen()) {
        closeNav();
        menuToggle.focus();
      }
    });

    /* Focus trap: drawer + botão de fechar (que fica fora do <nav>).
       Antes o botão X ficava inalcançável pelo teclado. */
    document.addEventListener('keydown', (e) => {
      if (e.key !== 'Tab' || !isNavOpen()) return;
      const inNav = qsa('a[href], button, input, [tabindex]:not([tabindex="-1"])', primaryNav)
        .filter((el) => el.offsetParent !== null && getComputedStyle(el).visibility !== 'hidden');
      const focusable = [menuToggle, ...inNav];
      const first = focusable[0];
      const last  = focusable[focusable.length - 1];
      if (!focusable.includes(document.activeElement)) {
        e.preventDefault();
        first.focus();
      } else if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    });

    /* -- Swipe to close (toque direita → esquerda no drawer) -- */
    let touchStartX = 0;
    let touchStartY = 0;
    let swiping = false;

    primaryNav.addEventListener('touchstart', (e) => {
      touchStartX = e.touches[0].clientX;
      touchStartY = e.touches[0].clientY;
      swiping = true;
    }, { passive: true });

    primaryNav.addEventListener('touchmove', (e) => {
      if (!swiping) return;
      const dx = e.touches[0].clientX - touchStartX;
      const dy = Math.abs(e.touches[0].clientY - touchStartY);
      if (dy > Math.abs(dx)) { swiping = false; return; }
      const isRightDrawer = document.body.classList.contains('elv-mobile-side-right');
      if ((!isRightDrawer && dx < -60) || (isRightDrawer && dx > 60)) {
        swiping = false;
        closeNav();
      }
    }, { passive: true });

    primaryNav.addEventListener('touchend', () => { swiping = false; }, { passive: true });

    primaryNav.addEventListener('click', (e) => {
      const a = e.target.closest('a');
      if (!a || !isMobile()) return;
      const li = a.parentElement;
      const isParent = li && li.classList.contains('menu-item-has-children') && a === qs(':scope > a', li);
      if (isParent) {
        /* Item-pai sem destino real ("#" ou vazio): o toque abre o
           submenu em vez de não fazer nada. Com destino, navega. */
        const href = (a.getAttribute('href') || '').trim();
        if (href === '' || href === '#') {
          e.preventDefault();
          toggleSubMenu(li);
        }
        return;
      }
      closeNav();
    });

    // Virou desktop com o drawer aberto: fecha e destrava o scroll.
    MOBILE_MQ.addEventListener('change', () => {
      if (!isMobile() && isNavOpen()) closeNav();
      syncNavInert();
    });
    window.addEventListener('resize', debounce(() => { if (isNavOpen()) syncDrawerTop(); }, 100));

    syncNavInert();
  }

  /* ════════════════════════════════════════════
     SUB-MENUS — accordion no mobile, seta no desktop
  ════════════════════════════════════════════ */
  let subId = 0;
  qsa('.cds-nav-primary > ul > li.menu-item-has-children').forEach((li) => {
    const subMenu = qs(':scope > .sub-menu', li);
    const link = qs(':scope > a', li);
    if (!subMenu || !link) return;
    if (!subMenu.id) subMenu.id = `cds-sub-${++subId}`;

    const chevron = document.createElement('button');
    chevron.type = 'button';
    chevron.className = 'cds-nav-chevron';
    chevron.setAttribute('aria-label', `Abrir submenu de ${link.textContent.trim()}`);
    chevron.setAttribute('aria-expanded', 'false');
    chevron.setAttribute('aria-controls', subMenu.id);
    chevron.innerHTML = cdsSvg(CDS_SVG_PATHS.expand_more, 20);
    link.insertAdjacentElement('afterend', chevron);

    const arrow = document.createElement('span');
    arrow.className = 'cds-nav-arrow';
    arrow.setAttribute('aria-hidden', 'true');
    arrow.innerHTML = cdsSvg(CDS_SVG_PATHS.expand_more, 14);
    link.appendChild(arrow);

    chevron.addEventListener('click', (e) => {
      e.stopPropagation();
      if (isMobile()) toggleSubMenu(li);
    });
  });

  /* Desktop: Escape dentro de um dropdown devolve o foco ao item-pai. */
  if (primaryNav) {
    primaryNav.addEventListener('keydown', (e) => {
      if (e.key !== 'Escape' || isMobile()) return;
      const sub = e.target.closest('.sub-menu');
      if (!sub) return;
      const parentLink = qs(':scope > a', sub.parentElement);
      if (parentLink) parentLink.focus();
    });
  }

  /* ════════════════════════════════════════════
     PRIORITY NAV (desktop) — o que não cabe vai pro "Mais"
     Substitui a antiga rolagem horizontal do <nav>, que cortava o
     dropdown e fazia a barra "andar" quando o foco entrava num submenu.
  ════════════════════════════════════════════ */
  (function priorityNav() {
    const ul = primaryNav && qs(':scope > ul', primaryNav);
    if (!ul) return;
    const items = [...ul.children].filter((li) => li.tagName === 'LI');
    if (!items.length) return;

    const more = document.createElement('li');
    more.className = 'menu-item menu-item-has-children cds-nav-more';
    more.hidden = true;
    more.innerHTML =
      `<a href="#" role="button" aria-haspopup="true" aria-expanded="false">Mais<span class="cds-nav-arrow" aria-hidden="true">${cdsSvg(CDS_SVG_PATHS.expand_more, 14)}</span></a>` +
      '<ul class="sub-menu cds-nav-more-list"></ul>';
    ul.appendChild(more);
    const moreLink = qs(':scope > a', more);
    const moreList = qs(':scope > ul', more);
    moreLink.addEventListener('click', (e) => e.preventDefault());
    more.addEventListener('focusin', () => moreLink.setAttribute('aria-expanded', 'true'));
    more.addEventListener('focusout', (e) => {
      if (!more.contains(e.relatedTarget)) moreLink.setAttribute('aria-expanded', 'false');
    });

    const cloneLink = (a, cls) => {
      const li = document.createElement('li');
      li.className = `menu-item ${cls}`;
      const c = document.createElement('a');
      c.href = a.getAttribute('href') || '#';
      c.textContent = a.textContent.trim();
      if (a.target) c.target = a.target;
      if (a.rel) c.rel = a.rel;
      if (a.getAttribute('aria-current')) c.setAttribute('aria-current', a.getAttribute('aria-current'));
      li.appendChild(c);
      return li;
    };

    function reflow() {
      items.forEach((li) => li.classList.remove('cds-nav-hidden'));
      moreList.textContent = '';
      more.hidden = true;
      more.classList.remove('current-menu-ancestor');
      if (isMobile()) return;

      const avail = primaryNav.clientWidth;
      if (ul.scrollWidth <= avail + 1) return;

      more.hidden = false;
      for (let i = items.length - 1; i > 0 && ul.scrollWidth > avail + 1; i--) {
        items[i].classList.add('cds-nav-hidden');
      }
      items.filter((li) => li.classList.contains('cds-nav-hidden')).forEach((li) => {
        const a = qs(':scope > a', li);
        if (!a) return;
        moreList.appendChild(cloneLink(a, 'cds-nav-more-parent'));
        qsa(':scope > .sub-menu > li > a', li).forEach((sa) => moreList.appendChild(cloneLink(sa, 'cds-nav-more-child')));
        if (li.matches('.current-menu-item, .current-menu-ancestor, .current-menu-parent')) {
          more.classList.add('current-menu-ancestor');
        }
      });
    }

    reflow();
    window.addEventListener('resize', debounce(reflow, 120));
    MOBILE_MQ.addEventListener('change', reflow);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(reflow);
  })();

  /* ════════════════════════════════════════════
     SEARCH OVERLAY — spotlight unificado (v5.5.1)
  ════════════════════════════════════════════ */
  const searchOpen  = qs('#cds-search-open');
  const searchClose = qs('#cds-search-close');
  const overlay     = qs('#cds-search-overlay');

  function syncSearchInert() {
    if (!overlay) return;
    const isOpen = overlay.classList.contains('active');
    overlay.inert = !isOpen;
    overlay.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
  }

  function openSearch() {
    if (!overlay) return;
    if (typeof isNavOpen === 'function' && isNavOpen()) closeNav();
    overlay.classList.add('active');
    syncSearchInert();
    document.body.style.overflow = 'hidden';
    const input = qs('input[type="search"]', overlay);
    if (input) {
      setTimeout(() => {
        input.focus({ preventScroll: true });
        if (input.value) input.select();
      }, 60);
    }
  }

  function closeSearch() {
    if (!overlay) return;
    overlay.classList.remove('active');
    syncSearchInert();
    document.body.style.overflow = '';
    searchOpen?.focus();
  }

  if (searchOpen && overlay) {
    syncSearchInert();
    searchOpen.addEventListener('click', openSearch);
    searchClose?.addEventListener('click', closeSearch);
    overlay.addEventListener('click', (e) => {
      if (!e.target.closest('.cds-search-overlay-inner')) closeSearch();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && overlay.classList.contains('active')) {
        closeSearch();
        return;
      }
      if (e.key === 'Tab' && overlay.classList.contains('active')) {
        const focusable = qsa('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])', overlay)
          .filter((el) => el.offsetParent !== null && getComputedStyle(el).visibility !== 'hidden');
        if (!focusable.length) return;
        const first = focusable[0];
        const last  = focusable[focusable.length - 1];
        if (!focusable.includes(document.activeElement)) {
          e.preventDefault();
          first.focus();
        } else if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });
  }

  /* ════════════════════════════════════════════
     TICKER TOPBAR — scroll profissional
     Separadores visuais + velocidade dinâmica
  ════════════════════════════════════════════ */
  const ticker = qs('.cds-topbar-ticker');
  if (ticker) {
    const links = qsa('a', ticker);
    if (links.length > 0) {
      const sep = '<span class="cds-ticker-sep" aria-hidden="true"></span>';
      const items = links.map((a) => a.outerHTML).join(sep);
      // Duplica o conteúdo para loop contínuo sem salto
      ticker.innerHTML = `<span class="cds-ticker-inner" aria-hidden="true">${items}${sep}${items}${sep}</span>`;

      if (!reduced) {
        const inner = ticker.querySelector('.cds-ticker-inner');
        if (inner) {
          // Velocidade dinâmica: ~90px por segundo, mínimo 18s, máximo 60s
          requestAnimationFrame(() => {
            const contentW = inner.scrollWidth / 2; // metade = um ciclo
            const speed    = Math.min(60, Math.max(18, contentW / 90));
            inner.style.setProperty('--ticker-duration', `${speed.toFixed(1)}s`);
            inner.style.animationDuration = `${speed.toFixed(1)}s`;
          });
        }
      } else {
        // Sem animação — ticker estático, scroll manual possível
        const inner = ticker.querySelector('.cds-ticker-inner');
        if (inner) inner.style.animation = 'none';
        ticker.style.overflow = 'auto';
        ticker.style.scrollbarWidth = 'none';
      }
    }
  }

  /* ════════════════════════════════════════════
     READING PROGRESS BAR
  ════════════════════════════════════════════ */
  const progressBar = qs('#cds-reading-progress');
  if (progressBar) {
    const article = qs('.cds-single-content');
    if (article) {
      const update = () => {
        const rect  = article.getBoundingClientRect();
        const total = article.offsetHeight - window.innerHeight;
        const scrolled = Math.max(0, -rect.top);
        const pct = total > 0 ? Math.min(100, (scrolled / total) * 100) : 0;
        progressBar.style.setProperty('--progress', `${pct}%`);
        progressBar.setAttribute('aria-valuenow', Math.round(pct));
      };
      window.addEventListener('scroll', update, { passive: true });
      update();
    }
  }

  /* ════════════════════════════════════════════
     BACK TO TOP
  ════════════════════════════════════════════ */
  const backTop = qs('#cds-back-top');
  if (backTop) {
    window.addEventListener('scroll', debounce(() => {
      backTop.classList.toggle('visible', window.scrollY > 500);
    }, 60), { passive: true });

    backTop.addEventListener('click', () => {
      if (reduced) { window.scrollTo(0, 0); return; }
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ════════════════════════════════════════════
     COPY LINK (Share)
  ════════════════════════════════════════════ */
  qsa('.cds-share-btn.copy').forEach((btn) => {
    btn.addEventListener('click', () => {
      const url = btn.dataset.url || location.href;
      const isIconOnly = btn.closest('.cds-share-icons-only');
      const showCopied = () => {
        btn.classList.add('copied');
        if (isIconOnly) {
          const iconCopy = btn.querySelector('.cds-icon-copy');
          const iconCheck = btn.querySelector('.cds-icon-check');
          if (iconCopy) iconCopy.style.display = 'none';
          if (iconCheck) iconCheck.style.display = 'block';
          setTimeout(() => {
            btn.classList.remove('copied');
            if (iconCopy) iconCopy.style.display = 'block';
            if (iconCheck) iconCheck.style.display = 'none';
          }, 2200);
        } else {
          // fallback para botões sem SVG inline
          btn.setAttribute('aria-label', cd.copyOk || 'Copiado!');
          setTimeout(() => {
            btn.classList.remove('copied');
            btn.setAttribute('aria-label', 'Copiar link');
          }, 2200);
        }
      };

      navigator.clipboard?.writeText(url).then(showCopied).catch(() => {
        // fallback para browsers sem clipboard API
        const ta = document.createElement('textarea');
        ta.value = url;
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        showCopied();
      });
    });
  });

  /* ════════════════════════════════════════════
     LOAD MORE — com skeleton loader
  ════════════════════════════════════════════ */
  const loadMoreBtn = qs('#cds-load-more');
  const grid        = qs('#cds-posts-grid');

  function createSkeletons(n) {
    return Array.from({ length: n }, () => {
      const sk = document.createElement('div');
      sk.className = 'cds-post-card cds-skeleton-card';
      sk.innerHTML = `
        <div class="cds-post-card-thumb cds-skeleton"></div>
        <div class="cds-post-card-body" style="gap:10px;display:flex;flex-direction:column">
          <div class="cds-skeleton" style="height:14px;border-radius:4px;width:60%"></div>
          <div class="cds-skeleton" style="height:20px;border-radius:4px"></div>
          <div class="cds-skeleton" style="height:20px;border-radius:4px;width:80%"></div>
          <div class="cds-skeleton" style="height:12px;border-radius:4px;width:40%;margin-top:8px"></div>
        </div>`;
      return sk;
    });
  }

  if (loadMoreBtn && grid) {
    const initialBtnHtml = loadMoreBtn.innerHTML;
    loadMoreBtn.addEventListener('click', async () => {
      if (loadMoreBtn.disabled || loadMoreBtn.classList.contains('cds-no-more')) return;
      const page = parseInt(loadMoreBtn.dataset.page, 10) || 2;
      const cat  = loadMoreBtn.dataset.cat  || '';
      const tag  = loadMoreBtn.dataset.tag  || '';
      const ajaxEndpoint = cd.ajaxUrl || loadMoreBtn.dataset.ajaxUrl || '/wp-admin/admin-ajax.php';
      const restEndpoint = loadMoreBtn.dataset.restUrl || '/wp-json/cds/v1/load-more';

      loadMoreBtn.disabled = true;
      loadMoreBtn.classList.add('is-loading');
      loadMoreBtn.innerHTML = '<span class="cds-spinner" aria-hidden="true"></span><span class="cds-lm-txt">' + (cd.loading || 'Carregando…') + '</span>';

      const skeletons = createSkeletons(2);
      skeletons.forEach((sk) => grid.appendChild(sk));

      const paramsObj = {
        action: 'cds_load_more',
        nonce: cd.nonce || '',
        page: String(page),
        cat,
        tag,
        s: loadMoreBtn.dataset.search || '',
        author: loadMoreBtn.dataset.author || '',
        home: loadMoreBtn.dataset.home || '',
      };

      const fetchPage = async () => {
        try {
          const res = await fetch(ajaxEndpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: new URLSearchParams(paramsObj),
          });
          if (res.ok) {
            const json = await res.json();
            if (json && typeof json.success === 'boolean') return json;
          }
        } catch (e) {}
        // Fallback automático via REST pública (resiliente a cache/WAF em admin-ajax.php)
        const qsParams = new URLSearchParams({
          page: paramsObj.page,
          cat: paramsObj.cat,
          tag: paramsObj.tag,
          s: paramsObj.s,
          author: paramsObj.author,
          home: paramsObj.home,
        });
        const r2 = await fetch(`${restEndpoint}?${qsParams.toString()}`, { credentials: 'same-origin' });
        if (!r2.ok) throw new Error('HTTP ' + r2.status);
        return r2.json();
      };

      try {
        const data = await fetchPage();
        skeletons.forEach((sk) => sk.remove());
        loadMoreBtn.classList.remove('is-loading');

        if (data && data.success && data.data && data.data.html) {
          const tmp = document.createElement('div');
          tmp.innerHTML = data.data.html;
          const newCards = [...tmp.children];
          newCards.forEach((el) => {
            if (!reduced) el.classList.add('cds-card-enter');
            grid.appendChild(el);
          });
          if (!reduced) {
            requestAnimationFrame(() => newCards.forEach((el) => el.classList.add('cds-card-enter-active')));
          }
          loadMoreBtn.dataset.page = String(page + 1);
        }

        if (!data || !data.success || !data.data || !data.data.hasMore) {
          loadMoreBtn.innerHTML = '<span class="cds-lm-txt">' + (cd.noMore || 'Todas as notícias carregadas') + '</span>';
          loadMoreBtn.classList.add('cds-no-more');
          loadMoreBtn.disabled = true;
          return;
        }

        loadMoreBtn.innerHTML = initialBtnHtml;
        loadMoreBtn.disabled = false;
      } catch (err) {
        skeletons.forEach((sk) => sk.remove());
        loadMoreBtn.classList.remove('is-loading');
        console.error('CDS load more:', err);
        loadMoreBtn.innerHTML = '<span class="cds-lm-txt">Tentar carregar novamente</span>';
        loadMoreBtn.disabled = false;
      }
    });
  }

  /* ════════════════════════════════════════════
     CARD ENTRANCE — IntersectionObserver
  ════════════════════════════════════════════ */
  if (!reduced && 'IntersectionObserver' in window) {
    const cardObs = new IntersectionObserver((entries) => {
      entries.forEach((e) => {
        if (e.isIntersecting) {
          e.target.classList.add('cds-card-visible');
          cardObs.unobserve(e.target);
        }
      });
    }, { threshold: 0.08 });

    /* v5.0: só anima o que está ABAIXO da dobra. Cards já visíveis no
       carregamento não piscam, e uma rede de segurança revela tudo em 2,5s
       caso o observer não dispare (aba em segundo plano, prerender, bots). */
    const fold = window.innerHeight * 0.95;
    const pending = [];
    qsa('.cds-post-card').forEach((card) => {
      if (card.getBoundingClientRect().top < fold) return;
      card.classList.add('cds-card-hidden');
      cardObs.observe(card);
      pending.push(card);
    });
    if (pending.length) {
      setTimeout(() => pending.forEach((c) => c.classList.add('cds-card-visible')), 2500);
    }
  }

  /* ════════════════════════════════════════════
     DISCORD WIDGET — membros online
  ════════════════════════════════════════════ */
  const discordEl = qs('#cds-discord-online');
  if (discordEl) {
    const serverId = discordEl.dataset.server;
    if (serverId) {
      fetch(`https://discord.com/api/guilds/${serverId}/widget.json`)
        .then((r) => { if (!r.ok) throw new Error(); return r.json(); })
        .then((d) => {
          const online = d.presence_count ?? '–';
          discordEl.innerHTML = `<span class="cds-dot-online"></span> <strong>${online}</strong> membros online`;
        })
        .catch(() => { discordEl.textContent = 'Comunidade ativa!'; });
    }
  }

  /* ════════════════════════════════════════════
     TABLE OF CONTENTS
     REMOVIDO — a lógica fica exclusivamente em toc.js (mais robusto:
     inert, aria-current, encodeURIComponent, smooth scroll com
     prefers-reduced-motion, contagem de tópicos). Manter apenas
     toc.js evita conflito de handlers duplicados (JS-C01).
  ════════════════════════════════════════════ */

  /* ════════════════════════════════════════════
     VIEWS — via AJAX (não quebra page cache)
  ════════════════════════════════════════════ */
  if (cd.postId && !cd.isEditor) {
    fetch(cd.ajaxUrl, {
      method:  'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body:    new URLSearchParams({ action: 'cds_record_view', post_id: cd.postId, nonce: cd.viewNonce }),
    })
      .then((r) => r.json())
      .then((d) => {
        if (d.success) {
          const el = qs('#cds-view-count');
          if (el) el.textContent = d.data.views;
        }
      })
      .catch(() => {});
  }

  /* ════════════════════════════════════════════
     SMOOTH ANCHOR LINKS
  ════════════════════════════════════════════ */
  qsa('a[href^="#"]').forEach((a) => {
    a.addEventListener('click', (e) => {
      const id = a.getAttribute('href');
      if (id === '#') return;
      const target = qs(id);
      if (target) {
        e.preventDefault();
        const headerH = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--cds-header-height')) || 64;
        const top = target.getBoundingClientRect().top + window.scrollY - headerH - 12;
        if (reduced) { window.scrollTo(0, top); }
        else { window.scrollTo({ top, behavior: 'smooth' }); }
      }
    });
  });

  /* ════════════════════════════════════════════
     DARK / LIGHT TOGGLE
  ════════════════════════════════════════════ */
  /* ════════════════════════════════════════════
     DARK / LIGHT TOGGLE
     Ordem de prioridade:
       1. localStorage (escolha do visitante)
       2. cd.defaultTheme (painel Customizer)
       3. prefers-color-scheme (sistema operacional)
  ════════════════════════════════════════════ */
  const themeToggle = qs('#cds-theme-toggle');
  if (themeToggle) {
    const mkIcon = (name) => cdsSvg(CDS_SVG_PATHS[name] || '', 22);

    const applyTheme = (theme) => {
      document.documentElement.setAttribute('data-theme', theme);
      themeToggle.setAttribute('aria-pressed', theme === 'light' ? 'true' : 'false');
      themeToggle.setAttribute('aria-label',
        theme === 'light' ? 'Alternar para modo escuro' : 'Alternar para modo claro');
      themeToggle.innerHTML = theme === 'light' ? mkIcon('dark_mode') : mkIcon('light_mode');
    };

    // Resolve o tema inicial
    const saved      = localStorage.getItem('cds-theme');
    const serverMode = (cd.defaultTheme || 'dark');
    let initial;
    if (saved) {
      // Visitante já escolheu — respeita
      initial = saved;
    } else if (serverMode === 'system') {
      // Admin escolheu "seguir sistema"
      initial = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    } else {
      // Admin escolheu dark ou light explicitamente
      initial = serverMode;
    }
    applyTheme(initial);

    themeToggle.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      localStorage.setItem('cds-theme', next);
      applyTheme(next);
    });

    // Sincroniza abas abertas em paralelo
    window.addEventListener('storage', (e) => {
      if (e.key === 'cds-theme' && e.newValue) applyTheme(e.newValue);
    });
  }

  /* ════════════════════════════════════════════
     DROPDOWN NAVIGATION v5.1.4 — desktop aria + keyboard
  ════════════════════════════════════════════ */
  qsa('.cds-nav-primary li.menu-item-has-children').forEach((item) => {
    const link = qs(':scope > a', item);
    if (!link) return;
    link.setAttribute('aria-haspopup', 'true');
    link.setAttribute('aria-expanded', 'false');

    item.addEventListener('mouseenter', () => {
      if (isMobile()) return;
      link.setAttribute('aria-expanded', 'true');
    });
    item.addEventListener('mouseleave', () => {
      if (isMobile()) return;
      link.setAttribute('aria-expanded', 'false');
    });

    // Keyboard: Enter/Space abre sub-menu no desktop
    link.addEventListener('keydown', (e) => {
      if (isMobile()) return;
      if (e.key === 'Enter' || e.key === ' ') {
        const sub = qs(':scope > .sub-menu', item);
        if (sub) {
          e.preventDefault();
          const expanded = link.getAttribute('aria-expanded') === 'true';
          link.setAttribute('aria-expanded', String(!expanded));
          if (!expanded) {
            const firstLink = sub.querySelector('a');
            if (firstLink) firstLink.focus();
          }
        }
      }
    });
  });

  /* ════════════════════════════════════════════
     BANNER CAROUSEL — slide, fade ou zoom
  ════════════════════════════════════════════ */
  const banner = qs('#cds-banner-hero');
  if (banner) {
    const track        = qs('#cds-banner-track', banner);
    const slides       = qsa('.cds-banner-slide', banner);
    const indicators   = qs('#cds-banner-indicators', banner);
    const prevBtn      = qs('#cds-banner-prev', banner);
    const nextBtn      = qs('#cds-banner-next', banner);
    const counterEl    = qs('#cds-banner-counter', banner);
    const progressFill = qs('#cds-banner-progress-fill', banner);

    if (track && slides.length > 0) {
      let current = 0;
      const speed           = parseInt(cd.bannerSpeed || 6, 10) * 1000;
      const transType       = (cd.bannerTransition || 'slide').toLowerCase();
      const isFadeZoom      = transType === 'fade' || transType === 'zoom';
      const indicatorStyle  = (cd.bannerIndicatorStyle || 'bars').toLowerCase();
      const imgFilter       = (cd.bannerImgFilter || 'none').toLowerCase();
      const capAnim         = (cd.bannerCaptionAnim || 'fade-up').toLowerCase();
      let autoScroll        = !reduced;
      let autoScrollTimeout;
      const pad2            = (n) => (n < 10 ? `0${n}` : String(n));

      // Ken Burns
      if (cd.bannerKenBurns) banner.classList.add('cds-kb');

      // Filtro de imagem
      if (imgFilter && imgFilter !== 'none') banner.classList.add(`cds-filter-${imgFilter}`);

      // Animação do caption
      if (capAnim === 'slide-right') banner.classList.add('cds-cap-slide-right');
      else if (capAnim === 'zoom-in') banner.classList.add('cds-cap-zoom-in');
      else if (capAnim === 'none')    banner.classList.add('cds-cap-none');

      // Para fade/zoom: ativar primeiro slide
      if (isFadeZoom) {
        slides[0].classList.add('cds-slide-active');
      }

      // Criar indicadores com estilo configurável
      slides.forEach((_, idx) => {
        const dot = document.createElement('button');
        dot.className = `cds-indicator${idx === 0 ? ' active' : ''}`;
        dot.setAttribute('aria-label', `Ir para slide ${idx + 1}`);
        dot.setAttribute('role', 'tab');
        if (indicatorStyle === 'numbers') dot.textContent = idx + 1;
        dot.addEventListener('click', () => goToSlide(idx));
        indicators.appendChild(dot);
      });
      if (indicators) indicators.setAttribute('data-style', indicatorStyle);

      function restartProgress() {
        if (!progressFill) return;
        progressFill.classList.remove('is-running');
        progressFill.style.animationDuration = `${speed}ms`;
        if (autoScroll && slides.length > 1) {
          void progressFill.offsetWidth;
          progressFill.classList.add('is-running');
        }
      }

      function updateTrack() {
        if (isFadeZoom) {
          slides.forEach((sl, idx) => {
            sl.classList.toggle('cds-slide-active', idx === current);
          });
        } else {
          track.style.transform = `translateX(${current * -100}%)`;
        }
        qsa('.cds-indicator', indicators).forEach((dot, idx) => {
          dot.classList.toggle('active', idx === current);
          dot.setAttribute('aria-selected', idx === current ? 'true' : 'false');
        });
        if (counterEl) {
          counterEl.textContent = `${pad2(current + 1)} / ${pad2(slides.length)}`;
        }
      }

      function goToSlide(idx) {
        current = ((idx % slides.length) + slides.length) % slides.length;
        updateTrack();
        resetAutoScroll();
        animateBannerContent(slides[current]);
      }

      function nextSlide() { goToSlide(current + 1); }
      function prevSlide() { goToSlide(current - 1); }

      function resetAutoScroll() {
        clearTimeout(autoScrollTimeout);
        banner.classList.remove('is-paused');
        restartProgress();
        if (autoScroll && slides.length > 1) {
          autoScrollTimeout = setTimeout(nextSlide, speed);
        }
      }

      prevBtn?.addEventListener('click', prevSlide);
      nextBtn?.addEventListener('click', nextSlide);

      // Pausa no hover, focus e swipe touch (WCAG 2.2.2)
      const pauseAutoScroll = () => {
        clearTimeout(autoScrollTimeout);
        banner.classList.add('is-paused');
      };
      banner.addEventListener('mouseenter', pauseAutoScroll);
      banner.addEventListener('mouseleave', resetAutoScroll);
      banner.addEventListener('focusin', pauseAutoScroll);
      banner.addEventListener('focusout', resetAutoScroll);

      // Swipe touch
      let touchStartX = 0;
      banner.addEventListener('touchstart', (e) => { touchStartX = e.touches[0].clientX; }, { passive: true });
      banner.addEventListener('touchend', (e) => {
        const diff = touchStartX - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 50) { diff > 0 ? nextSlide() : prevSlide(); }
      }, { passive: true });

      // Auto-scroll
      if (autoScroll && slides.length > 1) resetAutoScroll();

      // Keyboard nav — só quando o foco está DENTRO do banner (indicadores, botões)
      banner.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') { e.preventDefault(); prevSlide(); }
        if (e.key === 'ArrowRight') { e.preventDefault(); nextSlide(); }
      });

      // Efeito de entrada com animação CSS no texto do slide ativo
      function animateBannerContent(slide) {
        const content = qs('.cds-banner-content', slide);
        if (!content || reduced) return;
        content.style.animation = 'none';
        requestAnimationFrame(() => {
          content.style.animation = '';
          content.classList.add('cds-banner-content-anim');
          setTimeout(() => content.classList.remove('cds-banner-content-anim'), 800);
        });
      }
      // Animar no slide inicial
      animateBannerContent(slides[0]);
    }
  }

  /* ════════════════════════════════════════════
     IMAGEM: BLUR-UP LQIP
  ════════════════════════════════════════════ */
  qsa('img.cds-lqip').forEach((img) => {
    if (img.complete) { img.classList.add('cds-lqip-loaded'); return; }
    img.addEventListener('load', () => img.classList.add('cds-lqip-loaded'));
  });

  /* helper: fetch com timeout (evita travar no skeleton se a API/proxy cair) */
  function cdsFetch(url, opts = {}, ms = 9000) {
    const ctrl = new AbortController();
    const t = setTimeout(() => ctrl.abort(), ms);
    return fetch(url, { ...opts, signal: ctrl.signal }).finally(() => clearTimeout(t));
  }
  const cdsEsc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => (
    { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
  ));

  /* ════════════════════════════════════════════
     WIDGET: Discord Server (Premium v2)
  ════════════════════════════════════════════ */
  qsa('.cds-dw-root').forEach(root => {
    const sid = root.dataset.server;
    const invite = root.dataset.invite;
    if (!sid) return;

    const el = s => root.querySelector(`[data-el="${s}"]`);
    const nameEl = el('name');
    if (nameEl) nameEl.classList.add('cds-skel');

    (async () => {
      let wData = {};
      try {
        const wRes = await cdsFetch(`https://discord.com/api/guilds/${sid}/widget.json`);
        if (wRes.ok) wData = await wRes.json();
      } catch (e) { console.warn('CDS Discord widget.json:', e); }

      const fixedName = root.dataset.title === '1', fixedLogo = root.dataset.logo === '1';
      if (nameEl) {
        nameEl.classList.remove('cds-skel');
        if (!fixedName) nameEl.textContent = wData.name || 'Servidor Discord';
      }
      if (wData.presence_count > 0) root.classList.add('is-online');
      const onlineEl = el('online');
      if (onlineEl && wData.presence_count != null) onlineEl.textContent = wData.presence_count.toLocaleString('pt-BR');

      const voiceBox = el('voice');
      if (voiceBox && !root.classList.contains('no-voice') && Array.isArray(wData.members)) {
        const chMap = {};
        (Array.isArray(wData.channels) ? wData.channels : []).forEach(c => {
          if (c && c.id) chMap[c.id] = c.name || 'Sala de voz';
        });
        const rooms = {};
        let totalInCall = 0;
        wData.members.forEach(m => {
          if (!m || !m.channel_id) return;
          if (!rooms[m.channel_id]) rooms[m.channel_id] = { name: chMap[m.channel_id] || 'Sala de voz', members: [] };
          rooms[m.channel_id].members.push(m);
          totalInCall++;
        });
        const roomList = Object.values(rooms);
        if (totalInCall > 0) {
          const micSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" x2="12" y1="19" y2="22"/></svg>';
          let vh = `<div class="cds-dw-voice-head">${micSvg}<span>Em call agora</span><span class="cds-dw-voice-total">${totalInCall.toLocaleString('pt-BR')}</span></div><div class="cds-dw-voice-rooms">`;
          roomList.slice(0, 3).forEach(rm => {
            const avs = rm.members.slice(0, 4).map(m => `<img src="${cdsEsc(m.avatar_url)}" title="${cdsEsc(m.username)}" alt="" loading="lazy">`).join('');
            const extra = rm.members.length > 4 ? `<span class="cds-dw-voice-extra">+${rm.members.length - 4}</span>` : '';
            vh += `<div class="cds-dw-voice-room"><span class="cds-dw-voice-name">${cdsEsc(rm.name)}</span><span class="cds-dw-voice-avatars">${avs}${extra}</span><span class="cds-dw-voice-cnt">${rm.members.length}</span></div>`;
          });
          vh += '</div>';
          voiceBox.innerHTML = vh;
          voiceBox.hidden = false;
        } else {
          voiceBox.innerHTML = '';
          voiceBox.hidden = true;
        }
      }

      const avBox = el('avatars');
      if (avBox) {
        if (wData.members && wData.members.length) {
          let h = '';
          wData.members.slice(0, 5).forEach(m => {
            h += `<img src="${cdsEsc(m.avatar_url)}" title="${cdsEsc(m.username)}" alt="" loading="lazy">`;
          });
          if (wData.presence_count > 5) h += `<span class="cds-dw-more">+${(wData.presence_count - 5).toLocaleString('pt-BR')} online</span>`;
          avBox.innerHTML = h;
        } else {
          avBox.innerHTML = '<span class="cds-dw-more cds-dw-more-empty">Comunidade ativa no Discord</span>';
        }
      }

      const cleanCode = (raw) => {
        const s = String(raw || '').trim();
        if (!s) return '';
        const m = s.match(/(?:discord\.gg|discord(?:app)?\.com\/invite)\/([a-zA-Z0-9_-]+)/i);
        if (m) return m[1];
        return s.replace(/[?#].*$/, '').replace(/^\/+|\/+$/g, '');
      };

      let code = cleanCode(invite) || cleanCode(wData.instant_invite) || (sid === '707249726281482280' ? 'VCmjKsp9' : '');
      const linkEl = el('link');
      const totalEl = el('total');
      const logoEl = el('logo');

      if (!code) {
        if (linkEl) { linkEl.removeAttribute('href'); linkEl.style.opacity = '.6'; linkEl.style.pointerEvents = 'none'; }
        return;
      }
      if (linkEl) linkEl.href = `https://discord.gg/${code}`;

      const applyInviteData = (d) => {
        if (!d || d.error) return false;
        let ok = false;
        if (totalEl && d.approximate_member_count != null) {
          totalEl.textContent = Number(d.approximate_member_count).toLocaleString('pt-BR');
          ok = true;
        }
        if (onlineEl && (wData.presence_count == null) && d.approximate_presence_count != null) {
          onlineEl.textContent = Number(d.approximate_presence_count).toLocaleString('pt-BR');
          if (Number(d.approximate_presence_count) > 0) root.classList.add('is-online');
        }
        if (d.guild) {
          if (d.guild.icon && logoEl && !fixedLogo) {
            logoEl.style.backgroundImage = `url('https://cdn.discordapp.com/icons/${d.guild.id}/${d.guild.icon}.png?size=256')`;
          }
          if (d.guild.name && nameEl && !fixedName) nameEl.textContent = d.guild.name;
        }
        return ok;
      };

      let gotMembers = false;
      try {
        const proxyUrl = `/wp-json/cds/v1/discord-invite?code=${encodeURIComponent(code)}`;
        const pRes = await cdsFetch(proxyUrl);
        if (pRes.ok) gotMembers = applyInviteData(await pRes.json());
      } catch (e) {}

      // Fallback direto na API pública v10 do Discord (CORS habilitado) se o servidor estiver limitado
      if (!gotMembers) {
        try {
          const dRes = await cdsFetch(`https://discord.com/api/v10/invites/${encodeURIComponent(code)}?with_counts=true`);
          if (dRes.ok) applyInviteData(await dRes.json());
        } catch (e) { console.warn('CDS Discord invite:', e); }
      }
    })();
  });


  /* Twitch widget movido para js/widget-twitch.js (v4.7.5) */


})();

/* Nota: o menu mobile/hambúrguer é controlado no topo deste arquivo
   (#cds-menu-toggle + #cds-primary-nav). O antigo bloco elv-menu-toggle
   foi removido na v4.5 — era código morto. */
