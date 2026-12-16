<?php
/**
 * Cidade dos Sims 5.1 — personalização avançada do cabeçalho.
 *
 * Mantém o HTML do header, a localização dos menus e a navegação JS existentes.
 * Esta camada adiciona apenas controles do Customizer, classes e variáveis CSS.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'customize_register', static function ( WP_Customize_Manager $wp_customize ): void {
    if ( ! $wp_customize->get_section( 'elv_header_advanced' ) ) {
        $wp_customize->add_section( 'elv_header_advanced', [
            'title'       => __( 'Personalização visual avançada', 'cidadedosims' ),
            'description' => __( 'Personalize fundo, vidro, dimensões, logo, menu, dropdowns e botões. Para trocar a imagem da marca, use Identidade do Site → Logo; para ajustar a largura por dispositivo, use Tamanho do logo por dispositivo. A estrutura e o funcionamento do menu original são preservados.', 'cidadedosims' ),
            'panel'       => 'cds41_header',
            'priority'    => 50,
        ] );
    }

    $section = 'elv_header_advanced';

    // Reaproveita o controle de alinhamento já existente, movendo-o para a área do cabeçalho.
    // Assim não há uma segunda configuração concorrente para a mesma opção.
    $nav_alignment = $wp_customize->get_control( 'cds32_nav_position' );
    if ( $nav_alignment ) {
        $nav_alignment->section  = $section;
        $nav_alignment->priority = 5;
    }

    $selects = [
        'elv_header_menu_preset' => [
            'label'   => __( 'Estilo visual do menu principal', 'cidadedosims' ),
            'default' => 'pill',
            'choices' => [
                'pill'      => __( 'Pílula Glass (moderno com destaque suave) — Novo', 'cidadedosims' ),
                'floating'  => __( 'Cápsula Flutuante (estilo Apple / Linear) — Novo', 'cidadedosims' ),
                'underline' => __( 'Editorial Minimal (linha gradiente animada) — Novo', 'cidadedosims' ),
                'classic'   => __( 'Clássico do tema', 'cidadedosims' ),
            ],
        ],
        'elv_header_51_style' => [
            'label'   => __( 'Acabamento do cabeçalho', 'cidadedosims' ),
            'default' => 'glass',
            'choices' => [
                'glass'       => __( 'Glassmorphism — vidro translúcido', 'cidadedosims' ),
                'solid'       => __( 'Sólido — cor uniforme', 'cidadedosims' ),
                'gradient'    => __( 'Gradiente — profundidade de cor', 'cidadedosims' ),
                'transparent' => __( 'Transparente — sem preenchimento', 'cidadedosims' ),
            ],
        ],
        'elv_header_51_width' => [
            'label'   => __( 'Largura do cabeçalho', 'cidadedosims' ),
            'default' => 'contained',
            'choices' => [ 'contained' => __( 'Alinhado ao conteúdo', 'cidadedosims' ), 'full' => __( 'Tela inteira', 'cidadedosims' ) ],
        ],
        'elv_header_51_hover' => [
            'label'   => __( 'Efeito ao passar o mouse', 'cidadedosims' ),
            'default' => 'glow',
            'choices' => [ 'glow' => __( 'Brilho suave', 'cidadedosims' ), 'underline' => __( 'Linha animada', 'cidadedosims' ), 'lift' => __( 'Elevação sutil', 'cidadedosims' ), 'none' => __( 'Sem animação', 'cidadedosims' ) ],
        ],
        'elv_header_51_menu_transform' => [
            'label'   => __( 'Transformação do texto do menu', 'cidadedosims' ),
            'default' => 'uppercase',
            'choices' => [ 'uppercase' => __( 'MAIÚSCULAS', 'cidadedosims' ), 'none' => __( 'Texto original', 'cidadedosims' ), 'capitalize' => __( 'Iniciais maiúsculas', 'cidadedosims' ) ],
        ],
        'elv_header_51_menu_weight' => [
            'label'   => __( 'Peso da fonte do menu', 'cidadedosims' ),
            'default' => '600',
            'choices' => [ '400' => 'Regular (400)', '500' => 'Medium (500)', '600' => 'Semi-bold (600)', '700' => 'Bold (700)', '800' => 'Extra-bold (800)' ],
        ],
        'elv_header_51_mobile_style' => [
            'label'   => __( 'Estilo do menu mobile (drawer)', 'cidadedosims' ),
            'default' => 'sheet',
            'choices' => [
                'sheet'      => __( 'Painel flutuante arredondado em vidro — Novo', 'cidadedosims' ),
                'drawer'     => __( 'Gaveta lateral completa (borda a borda)', 'cidadedosims' ),
                'fullscreen' => __( 'Tela cheia elegante', 'cidadedosims' ),
            ],
        ],
        'elv_header_51_mobile_side' => [
            'label'   => __( 'Lado de abertura do menu mobile', 'cidadedosims' ),
            'default' => 'right',
            'choices' => [
                'right' => __( 'Direita (ao lado do botão — ideal para o polegar)', 'cidadedosims' ),
                'left'  => __( 'Esquerda (tradicional)', 'cidadedosims' ),
            ],
        ],
    ];

    foreach ( $selects as $id => $data ) {
        $choices = $data['choices'];
        $default = $data['default'];
        $wp_customize->add_setting( $id, [
            'default'           => $default,
            'sanitize_callback' => static function ( $value ) use ( $choices, $default ): string {
                return is_string( $value ) && isset( $choices[ $value ] ) ? $value : $default;
            },
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( $id, [
            'label'   => $data['label'],
            'section' => $section,
            'type'    => 'select',
            'choices' => $choices,
        ] );
    }

    $checkboxes = [
        'elv_header_51_sticky'        => [ __( 'Manter cabeçalho fixo durante a rolagem', 'cidadedosims' ), true ],
        'elv_header_51_shadow'        => [ __( 'Ativar sombra elegante no cabeçalho', 'cidadedosims' ), true ],
        'elv_header_51_mobile_search' => [ __( 'Mostrar busca rápida dentro do menu mobile', 'cidadedosims' ), true ],
        'elv_header_51_mobile_cta'    => [ __( 'Mostrar botão de destaque (CTA) no menu mobile', 'cidadedosims' ), true ],
    ];
    foreach ( $checkboxes as $id => [ $label, $default ] ) {
        $wp_customize->add_setting( $id, [ 'default' => $default, 'sanitize_callback' => 'rest_sanitize_boolean', 'transport' => 'refresh' ] );
        $wp_customize->add_control( $id, [ 'label' => $label, 'section' => $section, 'type' => 'checkbox' ] );
    }

    $colors = [
        'elv_header_51_bg_color'         => __( 'Fundo principal do cabeçalho', 'cidadedosims' ),
        'elv_header_51_gradient_color'   => __( 'Segunda cor do gradiente', 'cidadedosims' ),
        'elv_header_51_border_color'     => __( 'Cor da borda inferior', 'cidadedosims' ),
        'elv_header_51_menu_text_color'  => __( 'Cor dos textos do menu', 'cidadedosims' ),
        'elv_header_51_menu_active_color'=> __( 'Cor do item ativo', 'cidadedosims' ),
        'elv_header_51_menu_hover_color' => __( 'Cor do efeito hover', 'cidadedosims' ),
        'elv_header_51_dropdown_bg'      => __( 'Fundo dos submenus (dropdown)', 'cidadedosims' ),
        'elv_header_51_dropdown_border'  => __( 'Borda dos submenus', 'cidadedosims' ),
        'elv_header_51_mobile_bg'        => __( 'Fundo do menu lateral (tablet/mobile)', 'cidadedosims' ),
        'elv_header_51_action_bg'        => __( 'Fundo dos botões de ícone', 'cidadedosims' ),
        'elv_header_51_action_color'     => __( 'Cor dos ícones', 'cidadedosims' ),
        'elv_header_51_action_border'    => __( 'Borda dos botões de ícone', 'cidadedosims' ),
    ];
    foreach ( $colors as $id => $label ) {
        $wp_customize->add_setting( $id, [ 'default' => '', 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'refresh' ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, [
            'label'       => $label,
            'description' => __( 'Deixe sem cor para acompanhar automaticamente a paleta global do tema.', 'cidadedosims' ),
            'section'     => $section,
        ] ) );
    }

    $ranges = [
        'elv_header_51_opacity'          => [ __( 'Opacidade do fundo (%)', 'cidadedosims' ), 88, 45, 100, 1 ],
        'elv_header_51_blur'             => [ __( 'Intensidade do vidro / blur (px)', 'cidadedosims' ), 18, 0, 30, 1 ],
        'elv_header_51_border_width'     => [ __( 'Espessura da borda (px)', 'cidadedosims' ), 1, 0, 4, 1 ],
        'elv_header_51_height_desktop'   => [ __( 'Altura do cabeçalho desktop (px)', 'cidadedosims' ), 82, 60, 120, 1 ],
        'elv_header_51_height_mobile'    => [ __( 'Altura do cabeçalho tablet/mobile (px)', 'cidadedosims' ), 64, 52, 92, 1 ],
        'elv_header_51_logo_height'      => [ __( 'Altura máxima da logo desktop (px)', 'cidadedosims' ), 48, 28, 76, 1 ],
        'elv_header_51_logo_mobile'      => [ __( 'Altura máxima da logo mobile (px)', 'cidadedosims' ), 40, 24, 60, 1 ],
        'elv_header_51_menu_font_size'   => [ __( 'Tamanho da fonte do menu (px)', 'cidadedosims' ), 13, 11, 17, 1 ],
        'elv_header_51_menu_padding'     => [ __( 'Espaço horizontal dos itens (px)', 'cidadedosims' ), 10, 4, 20, 1 ],
        'elv_header_51_menu_radius'      => [ __( 'Arredondamento dos itens (px)', 'cidadedosims' ), 12, 0, 24, 1 ],
        'elv_header_51_menu_gap'         => [ __( 'Distância entre itens (px)', 'cidadedosims' ), 4, 0, 14, 1 ],
        'elv_header_51_dropdown_radius'  => [ __( 'Arredondamento dos dropdowns (px)', 'cidadedosims' ), 14, 4, 28, 1 ],
        'elv_header_51_dropdown_blur'    => [ __( 'Vidro dos dropdowns (blur em px)', 'cidadedosims' ), 16, 0, 28, 1 ],
        'elv_header_51_mobile_width'     => [ __( 'Largura do menu lateral mobile (px)', 'cidadedosims' ), 340, 260, 420, 5 ],
        'elv_header_51_mobile_blur'      => [ __( 'Vidro do menu lateral (blur em px)', 'cidadedosims' ), 16, 0, 28, 1 ],
        'elv_header_51_action_radius'    => [ __( 'Arredondamento dos botões (px)', 'cidadedosims' ), 12, 0, 24, 1 ],
    ];
    foreach ( $ranges as $id => [ $label, $default, $min, $max, $step ] ) {
        $wp_customize->add_setting( $id, [
            'default'           => $default,
            'sanitize_callback' => static function ( $value ) use ( $min, $max ): int {
                return max( $min, min( $max, absint( $value ) ) );
            },
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( $id, [
            'label'       => $label,
            'section'     => $section,
            'type'        => 'range',
            'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => $step ],
        ] );
    }
}, 20 );

add_filter( 'body_class', static function ( array $classes ): array {
    $map = [
        'elv_header_menu_preset'      => 'elv-menu-preset-',
        'elv_header_51_style'         => 'elv-header-style-',
        'elv_header_51_width'         => 'elv-header-width-',
        'elv_header_51_hover'         => 'elv-header-hover-',
        'elv_header_51_menu_transform'=> 'elv-header-menu-transform-',
        'elv_header_51_mobile_style'  => 'elv-mobile-style-',
        'elv_header_51_mobile_side'   => 'elv-mobile-side-',
    ];
    $defaults = [
        'elv_header_menu_preset'      => 'pill',
        'elv_header_51_style'         => 'glass',
        'elv_header_51_width'         => 'contained',
        'elv_header_51_hover'         => 'glow',
        'elv_header_51_menu_transform'=> 'uppercase',
        'elv_header_51_mobile_style'  => 'sheet',
        'elv_header_51_mobile_side'   => 'right',
    ];
    foreach ( $map as $setting => $prefix ) {
        $classes[] = $prefix . sanitize_html_class( (string) get_theme_mod( $setting, $defaults[ $setting ] ) );
    }
    $classes[] = get_theme_mod( 'elv_header_51_sticky', true ) ? 'elv-header-sticky' : 'elv-header-static';
    $classes[] = get_theme_mod( 'elv_header_51_shadow', true ) ? 'elv-header-shadow' : 'elv-header-shadow-off';
    $weight = (string) get_theme_mod( 'elv_header_51_menu_weight', '600' );
    $classes[] = 'elv-header-menu-weight-' . ( in_array( $weight, [ '400', '500', '600', '700', '800' ], true ) ? $weight : '600' );
    return $classes;
}, 30 );

add_action( 'wp_head', static function (): void {
    $color_map = [
        'elv_header_51_bg_color'          => '--elv-header-bg-color',
        'elv_header_51_gradient_color'    => '--elv-header-gradient-color',
        'elv_header_51_border_color'      => '--elv-header-border-color',
        'elv_header_51_menu_text_color'   => '--elv-header-menu-text',
        'elv_header_51_menu_active_color' => '--elv-header-menu-active',
        'elv_header_51_menu_hover_color'  => '--elv-header-menu-hover',
        'elv_header_51_dropdown_bg'       => '--elv-header-dropdown-bg',
        'elv_header_51_dropdown_border'   => '--elv-header-dropdown-border',
        'elv_header_51_mobile_bg'         => '--elv-header-mobile-bg',
        'elv_header_51_action_bg'         => '--elv-header-action-bg',
        'elv_header_51_action_color'      => '--elv-header-action-color',
        'elv_header_51_action_border'     => '--elv-header-action-border',
    ];
    $vars = [];
    foreach ( $color_map as $setting => $property ) {
        $color = sanitize_hex_color( get_theme_mod( $setting, '' ) );
        if ( $color ) {
            $vars[] = $property . ':' . $color;
        }
    }

    $numeric = [
        'elv_header_51_opacity'         => [ '--elv-header-opacity', 88, 45, 100, '%' ],
        'elv_header_51_blur'            => [ '--elv-header-blur', 18, 0, 30, 'px' ],
        'elv_header_51_border_width'    => [ '--elv-header-border-width', 1, 0, 4, 'px' ],
        'elv_header_51_height_desktop'  => [ '--elv-header-height-desktop', 82, 60, 120, 'px' ],
        'elv_header_51_height_mobile'   => [ '--elv-header-height-mobile', 64, 52, 92, 'px' ],
        'elv_header_51_logo_height'     => [ '--elv-header-logo-height', 48, 28, 76, 'px' ],
        'elv_header_51_logo_mobile'     => [ '--elv-header-logo-mobile', 40, 24, 60, 'px' ],
        'elv_header_51_menu_font_size'  => [ '--elv-header-menu-size', 13, 11, 17, 'px' ],
        'elv_header_51_menu_padding'    => [ '--elv-header-menu-padding', 10, 4, 20, 'px' ],
        'elv_header_51_menu_radius'     => [ '--elv-header-menu-radius', 12, 0, 24, 'px' ],
        'elv_header_51_menu_gap'        => [ '--elv-header-menu-gap', 4, 0, 14, 'px' ],
        'elv_header_51_dropdown_radius' => [ '--elv-header-dropdown-radius', 14, 4, 28, 'px' ],
        'elv_header_51_dropdown_blur'   => [ '--elv-header-dropdown-blur', 16, 0, 28, 'px' ],
        'elv_header_51_mobile_width'    => [ '--elv-header-mobile-width', 340, 260, 420, 'px' ],
        'elv_header_51_mobile_blur'     => [ '--elv-header-mobile-blur', 16, 0, 28, 'px' ],
        'elv_header_51_action_radius'   => [ '--elv-header-action-radius', 12, 0, 24, 'px' ],
    ];
    foreach ( $numeric as $setting => [ $property, $default, $min, $max, $unit ] ) {
        $value = max( $min, min( $max, absint( get_theme_mod( $setting, $default ) ) ) );
        $vars[] = $property . ':' . $value . $unit;
    }

    $weight = (string) get_theme_mod( 'elv_header_51_menu_weight', '600' );
    $vars[] = '--elv-header-menu-weight:' . ( in_array( $weight, [ '400', '500', '600', '700', '800' ], true ) ? $weight : '600' );

    $mob_vars = [
        'cds_mob_header_h'  => [ '--cds-mob-header-h', 64, 50, 92 ],
        'cds_mob_header_px' => [ '--cds-mob-header-px', 12, 6, 28 ],
        'cds_mob_btn_size'  => [ '--cds-mob-btn-size', 36, 30, 48 ],
        'cds_mob_btn_gap'   => [ '--cds-mob-btn-gap', 6, 2, 18 ],
    ];
    foreach ( $mob_vars as $setting => [ $property, $default, $min, $max ] ) {
        $val = max( $min, min( $max, absint( get_theme_mod( $setting, $default ) ) ) );
        $vars[] = $property . ':' . $val . 'px';
    }

    if ( $vars ) {
        echo "<style id=\"elv-header-customizer-vars\">:root{" . esc_html( implode( ';', $vars ) ) . "}</style>\n";
    }
}, 30 );
