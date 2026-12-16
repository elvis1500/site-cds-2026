<?php
/**
 * Controles responsivos dos posts da Home e Post Único.
 * Cidade dos Sims v4.7.8
 */
defined( 'ABSPATH' ) || exit;

function cds478_sanitize_number( $value, $min, $max, $default ) {
    if ( ! is_numeric( $value ) ) return $default;
    $value = (float) $value;
    return max( $min, min( $max, $value ) );
}

add_action( 'customize_register', static function( $wp_customize ) {
    $panel = $wp_customize->get_panel( 'cds_panel_layout' ) ? 'cds_panel_layout' : '';

    $wp_customize->add_section( 'cds478_home_posts_responsive', [
        'title'       => __( 'Posts da Home - Responsivo', 'cidadedosims' ),
        'description' => __( 'Ajustes independentes para desktop, tablet e celular. Os valores abaixo afetam somente os cards de posts da página inicial.', 'cidadedosims' ),
        'panel'       => $panel,
        'priority'    => 46,
    ] );

    $wp_customize->add_section( 'cds478_single_responsive', [
        'title'       => __( 'Post Único - Responsivo', 'cidadedosims' ),
        'description' => __( 'Controle a leitura do post individual separadamente em desktop, tablet e celular.', 'cidadedosims' ),
        'panel'       => $panel,
        'priority'    => 48,
    ] );

    $devices = [
        'desktop' => 'Desktop',
        'tablet'  => 'Tablet',
        'mobile'  => 'Celular',
    ];

    $home_defaults = [
        'desktop' => [ 'columns' => 2, 'gap' => 22, 'padding' => 22, 'title' => 20, 'image' => 0 ],
        'tablet'  => [ 'columns' => 2, 'gap' => 18, 'padding' => 18, 'title' => 18, 'image' => 0 ],
        'mobile'  => [ 'columns' => 1, 'gap' => 18, 'padding' => 16, 'title' => 19, 'image' => 0 ],
    ];

    foreach ( $devices as $device => $label ) {
        $fields = [
            'columns' => [ "{$label} — colunas", 'number', $home_defaults[$device]['columns'], 1, $device === 'mobile' ? 2 : 4, 1, 'Quantidade de cards por linha.' ],
            'gap'     => [ "{$label} — espaço entre os posts (px)", 'number', $home_defaults[$device]['gap'], 0, 80, 1, '' ],
            'padding' => [ "{$label} — padding interno do card (px)", 'number', $home_defaults[$device]['padding'], 0, 60, 1, '' ],
            'title'   => [ "{$label} — tamanho do título (px)", 'number', $home_defaults[$device]['title'], 12, 42, 1, '' ],
            'image'   => [ "{$label} — altura da imagem (px)", 'number', $home_defaults[$device]['image'], 0, 600, 1, 'Use 0 para manter a proporção automática do tema.' ],
        ];

        foreach ( $fields as $key => $cfg ) {
            [ $control_label, $type, $default, $min, $max, $step, $description ] = $cfg;
            $id = "cds478_home_{$key}_{$device}";
            $wp_customize->add_setting( $id, [
                'default'           => $default,
                'transport'         => 'refresh',
                'sanitize_callback' => static function( $value ) use ( $min, $max, $default ) {
                    return cds478_sanitize_number( $value, $min, $max, $default );
                },
            ] );
            $wp_customize->add_control( $id, [
                'section'     => 'cds478_home_posts_responsive',
                'label'       => $control_label,
                'description' => $description,
                'type'        => $type,
                'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => $step ],
            ] );
        }
    }

    $single_defaults = [
        'desktop' => [ 'width' => 760, 'padding' => 0,  'title' => 56, 'font' => 17, 'line' => 1.75, 'paragraph' => 23 ],
        'tablet'  => [ 'width' => 720, 'padding' => 24, 'title' => 42, 'font' => 17, 'line' => 1.72, 'paragraph' => 22 ],
        'mobile'  => [ 'width' => 100, 'padding' => 16, 'title' => 34, 'font' => 16, 'line' => 1.68, 'paragraph' => 20 ],
    ];

    foreach ( $devices as $device => $label ) {
        $width_label = $device === 'mobile' ? "{$label} — largura do conteúdo (%)" : "{$label} — largura máxima do conteúdo (px)";
        $width_min   = $device === 'mobile' ? 80 : 480;
        $width_max   = $device === 'mobile' ? 100 : 1200;

        $fields = [
            'width'     => [ $width_label, $single_defaults[$device]['width'], $width_min, $width_max, 1, '' ],
            'padding'   => [ "{$label} — padding lateral (px)", $single_defaults[$device]['padding'], 0, 80, 1, '' ],
            'title'     => [ "{$label} — tamanho do título (px)", $single_defaults[$device]['title'], 24, 84, 1, '' ],
            'font'      => [ "{$label} — tamanho do texto (px)", $single_defaults[$device]['font'], 14, 26, 1, '' ],
            'line'      => [ "{$label} — altura da linha", $single_defaults[$device]['line'], 1.4, 2.1, 0.05, '' ],
            'paragraph' => [ "{$label} — espaço entre parágrafos (px)", $single_defaults[$device]['paragraph'], 8, 50, 1, '' ],
        ];

        foreach ( $fields as $key => $cfg ) {
            [ $control_label, $default, $min, $max, $step, $description ] = $cfg;
            $id = "cds478_single_{$key}_{$device}";
            $wp_customize->add_setting( $id, [
                'default'           => $default,
                'transport'         => 'refresh',
                'sanitize_callback' => static function( $value ) use ( $min, $max, $default ) {
                    return cds478_sanitize_number( $value, $min, $max, $default );
                },
            ] );
            $wp_customize->add_control( $id, [
                'section'     => 'cds478_single_responsive',
                'label'       => $control_label,
                'description' => $description,
                'type'        => 'number',
                'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => $step ],
            ] );
        }
    }
}, 170 );

