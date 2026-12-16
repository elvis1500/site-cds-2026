/**
 * Customizer Live Preview v5.4.8
 *
 * Sincronizacao em tempo real (postMessage) para cores, tipografia,
 * cabeçalho, logotipos, mobile, layout, banner hero, CTA e rodape.
 * Sem dependencia de jQuery.
 */

(() => {
  'use strict';

  if (typeof wp === 'undefined' || !wp.customize) return;

  const root = document.documentElement;
  const bind = (id, cb) => wp.customize(id, (value) => value.bind(cb));

  const setRootVar = (name, val) => {
    if (val === '' || val === null || typeof val === 'undefined') {
      root.style.removeProperty(name);
    } else {
      root.style.setProperty(name, String(val));
    }
  };

  const setScopeVar = (selector, name, val) => {
    document.querySelectorAll(selector).forEach((el) => {
      if (val === '' || val === null || typeof val === 'undefined') {
        el.style.removeProperty(name);
      } else {
        el.style.setProperty(name, String(val));
      }
    });
  };

  const bindVar = (id, cssVar, formatter) => {
    bind(id, (to) => {
      const val = formatter ? formatter(to) : to;
      setRootVar(cssVar, val);
    });
  };

  // ============================================================
  // 1. TOPBAR / BREAKING NEWS
  // ============================================================
  bind('cds_topbar_label', (to) => {
    const el = document.querySelector('.cds-topbar-label');
    if (el) el.textContent = to || 'Breaking';
  });

  // ============================================================
  // 2. HEADER CTA & SEARCH
  // ============================================================
  bind('elv_header_cta_label', (to) => {
    document.querySelectorAll('.cds-header-cta').forEach((el) => {
      el.textContent = to;
      el.setAttribute('aria-label', to);
    });
  });

  bind('elv_header_cta_url', (to) => {
    document.querySelectorAll('.cds-header-cta').forEach((el) => {
      el.href = to || '#';
    });
  });

  bindVar('elv_header_cta_bg', '--cds-header-cta-bg');
  bindVar('elv_header_cta_text_color', '--cds-header-cta-text');

  bind('cds_mob_search_placeholder', (to) => {
    const ph = (to && String(to).trim()) ? String(to).trim() : 'Buscar no Cidade dos Sims…';
    document.querySelectorAll('.cds-search-form .search-field').forEach((inp) => {
      inp.setAttribute('placeholder', ph);
    });
  });

  // ============================================================
  // 3. DUAL LOGOS & MOBILE HEADER
  // ============================================================
  bind('cds_lk_h_desk', (to) => setScopeVar('.cds-lk--header', '--lk-h', Math.max(16, parseInt(to, 10) || 46) + 'px'));
  bind('cds_lk_h_mob', (to) => setScopeVar('.cds-lk--header', '--lk-hm', Math.max(14, parseInt(to, 10) || 28) + 'px'));
  bind('cds_lk_h_chan', (to) => setScopeVar('.cds-lk--header', '--lk-hc', Math.max(14, parseInt(to, 10) || 42) + 'px'));
  bind('cds_lk_h_chan_mob', (to) => setScopeVar('.cds-lk--header', '--lk-hcm', Math.max(12, parseInt(to, 10) || 25) + 'px'));
  bind('cds_lk_gap', (to) => setScopeVar('.cds-lk--header', '--lk-gap', Math.max(0, parseInt(to, 10) || 14) + 'px'));
  bind('cds_lk_gap_mob', (to) => setScopeVar('.cds-lk--header', '--lk-gapm', Math.max(2, parseInt(to, 10) || 10) + 'px'));

  bindVar('cds_mob_header_h', '--cds-mob-header-h', (v) => Math.max(48, parseInt(v, 10) || 64) + 'px');
  bindVar('cds_mob_header_px', '--cds-mob-header-px', (v) => Math.max(4, parseInt(v, 10) || 12) + 'px');
  bindVar('cds_mob_btn_size', '--cds-mob-btn-size', (v) => Math.max(28, parseInt(v, 10) || 36) + 'px');
  bindVar('cds_mob_btn_gap', '--cds-mob-btn-gap', (v) => Math.max(0, parseInt(v, 10) || 6) + 'px');

  bind('cds_ftr_logo_h', (to) => {
    const h = Math.max(16, parseInt(to, 10) || 40);
    setScopeVar('.cds-lk--footer', '--lk-h', h + 'px');
    setScopeVar('.cds-lk--footer', '--lk-hm', Math.max(16, Math.round(h * 0.85)) + 'px');
  });
  bind('cds_ftr_logo_h_chan', (to) => {
    const h = Math.max(14, parseInt(to, 10) || 36);
    setScopeVar('.cds-lk--footer', '--lk-hc', h + 'px');
    setScopeVar('.cds-lk--footer', '--lk-hcm', Math.max(14, Math.round(h * 0.85)) + 'px');
  });
  bind('cds_ftr_logo_gap', (to) => {
    const g = Math.max(0, parseInt(to, 10) || 14);
    setScopeVar('.cds-lk--footer', '--lk-gap', g + 'px');
    setScopeVar('.cds-lk--footer', '--lk-gapm', Math.max(4, Math.round(g * 0.7)) + 'px');
  });

  bind('cds_brand_sub', (to) => {
    const txt = String(to || '').trim();
    if (document.body) {
      document.body.style.setProperty('--cds-brand-sub', txt ? JSON.stringify(txt) : 'none');
    }
  });

  // ============================================================
  // 4. CORES GLOBAIS
  // ============================================================
  const colorMap = {
    cds_color_bg:      '--cds-color-bg',
    cds_color_card:    '--cds-color-bg-card',
    cds_color_primary: '--cds-color-primary',
    cds_color_accent:  '--cds-color-accent',
    cds_color_accent2: '--cds-color-accent2',
    cds_color_text:    '--cds-color-text',
    cds_color_muted:   '--cds-color-text-muted',
    cds_color_border:  '--cds-color-border',
  };
  Object.keys(colorMap).forEach((id) => bindVar(id, colorMap[id]));

  // ============================================================
  // 5. TIPOGRAFIA & ESCALA
  // ============================================================
  bindVar('cds_font_weight_heading', '--cds-weight-heading');
  bindVar('cds_font_weight_body', '--cds-weight-body');
  bindVar('cds_font_size_base', '--cds-font-size-base', (v) => (parseInt(v, 10) || 16) + 'px');
  bindVar('cds_font_size_h1', '--cds-font-size-h1', (v) => (parseInt(v, 10) || 36) + 'px');
  bindVar('cds_font_size_h2', '--cds-font-size-h2', (v) => (parseInt(v, 10) || 28) + 'px');
  bindVar('cds_font_size_h3', '--cds-font-size-h3', (v) => (parseInt(v, 10) || 22) + 'px');
  bindVar('cds_typography_line_height', '--cds-line-height-body', (v) => String(parseFloat(v) || 1.75));
  bindVar('cds_typography_letter_spacing', '--cds-letter-spacing-body', (v) => (parseFloat(v) || 0) + 'em');
  bindVar('cds_typography_word_spacing', '--cds-word-spacing-body', (v) => (parseFloat(v) || 0) + 'em');

  bindVar('cds33_font_percent', '--cds33-scale', (v) => String(Math.max(90, Math.min(115, parseInt(v, 10) || 100)) / 100));
  bindVar('cds33_spacing_percent', '--cds33-space', (v) => String(Math.max(75, Math.min(140, parseInt(v, 10) || 100)) / 100));
  bindVar('cds_finish_radius', '--cds-finish-radius', (v) => Math.max(0, Math.min(28, parseInt(v, 10) || 14)) + 'px');

  // ============================================================
  // 6. SIDEBAR, SECOES & BANNER HERO
  // ============================================================
  bindVar('cds_sidebar_width', '--cds-sidebar-width', (v) => Math.max(220, parseInt(v, 10) || 300) + 'px');

  bindVar('cds_banner_bg', '--cds-banner-bg');
  bindVar('cds_banner_spacing', '--cds-banner-spacing', (v) => Math.max(0, parseInt(v, 10) || 0) + 'px');
  bindVar('cds_banner_max_width', '--cds-banner-max-width', (v) => {
    const n = parseInt(v, 10) || 0;
    return n >= 600 ? n + 'px' : '';
  });

  // ============================================================
  // 7. BOTAO CTA FLUTUANTE
  // ============================================================
  bindVar('cds_cta_bg', '--cds-cta-bg');
  bindVar('cds_cta_text_color', '--cds-cta-text');
  bindVar('cds_cta_border_color', '--cds-cta-border');
  bindVar('cds_cta_border_width', '--cds-cta-bw', (v) => Math.max(0, parseInt(v, 10) || 0) + 'px');
  bindVar('cds_cta_border_radius', '--cds-cta-br', (v) => {
    const n = Math.max(0, parseInt(v, 10) || 0);
    return n >= 50 ? '9999px' : n + 'px';
  });

  // ============================================================
  // 8. RODAPE (TEXTOS E CORES)
  // ============================================================
  bind('cds_footer_about_text', (to) => {
    const el = document.querySelector('.cds-footer-tagline');
    if (el) el.textContent = to;
  });

  bind('cds_footer_highlight_title', (to) => {
    const hl = document.querySelector('.cds-footer-highlight');
    const title = hl && hl.closest('.cds-footer-col') ? hl.closest('.cds-footer-col').querySelector('.cds-footer-col-title') : null;
    if (title) title.textContent = to;
  });

  [
    ['cds_footer_col1_title', '.cds-footer-col[data-footer-col="1"] .cds-footer-col-title', 'Navegar'],
    ['cds_footer_col2_title', '.cds-footer-col[data-footer-col="2"] .cds-footer-col-title', 'Jogos'],
    ['cds_footer_col3_title', '.cds-footer-col[data-footer-col="3"] .cds-footer-col-title', 'Informações'],
  ].forEach(([id, sel, fallback]) => {
    bind(id, (to) => {
      const el = document.querySelector(sel);
      if (el) el.textContent = (to && String(to).trim()) ? to : fallback;
    });
  });

  bindVar('cds_footer_bg', '--cds-footer-bg');
  bindVar('cds_footer_text', '--cds-footer-text');
  bindVar('cds_footer_accent', '--cds-footer-accent');
  bindVar('cds_footer_border', '--cds-footer-border');

  // ============================================================
  // 9. LOJA RESERVA INK (v5.4.9 / v5.6.1)
  // ============================================================
  bind('cds_reserva_preset', (to) => {
    document.querySelectorAll('.cds-reserva').forEach((el) => {
      el.classList.remove('cds-reserva--preset-premium', 'cds-reserva--preset-minimal', 'cds-reserva--preset-neon', 'cds-reserva--preset-compact');
      el.classList.add('cds-reserva--preset-' + (to || 'premium'));
    });
  });
  bind('cds_reserva_nav_position', (to) => {
    document.querySelectorAll('.cds-reserva').forEach((el) => {
      el.classList.remove('cds-reserva--nav-both', 'cds-reserva--nav-overlay', 'cds-reserva--nav-header');
      el.classList.add('cds-reserva--nav-' + (to || 'both'));
    });
  });
  bind('cds_reserva_indicator_style', (to) => {
    document.querySelectorAll('.cds-reserva').forEach((el) => {
      el.classList.remove('cds-reserva--ind-both', 'cds-reserva--ind-progress', 'cds-reserva--ind-dots', 'cds-reserva--ind-none');
      el.classList.add('cds-reserva--ind-' + (to || 'both'));
    });
  });
  bind('cds_reserva_columns_desktop', (to) => {
    setScopeVar('.cds-reserva', '--cds-reserva-cols-desktop', String(Math.max(1, Math.min(6, parseInt(to, 10) || 4))));
  });
  bind('cds_reserva_gap_desktop', (to) => {
    setScopeVar('.cds-reserva', '--cds-reserva-gap-desktop', Math.max(0, Math.min(64, parseInt(to, 10) || 18)) + 'px');
  });
  bind('cds_reserva_eyebrow_text', (to) => {
    document.querySelectorAll('.cds-reserva__eyebrow-txt').forEach((el) => { el.textContent = to; });
  });
  bind('cds_reserva_title', (to) => {
    document.querySelectorAll('.cds-reserva__title').forEach((el) => { el.textContent = to; });
  });
  bind('cds_reserva_subtitle', (to) => {
    document.querySelectorAll('.cds-reserva__subtitle').forEach((el) => { el.textContent = to; });
  });
  bind('cds_reserva_all_label', (to) => {
    document.querySelectorAll('.cds-reserva__all-txt').forEach((el) => { el.textContent = to; });
  });
  bind('cds_reserva_button_label', (to) => {
    document.querySelectorAll('.cds-reserva-card__btn-txt').forEach((el) => { el.textContent = to; });
  });
  bind('cds_reserva_radius', (to) => {
    const px = Math.max(0, Math.min(32, parseInt(to, 10) || 0)) + 'px';
    setScopeVar('.cds-reserva', '--cds-reserva-radius', px);
  });
  const reservaColorMap = {
    cds_reserva_section_bg:   '--cds-reserva-section-bg',
    cds_reserva_card_bg:      '--cds-reserva-card-bg',
    cds_reserva_text_color:   '--cds-reserva-text',
    cds_reserva_muted_color:  '--cds-reserva-muted',
    cds_reserva_accent_color: '--cds-reserva-accent',
    cds_reserva_button_bg:    '--cds-reserva-button-bg',
    cds_reserva_button_text:  '--cds-reserva-button-text',
    cds_reserva_border_color: '--cds-reserva-border',
  };
  Object.keys(reservaColorMap).forEach((id) => {
    bind(id, (to) => setScopeVar('.cds-reserva', reservaColorMap[id], to));
  });
  bind('cds_reserva_avatar_size', (to) => {
    setScopeVar('.cds-reserva', '--cds-reserva-avatar-size', Math.max(40, Math.min(104, parseInt(to, 10) || 62)) + 'px');
  });
  bind('cds_reserva_cover_height', (to) => {
    setScopeVar('.cds-reserva', '--cds-reserva-cover-h', Math.max(80, Math.min(300, parseInt(to, 10) || 150)) + 'px');
  });
  bind('cds_reserva_cover_overlay', (to) => {
    setScopeVar('.cds-reserva', '--cds-reserva-cover-overlay', String(Math.max(10, Math.min(85, parseInt(to, 10) || 55)) / 100));
  });
  bind('cds_reserva_promo_banner_radius', (to) => {
    setScopeVar('.cds-reserva', '--cds-reserva-banner-radius', Math.max(0, Math.min(28, parseInt(to, 10) || 14)) + 'px');
  });

  // ============================================================
  // 10. WIDGETS AJUSTÁVEIS & AGENDA + DISCORD LADO A LADO (v5.6.0)
  // ============================================================
  bind('cds_widget_padding', (to) => setVar('--cds-widget-pad', Math.max(10, Math.min(34, parseInt(to, 10) || 18)) + 'px'));
  bind('cds_widget_gap', (to) => setVar('--cds-widget-gap', Math.max(8, Math.min(36, parseInt(to, 10) || 16)) + 'px'));
  bind('cds_widget_radius', (to) => setVar('--cds-widget-radius', Math.max(0, Math.min(28, parseInt(to, 10) || 16)) + 'px'));
  bind('cds_widget_title_size', (to) => setVar('--cds-widget-title-size', Math.max(13, Math.min(24, parseInt(to, 10) || 16)) + 'px'));
  bind('cds_widget_show_icons', (to) => {
    document.body.classList.toggle('cds-widgets-no-icons', !to);
  });
  bindVar('cds_widget_accent_color', '--cds-widget-accent');
  bindVar('cds_widget_bg_color', '--cds-widget-bg');

  bind('cds_agenda_layout_style', (to) => {
    const layout = (to && to !== 'panel') ? to : 'showcase';
    document.querySelectorAll('.cds-tw2').forEach((el) => {
      el.classList.remove('is-layout-showcase', 'is-layout-spotlight', 'is-layout-timeline', 'is-layout-auto', 'is-layout-wide', 'is-layout-card', 'is-layout-strip');
      el.classList.add('is-layout-' + layout);
    });
  });

  bind('cds_home_duo_gap', (to) => setVar('--cds-duo-gap', Math.max(10, Math.min(40, parseInt(to, 10) || 20)) + 'px'));
  bind('cds_home_duo_title', (to) => {
    document.querySelectorAll('.cds-home-duo-title-txt').forEach((el) => { el.textContent = to; });
  });
  bind('cds_home_duo_ratio', (to) => {
    document.querySelectorAll('.cds-home-duo').forEach((el) => {
      el.classList.remove('cds-duo-ratio-65_35', 'cds-duo-ratio-60_40', 'cds-duo-ratio-50_50', 'cds-duo-ratio-70_30');
      el.classList.add('cds-duo-ratio-' + (to || '65_35'));
    });
  });
  bind('cds_home_duo_order', (to) => {
    document.querySelectorAll('.cds-home-duo').forEach((el) => {
      el.classList.remove('cds-duo-order-agenda_first', 'cds-duo-order-discord_first');
      el.classList.add('cds-duo-order-' + (to || 'agenda_first'));
    });
  });

  // ============================================================
  // 11. MENU DO HEADER & DRAWER MOBILE AO VIVO (v5.6.1)
  // ============================================================
  bind('elv_header_menu_preset', (to) => {
    document.body.classList.remove('elv-menu-preset-pill', 'elv-menu-preset-floating', 'elv-menu-preset-underline', 'elv-menu-preset-classic');
    document.body.classList.add('elv-menu-preset-' + (to || 'pill'));
  });
  bind('elv_header_51_mobile_style', (to) => {
    document.body.classList.remove('elv-mobile-style-sheet', 'elv-mobile-style-drawer', 'elv-mobile-style-fullscreen');
    document.body.classList.add('elv-mobile-style-' + (to || 'sheet'));
  });
  bind('elv_header_51_mobile_side', (to) => {
    document.body.classList.remove('elv-mobile-side-right', 'elv-mobile-side-left');
    document.body.classList.add('elv-mobile-side-' + (to || 'right'));
  });
  bind('elv_header_51_menu_font_size', (to) => setVar('--elv-header-menu-size', Math.max(11, Math.min(17, parseInt(to, 10) || 13)) + 'px'));
  bind('elv_header_51_menu_padding', (to) => setVar('--elv-header-menu-padding', Math.max(4, Math.min(20, parseInt(to, 10) || 10)) + 'px'));
  bind('elv_header_51_menu_radius', (to) => setVar('--elv-header-menu-radius', Math.max(0, Math.min(24, parseInt(to, 10) || 12)) + 'px'));
  bind('elv_header_51_menu_gap', (to) => setVar('--elv-header-menu-gap', Math.max(0, Math.min(14, parseInt(to, 10) || 4)) + 'px'));
  bind('elv_header_51_dropdown_radius', (to) => setVar('--elv-header-dropdown-radius', Math.max(4, Math.min(28, parseInt(to, 10) || 14)) + 'px'));
  bind('elv_header_51_dropdown_blur', (to) => setVar('--elv-header-dropdown-blur', Math.max(0, Math.min(28, parseInt(to, 10) || 16)) + 'px'));
  bind('elv_header_51_mobile_width', (to) => setVar('--elv-header-mobile-width', Math.max(260, Math.min(420, parseInt(to, 10) || 340)) + 'px'));
  bind('elv_header_51_mobile_blur', (to) => setVar('--elv-header-mobile-blur', Math.max(0, Math.min(28, parseInt(to, 10) || 16)) + 'px'));
  bind('elv_header_51_action_radius', (to) => setVar('--elv-header-action-radius', Math.max(0, Math.min(24, parseInt(to, 10) || 12)) + 'px'));
  bindVar('elv_header_51_menu_text_color', '--elv-header-menu-text');
  bindVar('elv_header_51_menu_active_color', '--elv-header-menu-active');
  bindVar('elv_header_51_menu_hover_color', '--elv-header-menu-hover');
  bindVar('elv_header_51_dropdown_bg', '--elv-header-dropdown-bg');
  bindVar('elv_header_51_dropdown_border', '--elv-header-dropdown-border');
  bindVar('elv_header_51_mobile_bg', '--elv-header-mobile-bg');

  // ============================================================
  // 12. HUB EDITORIAL: TÍTULO DE NOTÍCIAS, CARD DESTAQUE E 3 SEÇÕES (v5.6.3)
  // ============================================================
  bind('cds_home_news_title', (to) => {
    document.querySelectorAll('.cds-home-news-title-txt').forEach((el) => {
      el.textContent = (to && String(to).trim()) ? to : 'Últimas Notícias';
    });
  });
  bind('cds_home_news_subtitle', (to) => {
    document.querySelectorAll('.cds-home-news-subtitle-txt').forEach((el) => { el.textContent = to || ''; });
  });
  bind('cds_home_news_accent', (to) => {
    setScopeVar('.cds-news-section-head', '--cds-news-accent', to);
  });
  bind('cds_featured_card_style', (to) => {
    document.querySelectorAll('.cds-post-featured').forEach((el) => {
      el.classList.remove('cds-feat-style-split', 'cds-feat-style-overlay', 'cds-feat-style-magazine');
      if (to && to !== 'none') el.classList.add('cds-feat-style-' + to);
    });
  });
  bind('cds_featured_card_label', (to) => {
    document.querySelectorAll('.cds-post-featured .cds-feat-label').forEach((el) => {
      el.textContent = (to && String(to).trim()) ? to : 'Destaque';
    });
  });
  [1, 2, 3].forEach((n) => {
    bind('cds_ed_sec_' + n + '_title', (to) => {
      document.querySelectorAll('.cds-ed-sec[data-ed-slot="ed_' + n + '"] .cds-ed-title-txt').forEach((el) => {
        if (to && String(to).trim()) el.textContent = to;
      });
    });
    bind('cds_ed_sec_' + n + '_color', (to) => {
      setScopeVar('.cds-ed-sec[data-ed-slot="ed_' + n + '"]', '--ed-accent', to);
    });
  });
})();
