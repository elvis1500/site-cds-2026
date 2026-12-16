<?php
/**
 * Cidade dos Sims 5.5.1 — Prisma 3D em código (bipirâmide hexagonal em vidro fosco estilo Apple).
 * Shortcode: [cds_prisma size="236" cor="#22d47a" velocidade="1"]
 * O JS só carrega nas páginas que usam o prisma.
 */
defined( 'ABSPATH' ) || exit;

function cds50_prisma( array $args = [] ): string {
    $a = wp_parse_args( $args, [ 'size' => 220, 'cor' => '', 'velocidade' => 1, 'class' => '', 'imagem' => '' ] );

    /*
     * v5.0.4: imagem própria flutuando no lugar do cristal desenhado.
     * Prioridade: atributo imagem="URL" do shortcode → Personalizador → cristal em código.
     * O tema não traz nenhuma imagem de marca: quem escolhe e sobe o arquivo é o dono do site.
     */
    $img = $a['imagem'] !== '' ? esc_url_raw( $a['imagem'] ) : (string) get_theme_mod( 'cds_prisma_image', '' );
    if ( $img ) {
        $size  = max( 48, min( 800, absint( $a['size'] ) ) );
        $speed = max( 0.1, min( 4, (float) $a['velocidade'] ) );
        $alt   = (string) get_theme_mod( 'cds_prisma_image_alt', '' );
        return sprintf(
            '<div class="cds-float-img %1$s" style="--cds-float-size:%2$dpx;--cds-float-speed:%3$ss">'
            . '<img src="%4$s" alt="%5$s" width="%2$d" height="%2$d" decoding="async"%6$s></div>',
            esc_attr( $a['class'] ),
            $size,
            esc_attr( (string) round( 9 / $speed, 2 ) ),
            esc_url( $img ),
            esc_attr( $alt ),
            $alt === '' ? ' aria-hidden="true"' : ''
        );
    }

    $color = sanitize_hex_color( $a['cor'] ) ?: (string) get_theme_mod( 'cds_prisma_color', '#22d47a' );
    $size  = max( 48, min( 800, absint( $a['size'] ) ) );
    $prisma_js = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
        ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/cds-prisma.min.js', 'assets/js/cds-prisma.js' )
        : [ 'url' => get_template_directory_uri() . '/assets/js/cds-prisma.js', 'ver' => (string) filemtime( get_template_directory() . '/assets/js/cds-prisma.js' ) ];
    wp_enqueue_script( 'cds-prisma', $prisma_js['url'], [], $prisma_js['ver'], true );
    return sprintf(
        '<div class="cds-prisma %1$s" data-size="%2$d" data-color="%3$s" data-speed="%4$s" style="width:%2$dpx;height:%2$dpx" role="img" aria-label="%5$s"></div>',
        esc_attr( $a['class'] ),
        $size,
        esc_attr( $color ),
        esc_attr( (string) max( 0.1, min( 4, (float) $a['velocidade'] ) ) ),
        esc_attr__( 'Cristal girando', 'cidadedosims' )
    );
}

add_shortcode( 'cds_prisma', static function ( $atts ): string {
    return cds50_prisma( (array) $atts );
} );

add_action( 'wp_enqueue_scripts', static function (): void {
    if ( is_404() ) {
        $prisma_js = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
        ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/cds-prisma.min.js', 'assets/js/cds-prisma.js' )
        : [ 'url' => get_template_directory_uri() . '/assets/js/cds-prisma.js', 'ver' => (string) filemtime( get_template_directory() . '/assets/js/cds-prisma.js' ) ];
    wp_enqueue_script( 'cds-prisma', $prisma_js['url'], [], $prisma_js['ver'], true );
    }
} );

add_action( 'customize_register', static function ( WP_Customize_Manager $wp ): void {
    $wp->add_section( 'cds50_prisma', [
        'title'       => __( 'Cristal 3D / imagem flutuante', 'cidadedosims' ),
        'description' => __( 'Sem imagem: o tema desenha o prisma hexagonal alongado em vidro fosco 3D com brilho verde neon suave. Com imagem (PNG transparente): ela flutua e gira no lugar do prisma, na página 404 e no shortcode [cds_prisma].', 'cidadedosims' ),
        'priority'    => 90,
    ] );
    $wp->add_setting( 'cds_prisma_image', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp->add_control( new WP_Customize_Image_Control( $wp, 'cds_prisma_image', [
        'label'   => __( 'Imagem flutuante (PNG transparente)', 'cidadedosims' ),
        'section' => 'cds50_prisma',
    ] ) );
    $wp->add_setting( 'cds_prisma_image_alt', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp->add_control( 'cds_prisma_image_alt', [
        'label'       => __( 'Texto alternativo (acessibilidade)', 'cidadedosims' ),
        'description' => __( 'Deixe vazio se a imagem for só decorativa.', 'cidadedosims' ),
        'section'     => 'cds50_prisma',
        'type'        => 'text',
    ] );
    $wp->add_setting( 'cds_prisma_color', [ 'default' => '#22d47a', 'sanitize_callback' => 'sanitize_hex_color' ] );
    $wp->add_control( new WP_Customize_Color_Control( $wp, 'cds_prisma_color', [
        'label'   => __( 'Cor do cristal em código', 'cidadedosims' ),
        'section' => 'cds50_prisma',
    ] ) );
}, 20 );

add_action( 'customize_register', static function ( WP_Customize_Manager $wp ): void {
    $s = $wp->get_section( 'cds50_prisma' );
    if ( $s && $wp->get_panel( 'cds41_visual' ) ) {
        $s->panel = 'cds41_visual';
    }
}, PHP_INT_MAX );
