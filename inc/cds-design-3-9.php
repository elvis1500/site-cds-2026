<?php
/** Cidade dos Sims 3.9 — preferências visuais preservando o tema legado. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'customize_register', static function ( $customizer ) {
    $customizer->add_section( 'cds39_editorial', [
        'title' => __( 'Design editorial 3.9', 'cidadedosims' ),
        'description' => __( 'Refinamentos complementares. Os controles anteriores continuam disponíveis.', 'cidadedosims' ),
        'priority' => 37,
    ] );
    $controls = [
        'cds39_density' => [ 'Ritmo entre notícias', 'balanced', [ 'compact' => 'Compacto', 'balanced' => 'Equilibrado', 'airy' => 'Arejado' ] ],
        'cds39_width' => [ 'Largura editorial', 'standard', [ 'focused' => 'Focada', 'standard' => 'Padrão', 'wide' => 'Ampla' ] ],
        'cds39_corners' => [ 'Cantos dos elementos', 'soft', [ 'sharp' => 'Discretos', 'soft' => 'Suaves', 'rounded' => 'Arredondados' ] ],
        'cds39_copy' => [ 'Texto dos artigos', 'normal', [ 'compact' => 'Compacto', 'normal' => 'Equilibrado', 'large' => 'Maior' ] ],
        'cds39_meta' => [ 'Detalhes dos cards', 'full', [ 'full' => 'Completos', 'minimal' => 'Essenciais' ] ],
    ];
    foreach ( $controls as $id => $definition ) {
        [ $label, $default, $choices ] = $definition;
        $customizer->add_setting( $id, [
            'default' => $default,
            'sanitize_callback' => static function ( $value ) use ( $choices, $default ) {
                return is_string( $value ) && isset( $choices[$value] ) ? $value : $default;
            },
        ] );
        $customizer->add_control( $id, [
            'section' => 'cds39_editorial', 'label' => __( $label, 'cidadedosims' ),
            'type' => 'select', 'choices' => $choices,
        ] );
    }
} );
add_filter( 'body_class', static function ( $classes ) {
    $settings = [ 'cds39_density' => 'balanced', 'cds39_width' => 'standard',
        'cds39_corners' => 'soft', 'cds39_copy' => 'normal', 'cds39_meta' => 'full' ];
    foreach ( $settings as $key => $default ) {
        $classes[] = sanitize_html_class( $key . '-' . get_theme_mod( $key, $default ) );
    }
    return $classes;
} );
add_action( 'wp_enqueue_scripts', static function () {
    $file = get_template_directory() . '/assets/css/editorial-3-9.css';
    wp_enqueue_style( 'cds39-editorial', get_template_directory_uri() . '/assets/css/editorial-3-9.css', [ 'cds38-design' ], filemtime( $file ) );
}, 1300 );
