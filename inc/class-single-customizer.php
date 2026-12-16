<?php
/**
 * Single Post Customizer
 *
 * Encapsula em uma classe única todos os settings, controles, sanitização,
 * active callbacks, transport postMessage e injeção CSS para a página de post
 * único (single.php) e seu Índice de Conteúdo (ToC).
 *
 * Arquitetura:
 *   ┌─────────────────────────────┐
 *   │ Customizer API (PHP)        │  ← register_section()
 *   └────────────┬────────────────┘
 *                ▼
 *   ┌─────────────────────────────┐
 *   │ get_theme_mod() (PHP)       │  ← inject_css() em wp_head
 *   └────────────┬────────────────┘
 *                ▼
 *   ┌─────────────────────────────┐
 *   │ CSS vars no front-end       │  ← --cds-single-* / --cds-toc-*
 *   └────────────┬────────────────┘
 *                ▼
 *   ┌─────────────────────────────┐
 *   │ postMessage (JS)            │  ← customizer-preview.js
 *   └─────────────────────────────┘
 *
 * @package CidadeDosims
 * @since   4.7.3
 */

defined( 'ABSPATH' ) || exit;

final class CDS_Single_Post_Customizer {

    /** Seção do Customizer onde tudo é registrado. */
    private const SECTION = 'cds_single_post';

    /** Painel pai (criado em functions.php). */
    private const PANEL = 'cds_panel_layout';

    /** Defaults — fonte única, consumida por register/get/inject. */
    private const DEFAULTS = [
        // Layout do conteúdo
        'cds_single_max_width'    => '720px',  // largura ideal de leitura
        'cds_single_font_size'    => '1.0625rem',
        'cds_single_line_height'  => 1.75,
        'cds_single_text_color'   => '',        // herda do tema
        // ToC
        'cds_toc_enabled'         => true,
        'cds_toc_title'           => '',        // setado em runtime via __()
        'cds_toc_min'             => 3,
        'cds_toc_numbered'        => true,
        'cds_toc_collapsible'     => true,
        'cds_toc_sticky'          => true,
        'cds_toc_sticky_offset'   => 96,        // px do topo (header height + 32)
        'cds_toc_max_height'      => '70vh',
        'cds_toc_accent'          => '',        // herda var(--cds-color-accent)
        'cds_toc_bg'              => '',        // herda var(--cds-color-bg-card)
    ];

    public static function init(): void {
        $self = new self();
        add_action( 'customize_register',         [ $self, 'register_section' ] );
        add_action( 'wp_head',                    [ $self, 'inject_css' ], 25 );
        add_action( 'customize_preview_init',     [ $self, 'enqueue_preview_js' ] );
    }

    /* ════════════════════════════════════════════════════════════════
       1 — REGISTRO DA SEÇÃO
       ──────────────────────────────────────────────────────────────── */
    public function register_section( WP_Customize_Manager $wp_customize ): void {

        // Seção dedicada (substitui o bloco antigo cds_post_content de ToC)
        $wp_customize->add_section( self::SECTION, [
            'title'       => __( 'Post Único e Índice', 'cidadedosims' ),
            'description' => __( 'Tipografia da página do post, largura ideal de leitura (65–75 caracteres) e Índice de Conteúdo (ToC) sticky.', 'cidadedosims' ),
            'panel'       => self::PANEL,
            'priority'    => 47,
        ] );

        $this->register_layout_controls( $wp_customize );
        $this->register_toc_controls( $wp_customize );
    }

