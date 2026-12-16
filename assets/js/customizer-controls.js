/**
 * Customizer Controls UI — Cidade dos Sims v5.4.8
 *
 * 1. Sincronia instantânea (client-side) de visibilidade condicional entre controles.
 * 2. Títulos divisores leves e organizados dentro das seções mais densas.
 * 3. Atalhos rápidos de visualização (Desktop / Celular) nos blocos responsivos.
 */
(() => {
  'use strict';

  if (typeof wp === 'undefined' || !wp.customize) return;

  const api = wp.customize;

  const bool = (val) => {
    if (typeof val === 'boolean') return val;
    if (typeof val === 'number') return val !== 0;
    const s = String(val || '').toLowerCase();
    return s === '1' || s === 'true' || s === 'yes' || s === 'on';
  };

  const get = (id) => {
    const s = api(id);
    return s ? s.get() : undefined;
  };

  const netsHdr = [
    'youtube', 'twitch', 'tiktok', 'instagram', 'twitter',
    'facebook', 'facebook_group', 'discord', 'whatsapp', 'telegram', 'linkedin',
  ];
  const netsFtr = [
    'youtube', 'twitch', 'tiktok', 'instagram', 'twitter',
    'facebook', 'facebook_group', 'discord', 'whatsapp', 'telegram',
  ];
  const netsShr = [
    'whatsapp', 'telegram', 'twitter', 'facebook', 'linkedin', 'pinterest', 'reddit', 'email',
  ];

  /**
   * Regras declarativas: [ [deps], [childIds], predicate() ]
   * Espelha exatamente os active_callback de inc/cds-admin-4-0.php.
   */
  const rules = [
    [
      ['cds_skin'],
      ['cds_brand_sub'],
      () => String(get('cds_skin') || 'classic').indexOf('creator') === 0,
    ],
    [
      ['cds_creator_logo'],
      ['cds_lk_main_img', 'cds_lk_h_desk', 'cds_lk_h_mob', 'cds_lk_fx', 'cds_show_channel_logo'],
      () => bool(get('cds_creator_logo')),
    ],
    [
      ['cds_creator_logo', 'cds_show_channel_logo'],
      ['cds_lk_channel_img', 'cds_lk_channel_url', 'cds_lk_h_chan', 'cds_lk_h_chan_mob', 'cds_lk_gap', 'cds_lk_gap_mob', 'cds_lk_sep', 'cds_lk_chan_mobile'],
      () => bool(get('cds_creator_logo')) && bool(get('cds_show_channel_logo')),
    ],
    [
      ['cds_font_family'],
      ['cds_font_custom_url', 'cds_font_custom_name'],
      () => String(get('cds_font_family') || '') === 'custom',
    ],
    [
      ['cds32_sidebar_position'],
      ['cds_widgets_section_scope', 'cds_widgets_section_cols', 'cds_widgets_section_style', 'cds_widgets_section_density', 'cds_widgets_section_title'],
      () => String(get('cds32_sidebar_position') || 'right') === 'sections',
    ],
    [
      ['cds32_sidebar_position', 'cds_widgets_section_scope'],
      ['cds_sidebar_width'],
      () => {
        const pos = String(get('cds32_sidebar_position') || 'right');
        const scope = String(get('cds_widgets_section_scope') || 'all');
        return pos !== 'none' && !(pos === 'sections' && scope === 'all');
      },
    ],
    [
      ['cds32_post_layout'],
      ['cds32_grid_columns', 'cds32_mobile_columns'],
      () => String(get('cds32_post_layout') || 'editorial') !== 'list',
    ],
    [
      ['cds_topbar_enabled'],
      ['cds_topbar_label', 'cds_topbar_text'],
      () => bool(get('cds_topbar_enabled')),
    ],
    [
      ['elv_header_show_cta'],
      ['elv_header_cta_label', 'elv_header_cta_url', 'elv_header_cta_bg', 'elv_header_cta_text_color'],
      () => bool(get('elv_header_show_cta')),
    ],
    [
      ['elv_header_show_socials'],
      ['cds_hdr_use_brand_colors', 'cds_hdr_icon_color'].concat(netsHdr.map((k) => `cds_hdr_${k}_enabled`)),
      () => bool(get('elv_header_show_socials')),
    ],
    [
      ['elv_header_show_socials', 'cds_hdr_use_brand_colors'],
      ['cds_hdr_icon_hover_color'],
      () => bool(get('elv_header_show_socials')) && !bool(get('cds_hdr_use_brand_colors')),
    ],
    [
      ['elv_header_51_style'],
      ['elv_header_51_gradient_color'],
      () => String(get('elv_header_51_style') || 'glass') === 'gradient',
    ],
    [
      ['elv_header_51_style'],
      ['elv_header_51_blur'],
      () => String(get('elv_header_51_style') || 'glass') !== 'transparent',
    ],
    [
      ['cds_ftr_dual_logo'],
      ['cds_ftr_logo_main_img', 'cds_ftr_logo_h', 'cds_ftr_show_channel_logo'],
      () => bool(get('cds_ftr_dual_logo')),
    ],
    [
      ['cds_ftr_dual_logo', 'cds_ftr_show_channel_logo'],
      ['cds_ftr_logo_channel_img', 'cds_ftr_logo_channel_url', 'cds_ftr_logo_h_chan', 'cds_ftr_logo_gap', 'cds_ftr_logo_sep'],
      () => bool(get('cds_ftr_dual_logo')) && bool(get('cds_ftr_show_channel_logo')),
    ],
    [
      ['cds_ftr_use_brand_colors'],
      ['cds_ftr_icon_hover_color'],
      () => !bool(get('cds_ftr_use_brand_colors')),
    ],
    [
      ['cds_footer_ads_banner_img'],
      ['cds_footer_ads_banner_url'],
      () => String(get('cds_footer_ads_banner_img') || '').trim() !== '',
    ],
    [
      ['cds_banner_enabled'],
      [
        'cds_banner_categories', 'cds_banner_tags', 'cds_banner_scroll_speed', 'cds_banner_num_posts',
        'cds_banner_bg', 'cds_banner_overlay', 'cds_banner_height', 'cds_banner_text_position',
        'cds_banner_transition', 'cds_banner_overlay_style', 'cds_banner_width', 'cds_banner_spacing',
        'cds_banner_ken_burns', 'cds_banner_img_filter', 'cds_banner_caption_anim',
        'cds_banner_indicator_style', 'cds_banner_mobile_layout',
      ],
      () => bool(get('cds_banner_enabled')),
    ],
    [
      ['cds_banner_enabled', 'cds_banner_width'],
      ['cds_banner_max_width'],
      () => bool(get('cds_banner_enabled')) && String(get('cds_banner_width') || 'contained') !== 'full',
    ],
    [
      ['cds_cta_url'],
      ['cds_cta_label', 'cds_cta_icon', 'cds_cta_custom_icon', 'cds_cta_size', 'cds_cta_bg', 'cds_cta_text_color', 'cds_cta_border_width', 'cds_cta_border_radius'],
      () => String(get('cds_cta_url') || '').trim() !== '',
    ],
    [
      ['cds_cta_url', 'cds_cta_border_width'],
      ['cds_cta_border_color'],
      () => String(get('cds_cta_url') || '').trim() !== '' && (parseInt(get('cds_cta_border_width'), 10) || 0) > 0,
    ],
    [
      ['cds_community_enabled'],
      ['cds_community_title', 'cds_community_text'],
      () => bool(get('cds_community_enabled')),
    ],
    [
      ['cds_related_enabled'],
      ['cds_related_title', 'cds_related_count'],
      () => bool(get('cds_related_enabled')),
    ],
    [
      ['cds_share_position'],
      ['cds_shr_use_brand_colors', 'cds_shr_icon_color', 'cds_shr_copy_enabled'].concat(netsShr.map((k) => `cds_shr_${k}_enabled`)),
      () => String(get('cds_share_position') || 'after_tags') !== 'hidden',
    ],
    [
      ['cds_share_position', 'cds_shr_use_brand_colors'],
      ['cds_shr_icon_hover_color'],
      () => String(get('cds_share_position') || 'after_tags') !== 'hidden' && !bool(get('cds_shr_use_brand_colors')),
    ],
    // Loja Reserva INK (v5.4.9 / v5.6.0 / v5.6.1)
    [['cds_reserva_scroll_mode'], ['cds_reserva_scroll_step', 'cds_reserva_nav_position', 'cds_reserva_indicator_style', 'cds_reserva_show_arrows', 'cds_reserva_show_dots', 'cds_reserva_autoplay'], () => String(get('cds_reserva_scroll_mode') || 'smooth') !== 'grid'],
    [['cds_reserva_scroll_mode', 'cds_reserva_autoplay'], ['cds_reserva_autoplay_seconds'], () => String(get('cds_reserva_scroll_mode') || 'smooth') !== 'grid' && (bool(get('cds_reserva_autoplay')) || String(get('cds_reserva_scroll_mode') || 'smooth') === 'marquee')],
    [
      ['cds_reserva_show_advanced'],
      [
        'cds_reserva_gap_desktop', 'cds_reserva_padding_x_desktop', 'cds_reserva_padding_y_desktop',
        'cds_reserva_margin_top_desktop', 'cds_reserva_margin_bottom_desktop',
        'cds_reserva_gap_tablet', 'cds_reserva_padding_x_tablet', 'cds_reserva_padding_y_tablet',
        'cds_reserva_margin_top_tablet', 'cds_reserva_margin_bottom_tablet',
        'cds_reserva_gap_mobile', 'cds_reserva_padding_x_mobile', 'cds_reserva_padding_y_mobile',
        'cds_reserva_margin_top_mobile', 'cds_reserva_margin_bottom_mobile',
        'cds_reserva_section_bg', 'cds_reserva_card_bg', 'cds_reserva_text_color',
        'cds_reserva_muted_color', 'cds_reserva_accent_color', 'cds_reserva_button_bg',
        'cds_reserva_button_text', 'cds_reserva_border_color',
      ],
      () => bool(get('cds_reserva_show_advanced')),
    ],
    [['cds_reserva_avatar_url'], ['cds_reserva_avatar_size', 'cds_reserva_avatar_shape'], () => String(get('cds_reserva_avatar_url') || '').trim() !== ''],
    [['cds_reserva_cover_url'], ['cds_reserva_cover_height', 'cds_reserva_cover_position', 'cds_reserva_cover_overlay'], () => String(get('cds_reserva_cover_url') || '').trim() !== ''],
    [['cds_reserva_promo_banner_url'], ['cds_reserva_promo_banner_link', 'cds_reserva_promo_banner_alt', 'cds_reserva_promo_banner_pos', 'cds_reserva_promo_banner_radius'], () => String(get('cds_reserva_promo_banner_url') || '').trim() !== ''],
    [['cds_reserva_show_eyebrow'], ['cds_reserva_eyebrow_text'], () => bool(get('cds_reserva_show_eyebrow'))],
    [['cds_reserva_show_title'], ['cds_reserva_title'], () => bool(get('cds_reserva_show_title'))],
    [['cds_reserva_show_subtitle'], ['cds_reserva_subtitle'], () => bool(get('cds_reserva_show_subtitle'))],
    [['cds_reserva_show_all'], ['cds_reserva_all_label'], () => bool(get('cds_reserva_show_all'))],
    [['cds_reserva_show_button'], ['cds_reserva_button_label', 'cds_reserva_button_style'], () => bool(get('cds_reserva_show_button'))],
    [['cds_reserva_show_old_price'], ['cds_reserva_show_savings'], () => bool(get('cds_reserva_show_old_price'))],
    // Widgets globais & Agenda + Discord lado a lado na Home (v5.6.0)
    [
      ['cds32_sidebar_position'],
      ['cds_widget_card_style', 'cds_widget_padding', 'cds_widget_gap', 'cds_widget_radius', 'cds_widget_title_size', 'cds_widget_show_icons', 'cds_widget_accent_color', 'cds_widget_bg_color'],
      () => String(get('cds32_sidebar_position') || 'right') !== 'none',
    ],
    [
      ['cds_home_duo_enabled'],
      ['cds_home_duo_position', 'cds_home_duo_ratio', 'cds_home_duo_order', 'cds_home_duo_title', 'cds_home_duo_gap', 'cds_home_duo_agenda_limit'],
      () => bool(get('cds_home_duo_enabled')),
    ],
    // Hub Editorial: 3 Seções por Categoria + Card Destaque (v5.6.3)
    [
      ['cds_featured_card_style'],
      ['cds_featured_card_label'],
      () => String(get('cds_featured_card_style') || 'split') !== 'none',
    ],
    [
      ['cds_ed_sec_1_enabled'],
      ['cds_ed_sec_1_cat', 'cds_ed_sec_1_title', 'cds_ed_sec_1_style', 'cds_ed_sec_1_color', 'cds_ed_sec_1_icon', 'cds_ed_sec_1_limit', 'cds_ed_sec_1_pos'],
      () => bool(get('cds_ed_sec_1_enabled')),
    ],
    [
      ['cds_ed_sec_2_enabled'],
      ['cds_ed_sec_2_cat', 'cds_ed_sec_2_title', 'cds_ed_sec_2_style', 'cds_ed_sec_2_color', 'cds_ed_sec_2_icon', 'cds_ed_sec_2_limit', 'cds_ed_sec_2_pos'],
      () => bool(get('cds_ed_sec_2_enabled')),
    ],
    [
      ['cds_ed_sec_3_enabled'],
      ['cds_ed_sec_3_cat', 'cds_ed_sec_3_title', 'cds_ed_sec_3_style', 'cds_ed_sec_3_color', 'cds_ed_sec_3_icon', 'cds_ed_sec_3_limit', 'cds_ed_sec_3_pos'],
      () => bool(get('cds_ed_sec_3_enabled')),
    ],
  ];

  // Regras individuais por rede social (expande URL/ícone só quando a rede está ativa)
  netsHdr.forEach((k) => {
    rules.push([
      ['elv_header_show_socials', `cds_hdr_${k}_enabled`],
      [`cds_hdr_${k}_url`, `cds_hdr_${k}_icon`],
      () => bool(get('elv_header_show_socials')) && bool(get(`cds_hdr_${k}_enabled`)),
    ]);
  });
  netsFtr.forEach((k) => {
    rules.push([
      [`cds_ftr_${k}_enabled`],
      [`cds_ftr_${k}_url`, `cds_ftr_${k}_icon`],
      () => bool(get(`cds_ftr_${k}_enabled`)),
    ]);
  });
  netsShr.forEach((k) => {
    rules.push([
      ['cds_share_position', `cds_shr_${k}_enabled`],
      [`cds_shr_${k}_icon`],
      () => String(get('cds_share_position') || 'after_tags') !== 'hidden' && bool(get(`cds_shr_${k}_enabled`)),
    ]);
  });

  const bindRule = ([deps, targets, testFn]) => {
    const sync = () => {
      const show = !!testFn();
      targets.forEach((cid) => {
        api.control(cid, (ctrl) => {
          ctrl.active.set(show);
        });
      });
    };
    deps.forEach((dep) => {
      api(dep, (setting) => setting.bind(sync));
    });
    targets.forEach((cid) => {
      api.control(cid, () => sync());
    });
  };

  /**
   * Divisores visuais leves por assunto dentro de seções longas.
   */
  const sectionDividers = {
    cds_skin_section: [
      { before: 'cds_skin', title: 'Tema visual', badge: 'Geral' },
      { before: 'cds_creator_logo', title: 'Logotipos do cabeçalho', badge: 'Marca' },
      { before: 'cds_mob_header_h', title: 'Cabeçalho no celular e busca', badge: 'Celular', device: 'mobile' },
    ],
    cds32_composition: [
      { before: 'cds32_sidebar_position', title: 'Barra lateral ou seções abaixo', badge: 'Estrutura' },
      { before: 'cds_widget_card_style', title: 'Aparência ajustável dos widgets', badge: 'Widgets', when: () => String(get('cds32_sidebar_position') || 'right') !== 'none' },
      { before: 'cds_agenda_layout_style', title: 'Agenda de Lives e Discord na Home', badge: 'Comunidade' },
      { before: 'cds32_post_layout', title: 'Grade e cards de notícias', badge: 'Home' },
      { before: 'cds32_nav_position', title: 'Alinhamento de menu e compartilhamento', badge: 'Posição' },
    ],
    elv_header_custom: [
      { before: 'elv_header_show_socials', title: 'Botões visíveis no cabeçalho', badge: 'Atalhos' },
      { before: 'elv_header_cta_label', title: 'Botão de destaque (CTA)', badge: 'CTA', when: () => bool(get('elv_header_show_cta')) },
      { before: 'cds_hdr_use_brand_colors', title: 'Redes sociais do topo e drawer', badge: 'Sociais', when: () => bool(get('elv_header_show_socials')) },
    ],
    elv_header_advanced: [
      { before: 'elv_header_menu_preset', title: 'Estilo do menu e cabeçalho', badge: 'Menu' },
      { before: 'elv_header_51_mobile_style', title: 'Menu lateral mobile (Drawer)', badge: 'Celular', device: 'mobile' },
      { before: 'elv_header_51_menu_font_size', title: 'Tamanhos, espaçamento e dropdowns', badge: 'Ajustes' },
      { before: 'elv_header_51_bg_color', title: 'Cores do cabeçalho e menu (opcional)', badge: 'Cores' },
    ],
    cds_footer: [
      { before: 'cds_ftr_dual_logo', title: 'Logotipos do rodapé', badge: 'Marca' },
      { before: 'cds_footer_about_text', title: 'Textos e títulos das colunas', badge: 'Conteúdo' },
      { before: 'cds_footer_bg', title: 'Cores do rodapé', badge: 'Visual' },
      { before: 'cds_ftr_use_brand_colors', title: 'Redes sociais do rodapé', badge: 'Sociais' },
      { before: 'cds_footer_ads_adsense', title: 'Publicidade no rodapé', badge: 'Anúncios' },
    ],
    cds_hero_banner: [
      { before: 'cds_banner_categories', title: 'Quais notícias entram nos slides', badge: 'Filtros', when: () => bool(get('cds_banner_enabled')) },
      { before: 'cds_banner_bg', title: 'Tamanho, estilo e animações', badge: 'Visual', when: () => bool(get('cds_banner_enabled')) },
    ],
    cds_post_content: [
      { before: 'cds_related_enabled', title: 'Posts relacionados (Veja Também)', badge: 'Post' },
      { before: 'cds_reading_time_enabled', title: 'Leitura e comentários', badge: 'Interação' },
    ],
    cds_share: [
      { before: 'cds_share_position', title: 'Onde exibir', badge: 'Posição' },
      { before: 'cds_shr_use_brand_colors', title: 'Redes ativas e ícones', badge: 'Redes', when: () => String(get('cds_share_position') || 'after_tags') !== 'hidden' },
    ],
    cds_editorial_sections: [
      { before: 'cds_ed_sec_1_enabled', title: 'Seção Editorial 1 (Destaque principal)', badge: 'Tipo 1' },
      { before: 'cds_ed_sec_2_enabled', title: 'Seção Editorial 2 (Destaque secundário)', badge: 'Tipo 2' },
      { before: 'cds_ed_sec_3_enabled', title: 'Seção Editorial 3 (Vitrine cinemática)', badge: 'Tipo 3' },
    ],
    cds_reserva_ink: [
      { before: 'cds_reserva_enabled', title: 'Catálogo e posição no site', badge: 'Loja' },
      { before: 'cds_reserva_preset', title: 'Preset pronto e rolagem premium', badge: '1 clique' },
      { before: 'cds_reserva_avatar_url', title: 'Avatar, Capa e Banner promocional', badge: 'Mídia' },
      { before: 'cds_reserva_card_theme', title: 'Visual e enquadramento', badge: 'UX' },
      { before: 'cds_reserva_show_eyebrow', title: 'Textos da vitrine', badge: 'Textos' },
      { before: 'cds_reserva_new_tab', title: 'Exibição, preços e colunas', badge: 'Colunas' },
      { before: 'cds_reserva_show_advanced', title: 'Ajustes avançados (opcional)', badge: 'Avançado' },
      { before: 'cds_reserva_gap_desktop', title: 'Espaçamentos por dispositivo', badge: 'Espaço', device: 'mobile', when: () => bool(get('cds_reserva_show_advanced')) },
      { before: 'cds_reserva_section_bg', title: 'Cores personalizadas (opcional)', badge: 'Cores', when: () => bool(get('cds_reserva_show_advanced')) },
    ],
  };

  const refreshMap = {};

  const renderSectionDividers = (secId, items) => {
    api.section(secId, (section) => {
      let built = false;
      const nodes = [];

      const refreshNodes = () => {
        nodes.forEach(({ li, item }) => {
          const ok = typeof item.when === 'function' ? !!item.when() : true;
          li.style.display = ok ? '' : 'none';
        });
      };
      refreshMap[secId] = refreshNodes;

      const ensureBuilt = () => {
        if (built) {
          refreshNodes();
          return;
        }
        built = true;
        items.forEach((item) => {
          const ctrl = api.control(item.before);
          if (!ctrl || !ctrl.container || !ctrl.container.length) return;
          const el = ctrl.container[0];
          const li = document.createElement('li');
          li.className = 'cds-cz-divider';
          const titleSpan = document.createElement('span');
          titleSpan.className = 'cds-cz-divider-title';
          titleSpan.textContent = item.title;
          li.appendChild(titleSpan);

          if (item.device) {
            const devBtn = document.createElement('button');
            devBtn.type = 'button';
            devBtn.className = 'cds-cz-device-btn';
            devBtn.textContent = item.device === 'mobile' ? 'Prévia celular' : 'Prévia PC';
            devBtn.addEventListener('click', () => {
              if (api.previewedDevice) {
                api.previewedDevice.set(item.device);
              }
            });
            li.appendChild(devBtn);
          } else if (item.badge) {
            const b = document.createElement('span');
            b.className = 'cds-cz-divider-badge';
            b.textContent = item.badge;
            li.appendChild(b);
          }

          el.parentNode.insertBefore(li, el);
          nodes.push({ li, item });
        });
        refreshNodes();
      };

      section.expanded.bind((expanded) => {
        if (expanded) setTimeout(ensureBuilt, 20);
      });
    });
  };

  /**
   * Ilustrações em mini-wireframe SVG clicáveis para simplificar a escolha
   * visual de modos e layouts no Personalizador (v5.6.3).
   */
  const wfSvg = (inner) => `<svg class="cds-wf-svg" viewBox="0 0 60 38" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect class="wf-bg" x="1" y="1" width="58" height="36" rx="5"/>${inner}</svg>`;

  const wfPresets = {
    edSecStyle: [
      { value: 'magazine',   label: 'Revista',        sub: 'Manchete + lista',  svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="27" height="17" rx="2"/><rect class="wf-line" x="5" y="25" width="22" height="3" rx="1.5"/><rect class="wf-box" x="5" y="30" width="16" height="2" rx="1"/><rect class="wf-box" x="35" y="6" width="8" height="7" rx="1.5"/><rect class="wf-line" x="45" y="7" width="10" height="2.5" rx="1"/><rect class="wf-box" x="45" y="11" width="7" height="2" rx="1"/><rect class="wf-box" x="35" y="16" width="8" height="7" rx="1.5"/><rect class="wf-line" x="45" y="17" width="10" height="2.5" rx="1"/><rect class="wf-box" x="45" y="21" width="7" height="2" rx="1"/><rect class="wf-box" x="35" y="26" width="8" height="7" rx="1.5"/><rect class="wf-line" x="45" y="27" width="10" height="2.5" rx="1"/>') },
      { value: 'grid_cards', label: 'Grade colorida', sub: 'Cards uniformes',   svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="15" height="12" rx="2"/><rect class="wf-line" x="5" y="20" width="13" height="2.5" rx="1"/><rect class="wf-box" x="5" y="24" width="10" height="2" rx="1"/><rect class="wf-hi" x="22.5" y="6" width="15" height="12" rx="2"/><rect class="wf-line" x="22.5" y="20" width="13" height="2.5" rx="1"/><rect class="wf-box" x="22.5" y="24" width="10" height="2" rx="1"/><rect class="wf-hi" x="40" y="6" width="15" height="12" rx="2"/><rect class="wf-line" x="40" y="20" width="13" height="2.5" rx="1"/><rect class="wf-box" x="40" y="24" width="10" height="2" rx="1"/>') },
      { value: 'hero_strip', label: 'Capas',          sub: 'Texto sobre foto',  svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="15" height="26" rx="2.5"/><rect x="7" y="24" width="11" height="2.5" rx="1" fill="#fff"/><rect x="7" y="28" width="7" height="1.8" rx=".9" fill="#fff" opacity=".75"/><rect class="wf-hi" x="22.5" y="6" width="15" height="26" rx="2.5"/><rect x="24.5" y="24" width="11" height="2.5" rx="1" fill="#fff"/><rect x="24.5" y="28" width="7" height="1.8" rx=".9" fill="#fff" opacity=".75"/><rect class="wf-hi" x="40" y="6" width="15" height="26" rx="2.5"/><rect x="42" y="24" width="11" height="2.5" rx="1" fill="#fff"/><rect x="42" y="28" width="7" height="1.8" rx=".9" fill="#fff" opacity=".75"/>') },
    ],
  };

  const wireframeControls = {
    cds32_sidebar_position: {
      section: 'cds32_composition',
      items: [
        { value: 'right',    label: 'Lateral direita',  sub: 'Clássico 2 col.',    svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="33" height="12" rx="2"/><rect class="wf-box" x="5" y="21" width="15" height="11" rx="2"/><rect class="wf-box" x="23" y="21" width="15" height="11" rx="2"/><rect class="wf-ac" x="42" y="6" width="13" height="26" rx="2"/>') },
        { value: 'left',     label: 'Lateral esquerda', sub: 'Widgets à esq.',     svg: wfSvg('<rect class="wf-ac" x="5" y="6" width="13" height="26" rx="2"/><rect class="wf-hi" x="22" y="6" width="33" height="12" rx="2"/><rect class="wf-box" x="22" y="21" width="15" height="11" rx="2"/><rect class="wf-box" x="40" y="21" width="15" height="11" rx="2"/>') },
        { value: 'sections', label: 'Seções abaixo',    sub: '100% largura',       svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="14" rx="2"/><rect class="wf-ac" x="5" y="22" width="15" height="10" rx="2"/><rect class="wf-ac" x="22.5" y="22" width="15" height="10" rx="2"/><rect class="wf-ac" x="40" y="22" width="15" height="10" rx="2"/>') },
        { value: 'none',     label: 'Sem widgets',      sub: 'Foco editorial',     svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="50" height="12" rx="2"/><rect class="wf-box" x="5" y="21" width="23" height="11" rx="2"/><rect class="wf-box" x="32" y="21" width="23" height="11" rx="2"/>') },
      ],
    },
    cds32_post_layout: {
      section: 'cds32_composition',
      items: [
        { value: 'editorial', label: 'Editorial',       sub: '1º destaque + grade', svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="13" rx="2"/><rect class="wf-box" x="5" y="21" width="23" height="11" rx="2"/><rect class="wf-box" x="32" y="21" width="23" height="11" rx="2"/>') },
        { value: 'grid',      label: 'Grade uniforme',  sub: 'Cards iguais',        svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="23" height="11" rx="2"/><rect class="wf-hi" x="32" y="6" width="23" height="11" rx="2"/><rect class="wf-box" x="5" y="21" width="23" height="11" rx="2"/><rect class="wf-box" x="32" y="21" width="23" height="11" rx="2"/>') },
        { value: 'list',      label: 'Lista horizontal', sub: 'Foto + texto',       svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="16" height="11" rx="2"/><rect class="wf-line" x="24" y="8" width="28" height="3" rx="1.5"/><rect class="wf-box" x="24" y="13" width="20" height="2.5" rx="1"/><rect class="wf-hi" x="5" y="21" width="16" height="11" rx="2"/><rect class="wf-line" x="24" y="23" width="28" height="3" rx="1.5"/><rect class="wf-box" x="24" y="28" width="20" height="2.5" rx="1"/>') },
        { value: 'compact',   label: 'Grade compacta',  sub: 'Mais denso',          svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="15" height="11" rx="2"/><rect class="wf-hi" x="22.5" y="6" width="15" height="11" rx="2"/><rect class="wf-hi" x="40" y="6" width="15" height="11" rx="2"/><rect class="wf-box" x="5" y="21" width="15" height="11" rx="2"/><rect class="wf-box" x="22.5" y="21" width="15" height="11" rx="2"/><rect class="wf-box" x="40" y="21" width="15" height="11" rx="2"/>') },
      ],
    },
    cds_featured_card_style: {
      section: 'cds50_home_sources',
      items: [
        { value: 'split',    label: 'Editorial Split',  sub: 'Foto esq. + texto',   svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="26" height="26" rx="2.5"/><rect class="wf-ac" x="34" y="8" width="11" height="3.5" rx="1.7"/><rect class="wf-line" x="34" y="14" width="20" height="3" rx="1.5"/><rect class="wf-line" x="34" y="19" width="16" height="3" rx="1.5"/><rect class="wf-box" x="34" y="25" width="18" height="2.5" rx="1"/>') },
        { value: 'overlay',  label: 'Capa Cinemática',  sub: 'Título sobre foto',   svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="28" rx="3"/><rect x="9" y="18" width="12" height="3" rx="1.5" fill="#fff" opacity=".9"/><rect x="9" y="23" width="34" height="3.5" rx="1.5" fill="#fff"/><rect x="9" y="28" width="22" height="2" rx="1" fill="#fff" opacity=".75"/>') },
        { value: 'magazine', label: 'Revista Topo',     sub: 'Foto larga acima',    svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="17" rx="2.5"/><rect class="wf-line" x="5" y="25" width="38" height="3.5" rx="1.5"/><rect class="wf-box" x="5" y="30.5" width="26" height="2" rx="1"/>') },
        { value: 'none',     label: 'Sem destaque',     sub: 'Todos iguais',        svg: wfSvg('<rect class="wf-box" x="5" y="6" width="23" height="11" rx="2"/><rect class="wf-box" x="32" y="6" width="23" height="11" rx="2"/><rect class="wf-box" x="5" y="21" width="23" height="11" rx="2"/><rect class="wf-box" x="32" y="21" width="23" height="11" rx="2"/>') },
      ],
    },
    cds_ed_sec_1_style: { section: 'cds_editorial_sections', cols: 3, items: wfPresets.edSecStyle },
    cds_ed_sec_2_style: { section: 'cds_editorial_sections', cols: 3, items: wfPresets.edSecStyle },
    cds_ed_sec_3_style: { section: 'cds_editorial_sections', cols: 3, items: wfPresets.edSecStyle },
    cds_agenda_layout_style: {
      section: 'cds32_composition',
      items: [
        { value: 'showcase',  label: 'Vitrine Premium', sub: 'Capas + dias',        svg: wfSvg('<rect class="wf-box" x="5" y="5" width="50" height="5" rx="2.5"/><rect class="wf-hi" x="5" y="13" width="15" height="19" rx="2"/><rect class="wf-hi" x="22.5" y="13" width="15" height="19" rx="2"/><rect class="wf-hi" x="40" y="13" width="15" height="19" rx="2"/>') },
        { value: 'spotlight', label: 'Streaming Swipe', sub: 'Carrossel largo',     svg: wfSvg('<rect class="wf-hi" x="5" y="7" width="22" height="24" rx="2.5"/><rect class="wf-hi" x="30" y="7" width="22" height="24" rx="2.5"/><rect class="wf-ac" x="55" y="7" width="3" height="24" rx="1.5"/>') },
        { value: 'timeline',  label: 'Linha do Tempo',  sub: 'Vertical moderna',    svg: wfSvg('<rect class="wf-ac" x="10" y="6" width="2" height="26" rx="1"/><circle class="wf-hi" cx="11" cy="11" r="3"/><rect class="wf-box" x="18" y="7" width="37" height="8" rx="2"/><circle class="wf-hi" cx="11" cy="25" r="3"/><rect class="wf-box" x="18" y="21" width="37" height="8" rx="2"/>') },
        { value: 'wide',      label: 'Grade 2 col.',    sub: 'Clássica semanal',    svg: wfSvg('<rect class="wf-box" x="5" y="5" width="50" height="6" rx="2"/><rect class="wf-hi" x="5" y="14" width="23" height="18" rx="2"/><rect class="wf-hi" x="32" y="14" width="23" height="18" rx="2"/>') },
        { value: 'strip',     label: 'Faixa compacta',  sub: 'Enxuta em 1 linha',   svg: wfSvg('<rect class="wf-hi" x="5" y="11" width="50" height="16" rx="3"/><rect x="9" y="16" width="16" height="5" rx="2" fill="#fff"/><rect x="30" y="16" width="21" height="5" rx="2" fill="#fff" opacity=".7"/>') },
        { value: 'card',      label: 'Cartão vertical', sub: 'Ideal p/ lateral',    svg: wfSvg('<rect class="wf-hi" x="16" y="5" width="28" height="28" rx="3"/><rect x="20" y="9" width="20" height="4" rx="1.5" fill="#fff"/><rect x="20" y="16" width="20" height="5" rx="1.5" fill="#fff" opacity=".75"/><rect x="20" y="24" width="20" height="5" rx="1.5" fill="#fff" opacity=".75"/>') },
      ],
    },
    cds_home_duo_ratio: {
      section: 'cds32_composition',
      items: [
        { value: '65_35', label: '65% / 35%', sub: 'Agenda destaque', svg: wfSvg('<rect class="wf-hi" x="5" y="7" width="32" height="24" rx="2.5"/><rect class="wf-ac" x="40" y="7" width="15" height="24" rx="2.5"/>') },
        { value: '60_40', label: '60% / 40%', sub: 'Equilibrado',     svg: wfSvg('<rect class="wf-hi" x="5" y="7" width="29" height="24" rx="2.5"/><rect class="wf-ac" x="37" y="7" width="18" height="24" rx="2.5"/>') },
        { value: '50_50', label: '50% / 50%', sub: 'Meio a meio',     svg: wfSvg('<rect class="wf-hi" x="5" y="7" width="23.5" height="24" rx="2.5"/><rect class="wf-ac" x="31.5" y="7" width="23.5" height="24" rx="2.5"/>') },
        { value: '70_30', label: '70% / 30%', sub: 'Agenda ampla',    svg: wfSvg('<rect class="wf-hi" x="5" y="7" width="35" height="24" rx="2.5"/><rect class="wf-ac" x="43" y="7" width="12" height="24" rx="2.5"/>') },
      ],
    },
    cds_reserva_preset: {
      section: 'cds_reserva_ink',
      items: [
        { value: 'premium', label: 'Premium Glass', sub: 'Estúdio luxuoso',  svg: wfSvg('<rect class="wf-box" x="4" y="4" width="52" height="30" rx="4"/><rect class="wf-hi" x="8" y="10" width="13" height="20" rx="2"/><rect class="wf-hi" x="23.5" y="10" width="13" height="20" rx="2"/><rect class="wf-hi" x="39" y="10" width="13" height="20" rx="2"/>') },
        { value: 'minimal', label: 'Minimal Clean', sub: 'Estilo Apple',     svg: wfSvg('<rect class="wf-line" x="8" y="6" width="18" height="2.5" rx="1"/><rect class="wf-box" x="8" y="12" width="13" height="19" rx="2"/><rect class="wf-box" x="23.5" y="12" width="13" height="19" rx="2"/><rect class="wf-box" x="39" y="12" width="13" height="19" rx="2"/>') },
        { value: 'neon',    label: 'Neon Gamer',    sub: 'Bordas vibrantes', svg: wfSvg('<rect x="4" y="4" width="52" height="30" rx="4" fill="#0f172a" stroke="#38bdf8" stroke-width="1.2"/><rect class="wf-ac" x="8" y="10" width="13" height="18" rx="2"/><rect class="wf-ac" x="23.5" y="10" width="13" height="18" rx="2"/><rect class="wf-ac" x="39" y="10" width="13" height="18" rx="2"/>') },
        { value: 'compact', label: 'Compacta',      sub: 'Faixa enxuta',     svg: wfSvg('<rect class="wf-hi" x="6" y="10" width="11" height="18" rx="2"/><rect class="wf-hi" x="19" y="10" width="11" height="18" rx="2"/><rect class="wf-hi" x="32" y="10" width="11" height="18" rx="2"/><rect class="wf-hi" x="45" y="10" width="9" height="18" rx="2"/>') },
      ],
    },
    cds_reserva_scroll_mode: {
      section: 'cds_reserva_ink',
      cols: 3,
      items: [
        { value: 'smooth',  label: 'Carrossel', sub: 'Swipe + setas',   svg: wfSvg('<rect class="wf-hi" x="6" y="8" width="14" height="20" rx="2"/><rect class="wf-hi" x="23" y="8" width="14" height="20" rx="2"/><rect class="wf-hi" x="40" y="8" width="14" height="20" rx="2"/><rect class="wf-ac" x="18" y="31" width="24" height="2.5" rx="1.2"/>') },
        { value: 'marquee', label: 'Esteira',   sub: 'Desliza contínuo', svg: wfSvg('<rect class="wf-hi" x="3" y="9" width="13" height="19" rx="2"/><rect class="wf-hi" x="19" y="9" width="13" height="19" rx="2"/><rect class="wf-hi" x="35" y="9" width="13" height="19" rx="2"/><rect class="wf-ac" x="51" y="9" width="6" height="19" rx="2"/>') },
        { value: 'grid',    label: 'Grade fixa', sub: 'Sem rolagem',    svg: wfSvg('<rect class="wf-hi" x="6" y="5" width="14" height="12" rx="2"/><rect class="wf-hi" x="23" y="5" width="14" height="12" rx="2"/><rect class="wf-hi" x="40" y="5" width="14" height="12" rx="2"/><rect class="wf-box" x="6" y="20" width="14" height="12" rx="2"/><rect class="wf-box" x="23" y="20" width="14" height="12" rx="2"/><rect class="wf-box" x="40" y="20" width="14" height="12" rx="2"/>') },
      ],
    },
    elv_header_menu_preset: {
      section: 'elv_header_advanced',
      items: [
        { value: 'pill',      label: 'Pílula Glass',    sub: 'Destaque suave',   svg: wfSvg('<rect class="wf-box" x="4" y="12" width="52" height="14" rx="4"/><rect class="wf-hi" x="16" y="15" width="11" height="8" rx="4"/><rect class="wf-line" x="30" y="17.5" width="8" height="3" rx="1.5"/><rect class="wf-line" x="41" y="17.5" width="8" height="3" rx="1.5"/>') },
        { value: 'floating',  label: 'Cápsula Apple',   sub: 'Grupo flutuante',  svg: wfSvg('<rect class="wf-box" x="11" y="11" width="38" height="16" rx="8"/><rect class="wf-hi" x="14" y="14" width="12" height="10" rx="5"/><rect class="wf-line" x="29" y="17.5" width="7" height="3" rx="1.5"/><rect class="wf-line" x="39" y="17.5" width="7" height="3" rx="1.5"/>') },
        { value: 'underline', label: 'Linha Editorial', sub: 'Minimalista',      svg: wfSvg('<rect class="wf-line" x="10" y="15" width="10" height="3" rx="1.5"/><rect class="wf-hi" x="10" y="21" width="10" height="2.2" rx="1"/><rect class="wf-line" x="25" y="15" width="10" height="3" rx="1.5"/><rect class="wf-line" x="40" y="15" width="10" height="3" rx="1.5"/>') },
        { value: 'classic',   label: 'Clássico',        sub: 'Padrão do tema',   svg: wfSvg('<rect class="wf-box" x="4" y="12" width="52" height="14" rx="2"/><rect class="wf-line" x="9" y="17.5" width="9" height="3" rx="1"/><rect class="wf-line" x="22" y="17.5" width="9" height="3" rx="1"/><rect class="wf-line" x="35" y="17.5" width="9" height="3" rx="1"/>') },
      ],
    },
    elv_header_51_mobile_style: {
      section: 'elv_header_advanced',
      cols: 3,
      items: [
        { value: 'sheet',      label: 'Painel Vidro', sub: 'Flutuante',  svg: wfSvg('<rect class="wf-box" x="17" y="4" width="26" height="30" rx="4"/><rect class="wf-hi" x="25" y="7" width="15" height="24" rx="3"/>') },
        { value: 'drawer',     label: 'Gaveta',       sub: 'Borda a borda', svg: wfSvg('<rect class="wf-box" x="17" y="4" width="26" height="30" rx="4"/><rect class="wf-hi" x="27" y="4" width="16" height="30" rx="2"/>') },
        { value: 'fullscreen', label: 'Tela Cheia',   sub: 'Imersivo',   svg: wfSvg('<rect class="wf-hi" x="17" y="4" width="26" height="30" rx="4"/><rect x="22" y="12" width="16" height="2.5" rx="1" fill="#fff"/><rect x="22" y="18" width="16" height="2.5" rx="1" fill="#fff"/><rect x="22" y="24" width="12" height="2.5" rx="1" fill="#fff"/>') },
      ],
    },
    cds_banner_text_position: {
      section: 'cds_hero_banner',
      items: [
        { value: 'bottom-left',   label: 'Baixo Esquerda', sub: 'Padrão portal',   svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="28" rx="3"/><rect x="9" y="22" width="26" height="3.5" rx="1.5" fill="#fff"/><rect x="9" y="27" width="18" height="2" rx="1" fill="#fff" opacity=".75"/>') },
        { value: 'bottom-center', label: 'Baixo Centro',   sub: 'Simétrico',       svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="28" rx="3"/><rect x="17" y="22" width="26" height="3.5" rx="1.5" fill="#fff"/><rect x="21" y="27" width="18" height="2" rx="1" fill="#fff" opacity=".75"/>') },
        { value: 'center',        label: 'Centro Esquerda', sub: 'Destaque médio', svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="28" rx="3"/><rect x="9" y="15" width="26" height="3.5" rx="1.5" fill="#fff"/><rect x="9" y="20" width="18" height="2" rx="1" fill="#fff" opacity=".75"/>') },
        { value: 'center-right',  label: 'Centro Direita', sub: 'Invertido',       svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="28" rx="3"/><rect x="25" y="15" width="26" height="3.5" rx="1.5" fill="#fff"/><rect x="33" y="20" width="18" height="2" rx="1" fill="#fff" opacity=".75"/>') },
      ],
    },
    cds_banner_width: {
      section: 'cds_hero_banner',
      cols: 3,
      items: [
        { value: 'contained', label: 'Alinhado', sub: 'Ao conteúdo', svg: wfSvg('<rect class="wf-hi" x="10" y="7" width="40" height="16" rx="2.5"/><rect class="wf-box" x="10" y="26" width="40" height="6" rx="1.5"/>') },
        { value: 'wide',      label: 'Amplo',    sub: 'Mais largo',  svg: wfSvg('<rect class="wf-hi" x="5" y="7" width="50" height="16" rx="2.5"/><rect class="wf-box" x="10" y="26" width="40" height="6" rx="1.5"/>') },
        { value: 'full',      label: '100% Tela', sub: 'Borda a borda', svg: wfSvg('<rect class="wf-hi" x="1" y="7" width="58" height="16" rx="0"/><rect class="wf-box" x="10" y="26" width="40" height="6" rx="1.5"/>') },
      ],
    },
    cds34_featured_layout: {
      section: 'cds34_article_image',
      items: [
        { value: 'overlay', label: 'Sobre a foto',  sub: 'Hero topo',     svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="20" rx="2.5"/><rect x="9" y="17" width="30" height="3.5" rx="1.5" fill="#fff"/><rect class="wf-box" x="5" y="28" width="50" height="4" rx="1.5"/>') },
        { value: 'above',   label: 'Imagem acima',  sub: 'Foto + título', svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="15" rx="2.5"/><rect class="wf-line" x="5" y="23" width="36" height="3.5" rx="1.5"/><rect class="wf-box" x="5" y="29" width="46" height="3" rx="1"/>') },
        { value: 'below',   label: 'Imagem abaixo', sub: 'Título + foto', svg: wfSvg('<rect class="wf-line" x="5" y="6" width="36" height="3.5" rx="1.5"/><rect class="wf-hi" x="5" y="13" width="50" height="19" rx="2.5"/>') },
        { value: 'left',    label: 'À esquerda',    sub: 'Lado a lado',   svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="24" height="26" rx="2.5"/><rect class="wf-line" x="32" y="11" width="22" height="3.5" rx="1.5"/><rect class="wf-box" x="32" y="18" width="18" height="2.5" rx="1"/><rect class="wf-box" x="32" y="23" width="15" height="2.5" rx="1"/>') },
        { value: 'right',   label: 'À direita',     sub: 'Invertido',     svg: wfSvg('<rect class="wf-line" x="6" y="11" width="22" height="3.5" rx="1.5"/><rect class="wf-box" x="6" y="18" width="18" height="2.5" rx="1"/><rect class="wf-hi" x="31" y="6" width="24" height="26" rx="2.5"/>') },
        { value: 'hidden',  label: 'Sem imagem',    sub: 'Texto puro',    svg: wfSvg('<rect class="wf-line" x="8" y="9" width="38" height="4" rx="2"/><rect class="wf-box" x="8" y="17" width="44" height="3" rx="1.5"/><rect class="wf-box" x="8" y="23" width="44" height="3" rx="1.5"/><rect class="wf-box" x="8" y="29" width="30" height="3" rx="1.5"/>') },
      ],
    },
  };

  /**
   * Mini-guias visuais contextuais no topo das seções mais ricas.
   */
  const sectionGuides = {
    cds32_composition: {
      title: 'Modo visual simplificado',
      text: 'Clique nos esquemas abaixo para alternar entre Barra Lateral ou Seções Compactas abaixo, e escolher o formato das notícias e da Agenda.',
      svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="32" height="14" rx="2"/><rect class="wf-ac" x="40" y="5" width="15" height="28" rx="2"/><rect class="wf-box" x="5" y="22" width="14" height="11" rx="2"/><rect class="wf-box" x="22" y="22" width="15" height="11" rx="2"/>'),
    },
    cds_editorial_sections: {
      title: 'Portal editorial em 3 blocos por categoria',
      text: 'Ative até 3 seções de destaque na Home. Cada bloco aceita uma categoria, cor própria e layout (Revista, Grade ou Capas).',
      svg: wfSvg('<rect class="wf-hi" x="5" y="6" width="26" height="26" rx="2"/><rect class="wf-ac" x="34" y="6" width="21" height="7" rx="1.5"/><rect class="wf-box" x="34" y="15.5" width="21" height="7" rx="1.5"/><rect class="wf-box" x="34" y="25" width="21" height="7" rx="1.5"/>'),
    },
    cds_hero_banner: {
      title: 'Slide de notícias em destaque',
      text: 'Exibe selo "Em Destaque", contador 01/NN e barra de progresso automática. Escolha abaixo largura e posição do texto.',
      svg: wfSvg('<rect class="wf-hi" x="4" y="5" width="52" height="24" rx="3"/><rect x="8" y="19" width="26" height="3.5" rx="1.5" fill="#fff"/><rect class="wf-ac" x="4" y="31" width="34" height="2.5" rx="1.2"/>'),
    },
    cds_reserva_ink: {
      title: 'Loja Reserva INK em 1 clique',
      text: 'Escolha o estilo pronto e o modo de rolagem abaixo. Ajustes finos de pixels e cores ficam ocultos até você ativar "Mostrar ajustes avançados".',
      svg: wfSvg('<rect class="wf-hi" x="5" y="8" width="14" height="20" rx="2"/><rect class="wf-hi" x="23" y="8" width="14" height="20" rx="2"/><rect class="wf-hi" x="41" y="8" width="14" height="20" rx="2"/><rect class="wf-ac" x="18" y="31" width="24" height="2.5" rx="1.2"/>'),
    },
    elv_header_advanced: {
      title: 'Menu Desktop e Drawer Mobile',
      text: 'Clique nos esquemas visuais para trocar o estilo do menu e o formato da gaveta mobile sem precisar adivinhar nomes.',
      svg: wfSvg('<rect class="wf-box" x="4" y="6" width="52" height="10" rx="3"/><rect class="wf-hi" x="15" y="9" width="12" height="4" rx="2"/><rect class="wf-ac" x="32" y="20" width="24" height="13" rx="2.5"/>'),
    },
    cds34_article_image: {
      title: 'Abertura da notícia',
      text: 'Veja no esquema onde a foto destacada aparecerá no topo de cada post.',
      svg: wfSvg('<rect class="wf-hi" x="5" y="5" width="50" height="16" rx="2.5"/><rect class="wf-line" x="5" y="24" width="36" height="3.5" rx="1.5"/><rect class="wf-box" x="5" y="30" width="46" height="2.5" rx="1"/>'),
    },
  };

  const mountWireframePicker = (controlId, cfg) => {
    api.control(controlId, (ctrl) => {
      const container = ctrl.container && ctrl.container[0];
      if (!container || container.querySelector('.cds-wf-grid')) return;

      const grid = document.createElement('div');
      grid.className = 'cds-wf-grid' + (cfg.cols === 3 ? ' is-cols-3' : '');
      grid.setAttribute('role', 'radiogroup');

      const btns = [];
      cfg.items.forEach((opt) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cds-wf-card';
        btn.setAttribute('role', 'radio');
        btn.setAttribute('data-value', opt.value);
        btn.innerHTML = opt.svg
          + `<span class="cds-wf-label">${opt.label}</span>`
          + (opt.sub ? `<span class="cds-wf-sub">${opt.sub}</span>` : '');
        btn.addEventListener('click', () => {
          api(controlId, (setting) => setting.set(opt.value));
        });
        grid.appendChild(btn);
        btns.push(btn);
      });

      container.appendChild(grid);

      const syncActive = (val) => {
        const cur = String(val || '');
        btns.forEach((b) => {
          const active = b.getAttribute('data-value') === cur;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-checked', active ? 'true' : 'false');
        });
      };

      api(controlId, (setting) => {
        syncActive(setting.get());
        setting.bind(syncActive);
      });
    });
  };

  const mountSectionGuide = (secId, guide) => {
    api.section(secId, (section) => {
      let built = false;
      section.expanded.bind((expanded) => {
        if (!expanded || built) return;
        built = true;
        setTimeout(() => {
          const list = section.contentContainer && section.contentContainer[0];
          if (!list || list.querySelector('.cds-cz-guide-box')) return;
          const li = document.createElement('li');
          li.className = 'cds-cz-guide-box';
          li.innerHTML = guide.svg + `<div class="cds-cz-guide-box-text"><strong>${guide.title}</strong>${guide.text}</div>`;
          const meta = list.querySelector('.section-meta');
          if (meta && meta.nextSibling) {
            list.insertBefore(li, meta.nextSibling);
          } else {
            list.appendChild(li);
          }
        }, 25);
      });
    });
  };

  api.bind('ready', () => {
    rules.forEach(bindRule);

    // Controla visibilidade condicional da seção cds46_banner_spacing pelo toggle do banner
    api('cds_banner_enabled', (s) => {
      const toggleSec = () => {
        api.section('cds46_banner_spacing', (sec) => sec.active.set(bool(s.get())));
      };
      s.bind(toggleSec);
      toggleSec();
    });

    // Controla visibilidade de cds46_header_sizes (só para logo único clássico)
    api('cds_creator_logo', (s) => {
      const toggleSec = () => {
        api.section('cds46_header_sizes', (sec) => sec.active.set(!bool(s.get())));
      };
      s.bind(toggleSec);
      toggleSec();
    });

    Object.keys(sectionDividers).forEach((secId) => {
      renderSectionDividers(secId, sectionDividers[secId]);
    });

    // Monta os seletores visuais em mini-wireframe quando a respectiva seção abrir
    const wfBySection = {};
    Object.keys(wireframeControls).forEach((cid) => {
      const secId = wireframeControls[cid].section;
      if (!wfBySection[secId]) wfBySection[secId] = [];
      wfBySection[secId].push(cid);
    });
    Object.keys(wfBySection).forEach((secId) => {
      api.section(secId, (section) => {
        let mounted = false;
        section.expanded.bind((expanded) => {
          if (!expanded || mounted) return;
          mounted = true;
          setTimeout(() => {
            wfBySection[secId].forEach((cid) => mountWireframePicker(cid, wireframeControls[cid]));
          }, 35);
        });
      });
    });

    Object.keys(sectionGuides).forEach((secId) => {
      mountSectionGuide(secId, sectionGuides[secId]);
    });

    // Atualiza visibilidade de divisores condicionais quando algum parent muda
    ['elv_header_show_cta', 'elv_header_show_socials', 'cds_banner_enabled', 'cds_share_position', 'cds_reserva_show_advanced'].forEach((pid) => {
      api(pid, (s) => s.bind(() => {
        Object.keys(refreshMap).forEach((secId) => refreshMap[secId]());
      }));
    });
  });
})();
