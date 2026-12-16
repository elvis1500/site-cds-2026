<?php
/**
 * Cidade dos Sims 5.0 — limpeza do Personalizador.
 *
 * Cada versão 3.x/4.x adicionou SUA versão dos mesmos controles (acabamento
 * dos cards em 5 lugares, cantos em 3, largura em 3…). Um teste automatizado
 * mudou cada opção e mediu o render: as listadas abaixo não alteravam nada,
 * porque uma camada posterior sempre vencia. Elas saem da tela; o valor salvo
 * continua no banco (nada é apagado) e pode voltar removendo o filtro.
 *
 * Controle canônico que fica para cada assunto:
 *   Acabamento dos cards ...... cds33_cards
 *   Cantos ..................... cds_finish_radius
 *   Proporção das miniaturas ... cds38_card_image   (consertado em fixes-5-0.css)
 *   Ritmo entre notícias ....... cds39_density      (consertado)
 *   Largura do texto ........... cds33_reading_width
 *   Tamanho do texto ........... cds39_copy         (consertado)
 *   Espaço entre parágrafos .... cds38_paragraph_gap (consertado)
 *   Largura do site ............ cds36_width
 *   Estilo do menu ............. cds38_nav_style
 *   Resumo nos cards ........... cds32_show_excerpt (é o único que imprime o resumo)
 */
defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', static function ( WP_Customize_Manager $manager ): void {
    $dead = apply_filters( 'cds50_dead_controls', [
        'cds_finish_cards',      // → cds33_cards
        'cds32_cards_style',     // → cds33_cards
        'cds36_card_surface',    // → cds33_cards
        'cds38_surface',         // → cds33_cards
        'cds38_radius',          // → cds_finish_radius
        'cds39_corners',         // → cds_finish_radius
        'cds36_image_ratio',     // → cds38_card_image
        'cds36_density',         // → cds39_density
        'cds36_nav_style',       // → cds38_nav_style
        'cds38_reading_width',   // → cds33_reading_width
        'cds39_width',           // → cds33_reading_width / cds36_width
        'cds_finish_width',      // → cds36_width
        'cds38_card_excerpt',    // → cds32_show_excerpt
        // v5.4.8 — controles órfãos ou 100% sobrescritos por camadas posteriores
        'cds_footer_about_title',
        'elv_header_show_fb_group',
        'cds_grid_cols_mobile',
        'cds37_cards',
        'cds_share_net_twitter',
        'cds_share_net_facebook',
        'cds_share_net_whatsapp',
        'cds_share_net_telegram',
        'cds_share_net_copy',
    ] );
    foreach ( $dead as $id ) {
        if ( $manager->get_control( $id ) ) {
            $manager->remove_control( $id );
        }
    }
    // Seções da 4.6 que ficaram soltas na raiz, fora da navegação 4.1.
    foreach ( [ 'cds46_header_sizes' => 'cds41_header', 'cds46_banner_spacing' => 'cds41_slider' ] as $section_id => $panel_id ) {
        $section = $manager->get_section( $section_id );
        if ( $section && $manager->get_panel( $panel_id ) ) {
            $section->panel = $panel_id;
        }
    }
    // v5.4.8: une os controles soltos de cds_layout dentro de cds32_composition
    // para que largura da sidebar fique logo abaixo de posição/seções.
    foreach ( [ 'cds_sidebar_width' => 2, 'cds_posts_per_page_grid' => 18 ] as $cid => $prio ) {
        $ctrl = $manager->get_control( $cid );
        if ( $ctrl && $manager->get_section( 'cds32_composition' ) ) {
            $ctrl->section  = 'cds32_composition';
            $ctrl->priority = $prio;
        }
    }
    // Seções que ficaram vazias somem do menu automaticamente (o WP oculta seção sem controles).
}, PHP_INT_MAX ); // depois do cds-admin-4-0 (mesma prioridade, registrado depois)