    /* ──────────────────────────────────────────────────────────────
       1.1 Layout do conteúdo (largura, fonte, line-height, cor)
       ────────────────────────────────────────────────────────────── */
    private function register_layout_controls( WP_Customize_Manager $wp_customize ): void {

        // Largura máxima do conteúdo — UX: 65–75 caracteres ≈ 680–760px
        $wp_customize->add_setting( 'cds_single_max_width', [
            'default'           => self::DEFAULTS['cds_single_max_width'],
            'sanitize_callback' => [ $this, 'sanitize_css_dimension' ],
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( 'cds_single_max_width', [
            'label'       => __( 'Largura máxima do conteúdo', 'cidadedosims' ),
            'description' => __( 'Aceita px, rem, em ou %. Ideal: 680–760px (65–75 caracteres por linha).', 'cidadedosims' ),
            'section'     => self::SECTION,
            'type'        => 'text',
            'input_attrs' => [ 'placeholder' => '720px' ],
        ] );

        // Tamanho da fonte do corpo do post
        $wp_customize->add_setting( 'cds_single_font_size', [
            'default'           => self::DEFAULTS['cds_single_font_size'],
            'sanitize_callback' => [ $this, 'sanitize_css_dimension' ],
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( 'cds_single_font_size', [
            'label'       => __( 'Tamanho da fonte (corpo do post)', 'cidadedosims' ),
            'description' => __( 'Aceita px, rem ou em. Recomendado: 1rem–1.125rem.', 'cidadedosims' ),
            'section'     => self::SECTION,
            'type'        => 'text',
            'input_attrs' => [ 'placeholder' => '1.0625rem' ],
        ] );

        // Line-height — número entre 1.4 e 2.0
        $wp_customize->add_setting( 'cds_single_line_height', [
            'default'           => self::DEFAULTS['cds_single_line_height'],
            'sanitize_callback' => [ $this, 'sanitize_line_height' ],
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( 'cds_single_line_height', [
            'label'       => __( 'Altura da linha (line-height)', 'cidadedosims' ),
            'description' => __( 'Entre 1.4 e 2.0. Recomendado: 1.7 para leitura confortável.', 'cidadedosims' ),
            'section'     => self::SECTION,
            'type'        => 'number',
            'input_attrs' => [ 'min' => 1.4, 'max' => 2.0, 'step' => 0.05 ],
        ] );

        // Cor do texto (opcional override)
        $wp_customize->add_setting( 'cds_single_text_color', [
            'default'           => self::DEFAULTS['cds_single_text_color'],
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_single_text_color', [
            'label'       => __( 'Cor do texto (opcional)', 'cidadedosims' ),
            'description' => __( 'Deixe vazio para herdar a cor global do tema.', 'cidadedosims' ),
            'section'     => self::SECTION,
        ] ) );
    }

    /* ──────────────────────────────────────────────────────────────
       1.2 ToC — Índice de Conteúdo
       ────────────────────────────────────────────────────────────── */
    private function register_toc_controls( WP_Customize_Manager $wp_customize ): void {

        // Master switch
        $wp_customize->add_setting( 'cds_toc_enabled', [
            'default'           => self::DEFAULTS['cds_toc_enabled'],
            'sanitize_callback' => 'rest_sanitize_boolean',
        ] );
        $wp_customize->add_control( 'cds_toc_enabled', [
            'label'   => __( '✓ Habilitar Índice de Conteúdo (ToC)', 'cidadedosims' ),
            'section' => self::SECTION,
            'type'    => 'checkbox',
        ] );

        // Active callback: tudo abaixo só aparece se ToC estiver ligado
        $toc_active = function () {
            return (bool) get_theme_mod( 'cds_toc_enabled', self::DEFAULTS['cds_toc_enabled'] );
        };

        // Título do índice
        $wp_customize->add_setting( 'cds_toc_title', [
            'default'           => __( 'Neste artigo', 'cidadedosims' ),
            'sanitize_callback' => 'sanitize_text_field',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( 'cds_toc_title', [
            'label'           => __( 'Título do índice', 'cidadedosims' ),
            'section'         => self::SECTION,
            'active_callback' => $toc_active,
        ] );

        // Mínimo de headings para exibir
        $wp_customize->add_setting( 'cds_toc_min', [
            'default'           => self::DEFAULTS['cds_toc_min'],
            'sanitize_callback' => [ $this, 'sanitize_range_int' ],
        ] );
        $wp_customize->add_control( 'cds_toc_min', [
            'label'           => __( 'Exibir só se houver pelo menos N títulos', 'cidadedosims' ),
            'section'         => self::SECTION,
            'type'            => 'range',
            'input_attrs'     => [ 'min' => 2, 'max' => 8, 'step' => 1 ],
            'active_callback' => $toc_active,
        ] );

        // Numerar itens
        $wp_customize->add_setting( 'cds_toc_numbered', [
            'default'           => self::DEFAULTS['cds_toc_numbered'],
            'sanitize_callback' => 'rest_sanitize_boolean',
        ] );
        $wp_customize->add_control( 'cds_toc_numbered', [
            'label'           => __( 'Numerar os itens (1, 2, 3…)', 'cidadedosims' ),
            'section'         => self::SECTION,
            'type'            => 'checkbox',
            'active_callback' => $toc_active,
        ] );

        // Permitir recolher
        $wp_customize->add_setting( 'cds_toc_collapsible', [
            'default'           => self::DEFAULTS['cds_toc_collapsible'],
            'sanitize_callback' => 'rest_sanitize_boolean',
        ] );
        $wp_customize->add_control( 'cds_toc_collapsible', [
            'label'           => __( 'Permitir o leitor recolher o índice', 'cidadedosims' ),
            'section'         => self::SECTION,
            'type'            => 'checkbox',
            'active_callback' => $toc_active,
        ] );

        // Sticky
        $wp_customize->add_setting( 'cds_toc_sticky', [
            'default'           => self::DEFAULTS['cds_toc_sticky'],
            'sanitize_callback' => 'rest_sanitize_boolean',
        ] );
        $wp_customize->add_control( 'cds_toc_sticky', [
            'label'           => __( 'Índice fixo durante o scroll (sticky)', 'cidadedosims' ),
            'section'         => self::SECTION,
            'type'            => 'checkbox',
            'active_callback' => $toc_active,
        ] );

        // Offset do topo
        $wp_customize->add_setting( 'cds_toc_sticky_offset', [
            'default'           => self::DEFAULTS['cds_toc_sticky_offset'],
            'sanitize_callback' => [ $this, 'sanitize_range_int' ],
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( 'cds_toc_sticky_offset', [
            'label'           => __( 'Distância do topo (px)', 'cidadedosims' ),
            'description'     => __( 'Espaço entre o topo da viewport e o índice. Considera a altura do header.', 'cidadedosims' ),
            'section'         => self::SECTION,
            'type'            => 'range',
            'input_attrs'     => [ 'min' => 0, 'max' => 240, 'step' => 4 ],
            'active_callback' => function () {
                return (bool) get_theme_mod( 'cds_toc_enabled', self::DEFAULTS['cds_toc_enabled'] )
                    && (bool) get_theme_mod( 'cds_toc_sticky', self::DEFAULTS['cds_toc_sticky'] );
            },
        ] );

        // Altura máxima — protege telas curtas
        $wp_customize->add_setting( 'cds_toc_max_height', [
            'default'           => self::DEFAULTS['cds_toc_max_height'],
            'sanitize_callback' => [ $this, 'sanitize_css_dimension' ],
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( 'cds_toc_max_height', [
            'label'           => __( 'Altura máxima do índice', 'cidadedosims' ),
            'description'     => __( 'Aceita vh, px, rem. O conteúdo rola internamente se passar. Ex: 70vh.', 'cidadedosims' ),
            'section'         => self::SECTION,
            'type'            => 'text',
            'input_attrs'     => [ 'placeholder' => '70vh' ],
            'active_callback' => $toc_active,
        ] );

        // Cor de destaque
        $wp_customize->add_setting( 'cds_toc_accent', [
            'default'           => self::DEFAULTS['cds_toc_accent'],
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_toc_accent', [
            'label'           => __( 'Cor de destaque do índice', 'cidadedosims' ),
            'description'     => __( 'Cor do item ativo + barra de progresso. Vazio = herda do tema.', 'cidadedosims' ),
            'section'         => self::SECTION,
            'active_callback' => $toc_active,
        ] ) );

        // Cor de fundo
        $wp_customize->add_setting( 'cds_toc_bg', [
            'default'           => self::DEFAULTS['cds_toc_bg'],
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_toc_bg', [
            'label'           => __( 'Cor de fundo do índice', 'cidadedosims' ),
            'section'         => self::SECTION,
            'active_callback' => $toc_active,
        ] ) );
    }

    /* ════════════════════════════════════════════════════════════════
       2 — SANITIZAÇÃO
       Callbacks customizados, estritos, sem confiar no input.
       ──────────────────────────────────────────────────────────────── */

    /**
     * Aceita dimensões CSS válidas: 720px, 1rem, 1.0625rem, 70vh, 50%, 80vw, etc.
     * Recusa input com espaços, ponto-e-vírgula, calc() ou qualquer caractere
     * suspeito. Sempre retorna string segura.
     */
    public function sanitize_css_dimension( string $value ): string {
        $value = trim( $value );
        if ( $value === '' ) return '';

        // Regex: número (com ou sem decimal) + unidade válida
        if ( preg_match( '/^-?\d*\.?\d+(px|rem|em|vh|vw|%|ch)$/i', $value ) ) {
            return strtolower( $value );
        }
        // Inválido → cai no default da setting
        return '';
    }

    /**
     * Line-height: número entre 1.0 e 2.5, ou vazio.
     */
    public function sanitize_line_height( $value ): float {
        $f = (float) $value;
        if ( $f < 1.0 || $f > 2.5 ) return (float) self::DEFAULTS['cds_single_line_height'];
        return round( $f, 2 );
    }

    /**
     * Inteiro dentro de um range — usado por sliders.
     */
    public function sanitize_range_int( $value ): int {
        return max( 0, absint( $value ) );
    }

    /* ════════════════════════════════════════════════════════════════
       3 — INJEÇÃO DE CSS NO wp_head
       Tokens viram CSS variables. Componentes (single.php / .cds-toc)
       já consomem essas vars.
       ──────────────────────────────────────────────────────────────── */
    public function inject_css(): void {
        if ( ! is_singular( 'post' ) ) return;

        $vars = [];

        // Layout
        $mw = $this->sanitize_css_dimension( (string) get_theme_mod( 'cds_single_max_width', self::DEFAULTS['cds_single_max_width'] ) );
        $fs = $this->sanitize_css_dimension( (string) get_theme_mod( 'cds_single_font_size', self::DEFAULTS['cds_single_font_size'] ) );
        $lh = $this->sanitize_line_height( get_theme_mod( 'cds_single_line_height', self::DEFAULTS['cds_single_line_height'] ) );
        $tc = sanitize_hex_color( get_theme_mod( 'cds_single_text_color', '' ) );

        if ( $mw ) $vars[] = "--cds-single-max-width:{$mw}";
        if ( $fs ) $vars[] = "--cds-single-font-size:{$fs}";
        if ( $lh ) $vars[] = "--cds-single-line-height:{$lh}";
        if ( $tc ) $vars[] = "--cds-single-text:{$tc}";

        // ToC
        if ( get_theme_mod( 'cds_toc_enabled', self::DEFAULTS['cds_toc_enabled'] ) ) {
            $off  = (int)    get_theme_mod( 'cds_toc_sticky_offset', self::DEFAULTS['cds_toc_sticky_offset'] );
            $mh   = $this->sanitize_css_dimension( (string) get_theme_mod( 'cds_toc_max_height', self::DEFAULTS['cds_toc_max_height'] ) );
            $ac   = sanitize_hex_color( get_theme_mod( 'cds_toc_accent', '' ) );
            $bg   = sanitize_hex_color( get_theme_mod( 'cds_toc_bg', '' ) );
            $st   = (bool) get_theme_mod( 'cds_toc_sticky', self::DEFAULTS['cds_toc_sticky'] );

            $vars[] = "--cds-toc-sticky-offset:{$off}px";
            if ( $mh ) $vars[] = "--cds-toc-max-height:{$mh}";
            if ( $ac ) $vars[] = "--cds-toc-accent:{$ac}";
            if ( $bg ) $vars[] = "--cds-toc-bg:{$bg}";
            $vars[] = '--cds-toc-position:' . ( $st ? 'sticky' : 'static' );
        }

        if ( empty( $vars ) ) return;

        $css = '.cds-single-content,.cds-toc-wrap{' . implode( ';', $vars ) . '}';
        echo "<style id=\"cds-single-customizer-vars\">{$css}</style>\n";
    }

    /* ════════════════════════════════════════════════════════════════
       4 — JS DO PREVIEW (postMessage)
       ──────────────────────────────────────────────────────────────── */
    public function enqueue_preview_js(): void {
        wp_enqueue_script(
            'cds-single-customizer-preview',
            get_template_directory_uri() . '/js/customizer-single-preview.js',
            [ 'customize-preview' ],
            defined( 'CDS_VERSION' ) ? CDS_VERSION : '1.0',
            true
        );
    }
}

CDS_Single_Post_Customizer::init();
