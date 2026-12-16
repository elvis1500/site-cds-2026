<?php
/** Mobile controls and critical responsive styles, v3.7. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'customize_register', function( $wp_customize ) {
    $wp_customize->add_section( 'cds37_mobile', [
        'title' => 'Mobile — Layout e leitura',
        'description' => 'Ajustes exclusivos para telas até 767 px. Use a prévia de celular do Personalizador.',
        'priority' => 39,
    ] );
    $options = [
        'cds37_gutter' => [ 'Margens laterais', 'normal', [ 'small'=>'Compactas (12 px)', 'normal'=>'Equilibradas (16 px)', 'large'=>'Amplas (20 px)' ] ],
        'cds37_density' => [ 'Espaço entre notícias', 'normal', [ 'compact'=>'Compacto', 'normal'=>'Equilibrado', 'relaxed'=>'Arejado' ] ],
        'cds37_title' => [ 'Tamanho dos títulos dos cards', 'normal', [ 'small'=>'Pequeno', 'normal'=>'Médio', 'large'=>'Grande' ] ],
        'cds37_cards' => [ 'Colunas de notícias no celular', 'one', [ 'one'=>'1 coluna (recomendado)', 'two'=>'2 colunas (compacto)' ] ],
    ];
    foreach ( $options as $id => $data ) {
        $choices = $data[2]; $fallback = $data[1];
        $wp_customize->add_setting( $id, [ 'default'=>$fallback, 'sanitize_callback'=> static function( $v ) use ( $choices, $fallback ) { return isset( $choices[$v] ) ? $v : $fallback; } ] );
        $wp_customize->add_control( $id, [ 'label'=>$data[0], 'section'=>'cds37_mobile', 'type'=>'select', 'choices'=>$choices ] );
    }
} );
add_filter( 'body_class', function( $classes ) {
    // v5.0: cada opção usa o próprio padrão (antes 'cds37_cards' caía em 'normal', valor que não existe → classe morta).
    foreach ( [ 'cds37_gutter'=>['gutter','normal'], 'cds37_density'=>['density','normal'], 'cds37_title'=>['title','normal'], 'cds37_cards'=>['cards','one'] ] as $setting=>$spec ) {
        [ $prefix, $default ] = $spec;
        $value = get_theme_mod( $setting, $default );
        $classes[] = 'cds37-' . $prefix . '-' . sanitize_html_class( $value );
    }
    return $classes;
} );
add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_style( 'cds37-mobile', get_template_directory_uri().'/assets/css/mobile-3-7.css', [ 'cds36-experience' ], CDS_VERSION );
}, 1100 );
