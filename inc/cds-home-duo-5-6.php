<?php
/**
 * Cidade dos Sims v5.6.0 — Personalização Global de Widgets + Bloco Agenda & Discord Lado a Lado na Home.
 *
 * 1) Controles globais de aparência dos widgets (barra lateral e seções compactas) com prévia ao vivo.
 * 2) Opção nativa para exibir Agenda de Lives + Discord lado a lado na Home (com posição, proporção,
 *    ordem, título opcional, shortcode [cds_agenda_discord] e proteção contra duplicação).
 */
defined( 'ABSPATH' ) || exit;

/* ============================================================
   1. CUSTOMIZER — Widgets ajustáveis + Agenda & Discord lado a lado
   ============================================================ */
add_action( 'customize_register', static function ( WP_Customize_Manager $wp_customize ): void {
    $sec = 'cds32_composition';

    // ── A) Aparência global dos widgets (barra lateral e seções) ──
    $wp_customize->add_setting( 'cds_widget_card_style', [
        'default'           => 'default',
        'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'default', 'glass', 'elevated', 'clean' ], true ) ? $v : 'default',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'cds_widget_card_style', [
        'label'   => __( 'Estilo global dos cartões de widget', 'cidadedosims' ),
        'section' => $sec,
        'type'    => 'select',
        'choices' => [
            'default'  => __( 'Padrão do tema', 'cidadedosims' ),
            'glass'    => __( 'Vidro translúcido (Glass)', 'cidadedosims' ),
            'elevated' => __( 'Elevado com faixa superior colorida', 'cidadedosims' ),
            'clean'    => __( 'Limpo / minimalista (sem borda pesada)', 'cidadedosims' ),
        ],
    ] );

    $nums = [
        'cds_widget_padding'    => [ 'Espaçamento interno dos widgets (px)', 18, 10, 34 ],
        'cds_widget_gap'        => [ 'Distância entre widgets (px)', 16, 8, 36 ],
        'cds_widget_radius'     => [ 'Arredondamento dos widgets (px)', 16, 0, 28 ],
        'cds_widget_title_size' => [ 'Tamanho do título dos widgets (px)', 16, 13, 24 ],
    ];
    foreach ( $nums as $id => [ $label, $def, $min, $max ] ) {
        $wp_customize->add_setting( $id, [
            'default'           => $def,
            'sanitize_callback' => 'absint',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( $id, [
            'label'       => __( $label, 'cidadedosims' ),
            'section'     => $sec,
            'type'        => 'number',
            'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => 1 ],
        ] );
    }

    $wp_customize->add_setting( 'cds_widget_show_icons', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_widget_show_icons', [
        'label'   => __( 'Mostrar ícones SVG nos títulos dos widgets', 'cidadedosims' ),
        'section' => $sec,
        'type'    => 'checkbox',
    ] );

    foreach ( [
        'cds_widget_accent_color' => 'Cor de destaque dos widgets (opcional)',
        'cds_widget_bg_color'     => 'Cor de fundo dos cartões de widget (opcional)',
    ] as $cid => $clabel ) {
        $wp_customize->add_setting( $cid, [
            'default'           => '',
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $cid, [
            'label'   => __( $clabel, 'cidadedosims' ),
            'section' => $sec,
        ] ) );
    }

    // ── B) Agenda do Canal (visual premium) + Discord lado a lado na Home ──
    $wp_customize->add_setting( 'cds_agenda_layout_style', [
        'default'           => 'showcase',
        'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'showcase', 'spotlight', 'timeline', 'wide', 'card', 'strip', 'auto', 'panel' ], true ) ? $v : 'showcase',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_agenda_layout_style', [
        'label'       => __( 'Visual / formato da Agenda de Lives', 'cidadedosims' ),
        'description' => __( 'Escolha como a agenda do canal aparece no site (troca ao vivo na prévia).', 'cidadedosims' ),
        'section'     => $sec,
        'type'        => 'select',
        'choices'     => [
            'showcase'  => __( 'Vitrine Premium (Cartões com Capa + Pílulas) — Novo', 'cidadedosims' ),
            'spotlight' => __( 'Carrossel Streaming (Cards com Swipe Horizontal) — Novo', 'cidadedosims' ),
            'timeline'  => __( 'Linha do Tempo Editorial (Vertical Moderna) — Novo', 'cidadedosims' ),
            'wide'      => __( 'Grade Semanal Clássica (2 colunas)', 'cidadedosims' ),
            'strip'     => __( 'Faixa Ultra-Compacta', 'cidadedosims' ),
            'card'      => __( 'Cartão Vertical (ideal para barra lateral)', 'cidadedosims' ),
            'panel'     => __( 'Usar formato salvo no painel Cidade dos Sims', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_home_duo_enabled', [
        'default'           => false,
        'sanitize_callback' => 'rest_sanitize_boolean',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'cds_home_duo_enabled', [
        'label'       => __( 'Exibir Agenda de Lives + Discord lado a lado na Home', 'cidadedosims' ),
        'description' => __( 'Coloca a Agenda do canal e o card do servidor Discord alinhados lado a lado na página inicial.', 'cidadedosims' ),
        'section'     => $sec,
        'type'        => 'checkbox',
    ] );

    $wp_customize->add_setting( 'cds_home_duo_position', [
        'default'           => 'before_news',
        'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'after_hero', 'before_news', 'after_news', 'before_footer' ], true ) ? $v : 'before_news',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'cds_home_duo_position', [
        'label'   => __( 'Posição da faixa Agenda + Discord na Home', 'cidadedosims' ),
        'section' => $sec,
        'type'    => 'select',
        'choices' => [
            'after_hero'    => __( 'Logo abaixo do Banner Rotativo (largura total)', 'cidadedosims' ),
            'before_news'   => __( 'Acima da grade de notícias (recomendado)', 'cidadedosims' ),
            'after_news'    => __( 'Abaixo da grade de notícias', 'cidadedosims' ),
            'before_footer' => __( 'Acima do rodapé (largura total)', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_home_duo_ratio', [
        'default'           => '65_35',
        'sanitize_callback' => static fn( $v ) => in_array( $v, [ '65_35', '60_40', '50_50', '70_30' ], true ) ? $v : '65_35',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_home_duo_ratio', [
        'label'   => __( 'Proporção Agenda / Discord (computador)', 'cidadedosims' ),
        'section' => $sec,
        'type'    => 'select',
        'choices' => [
            '65_35' => __( 'Agenda destaque (65%) + Discord (35%)', 'cidadedosims' ),
            '60_40' => __( 'Equilibrado (60% / 40%)', 'cidadedosims' ),
            '50_50' => __( 'Meio a meio (50% / 50%)', 'cidadedosims' ),
            '70_30' => __( 'Agenda ampla (70%) + Discord compacto (30%)', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_home_duo_order', [
        'default'           => 'agenda_first',
        'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'agenda_first', 'discord_first' ], true ) ? $v : 'agenda_first',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_home_duo_order', [
        'label'   => __( 'Ordem dos cards lado a lado', 'cidadedosims' ),
        'section' => $sec,
        'type'    => 'select',
        'choices' => [
            'agenda_first'  => __( 'Agenda à esquerda · Discord à direita', 'cidadedosims' ),
            'discord_first' => __( 'Discord à esquerda · Agenda à direita', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_home_duo_title', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_home_duo_title', [
        'label'       => __( 'Título acima da faixa Agenda + Discord (opcional)', 'cidadedosims' ),
        'description' => __( 'Ex.: "Ao Vivo & Comunidade". Deixe vazio para exibir os cards direto.', 'cidadedosims' ),
        'section'     => $sec,
        'type'        => 'text',
    ] );

    $wp_customize->add_setting( 'cds_home_duo_gap', [
        'default'           => 20,
        'sanitize_callback' => 'absint',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'cds_home_duo_gap', [
        'label'       => __( 'Espaço entre Agenda e Discord (px)', 'cidadedosims' ),
        'section'     => $sec,
        'type'        => 'number',
        'input_attrs' => [ 'min' => 10, 'max' => 40, 'step' => 2 ],
    ] );

    $wp_customize->add_setting( 'cds_home_duo_agenda_limit', [
        'default'           => 4,
        'sanitize_callback' => 'absint',
        'transport'         => 'refresh',
    ] );
    $wp_customize->add_control( 'cds_home_duo_agenda_limit', [
        'label'       => __( 'Máximo de lives na Agenda lado a lado (0 = todas)', 'cidadedosims' ),
        'section'     => $sec,
        'type'        => 'number',
        'input_attrs' => [ 'min' => 0, 'max' => 10, 'step' => 1 ],
    ] );
}, 45 );

/* ============================================================
   2. BODY CLASSES & VARIÁVEIS CSS GLOBAIS DOS WIDGETS E HOME DUO
   ============================================================ */
add_filter( 'body_class', static function ( array $classes ): array {
    $style = (string) get_theme_mod( 'cds_widget_card_style', 'default' );
    if ( in_array( $style, [ 'glass', 'elevated', 'clean' ], true ) ) {
        $classes[] = 'cds-wcard-style-' . $style;
    }
    if ( ! get_theme_mod( 'cds_widget_show_icons', true ) ) {
        $classes[] = 'cds-widgets-no-icons';
    }
    return $classes;
} );

add_action( 'wp_head', static function (): void {
    $pad    = max( 10, min( 34, absint( get_theme_mod( 'cds_widget_padding', 18 ) ) ) );
    $gap    = max( 8, min( 36, absint( get_theme_mod( 'cds_widget_gap', 16 ) ) ) );
    $rad    = max( 0, min( 28, absint( get_theme_mod( 'cds_widget_radius', 16 ) ) ) );
    $tsize  = max( 13, min( 24, absint( get_theme_mod( 'cds_widget_title_size', 16 ) ) ) );
    $accent = sanitize_hex_color( (string) get_theme_mod( 'cds_widget_accent_color', '' ) );
    $bg     = sanitize_hex_color( (string) get_theme_mod( 'cds_widget_bg_color', '' ) );
    $dgap   = max( 10, min( 40, absint( get_theme_mod( 'cds_home_duo_gap', 20 ) ) ) );

    $vars = sprintf(
        '--cds-widget-pad:%dpx;--cds-widget-gap:%dpx;--cds-widget-radius:%dpx;--cds-widget-title-size:%dpx;--cds-duo-gap:%dpx;',
        $pad,
        $gap,
        $rad,
        $tsize,
        $dgap
    );
    if ( $accent ) {
        $vars .= '--cds-widget-accent:' . $accent . ';';
    }
    if ( $bg ) {
        $vars .= '--cds-widget-bg:' . $bg . ';';
    }
    echo '<style id="cds-widgets-custom-vars">:root{' . esc_html( $vars ) . '}</style>' . "\n";
}, 28 );

/* ============================================================
   3. RENDERIZADOR: AGENDA DE LIVES + DISCORD LADO A LADO
   ============================================================ */

/**
 * Evita duplicar a Agenda automática no mesmo slot em que a faixa lado a lado já está ativa.
 */
function cds_home_duo_covers_agenda_slot( string $agenda_slot ): bool {
    if ( ! ( is_home() || is_front_page() ) || is_paged() ) {
        return false;
    }
    if ( ! get_theme_mod( 'cds_home_duo_enabled', false ) ) {
        return false;
    }
    $duo_pos = (string) get_theme_mod( 'cds_home_duo_position', 'before_news' );
    $map     = [
        'home_before_news' => 'before_news',
        'home_after_news'  => 'after_news',
        'before_footer'    => 'before_footer',
    ];
    return isset( $map[ $agenda_slot ] ) && $map[ $agenda_slot ] === $duo_pos;
}

/**
 * Gera o HTML do bloco lado a lado (usado na Home e no shortcode [cds_agenda_discord]).
 */
function cds_build_home_duo_html( array $args = [] ): string {
    $ratio  = (string) ( $args['ratio'] ?? get_theme_mod( 'cds_home_duo_ratio', '65_35' ) );
    $order  = (string) ( $args['order'] ?? get_theme_mod( 'cds_home_duo_order', 'agenda_first' ) );
    $title  = trim( (string) ( $args['title'] ?? get_theme_mod( 'cds_home_duo_title', '' ) ) );
    $limit  = isset( $args['limit'] ) ? absint( $args['limit'] ) : absint( get_theme_mod( 'cds_home_duo_agenda_limit', 4 ) );
    $slot   = sanitize_key( (string) ( $args['slot'] ?? 'custom' ) );

    if ( ! in_array( $ratio, [ '65_35', '60_40', '50_50', '70_30' ], true ) ) {
        $ratio = '65_35';
    }
    if ( ! in_array( $order, [ 'agenda_first', 'discord_first' ], true ) ) {
        $order = 'agenda_first';
    }

    $agenda_atts = [ 'density' => 'compact' ];
    if ( $limit > 0 ) {
        $agenda_atts['limit'] = (string) $limit;
    }

    $agenda_html = '';
    if ( isset( $GLOBALS['shortcode_tags']['cds_agenda'] ) && is_callable( $GLOBALS['shortcode_tags']['cds_agenda'] ) ) {
        $agenda_html = (string) call_user_func( $GLOBALS['shortcode_tags']['cds_agenda'], $agenda_atts );
    } else {
        $agenda_html = do_shortcode( '[cds_agenda layout="auto" density="compact"' . ( $limit > 0 ? ' limit="' . $limit . '"' : '' ) . ']' );
    }

    $discord_html = '';
    if ( class_exists( 'CDS_Discord_Widget' ) ) {
        ob_start();
        the_widget(
            'CDS_Discord_Widget',
            [
                'layout'      => 'card',
                'show_counts' => '1',
                'show_voice'  => '1',
                'show_avatars'=> '1',
                'effects'     => '1',
            ],
            [
                'before_widget' => '<div class="cds-home-duo-discord-inner">',
                'after_widget'  => '</div>',
            ]
        );
        $discord_html = (string) ob_get_clean();
    }

    if ( '' === trim( $agenda_html ) && '' === trim( $discord_html ) ) {
        return '';
    }

    $classes = 'cds-home-duo cds-duo-ratio-' . esc_attr( $ratio )
        . ' cds-duo-order-' . esc_attr( $order )
        . ' cds-duo-slot-' . esc_attr( $slot );

    $ico = class_exists( '\\CidadeDoSims\\Theme\\Assets\\Icons' )
        ? \CidadeDoSims\Theme\Assets\Icons::ui( 'calendar_month', 18, 'cds-duo-head-ico' )
        : '';

    ob_start();
    ?>
    <section class="<?php echo esc_attr( $classes ); ?>" aria-label="<?php esc_attr_e( 'Agenda de Lives e Comunidade Discord', 'cidadedosims' ); ?>">
        <?php if ( '' !== $title ) : ?>
            <div class="cds-section-head cds-home-duo-head">
                <h2 class="cds-section-title"><?php echo $ico; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><span class="cds-home-duo-title-txt"><?php echo esc_html( $title ); ?></span></h2>
            </div>
        <?php endif; ?>
        <div class="cds-home-duo-grid">
            <div class="cds-home-duo-col cds-home-duo-agenda"><?php echo $agenda_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
            <div class="cds-home-duo-col cds-home-duo-discord"><?php echo $discord_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
        </div>
    </section>
    <?php
    return (string) ob_get_clean();
}

/**
 * Renderiza o bloco Agenda + Discord na posição escolhida da página Home.
 */
function cds_render_home_duo( string $slot ): void {
    static $rendered = false;
    if ( $rendered || ! ( is_home() || is_front_page() ) || is_paged() ) {
        return;
    }
    if ( ! get_theme_mod( 'cds_home_duo_enabled', false ) ) {
        return;
    }
    $pos = (string) get_theme_mod( 'cds_home_duo_position', 'before_news' );
    if ( $pos !== $slot ) {
        return;
    }
    $html = cds_build_home_duo_html( [ 'slot' => $slot ] );
    if ( '' !== $html ) {
        $rendered = true;
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}

/**
 * Shortcode [cds_agenda_discord ratio="65_35" order="agenda_first" title="" limit="4"]
 */
add_shortcode( 'cds_agenda_discord', static function ( $atts ): string {
    $a = shortcode_atts( [
        'ratio' => '',
        'order' => '',
        'title' => '',
        'limit' => '',
    ], (array) $atts, 'cds_agenda_discord' );
    $args = [ 'slot' => 'shortcode' ];
    foreach ( [ 'ratio', 'order', 'title', 'limit' ] as $k ) {
        if ( '' !== trim( (string) $a[ $k ] ) ) {
            $args[ $k ] = $a[ $k ];
        }
    }
    return cds_build_home_duo_html( $args );
} );
