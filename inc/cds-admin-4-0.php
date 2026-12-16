<?php
/**
 * Customizer v5.4.8: navegação 100% hierárquica, dinâmica e organizada no Personalizar ao vivo.
 *
 * Estratégia: NÃO renomeia IDs de configurações (theme_mods preservados).
 * - Organiza painéis e seções por assunto lógico e remove painéis legados vazios.
 * - Aplica active_callback condicional (PHP + JS instantâneo em customizer-controls.js).
 * - Conecta controles visuais/CSS ao transport postMessage (prévia instantânea).
 */
defined('ABSPATH') || exit;

add_action('customize_register', static function($manager) {
    $groups = [
      'cds41_visual' => ['Identidade e design', 'Visual do tema, logotipos, paletas de cores, fontes e acabamento.', [
          'cds_skin_section'         => 'Visual do tema, logos e header mobile',
          'title_tagline'            => 'Identidade e nome do site',
          'cds_color_scheme_section' => 'Paletas de cores prontas',
          'cds_colors'               => 'Cores personalizadas',
          'cds_cat_colors'           => '10 Categorias principais (cores e ícones)',
          'cds_typography'           => 'Fontes e tipografia',
          'cds38_identity'           => 'Estilo dos cards',
          'cds36_style'              => 'Estilo dos componentes',
          'cds39_editorial'          => 'Acabamento editorial',
          'cds_finish'               => 'Bordas e detalhes',
          'cds33_typography'         => 'Escala e espaçamentos',
          'cds50_prisma'             => 'Prisma 3D',
      ]],
      'cds41_header' => ['Cabeçalho, menu e busca', 'Logos, barra superior, menu de categorias e barra de busca.', [
          'elv_header_custom'    => 'Botões, CTA e redes do cabeçalho',
          'cds_topbar'           => 'Barra superior (Breaking News)',
          'cds_cat_nav_section'  => 'Menu de categorias',
          'cds38_head'           => 'Dimensões e estilo do menu',
          'elv_header_advanced'  => 'Personalização visual avançada',
          'cds46_header_sizes'   => 'Tamanho do logo único por dispositivo',
      ]],
      'cds41_home'   => ['Página inicial, seções e notícias', 'Grade de posts, barra lateral ou seções compactas e vitrines.', [
          'cds32_composition'            => 'Layout dos posts, sidebar e seções',
          'cds38_feed'                   => 'Imagens e resumos dos cards',
          'cds50_home_sources'           => 'Lista de notícias e card destaque',
          'cds_editorial_sections'       => 'Seções editoriais por categoria (3 destaques)',
          'cds478_home_posts_responsive' => 'Posts da home — responsivo',
          'cds_layout'                   => 'Estrutura da página inicial',
          'cds_reserva_ink'              => 'Loja Reserva INK',
      ]],
      'cds41_single' => ['Post único e leitura', 'Imagem destacada, leitura em voz, sumário e compartilhamento.', [
          'cds_post_content'           => 'Veja também, leitura e comentários',
          'cds_single_post'            => 'Tipografia, sumário e leitura',
          'cds34_article_image'        => 'Imagem destacada e posição',
          'cds38_reading'              => 'Largura e parágrafos',
          'cds478_single_responsive'   => 'Post único — responsivo',
          'cds_share'                  => 'Compartilhamento',
      ]],
      'cds41_slider' => ['Banner rotativo', 'Slides de destaque, transição, espaçamento e altura.', [
          'cds_hero_banner'      => 'Slides, filtros e velocidade',
          'cds46_banner_spacing' => 'Espaçamento e altura por tela',
      ]],
      'cds41_footer' => ['Rodapé e comunidade', 'Colunas do rodapé, redes sociais e copyright.', [
          'cds_footer'    => 'Rodapé, logos e copyright',
          'cds_community' => 'Comunidade e CTA da home',
      ]],
      'cds41_mobile' => ['Mobile e responsividade', 'Telas pequenas, margens, menu celular e imagens.', [
          'cds37_mobile'    => 'Layout mobile',
          'cds38_mobile'    => 'Menu e detalhes no celular',
          'cds36_structure' => 'Largura e densidade',
          'cds36_speed'     => 'Imagens e desempenho',
      ]],
      'cds41_extra'  => ['Integrações e recursos', 'Discord, botão flutuante e recursos extras.', [
          'cds_discord'      => 'Discord (widget e shortcode)',
          'cds_floating_cta' => 'Botão flutuante (CTA)',
      ]],
    ];
    $priority = 20;
    foreach ($groups as $id => $config) {
        $manager->add_panel($id, ['title'=>$config[0], 'description'=>$config[1], 'priority'=>$priority++]);
        $position = 10;
        foreach ($config[2] as $section_id => $title) {
            $section = $manager->get_section($section_id);
            if (!$section) continue;
            $section->panel = $id;
            $section->title = $title;
            $section->priority = $position;
            $position += 10;
        }
    }

    // Posiciona também o painel nativo de Achadinhos logo após Integrações e recursos.
    $achad_panel = $manager->get_panel('cds_achad_panel');
    if ($achad_panel) {
        $achad_panel->priority = $priority++;
    }

    // Desativa painéis LEGADOS que ficaram sem seções.
    $legacy = ['cds_panel','cds_panel_identity','cds_panel_layout','cds_panel_header','cds_panel_footer','cds_panel_elements','cds35_articles','cds35_posts','cds35_visual','cds36_experience','cds38_design_panel'];
    foreach ($legacy as $id) {
        $occupied = false;
        foreach ($manager->sections() as $section) {
            if ($section->panel === $id) { $occupied=true; break; }
        }
        if (!$occupied) $manager->remove_panel($id);
    }

    /* ── 1) Prioridades claras e agrupamento dentro de seções longas ── */
    $set_prio = static function(array $map) use ($manager): void {
        foreach ($map as $cid => $prio) {
            $c = $manager->get_control($cid);
            if ($c) $c->priority = $prio;
        }
    };

    $set_prio([
        // Skin & logos
        'cds_skin' => 1, 'cds_brand_sub' => 2,
        'cds_creator_logo' => 10, 'cds_lk_main_img' => 11, 'cds_lk_h_desk' => 12,
        'cds_lk_h_mob' => 13, 'cds_lk_fx' => 14, 'cds_show_channel_logo' => 15,
        'cds_lk_channel_img' => 20, 'cds_lk_channel_url' => 21, 'cds_lk_h_chan' => 22,
        'cds_lk_h_chan_mob' => 23, 'cds_lk_gap' => 24, 'cds_lk_gap_mob' => 25,
        'cds_lk_sep' => 26, 'cds_lk_chan_mobile' => 27,
        'cds_mob_header_h' => 40, 'cds_mob_header_px' => 41,
        'cds_mob_btn_size' => 42, 'cds_mob_btn_gap' => 43, 'cds_mob_search_placeholder' => 44,

        // Personalização avançada do Header & Menu Mobile (v5.6.1)
        'elv_header_menu_preset' => 1, 'cds32_nav_position' => 2, 'elv_header_51_style' => 3,
        'elv_header_51_width' => 4, 'elv_header_51_hover' => 5,
        'elv_header_51_menu_transform' => 6, 'elv_header_51_menu_weight' => 7,
        'elv_header_51_sticky' => 8, 'elv_header_51_shadow' => 9,
        'elv_header_51_mobile_style' => 12, 'elv_header_51_mobile_side' => 13,
        'elv_header_51_mobile_search' => 14, 'elv_header_51_mobile_cta' => 15,
        'elv_header_51_mobile_width' => 16, 'elv_header_51_mobile_blur' => 17,
        'elv_header_51_menu_font_size' => 20, 'elv_header_51_menu_padding' => 21,
        'elv_header_51_menu_radius' => 22, 'elv_header_51_menu_gap' => 23,
        'elv_header_51_dropdown_radius' => 24, 'elv_header_51_dropdown_blur' => 25,

        // Composição, sidebar, widgets e Agenda + Discord lado a lado (v5.6.0)
        'cds32_sidebar_position' => 1, 'cds_sidebar_width' => 2,
        'cds_widgets_section_scope' => 3, 'cds_widgets_section_cols' => 4,
        'cds_widgets_section_style' => 5, 'cds_widgets_section_density' => 6,
        'cds_widgets_section_title' => 7,
        'cds_widget_card_style' => 10, 'cds_widget_padding' => 11, 'cds_widget_gap' => 12,
        'cds_widget_radius' => 13, 'cds_widget_title_size' => 14, 'cds_widget_show_icons' => 15,
        'cds_widget_accent_color' => 16, 'cds_widget_bg_color' => 17,
        'cds_agenda_layout_style' => 19,
        'cds_home_duo_enabled' => 20, 'cds_home_duo_position' => 21, 'cds_home_duo_ratio' => 22,
        'cds_home_duo_order' => 23, 'cds_home_duo_title' => 24, 'cds_home_duo_gap' => 25,
        'cds_home_duo_agenda_limit' => 26,
        'cds32_post_layout' => 35, 'cds32_grid_columns' => 36,
        'cds32_mobile_columns' => 37, 'cds_posts_per_page_grid' => 38,
        'cds32_show_post_category' => 40, 'cds32_show_post_meta' => 41,
        'cds32_show_post_tags' => 42, 'cds32_show_excerpt' => 43,
        'cds32_nav_position' => 50, 'cds32_share_style' => 51, 'cds32_share_placement' => 52,

        // Header CTA & sociais
        'elv_header_show_socials' => 1, 'elv_header_show_cta' => 2,
        'elv_header_show_search' => 3, 'elv_header_show_theme_toggle' => 4,
        'elv_header_cta_label' => 10, 'elv_header_cta_url' => 11,
        'elv_header_cta_bg' => 12, 'elv_header_cta_text_color' => 13,
        'cds_hdr_use_brand_colors' => 20, 'cds_hdr_icon_color' => 21, 'cds_hdr_icon_hover_color' => 22,

        // Post content
        'cds_tts_integrated_notice' => 1,
        'cds_related_enabled' => 10, 'cds_related_title' => 11, 'cds_related_count' => 12,
        'cds_reading_time_enabled' => 20, 'cds_comments_enabled' => 21,

        // Banner
        'cds_banner_enabled' => 1, 'cds_banner_categories' => 10, 'cds_banner_tags' => 11,
        'cds_banner_num_posts' => 12, 'cds_banner_scroll_speed' => 13,
        'cds_banner_bg' => 20, 'cds_banner_overlay' => 21, 'cds_banner_overlay_style' => 22,
        'cds_banner_height' => 23, 'cds_banner_width' => 24, 'cds_banner_max_width' => 25,
        'cds_banner_spacing' => 26, 'cds_banner_text_position' => 27,
        'cds_banner_transition' => 28, 'cds_banner_caption_anim' => 29,
        'cds_banner_indicator_style' => 30, 'cds_banner_img_filter' => 31,
        'cds_banner_ken_burns' => 32, 'cds_banner_mobile_layout' => 33,

        // Share
        'cds_share_position' => 1,
        'cds_shr_use_brand_colors' => 10, 'cds_shr_icon_color' => 11, 'cds_shr_icon_hover_color' => 12,
        'cds_shr_copy_enabled' => 13,

        // Footer
        'cds_ftr_dual_logo' => 1, 'cds_ftr_logo_main_img' => 2, 'cds_ftr_logo_h' => 3,
        'cds_ftr_show_channel_logo' => 4, 'cds_ftr_logo_channel_img' => 5,
        'cds_ftr_logo_channel_url' => 6, 'cds_ftr_logo_h_chan' => 7,
        'cds_ftr_logo_gap' => 8, 'cds_ftr_logo_sep' => 9,
        'cds_footer_about_text' => 20, 'cds_footer_highlight_title' => 21,
        'cds_footer_col1_title' => 22, 'cds_footer_col2_title' => 23,
        'cds_footer_col3_title' => 24, 'cds_footer_copy' => 25,
        'cds_footer_bg' => 30, 'cds_footer_text' => 31, 'cds_footer_accent' => 32, 'cds_footer_border' => 33,
        'cds_ftr_use_brand_colors' => 40, 'cds_ftr_icon_color' => 41, 'cds_ftr_icon_hover_color' => 42,
        'cds_footer_ads_adsense' => 110, 'cds_footer_ads_banner_img' => 111, 'cds_footer_ads_banner_url' => 112,

        // Loja Reserva INK (v5.6.1 — presets 1-clique, rolagem fluida, catálogo, avatar/capa/banner, avançados recolhíveis)
        'cds_reserva_enabled' => 1, 'cds_reserva_shop_url' => 2, 'cds_reserva_position' => 3,
        'cds_reserva_sort' => 4, 'cds_reserva_filter' => 5, 'cds_reserva_limit' => 6, 'cds_reserva_cache_hours' => 7,
        'cds_reserva_preset' => 8, 'cds_reserva_scroll_mode' => 9, 'cds_reserva_scroll_step' => 10,
        'cds_reserva_nav_position' => 11, 'cds_reserva_indicator_style' => 12,
        'cds_reserva_avatar_url' => 15, 'cds_reserva_avatar_size' => 16, 'cds_reserva_avatar_shape' => 17,
        'cds_reserva_cover_url' => 18, 'cds_reserva_cover_height' => 19, 'cds_reserva_cover_position' => 20, 'cds_reserva_cover_overlay' => 21,
        'cds_reserva_promo_banner_url' => 22, 'cds_reserva_promo_banner_link' => 23, 'cds_reserva_promo_banner_alt' => 24,
        'cds_reserva_promo_banner_pos' => 25, 'cds_reserva_promo_banner_radius' => 26,
        'cds_reserva_card_theme' => 28, 'cds_reserva_image_fit' => 29, 'cds_reserva_image_ratio' => 30,
        'cds_reserva_title_align' => 31, 'cds_reserva_button_style' => 32, 'cds_reserva_radius' => 33,
        'cds_reserva_show_eyebrow' => 40, 'cds_reserva_eyebrow_text' => 41,
        'cds_reserva_show_title' => 42, 'cds_reserva_title' => 43,
        'cds_reserva_show_subtitle' => 44, 'cds_reserva_subtitle' => 45,
        'cds_reserva_show_all' => 46, 'cds_reserva_all_label' => 47,
        'cds_reserva_show_button' => 48, 'cds_reserva_button_label' => 49,
        'cds_reserva_new_tab' => 60, 'cds_reserva_show_old_price' => 61, 'cds_reserva_show_savings' => 62,
        'cds_reserva_show_price' => 63, 'cds_reserva_show_installment' => 64, 'cds_reserva_show_discount' => 65,
        'cds_reserva_show_swatches' => 66, 'cds_reserva_show_arrows' => 67, 'cds_reserva_show_dots' => 68, 'cds_reserva_show_trust' => 69,
        'cds_reserva_autoplay' => 70, 'cds_reserva_autoplay_seconds' => 71,
        'cds_reserva_columns_desktop' => 72, 'cds_reserva_columns_tablet' => 73, 'cds_reserva_columns_mobile' => 74,
        'cds_reserva_show_advanced' => 78,
        'cds_reserva_gap_desktop' => 80, 'cds_reserva_padding_x_desktop' => 81, 'cds_reserva_padding_y_desktop' => 82,
        'cds_reserva_margin_top_desktop' => 83, 'cds_reserva_margin_bottom_desktop' => 84,
        'cds_reserva_gap_tablet' => 85, 'cds_reserva_padding_x_tablet' => 86, 'cds_reserva_padding_y_tablet' => 87,
        'cds_reserva_margin_top_tablet' => 88, 'cds_reserva_margin_bottom_tablet' => 89,
        'cds_reserva_gap_mobile' => 90, 'cds_reserva_padding_x_mobile' => 91, 'cds_reserva_padding_y_mobile' => 92,
        'cds_reserva_margin_top_mobile' => 93, 'cds_reserva_margin_bottom_mobile' => 94,
        'cds_reserva_section_bg' => 110, 'cds_reserva_card_bg' => 111, 'cds_reserva_text_color' => 112,
        'cds_reserva_muted_color' => 113, 'cds_reserva_accent_color' => 114, 'cds_reserva_button_bg' => 115,
        'cds_reserva_button_text' => 116, 'cds_reserva_border_color' => 117,
    ]);

    /* ── 2) Active Callbacks condicionais (espelhados no JS) ── */
    $set_cb = static function(array $ids, callable $cb) use ($manager): void {
        foreach ($ids as $cid) {
            $c = $manager->get_control($cid);
            if ($c) $c->active_callback = $cb;
        }
    };

    $is_creator_skin   = static fn(): bool => strpos((string) get_theme_mod('cds_skin', 'classic'), 'creator') === 0;
    $is_dual_hdr       = static fn(): bool => (bool) get_theme_mod('cds_creator_logo', true);
    $is_dual_hdr_chan  = static fn(): bool => $is_dual_hdr() && (bool) get_theme_mod('cds_show_channel_logo', true);
    $is_custom_font    = static fn(): bool => (string) get_theme_mod('cds_font_family', 'Outfit') === 'custom';
    $is_sections_mode  = static fn(): bool => (string) get_theme_mod('cds32_sidebar_position', 'right') === 'sections';
    $is_sidebar_width  = static function(): bool {
        $pos   = (string) get_theme_mod('cds32_sidebar_position', 'right');
        $scope = (string) get_theme_mod('cds_widgets_section_scope', 'all');
        return $pos !== 'none' && !($pos === 'sections' && $scope === 'all');
    };
    $is_grid_layout    = static fn(): bool => (string) get_theme_mod('cds32_post_layout', 'editorial') !== 'list';
    $is_topbar_on      = static fn(): bool => (bool) get_theme_mod('cds_topbar_enabled', true);
    $is_hdr_cta_on     = static fn(): bool => (bool) get_theme_mod('elv_header_show_cta', true);
    $is_hdr_soc_on     = static fn(): bool => (bool) get_theme_mod('elv_header_show_socials', true);
    $is_hdr_custom_hov = static fn(): bool => $is_hdr_soc_on() && ! (bool) get_theme_mod('cds_hdr_use_brand_colors', true);
    $is_dual_ftr       = static fn(): bool => (bool) get_theme_mod('cds_ftr_dual_logo', true);
    $is_dual_ftr_chan  = static fn(): bool => $is_dual_ftr() && (bool) get_theme_mod('cds_ftr_show_channel_logo', true);
    $is_ftr_custom_hov = static fn(): bool => ! (bool) get_theme_mod('cds_ftr_use_brand_colors', true);
    $is_banner_on      = static fn(): bool => (bool) get_theme_mod('cds_banner_enabled', true);
    $is_banner_notfull = static fn(): bool => $is_banner_on() && (string) get_theme_mod('cds_banner_width', 'contained') !== 'full';
    $is_cta_on         = static fn(): bool => trim((string) get_theme_mod('cds_cta_url', '')) !== '';
    $is_cta_border     = static fn(): bool => $is_cta_on() && absint(get_theme_mod('cds_cta_border_width', 0)) > 0;
    $is_comm_on        = static fn(): bool => (bool) get_theme_mod('cds_community_enabled', true);
    $is_rel_on         = static fn(): bool => (bool) get_theme_mod('cds_related_enabled', true);
    $is_share_on       = static fn(): bool => (string) get_theme_mod('cds_share_position', 'after_tags') !== 'hidden';
    $is_share_hov      = static fn(): bool => $is_share_on() && ! (bool) get_theme_mod('cds_shr_use_brand_colors', true);
    $is_ftr_ad_url     = static fn(): bool => trim((string) get_theme_mod('cds_footer_ads_banner_img', '')) !== '';
    $is_hdr51_grad     = static fn(): bool => (string) get_theme_mod('elv_header_51_style', 'glass') === 'gradient';
    $is_hdr51_blur     = static fn(): bool => (string) get_theme_mod('elv_header_51_style', 'glass') !== 'transparent';

    $set_cb(['cds_brand_sub'], $is_creator_skin);
    $set_cb(['cds_lk_main_img', 'cds_lk_h_desk', 'cds_lk_h_mob', 'cds_lk_fx', 'cds_show_channel_logo'], $is_dual_hdr);
    $set_cb(['cds_lk_channel_img', 'cds_lk_channel_url', 'cds_lk_h_chan', 'cds_lk_h_chan_mob', 'cds_lk_gap', 'cds_lk_gap_mob', 'cds_lk_sep', 'cds_lk_chan_mobile'], $is_dual_hdr_chan);
    $set_cb(['cds_font_custom_url', 'cds_font_custom_name'], $is_custom_font);
    $set_cb(['cds_widgets_section_scope', 'cds_widgets_section_cols', 'cds_widgets_section_style', 'cds_widgets_section_density', 'cds_widgets_section_title'], $is_sections_mode);
    $set_cb(['cds_widget_card_style', 'cds_widget_padding', 'cds_widget_gap', 'cds_widget_radius', 'cds_widget_title_size', 'cds_widget_show_icons', 'cds_widget_accent_color', 'cds_widget_bg_color'], static fn(): bool => (string) get_theme_mod('cds32_sidebar_position', 'right') !== 'none');
    $set_cb(['cds_home_duo_position', 'cds_home_duo_ratio', 'cds_home_duo_order', 'cds_home_duo_title', 'cds_home_duo_gap', 'cds_home_duo_agenda_limit'], static fn(): bool => (bool) get_theme_mod('cds_home_duo_enabled', false));
    foreach ([1, 2, 3] as $ed_n) {
        $set_cb([
            "cds_ed_sec_{$ed_n}_cat", "cds_ed_sec_{$ed_n}_title", "cds_ed_sec_{$ed_n}_style",
            "cds_ed_sec_{$ed_n}_color", "cds_ed_sec_{$ed_n}_icon", "cds_ed_sec_{$ed_n}_limit", "cds_ed_sec_{$ed_n}_pos",
        ], static fn(): bool => (bool) get_theme_mod("cds_ed_sec_{$ed_n}_enabled", false));
    }
    $set_cb(['cds_featured_card_label'], static fn(): bool => (string) get_theme_mod('cds_featured_card_style', 'split') !== 'none');
    $set_cb(['cds_sidebar_width'], $is_sidebar_width);
    $set_cb(['cds32_grid_columns', 'cds32_mobile_columns'], $is_grid_layout);
    $set_cb(['cds_topbar_label', 'cds_topbar_text'], $is_topbar_on);
    $set_cb(['elv_header_cta_label', 'elv_header_cta_url', 'elv_header_cta_bg', 'elv_header_cta_text_color'], $is_hdr_cta_on);
    $set_cb(['cds_hdr_use_brand_colors', 'cds_hdr_icon_color'], $is_hdr_soc_on);
    $set_cb(['cds_hdr_icon_hover_color'], $is_hdr_custom_hov);
    $set_cb(['elv_header_51_gradient_color'], $is_hdr51_grad);
    $set_cb(['elv_header_51_blur'], $is_hdr51_blur);
    $set_cb(['cds_ftr_logo_main_img', 'cds_ftr_logo_h', 'cds_ftr_show_channel_logo'], $is_dual_ftr);
    $set_cb(['cds_ftr_logo_channel_img', 'cds_ftr_logo_channel_url', 'cds_ftr_logo_h_chan', 'cds_ftr_logo_gap', 'cds_ftr_logo_sep'], $is_dual_ftr_chan);
    $set_cb(['cds_ftr_icon_hover_color'], $is_ftr_custom_hov);
    $set_cb(['cds_footer_ads_banner_url'], $is_ftr_ad_url);
    $set_cb([
        'cds_banner_categories', 'cds_banner_tags', 'cds_banner_scroll_speed', 'cds_banner_num_posts',
        'cds_banner_bg', 'cds_banner_overlay', 'cds_banner_height', 'cds_banner_text_position',
        'cds_banner_transition', 'cds_banner_overlay_style', 'cds_banner_width', 'cds_banner_spacing',
        'cds_banner_ken_burns', 'cds_banner_img_filter', 'cds_banner_caption_anim',
        'cds_banner_indicator_style', 'cds_banner_mobile_layout',
    ], $is_banner_on);
    $set_cb(['cds_banner_max_width'], $is_banner_notfull);
    $set_cb(['cds_cta_label', 'cds_cta_icon', 'cds_cta_custom_icon', 'cds_cta_size', 'cds_cta_bg', 'cds_cta_text_color', 'cds_cta_border_width', 'cds_cta_border_radius'], $is_cta_on);
    $set_cb(['cds_cta_border_color'], $is_cta_border);
    $set_cb(['cds_community_title', 'cds_community_text'], $is_comm_on);
    $set_cb(['cds_related_title', 'cds_related_count'], $is_rel_on);
    $set_cb(['cds_shr_use_brand_colors', 'cds_shr_icon_color', 'cds_shr_copy_enabled'], $is_share_on);
    $set_cb(['cds_shr_icon_hover_color'], $is_share_hov);

    // Loja Reserva INK — visibilidade dinâmica de sub-campos (v5.6.1)
    $is_reserva_carousel = static fn(): bool => (string) get_theme_mod('cds_reserva_scroll_mode', 'smooth') !== 'grid';
    $is_reserva_adv      = static fn(): bool => (bool) get_theme_mod('cds_reserva_show_advanced', false);
    $set_cb(['cds_reserva_scroll_step', 'cds_reserva_nav_position', 'cds_reserva_indicator_style', 'cds_reserva_show_arrows', 'cds_reserva_show_dots', 'cds_reserva_autoplay'], $is_reserva_carousel);
    $set_cb(['cds_reserva_autoplay_seconds'], static fn(): bool => $is_reserva_carousel() && ( (bool) get_theme_mod('cds_reserva_autoplay', true) || (string) get_theme_mod('cds_reserva_scroll_mode', 'smooth') === 'marquee' ));
    $set_cb([
        'cds_reserva_gap_desktop', 'cds_reserva_padding_x_desktop', 'cds_reserva_padding_y_desktop',
        'cds_reserva_margin_top_desktop', 'cds_reserva_margin_bottom_desktop',
        'cds_reserva_gap_tablet', 'cds_reserva_padding_x_tablet', 'cds_reserva_padding_y_tablet',
        'cds_reserva_margin_top_tablet', 'cds_reserva_margin_bottom_tablet',
        'cds_reserva_gap_mobile', 'cds_reserva_padding_x_mobile', 'cds_reserva_padding_y_mobile',
        'cds_reserva_margin_top_mobile', 'cds_reserva_margin_bottom_mobile',
        'cds_reserva_section_bg', 'cds_reserva_card_bg', 'cds_reserva_text_color',
        'cds_reserva_muted_color', 'cds_reserva_accent_color', 'cds_reserva_button_bg',
        'cds_reserva_button_text', 'cds_reserva_border_color',
    ], $is_reserva_adv);
    $set_cb(['cds_reserva_avatar_size', 'cds_reserva_avatar_shape'], static fn(): bool => trim((string) get_theme_mod('cds_reserva_avatar_url', '')) !== '');
    $set_cb(['cds_reserva_cover_height', 'cds_reserva_cover_position', 'cds_reserva_cover_overlay'], static fn(): bool => trim((string) get_theme_mod('cds_reserva_cover_url', '')) !== '');
    $set_cb(['cds_reserva_promo_banner_link', 'cds_reserva_promo_banner_alt', 'cds_reserva_promo_banner_pos', 'cds_reserva_promo_banner_radius'], static fn(): bool => trim((string) get_theme_mod('cds_reserva_promo_banner_url', '')) !== '');
    $set_cb(['cds_reserva_eyebrow_text'], static fn(): bool => (bool) get_theme_mod('cds_reserva_show_eyebrow', true));
    $set_cb(['cds_reserva_title'], static fn(): bool => (bool) get_theme_mod('cds_reserva_show_title', true));
    $set_cb(['cds_reserva_subtitle'], static fn(): bool => (bool) get_theme_mod('cds_reserva_show_subtitle', true));
    $set_cb(['cds_reserva_all_label'], static fn(): bool => (bool) get_theme_mod('cds_reserva_show_all', true));
    $set_cb(['cds_reserva_button_label', 'cds_reserva_button_style'], static fn(): bool => (bool) get_theme_mod('cds_reserva_show_button', true));
    $set_cb(['cds_reserva_show_savings'], static fn(): bool => (bool) get_theme_mod('cds_reserva_show_old_price', true));

    // Seções condicionais inteiras
    if ($sec = $manager->get_section('cds46_banner_spacing')) {
        $sec->active_callback = $is_banner_on;
    }
    if ($sec = $manager->get_section('cds46_header_sizes')) {
        $sec->active_callback = static fn(): bool => ! $is_dual_hdr();
    }

    // Redes sociais individuais: agrupa checkbox + URL + ícone lado a lado e recolhe inativas
    $hdr_nets = ['youtube', 'twitch', 'tiktok', 'instagram', 'twitter', 'facebook', 'facebook_group', 'discord', 'whatsapp', 'telegram', 'linkedin'];
    foreach ($hdr_nets as $idx => $key) {
        $base = 30 + ($idx * 3);
        $set_prio(["cds_hdr_{$key}_enabled" => $base, "cds_hdr_{$key}_url" => $base + 1, "cds_hdr_{$key}_icon" => $base + 2]);
        $set_cb(["cds_hdr_{$key}_enabled"], $is_hdr_soc_on);
        $set_cb(["cds_hdr_{$key}_url", "cds_hdr_{$key}_icon"], static fn(): bool => $is_hdr_soc_on() && (bool) get_theme_mod("cds_hdr_{$key}_enabled", false));
    }

    $ftr_nets = ['youtube', 'twitch', 'tiktok', 'instagram', 'twitter', 'facebook', 'facebook_group', 'discord', 'whatsapp', 'telegram'];
    foreach ($ftr_nets as $idx => $key) {
        $base = 50 + ($idx * 3);
        $set_prio(["cds_ftr_{$key}_enabled" => $base, "cds_ftr_{$key}_url" => $base + 1, "cds_ftr_{$key}_icon" => $base + 2]);
        $set_cb(["cds_ftr_{$key}_url", "cds_ftr_{$key}_icon"], static fn(): bool => (bool) get_theme_mod("cds_ftr_{$key}_enabled", false));
    }

    $shr_nets = ['whatsapp', 'telegram', 'twitter', 'facebook', 'linkedin', 'pinterest', 'reddit', 'email'];
    foreach ($shr_nets as $idx => $key) {
        $base = 20 + ($idx * 2);
        $set_prio(["cds_shr_{$key}_enabled" => $base, "cds_shr_{$key}_icon" => $base + 1]);
        $set_cb(["cds_shr_{$key}_enabled"], $is_share_on);
        $set_cb(["cds_shr_{$key}_icon"], static fn(): bool => $is_share_on() && (bool) get_theme_mod("cds_shr_{$key}_enabled", false));
    }

    /* ── 3) Transport postMessage para controles visual/texto ao vivo ── */
    $live_ids = [
        'cds_topbar_label',
        'elv_header_cta_label', 'elv_header_cta_url', 'elv_header_cta_bg', 'elv_header_cta_text_color',
        'cds_mob_search_placeholder',
        'cds_lk_h_desk', 'cds_lk_h_mob', 'cds_lk_h_chan', 'cds_lk_h_chan_mob', 'cds_lk_gap', 'cds_lk_gap_mob',
        'cds_mob_header_h', 'cds_mob_header_px', 'cds_mob_btn_size', 'cds_mob_btn_gap',
        'cds_ftr_logo_h', 'cds_ftr_logo_h_chan', 'cds_ftr_logo_gap', 'cds_brand_sub',
        'cds_color_bg', 'cds_color_card', 'cds_color_primary', 'cds_color_accent',
        'cds_color_accent2', 'cds_color_text', 'cds_color_muted', 'cds_color_border',
        'cds_font_weight_heading', 'cds_font_weight_body',
        'cds_font_size_base', 'cds_font_size_h1', 'cds_font_size_h2', 'cds_font_size_h3',
        'cds_typography_line_height', 'cds_typography_letter_spacing', 'cds_typography_word_spacing',
        'cds33_font_percent', 'cds33_spacing_percent', 'cds_finish_radius',
        'cds_sidebar_width',
        'cds_widget_padding', 'cds_widget_gap', 'cds_widget_radius', 'cds_widget_title_size',
        'cds_widget_show_icons', 'cds_widget_accent_color', 'cds_widget_bg_color',
        'cds_agenda_layout_style',
        'cds_home_news_title', 'cds_home_news_subtitle', 'cds_home_news_accent',
        'cds_featured_card_style', 'cds_featured_card_label',
        'cds_ed_sec_1_title', 'cds_ed_sec_1_color',
        'cds_ed_sec_2_title', 'cds_ed_sec_2_color',
        'cds_ed_sec_3_title', 'cds_ed_sec_3_color',
        'elv_header_menu_preset', 'elv_header_51_mobile_style', 'elv_header_51_mobile_side',
        'elv_header_51_menu_font_size', 'elv_header_51_menu_padding', 'elv_header_51_menu_radius',
        'elv_header_51_menu_gap', 'elv_header_51_dropdown_radius', 'elv_header_51_dropdown_blur',
        'elv_header_51_mobile_width', 'elv_header_51_mobile_blur', 'elv_header_51_action_radius',
        'elv_header_51_menu_text_color', 'elv_header_51_menu_active_color', 'elv_header_51_menu_hover_color',
        'elv_header_51_dropdown_bg', 'elv_header_51_dropdown_border', 'elv_header_51_mobile_bg',
        'cds_home_duo_ratio', 'cds_home_duo_order', 'cds_home_duo_title', 'cds_home_duo_gap',
        'cds_banner_bg', 'cds_banner_spacing', 'cds_banner_max_width',
        'cds_cta_bg', 'cds_cta_text_color', 'cds_cta_border_color', 'cds_cta_border_width', 'cds_cta_border_radius',
        'cds_footer_about_text', 'cds_footer_highlight_title',
        'cds_footer_col1_title', 'cds_footer_col2_title', 'cds_footer_col3_title',
        'cds_footer_bg', 'cds_footer_text', 'cds_footer_accent', 'cds_footer_border',
        'cds_reserva_preset', 'cds_reserva_nav_position', 'cds_reserva_indicator_style',
        'cds_reserva_columns_desktop', 'cds_reserva_gap_desktop',
        'cds_reserva_eyebrow_text', 'cds_reserva_title', 'cds_reserva_subtitle',
        'cds_reserva_all_label', 'cds_reserva_button_label', 'cds_reserva_radius',
        'cds_reserva_avatar_size', 'cds_reserva_cover_height', 'cds_reserva_cover_overlay', 'cds_reserva_promo_banner_radius',
        'cds_reserva_section_bg', 'cds_reserva_card_bg', 'cds_reserva_text_color',
        'cds_reserva_muted_color', 'cds_reserva_accent_color', 'cds_reserva_button_bg',
        'cds_reserva_button_text', 'cds_reserva_border_color',
    ];
    foreach ($live_ids as $lid) {
        $s = $manager->get_setting($lid);
        if ($s) {
            $s->transport = 'postMessage';
        }
    }
}, PHP_INT_MAX);

add_action('customize_controls_enqueue_scripts', static function() {
    wp_enqueue_style('dashicons');
    wp_enqueue_style(
        'cds41-customizer-navigation',
        get_template_directory_uri().'/assets/css/customizer-nav-4-1.css',
        ['dashicons'],
        filemtime(get_template_directory().'/assets/css/customizer-nav-4-1.css')
    );
    $js_rel = '/assets/js/customizer-controls.js';
    if (is_readable(get_template_directory().$js_rel)) {
        wp_enqueue_script(
            'cds548-customizer-controls',
            get_template_directory_uri().$js_rel,
            ['customize-controls'],
            (string) filemtime(get_template_directory().$js_rel),
            true
        );
    }
});
