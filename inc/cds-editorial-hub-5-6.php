<?php
/**
 * Cidade dos Sims v5.6.3 — Hub Editorial Profissional de Notícias.
 *
 * 1) Paleta & Ícones das 10 Principais Categorias do Portal (cor + ícone SVG determinísticos e personalizáveis).
 * 2) Personalização da Lista de Notícias & Card de Imagem Destaque (split | overlay | magazine | none).
 * 3) 3 Seções Editoriais em Destaque por Categoria na Home (magazine | grid_cards | hero_strip), cada uma com sua cor e ícone.
 * 4) Widget "CDS — Seção Editorial por Categoria" + shortcode [cds_editorial_section].
 */
defined( 'ABSPATH' ) || exit;

/* ============================================================
   1. ÍCONES SVG EDITORIAIS (traço Lucide, zero fonte externa)
   ============================================================ */
function cds_editorial_icon_choices(): array {
    return [
        'auto'      => __( 'Automático da categoria', 'cidadedosims' ),
        'diamond'   => __( 'Plumbob / Diamante (The Sims)', 'cidadedosims' ),
        'newspaper' => __( 'Jornal / Notícias', 'cidadedosims' ),
        'flame'     => __( 'Chama / Em Alta', 'cidadedosims' ),
        'sparkles'  => __( 'Brilho / Novidades (Projeto Rene)', 'cidadedosims' ),
        'bolt'      => __( 'Raio / Destaque (Projeto X)', 'cidadedosims' ),
        'gamepad'   => __( 'Controle / Games (InZOI)', 'cidadedosims' ),
        'heart'     => __( 'Coração / Indie (Paralives)', 'cidadedosims' ),
        'lightbulb' => __( 'Lâmpada / Dicas e Guias', 'cidadedosims' ),
        'puzzle'    => __( 'Quebra-cabeça / Mods & CC', 'cidadedosims' ),
        'refresh'   => __( 'Atualizações / Patch Notes', 'cidadedosims' ),
        'package'   => __( 'Pacote / Expansões e DLCs', 'cidadedosims' ),
        'users'     => __( 'Comunidade / Lives', 'cidadedosims' ),
        'star'      => __( 'Estrela / Seleção Editorial', 'cidadedosims' ),
        'trophy'    => __( 'Troféu / Especiais e Rankings', 'cidadedosims' ),
        'none'      => __( 'Sem ícone', 'cidadedosims' ),
    ];
}