add_action( 'wp_head', static function() {
    $devices = [ 'desktop', 'tablet', 'mobile' ];
    $home_defaults = [
        'desktop' => [ 'columns' => 2, 'gap' => 22, 'padding' => 22, 'title' => 20, 'image' => 0 ],
        'tablet'  => [ 'columns' => 2, 'gap' => 18, 'padding' => 18, 'title' => 18, 'image' => 0 ],
        'mobile'  => [ 'columns' => 1, 'gap' => 18, 'padding' => 16, 'title' => 19, 'image' => 0 ],
    ];
    $single_defaults = [
        'desktop' => [ 'width' => 760, 'padding' => 0,  'title' => 56, 'font' => 17, 'line' => 1.75, 'paragraph' => 23 ],
        'tablet'  => [ 'width' => 720, 'padding' => 24, 'title' => 42, 'font' => 17, 'line' => 1.72, 'paragraph' => 22 ],
        'mobile'  => [ 'width' => 100, 'padding' => 16, 'title' => 34, 'font' => 16, 'line' => 1.68, 'paragraph' => 20 ],
    ];

    $get = static function( $id, $default ) {
        $v = get_theme_mod( $id, $default );
        return is_numeric( $v ) ? (float) $v : (float) $default;
    };

    $saved_mods = get_theme_mods();
    if ( ! is_array( $saved_mods ) ) {
        $saved_mods = [];
    }

    $rules = [];
    foreach ( $devices as $device ) {
        $h = [];
        foreach ( $home_defaults[$device] as $key => $default ) $h[$key] = $get( "cds478_home_{$key}_{$device}", $default );
        $s = [];
        foreach ( $single_defaults[$device] as $key => $default ) $s[$key] = $get( "cds478_single_{$key}_{$device}", $default );

        $image_css = $h['image'] > 0
            ? "body.home .cds-post-card-thumb{height:{$h['image']}px!important}body.home .cds-post-card-thumb img{width:100%!important;height:100%!important;aspect-ratio:auto!important;object-fit:cover!important}"
            : '';

        $has_home_cols = array_key_exists( "cds478_home_columns_{$device}", $saved_mods );
        $cols_rule     = $has_home_cols
            ? "grid-template-columns:repeat(" . (int)$h['columns'] . ",minmax(0,1fr))!important;"
            : '';
        $has_single_font  = array_key_exists( "cds478_single_font_{$device}", $saved_mods );
        $has_single_line  = array_key_exists( "cds478_single_line_{$device}", $saved_mods );
        $has_single_width = array_key_exists( "cds478_single_width_{$device}", $saved_mods );

        $single_extra = '';
        if ( $has_single_width ) {
            $width_css = $device === 'mobile' ? $s['width'] . '%' : $s['width'] . 'px';
            $single_extra .= "width:100%!important;max-width:{$width_css}!important;margin-left:auto!important;margin-right:auto!important;";
        }
        if ( $has_single_font ) {
            $single_extra .= "font-size:{$s['font']}px!important;";
        }
        if ( $has_single_line ) {
            $single_extra .= "line-height:{$s['line']}!important;";
        }

        $rule = "body.home:not(.cds32-posts-list) #cds-posts-grid{{$cols_rule}gap:{$h['gap']}px!important}"
              . "body.home #cds-posts-grid>.cds-post-featured{grid-column:1/-1!important}"
              . "body.home .cds-post-card-body{padding:{$h['padding']}px!important}"
              . "body.home .cds-post-card-title{font-size:{$h['title']}px!important}"
              . $image_css
              . "body.single-post .cds-single-content{{$single_extra}padding-left:{$s['padding']}px!important;padding-right:{$s['padding']}px!important}"
              . "body.single-post .cds-single-content>p{margin-bottom:{$s['paragraph']}px!important}"
              . "body.single-post .cds-single-title{font-size:{$s['title']}px!important}";

        if ( $device === 'desktop' ) $rules[] = "@media(min-width:1025px){{$rule}}";
        if ( $device === 'tablet' )  $rules[] = "@media(min-width:768px) and (max-width:1024px){{$rule}}";
        if ( $device === 'mobile' )  $rules[] = "@media(max-width:767px){{$rule}}";
    }

    echo '<style id="cds478-responsive-posts">' . implode( '', $rules ) . '</style>';
}, 999 );