function cds_editorial_icon_svg( string $key, int $size = 16 ): string {
    $paths = [
        'diamond'   => '<polygon points="12 2 18 12 12 22 6 12 12 2"/><line x1="6" y1="12" x2="18" y2="12"/>',
        'newspaper' => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
        'flame'     => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        'sparkles'  => '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/>',
        'bolt'      => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'gamepad'   => '<line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/><line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/><path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/>',
        'heart'     => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'lightbulb' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
        'puzzle'    => '<path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802-.48-.968-.925a2.501 2.501 0 1 0-3.214 3.214c.446.166.855.497.925.968a.979.979 0 0 1-.276.837l-1.61 1.61a2.404 2.404 0 0 1-1.705.707 2.402 2.402 0 0 1-1.704-.706l-1.568-1.568a1.026 1.026 0 0 0-.877-.29c-.493.074-.84.504-1.02.968a2.5 2.5 0 1 1-3.237-3.237c.464-.18.894-.527.967-1.02a1.026 1.026 0 0 0-.289-.877l-1.568-1.568A2.402 2.402 0 0 1 1.998 12c0-.617.236-1.234.706-1.704L4.23 8.77c.24-.24.581-.353.917-.303.515.077.877.528 1.073 1.01a2.5 2.5 0 1 0 3.259-3.259c-.482-.196-.933-.558-1.01-1.073-.05-.336.062-.676.303-.917l1.525-1.525A2.402 2.402 0 0 1 12 1.998c.617 0 1.234.236 1.704.706l1.568 1.568c.23.23.556.338.877.29.493-.074.84-.504 1.02-.968a2.5 2.5 0 1 1 3.237 3.237c-.464.18-.894.527-.967 1.02Z"/>',
        'refresh'   => '<path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/>',
        'package'   => '<path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'star'      => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'trophy'    => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
    ];
    if ( '' === $key || 'none' === $key ) {
        return '';
    }
    $d = $paths[ $key ] ?? $paths['newspaper'];
    $s = max( 12, min( 28, $size ) );
    return '<svg class="cds-ed-svg" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/* ============================================================
   2. AS 10 PRINCIPAIS CATEGORIAS DO PORTAL (COR + ÍCONE)
   ============================================================ */
function cds_editorial_default_pillars(): array {
    return [
        [ 'label' => '1. The Sims 4',        'color' => '#00C853', 'icon' => 'diamond',   'slugs' => [ 'the-sims-4', 'the-sims', 'sims-4', 'sims' ] ],
        [ 'label' => '2. Projeto Rene',      'color' => '#00B8D4', 'icon' => 'sparkles',  'slugs' => [ 'projeto-rene', 'project-rene', 'rene' ] ],
        [ 'label' => '3. Projeto X',         'color' => '#8B5CF6', 'icon' => 'bolt',      'slugs' => [ 'projeto-x', 'project-x' ] ],
        [ 'label' => '4. InZOI',             'color' => '#2979FF', 'icon' => 'gamepad',   'slugs' => [ 'inzoi', 'in-zoi' ] ],
        [ 'label' => '5. Paralives',         'color' => '#FF5C8A', 'icon' => 'heart',     'slugs' => [ 'paralives' ] ],
        [ 'label' => '6. Dicas & Guias',     'color' => '#F59E0B', 'icon' => 'lightbulb', 'slugs' => [ 'dicas', 'guias', 'tutoriais', 'cheats' ] ],
        [ 'label' => '7. Mods & CC',         'color' => '#EC4899', 'icon' => 'puzzle',    'slugs' => [ 'mods', 'cc', 'mods-e-cc', 'conteudo-personalizado' ] ],
        [ 'label' => '8. Atualizações',      'color' => '#6366F1', 'icon' => 'refresh',   'slugs' => [ 'atualizacoes', 'atualizacao', 'patch', 'updates', 'noticias' ] ],
        [ 'label' => '9. Pacotes & DLCs',    'color' => '#14B8A6', 'icon' => 'package',   'slugs' => [ 'pacotes', 'expansoes', 'kits', 'dlcs', 'colecoes' ] ],
        [ 'label' => '10. Comunidade/Lives', 'color' => '#9146FF', 'icon' => 'users',     'slugs' => [ 'comunidade', 'lives', 'eventos', 'equipe', 'sorteios' ] ],
    ];
}

/**
 * Resolve slot (0..9) de uma categoria em O(1) por requisição.
 */
function cds_editorial_cat_slot( int $cat_id ): int {
    static $term_to_slot = null;
    static $slug_cache   = [];
    $pillars = cds_editorial_default_pillars();

    if ( null === $term_to_slot ) {
        $term_to_slot = [];
        for ( $i = 0; $i < 10; $i++ ) {
            $tid = absint( get_theme_mod( "cds_cat_slot_{$i}_term", 0 ) );
            if ( $tid > 0 && ! isset( $term_to_slot[ $tid ] ) ) {
                $term_to_slot[ $tid ] = $i;
            }
        }
    }

    // 1) Categoria vinculada diretamente em um dos 10 slots no Personalizador
    if ( isset( $term_to_slot[ $cat_id ] ) ) {
        return $term_to_slot[ $cat_id ];
    }

    // 2) Escolha manual via term_meta (Categorias → Editar)
    $manual = get_term_meta( $cat_id, 'cds_color_index', true );
    if ( '' !== $manual && is_numeric( $manual ) && (int) $manual >= 0 && (int) $manual <= 9 ) {
        return (int) $manual;
    }

    // 3) Casamento inteligente pelo slug/nome com os 10 pilares do portal
    if ( ! isset( $slug_cache[ $cat_id ] ) ) {
        $matched = -1;
        $term    = get_term( $cat_id, 'category' );
        if ( $term instanceof WP_Term ) {
            $slug = strtolower( $term->slug );
            foreach ( $pillars as $idx => $p ) {
                foreach ( $p['slugs'] as $needle ) {
                    if ( $slug === $needle || false !== strpos( $slug, $needle ) ) {
                        $matched = $idx;
                        break 2;
                    }
                }
            }
        }
        $slug_cache[ $cat_id ] = $matched;
    }
    if ( $slug_cache[ $cat_id ] >= 0 ) {
        return $slug_cache[ $cat_id ];
    }

    return abs( $cat_id ) % 10;
}

function cds_editorial_cat_color( int $cat_id ): string {
    $pillars = cds_editorial_default_pillars();
    $idx     = cds_editorial_cat_slot( $cat_id );
    $def     = $pillars[ $idx ]['color'] ?? '#3a5bff';
    $saved   = sanitize_hex_color( (string) get_theme_mod( "cds_cat_color_{$idx}", $def ) );
    return $saved ?: $def;
}

function cds_editorial_cat_icon( int $cat_id ): string {
    $pillars = cds_editorial_default_pillars();
    $idx     = cds_editorial_cat_slot( $cat_id );
    $def     = $pillars[ $idx ]['icon'] ?? 'newspaper';
    $saved   = sanitize_key( (string) get_theme_mod( "cds_cat_slot_{$idx}_icon", $def ) );
    return ( '' !== $saved && 'auto' !== $saved ) ? $saved : $def;
}

function cds_editorial_category_choices(): array {
    static $choices = null;
    if ( null !== $choices ) {
        return $choices;
    }
    $choices = [ '0' => __( '— Automático / Selecionar categoria —', 'cidadedosims' ) ];
    $terms   = get_categories( [ 'hide_empty' => false, 'orderby' => 'count', 'order' => 'DESC' ] );
    if ( is_array( $terms ) ) {
        foreach ( $terms as $t ) {
            $choices[ (string) $t->term_id ] = sprintf( '%s (%d)', $t->name, (int) $t->count );
        }
    }
    return $choices;
}

/* ============================================================
   3. CUSTOMIZER — 10 Categorias + Lista/Card Destaque + 3 Seções Editoriais
   ============================================================ */
add_action( 'customize_register', static function ( WP_Customize_Manager $wp_customize ): void {
    $cat_choices  = cds_editorial_category_choices();
    $icon_choices = cds_editorial_icon_choices();
    $pillars      = cds_editorial_default_pillars();

    // ── A) Evolui a seção "Cores das Categorias / Tags" para as 10 Principais Categorias (Cor + Categoria + Ícone) ──
    if ( $sec = $wp_customize->get_section( 'cds_cat_colors' ) ) {
        $sec->title       = __( '10 Categorias Principais (Cores e Ícones)', 'cidadedosims' );
        $sec->description = __( 'Defina as 10 principais categorias do portal, cada uma com sua cor própria e ícone destaque. Aplicado automaticamente nos badges, buscas, seções editoriais e widgets.', 'cidadedosims' );
    }

    for ( $i = 0; $i < 10; $i++ ) {
        $p    = $pillars[ $i ];
        $base = ( $i + 1 ) * 10;

        // Vincula a categoria WP ao slot
        $wp_customize->add_setting( "cds_cat_slot_{$i}_term", [
            'default'           => 0,
            'sanitize_callback' => 'absint',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_cat_slot_{$i}_term", [
            'label'    => sprintf( __( '%s — Categoria do WordPress', 'cidadedosims' ), $p['label'] ),
            'section'  => 'cds_cat_colors',
            'type'     => 'select',
            'choices'  => $cat_choices,
            'priority' => $base,
        ] );

        // Reorganiza a cor já existente logo abaixo da categoria
        if ( $color_ctrl = $wp_customize->get_control( "cds_cat_color_{$i}" ) ) {
            $color_ctrl->label    = sprintf( __( '%s — Cor de destaque', 'cidadedosims' ), $p['label'] );
            $color_ctrl->priority = $base + 1;
        }
        if ( $color_set = $wp_customize->get_setting( "cds_cat_color_{$i}" ) ) {
            $color_set->default = $p['color'];
        }

        // Ícone SVG da categoria
        $slot_icons = $icon_choices;
        unset( $slot_icons['auto'] );
        $wp_customize->add_setting( "cds_cat_slot_{$i}_icon", [
            'default'           => $p['icon'],
            'sanitize_callback' => static fn( $v ) => isset( $slot_icons[ $v ] ) ? $v : $p['icon'],
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_cat_slot_{$i}_icon", [
            'label'    => sprintf( __( '%s — Ícone destaque', 'cidadedosims' ), $p['label'] ),
            'section'  => 'cds_cat_colors',
            'type'     => 'select',
            'choices'  => $slot_icons,
            'priority' => $base + 2,
        ] );
    }

    // ── B) Personalização da Lista de Notícias & Card de Imagem Destaque na Home ──
    $src_sec = $wp_customize->get_section( 'cds50_home_sources' ) ? 'cds50_home_sources' : 'cds32_composition';

    if ( $title_set = $wp_customize->get_setting( 'cds_home_news_title' ) ) {
        $title_set->transport = 'postMessage';
    }

    $wp_customize->add_setting( 'cds_home_news_subtitle', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_home_news_subtitle', [
        'label'       => __( 'Subtítulo da lista de notícias (opcional)', 'cidadedosims' ),
        'description' => __( 'Linha editorial discreta abaixo do título da lista.', 'cidadedosims' ),
        'section'     => $src_sec,
        'type'        => 'text',
        'priority'    => 16,
    ] );

    $news_icons = $icon_choices;
    unset( $news_icons['auto'] );
    $wp_customize->add_setting( 'cds_home_news_icon', [
        'default'           => 'newspaper',
        'sanitize_callback' => static fn( $v ) => isset( $news_icons[ $v ] ) ? $v : 'newspaper',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'cds_home_news_icon', [
        'label'    => __( 'Ícone destaque do título de notícias', 'cidadedosims' ),
        'section'  => $src_sec,
        'type'     => 'select',
        'choices'  => $news_icons,
        'priority' => 17,
    ] );

    $wp_customize->add_setting( 'cds_home_news_accent', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_hex_color',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_home_news_accent', [
        'label'    => __( 'Cor de destaque do título de notícias (opcional)', 'cidadedosims' ),
        'section'  => $src_sec,
        'priority' => 18,
    ] ) );

    $wp_customize->add_setting( 'cds_featured_card_style', [
        'default'           => 'split',
        'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'split', 'overlay', 'magazine', 'none' ], true ) ? $v : 'split',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_featured_card_style', [
        'label'       => __( 'Card de imagem destaque (1ª notícia da Home)', 'cidadedosims' ),
        'description' => __( 'Escolha como a notícia principal aparece no topo da lista.', 'cidadedosims' ),
        'section'     => $src_sec,
        'type'        => 'select',
        'choices'     => [
            'split'    => __( 'Editorial Split (foto à esquerda + texto à direita)', 'cidadedosims' ),
            'overlay'  => __( 'Capa Cinemática (título sobre a imagem destaque)', 'cidadedosims' ),
            'magazine' => __( 'Revista Topo (imagem ampla acima + título destaque)', 'cidadedosims' ),
            'none'     => __( 'Sem card destaque (todos iguais na grade)', 'cidadedosims' ),
        ],
        'priority'    => 19,
    ] );

    $wp_customize->add_setting( 'cds_featured_card_label', [
        'default'           => 'Destaque',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_featured_card_label', [
        'label'    => __( 'Texto do selo do card destaque', 'cidadedosims' ),
        'section'  => $src_sec,
        'type'     => 'text',
        'priority' => 20,
    ] );

    // ── C) 3 Seções Editoriais em Destaque por Categoria na Home ──
    $wp_customize->add_section( 'cds_editorial_sections', [
        'title'       => __( 'Seções Editoriais por Categoria (3 Destaques)', 'cidadedosims' ),
        'description' => __( 'Transforme a Home em um portal de notícias profissional: até 3 seções separadas por categoria, cada uma com seu estilo visual, cor própria e ícone destaque.', 'cidadedosims' ),
        'panel'       => 'cds41_home',
        'priority'    => 18,
    ] );

    $slot_defaults = [
        1 => [ 'style' => 'magazine',   'color' => '#00C853', 'icon' => 'auto', 'pos' => 'before_news', 'limit' => 4 ],
        2 => [ 'style' => 'grid_cards', 'color' => '#00B8D4', 'icon' => 'auto', 'pos' => 'after_news',  'limit' => 4 ],
        3 => [ 'style' => 'hero_strip', 'color' => '#8B5CF6', 'icon' => 'auto', 'pos' => 'after_news',  'limit' => 3 ],
    ];

    foreach ( $slot_defaults as $n => $def ) {
        $pbase = $n * 20;

        $wp_customize->add_setting( "cds_ed_sec_{$n}_enabled", [
            'default'           => false,
            'sanitize_callback' => 'rest_sanitize_boolean',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_ed_sec_{$n}_enabled", [
            'label'    => sprintf( __( 'Ativar Seção Editorial %d na Home', 'cidadedosims' ), $n ),
            'section'  => 'cds_editorial_sections',
            'type'     => 'checkbox',
            'priority' => $pbase,
        ] );

        $wp_customize->add_setting( "cds_ed_sec_{$n}_cat", [
            'default'           => 0,
            'sanitize_callback' => 'absint',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_ed_sec_{$n}_cat", [
            'label'    => sprintf( __( 'Seção %d — Categoria em destaque', 'cidadedosims' ), $n ),
            'section'  => 'cds_editorial_sections',
            'type'     => 'select',
            'choices'  => $cat_choices,
            'priority' => $pbase + 1,
        ] );

        $wp_customize->add_setting( "cds_ed_sec_{$n}_title", [
            'default'           => '',
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( "cds_ed_sec_{$n}_title", [
            'label'       => sprintf( __( 'Seção %d — Título personalizado (vazio = nome da categoria)', 'cidadedosims' ), $n ),
            'section'     => 'cds_editorial_sections',
            'type'        => 'text',
            'priority'    => $pbase + 2,
        ] );

        $wp_customize->add_setting( "cds_ed_sec_{$n}_style", [
            'default'           => $def['style'],
            'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'magazine', 'grid_cards', 'hero_strip' ], true ) ? $v : $def['style'],
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_ed_sec_{$n}_style", [
            'label'    => sprintf( __( 'Seção %d — Tipo visual editorial', 'cidadedosims' ), $n ),
            'section'  => 'cds_editorial_sections',
            'type'     => 'select',
            'choices'  => [
                'magazine'   => __( 'Tipo 1: Manchete + Lista Lateral (Revista / IGN)', 'cidadedosims' ),
                'grid_cards' => __( 'Tipo 2: Grade Editorial Colorida (Cards limpos)', 'cidadedosims' ),
                'hero_strip' => __( 'Tipo 3: Capas Cinemáticas (Título sobre a foto)', 'cidadedosims' ),
            ],
            'priority' => $pbase + 3,
        ] );

        $wp_customize->add_setting( "cds_ed_sec_{$n}_color", [
            'default'           => '',
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, "cds_ed_sec_{$n}_color", [
            'label'       => sprintf( __( 'Seção %d — Cor própria (vazio = cor da categoria)', 'cidadedosims' ), $n ),
            'section'     => 'cds_editorial_sections',
            'priority'    => $pbase + 4,
        ] ) );

        $wp_customize->add_setting( "cds_ed_sec_{$n}_icon", [
            'default'           => $def['icon'],
            'sanitize_callback' => static fn( $v ) => isset( $icon_choices[ $v ] ) ? $v : 'auto',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_ed_sec_{$n}_icon", [
            'label'    => sprintf( __( 'Seção %d — Ícone destaque', 'cidadedosims' ), $n ),
            'section'  => 'cds_editorial_sections',
            'type'     => 'select',
            'choices'  => $icon_choices,
            'priority' => $pbase + 5,
        ] );

        $wp_customize->add_setting( "cds_ed_sec_{$n}_limit", [
            'default'           => $def['limit'],
            'sanitize_callback' => static fn( $v ) => max( 2, min( 8, absint( $v ) ) ),
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_ed_sec_{$n}_limit", [
            'label'       => sprintf( __( 'Seção %d — Quantidade de notícias', 'cidadedosims' ), $n ),
            'section'     => 'cds_editorial_sections',
            'type'        => 'number',
            'input_attrs' => [ 'min' => 2, 'max' => 8, 'step' => 1 ],
            'priority'    => $pbase + 6,
        ] );

        $wp_customize->add_setting( "cds_ed_sec_{$n}_pos", [
            'default'           => $def['pos'],
            'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'before_news', 'after_news' ], true ) ? $v : $def['pos'],
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( "cds_ed_sec_{$n}_pos", [
            'label'    => sprintf( __( 'Seção %d — Posição na Home', 'cidadedosims' ), $n ),
            'section'  => 'cds_editorial_sections',
            'type'     => 'select',
            'choices'  => [
                'before_news' => __( 'Acima de Últimas Notícias', 'cidadedosims' ),
                'after_news'  => __( 'Abaixo de Últimas Notícias', 'cidadedosims' ),
            ],
            'priority' => $pbase + 7,
        ] );
    }
}, 48 );

/* ============================================================
   4. RENDERIZADOR EDITORIAL DE SEÇÃO POR CATEGORIA (Home, Widget & Shortcode)
   ============================================================ */
function cds_render_editorial_category_block( array $args = [] ): string {
    $cat_id       = absint( $args['cat'] ?? 0 );
    $cat_slug     = sanitize_title( (string) ( $args['cat_slug'] ?? '' ) );
    $auto_offset  = absint( $args['auto_offset'] ?? 0 );
    $style        = in_array( $args['style'] ?? 'magazine', [ 'magazine', 'grid_cards', 'hero_strip', 'compact_list' ], true ) ? (string) $args['style'] : 'magazine';
    $limit        = max( 2, min( 8, absint( $args['limit'] ?? 4 ) ) );
    $custom_title = trim( (string) ( $args['title'] ?? '' ) );
    $custom_color = sanitize_hex_color( (string) ( $args['color'] ?? '' ) );
    $custom_icon  = sanitize_key( (string) ( $args['icon'] ?? 'auto' ) );
    $show_excerpt = ! array_key_exists( 'show_excerpt', $args ) || (bool) $args['show_excerpt'];
    $show_more    = ! array_key_exists( 'show_more', $args ) || (bool) $args['show_more'];
    $slot_attr    = sanitize_key( (string) ( $args['slot'] ?? '' ) );
    $in_widget    = ! empty( $args['in_widget'] );

    $term = null;
    if ( $cat_id > 0 ) {
        $t = get_term( $cat_id, 'category' );
        if ( $t instanceof WP_Term ) {
            $term = $t;
        }
    } elseif ( '' !== $cat_slug ) {
        $t = get_term_by( 'slug', $cat_slug, 'category' );
        if ( $t instanceof WP_Term ) {
            $term = $t;
        }
    } else {
        $top_cats = get_categories( [ 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 10 ] );
        if ( is_array( $top_cats ) && isset( $top_cats[ $auto_offset ] ) ) {
            $term = $top_cats[ $auto_offset ];
        } elseif ( is_array( $top_cats ) && ! empty( $top_cats ) ) {
            $term = $top_cats[0];
        }
    }

    if ( ! ( $term instanceof WP_Term ) ) {
        return '';
    }

    $q = new WP_Query( [
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'cat'                    => $term->term_id,
        'posts_per_page'         => $limit,
        'no_found_rows'          => true,
        'ignore_sticky_posts'    => true,
        'update_post_meta_cache' => false,
    ] );

    if ( ! $q->have_posts() ) {
        wp_reset_postdata();
        return '';
    }

    $accent   = $custom_color ?: cds_editorial_cat_color( $term->term_id );
    $icon_key = ( '' !== $custom_icon && 'auto' !== $custom_icon ) ? $custom_icon : cds_editorial_cat_icon( $term->term_id );
    $icon_svg = 'none' !== $icon_key ? cds_editorial_icon_svg( $icon_key, 16 ) : '';
    $title    = '' !== $custom_title ? $custom_title : $term->name;
    $cat_link = get_category_link( $term );
    $ph_img   = apply_filters( 'cds_placeholder_image', get_template_directory_uri() . '/assets/images/cds-placeholder.jpg' );
    $heading  = $in_widget ? 'h3' : 'h2';

    ob_start();
    ?>
    <section class="cds-ed-sec cds-ed-style-<?php echo esc_attr( $style ); ?><?php echo $in_widget ? ' is-in-widget' : ''; ?>"
             style="--ed-accent:<?php echo esc_attr( $accent ); ?>;"
             <?php echo $slot_attr ? 'data-ed-slot="' . esc_attr( $slot_attr ) . '"' : ''; ?>
             aria-label="<?php echo esc_attr( $title ); ?>">

        <header class="cds-ed-head">
            <<?php echo $heading; ?> class="cds-section-title cds-ed-title">
                <?php if ( '' !== $icon_svg ) : ?>
                    <span class="cds-ed-ico" aria-hidden="true"><?php echo $icon_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <?php endif; ?>
                <span class="cds-ed-title-txt"><?php echo esc_html( $title ); ?></span>
            </<?php echo $heading; ?>>
            <?php if ( $show_more && $cat_link && ! is_wp_error( $cat_link ) ) : ?>
                <a class="cds-ed-more" href="<?php echo esc_url( $cat_link ); ?>">
                    <span><?php esc_html_e( 'Ver tudo', 'cidadedosims' ); ?></span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            <?php endif; ?>
        </header>

        <div class="cds-ed-grid">
            <?php
            $idx = 0;
            while ( $q->have_posts() ) :
                $q->the_post();
                $is_lead = ( 0 === $idx && 'magazine' === $style );
                $idx++;
                $rd = function_exists( 'cds_reading_time' ) ? cds_reading_time( get_the_ID() ) : '';
                ?>
                <article class="cds-ed-card<?php echo $is_lead ? ' is-lead' : ' is-item'; ?>">
                    <a class="cds-ed-card-link" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"></a>
                    <div class="cds-ed-thumb">
                        <?php if ( has_post_thumbnail() ) : ?>
                            <?php the_post_thumbnail( $is_lead || 'hero_strip' === $style ? 'cds-hero' : 'cds-card', [
                                'loading'  => 'lazy',
                                'decoding' => 'async',
                                'alt'      => get_the_title(),
                            ] ); ?>
                        <?php else : ?>
                            <img src="<?php echo esc_url( $ph_img ); ?>" alt="" width="1280" height="720" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <?php if ( $is_lead || 'grid_cards' === $style || 'hero_strip' === $style ) : ?>
                            <span class="cds-ed-badge">
                                <?php if ( '' !== $icon_svg ) { echo $icon_svg; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                <span><?php echo esc_html( $term->name ); ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="cds-ed-body">
                        <h3 class="cds-ed-post-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <?php if ( $show_excerpt && ( $is_lead || 'grid_cards' === $style ) ) : ?>
                            <p class="cds-ed-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), $is_lead ? 24 : 15, '…' ) ); ?></p>
                        <?php endif; ?>
                        <div class="cds-ed-meta">
                            <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'j M' ) ); ?></time>
                            <?php if ( $rd ) : ?>
                                <span aria-hidden="true">·</span>
                                <span><?php echo esc_html( $rd ); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    </section>
    <?php
    wp_reset_postdata();
    return (string) ob_get_clean();
}

/**
 * Renderiza na Home as seções editoriais ativas para o slot ('before_news' ou 'after_news').
 */
function cds_render_editorial_sections( string $slot ): void {
    $defaults = [
        1 => [ 'style' => 'magazine',   'pos' => 'before_news', 'limit' => 4 ],
        2 => [ 'style' => 'grid_cards', 'pos' => 'after_news',  'limit' => 4 ],
        3 => [ 'style' => 'hero_strip', 'pos' => 'after_news',  'limit' => 3 ],
    ];
    foreach ( $defaults as $n => $def ) {
        if ( ! get_theme_mod( "cds_ed_sec_{$n}_enabled", false ) ) {
            continue;
        }
        $pos = (string) get_theme_mod( "cds_ed_sec_{$n}_pos", $def['pos'] );
        if ( $pos !== $slot ) {
            continue;
        }
        echo cds_render_editorial_category_block( [ // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            'cat'         => absint( get_theme_mod( "cds_ed_sec_{$n}_cat", 0 ) ),
            'auto_offset' => $n - 1,
            'title'       => (string) get_theme_mod( "cds_ed_sec_{$n}_title", '' ),
            'style'       => (string) get_theme_mod( "cds_ed_sec_{$n}_style", $def['style'] ),
            'color'       => (string) get_theme_mod( "cds_ed_sec_{$n}_color", '' ),
            'icon'        => (string) get_theme_mod( "cds_ed_sec_{$n}_icon", 'auto' ),
            'limit'       => absint( get_theme_mod( "cds_ed_sec_{$n}_limit", $def['limit'] ) ),
            'slot'        => 'ed_' . $n,
        ] );
    }
}

add_shortcode( 'cds_editorial_section', static function ( $atts = [] ): string {
    $a = shortcode_atts( [
        'cat'          => '',
        'title'        => '',
        'style'        => 'magazine',
        'color'        => '',
        'icon'         => 'auto',
        'limit'        => '4',
        'show_excerpt' => '1',
        'show_more'    => '1',
    ], (array) $atts, 'cds_editorial_section' );

    $args = [
        'title'        => sanitize_text_field( (string) $a['title'] ),
        'style'        => sanitize_key( (string) $a['style'] ),
        'color'        => sanitize_hex_color( (string) $a['color'] ) ?: '',
        'icon'         => sanitize_key( (string) $a['icon'] ),
        'limit'        => absint( $a['limit'] ) ?: 4,
        'show_excerpt' => '0' !== (string) $a['show_excerpt'],
        'show_more'    => '0' !== (string) $a['show_more'],
    ];
    if ( is_numeric( $a['cat'] ) && (int) $a['cat'] > 0 ) {
        $args['cat'] = (int) $a['cat'];
    } elseif ( '' !== trim( (string) $a['cat'] ) ) {
        $args['cat_slug'] = sanitize_title( (string) $a['cat'] );
    }
    return cds_render_editorial_category_block( $args );
} );

/* ============================================================
   5. WIDGET EDITORIAL PROFISSIONAL: CDS — Seção Editorial por Categoria
   ============================================================ */
class CDS_Editorial_Category_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'cds_editorial_category',
            __( 'CDS — Seção Editorial por Categoria', 'cidadedosims' ),
            [
                'description' => __( 'Exibe um bloco editorial profissional de notícias de uma categoria com cor própria, ícone destaque e 4 estilos visuais.', 'cidadedosims' ),
            ]
        );
    }

    public function widget( $args, $instance ): void {
        $html = cds_render_editorial_category_block( [
            'cat'          => absint( $instance['cat'] ?? 0 ),
            'title'        => sanitize_text_field( (string) ( $instance['title'] ?? '' ) ),
            'style'        => sanitize_key( (string) ( $instance['style'] ?? 'magazine' ) ),
            'color'        => sanitize_hex_color( (string) ( $instance['color'] ?? '' ) ) ?: '',
            'icon'         => sanitize_key( (string) ( $instance['icon'] ?? 'auto' ) ),
            'limit'        => max( 2, min( 8, absint( $instance['limit'] ?? 4 ) ) ),
            'show_excerpt' => ( $instance['show_excerpt'] ?? '1' ) === '1',
            'show_more'    => ( $instance['show_more'] ?? '1' ) === '1',
            'in_widget'    => true,
        ] );
        if ( '' === $html ) {
            return;
        }
        echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function form( $instance ): void {
        $cat          = absint( $instance['cat'] ?? 0 );
        $title        = (string) ( $instance['title'] ?? '' );
        $style        = (string) ( $instance['style'] ?? 'magazine' );
        $color        = (string) ( $instance['color'] ?? '' );
        $icon         = (string) ( $instance['icon'] ?? 'auto' );
        $limit        = absint( $instance['limit'] ?? 4 );
        $show_excerpt = (string) ( $instance['show_excerpt'] ?? '1' );
        $show_more    = (string) ( $instance['show_more'] ?? '1' );
        $cats         = cds_editorial_category_choices();
        $icons        = cds_editorial_icon_choices();
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'cat' ) ); ?>"><?php esc_html_e( 'Categoria:', 'cidadedosims' ); ?></label>
            <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'cat' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'cat' ) ); ?>">
                <?php foreach ( $cats as $cid => $clabel ) : ?>
                    <option value="<?php echo esc_attr( (string) $cid ); ?>" <?php selected( (string) $cat, (string) $cid ); ?>><?php echo esc_html( $clabel ); ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Título (vazio = nome da categoria):', 'cidadedosims' ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" placeholder="Ex.: Especial InZOI">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>"><?php esc_html_e( 'Tipo visual editorial:', 'cidadedosims' ); ?></label>
            <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'style' ) ); ?>">
                <option value="magazine" <?php selected( $style, 'magazine' ); ?>><?php esc_html_e( 'Manchete + Lista Lateral (Revista)', 'cidadedosims' ); ?></option>
                <option value="grid_cards" <?php selected( $style, 'grid_cards' ); ?>><?php esc_html_e( 'Grade Editorial Colorida', 'cidadedosims' ); ?></option>
                <option value="hero_strip" <?php selected( $style, 'hero_strip' ); ?>><?php esc_html_e( 'Capas Cinemáticas (Título sobre foto)', 'cidadedosims' ); ?></option>
                <option value="compact_list" <?php selected( $style, 'compact_list' ); ?>><?php esc_html_e( 'Lista Editorial Compacta (Barra Lateral)', 'cidadedosims' ); ?></option>
            </select>
        </p>
        <p style="display:flex;gap:8px;align-items:center">
            <label style="flex:1"><?php esc_html_e( 'Ícone destaque:', 'cidadedosims' ); ?>
                <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'icon' ) ); ?>">
                    <?php foreach ( $icons as $ik => $il ) : ?>
                        <option value="<?php echo esc_attr( $ik ); ?>" <?php selected( $icon, $ik ); ?>><?php echo esc_html( $il ); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label style="width:90px"><?php esc_html_e( 'Notícias:', 'cidadedosims' ); ?>
                <input class="widefat" type="number" min="2" max="8" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" value="<?php echo esc_attr( (string) $limit ); ?>">
            </label>
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'color' ) ); ?>"><?php esc_html_e( 'Cor personalizada (vazio = cor da categoria):', 'cidadedosims' ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'color' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'color' ) ); ?>" type="text" value="<?php echo esc_attr( $color ); ?>" placeholder="#00C853">
        </p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_excerpt' ) ); ?>" value="1" <?php checked( $show_excerpt, '1' ); ?>> <?php esc_html_e( 'Mostrar resumo no destaque', 'cidadedosims' ); ?></label></p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_more' ) ); ?>" value="1" <?php checked( $show_more, '1' ); ?>> <?php esc_html_e( 'Mostrar botão "Ver tudo →"', 'cidadedosims' ); ?></label></p>
        <?php
    }

    public function update( $new, $old ): array {
        $icons = cds_editorial_icon_choices();
        return [
            'cat'          => absint( $new['cat'] ?? 0 ),
            'title'        => sanitize_text_field( (string) ( $new['title'] ?? '' ) ),
            'style'        => in_array( $new['style'] ?? 'magazine', [ 'magazine', 'grid_cards', 'hero_strip', 'compact_list' ], true ) ? (string) $new['style'] : 'magazine',
            'color'        => sanitize_hex_color( (string) ( $new['color'] ?? '' ) ) ?: '',
            'icon'         => isset( $icons[ $new['icon'] ?? 'auto' ] ) ? (string) $new['icon'] : 'auto',
            'limit'        => max( 2, min( 8, absint( $new['limit'] ?? 4 ) ) ),
            'show_excerpt' => ! empty( $new['show_excerpt'] ) ? '1' : '0',
            'show_more'    => ! empty( $new['show_more'] ) ? '1' : '0',
        ];
    }
}

add_action( 'widgets_init', static function (): void {
    register_widget( 'CDS_Editorial_Category_Widget' );
} );
