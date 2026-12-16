<?php
/**
 * Cidade dos Sims 5.0 — pipeline de CSS consolidado.
 *
 * PROBLEMA: cada versão (3.2 → 4.8) empilhou uma folha própria, encadeada por
 * dependências. Resultado: até 20 requisições de CSS bloqueantes por página e
 * um bug silencioso — a "correção final" mobile-chrome-4-7-9.css dependia de
 * 'cds-reserva-ink', que só existe na home. Em posts, páginas e arquivos o WP
 * descartava a folha inteira e o overflow no Chrome mobile voltava.
 *
 * SOLUÇÃO: as camadas são concatenadas EXATAMENTE na ordem de cascata original
 * em assets/dist/cds-bundle.css (+ fixes-5-0.css por último). O front passa a
 * baixar 1 arquivo, cacheável no site inteiro. Os CSS inline (variáveis do
 * Personalizador) são preservados e anexados ao bundle.
 *
 * O bundle é reconstruído sozinho quando qualquer fonte muda (comparação de
 * filemtime). Se o diretório não for gravável, o tema volta às camadas
 * individuais — nunca quebra o visual.
 */
defined( 'ABSPATH' ) || exit;

final class CDS_Assets_Bundle {

    /** Ordem de cascata = ordem de impressão original. Não reordenar. */
    private const LAYERS = [
        'cds-style'            => 'style.css',
        'cds-editorial'        => 'css/editorial.css',
        'cds-finish'           => 'css/cds-finish.css',
        'cds32-composition'    => 'assets/css/composition-3-2.css',
        'cds-banner-mobile-44' => 'assets/css/banner-mobile-4-4.css',
        'cds43-navigation'     => 'assets/css/navigation-4-3.css',
        'cds-responsive-45'    => 'assets/css/responsive-4-5.css',
        'cds-achad-native'     => 'assets/css/achadinhos-native.css',
        'cds-reserva-ink'      => 'assets/css/reserva-ink-4-7-5.css',
        'cds33-refinement'     => 'assets/css/editorial-refinement-3-3.css',
        'cds34-layout'         => 'assets/css/layout-3-4.css',
        'cds35-reading'        => 'assets/css/layout-3-5.css',
        'cds36-experience'     => 'assets/css/experience-3-6.css',
        'cds37-mobile'         => 'assets/css/mobile-3-7.css',
        'cds38-design'         => 'assets/css/design-3-8.css',
        'cds39-editorial'      => 'assets/css/editorial-3-9.css',
        'cds42-share'          => 'assets/css/share-4-2.css',
        'cds46-responsive'     => 'assets/css/responsive-4-6.css',
        'cds479-mobile-chrome' => 'assets/css/mobile-chrome-4-7-9.css',
        'cds50-fixes'          => 'assets/css/fixes-5-0.css',
        'cds51-header-custom'  => 'assets/css/header-custom-5-1.css',
        'cds513-mobile'        => 'assets/css/mobile-5-1-3.css',
        'cds514-menu'          => 'assets/css/menu-5-1-4.css',
        'cds5113-responsive'   => 'assets/css/responsive-5-1-13.css',
        'cds56-modern-polish'  => 'assets/css/modern-polish-5-6.css',  // elevação visual moderna (Escuro/Claro)
        'cds563-editorial-hub' => 'assets/css/editorial-hub-5-6.css',  // hub editorial, 3 seções por categoria, card destaque & menu pro
        'cds52-skin-creator'   => 'assets/css/skin-creator-5-2.css',  // escopado em body.cds-skin-creator
    ];

    private const BUNDLE = 'assets/dist/cds-bundle.css';

    /** Sub-pacotes pré-compilados em ordem exata de cascata (v5.6.4 — Reduza o CSS não usado). */
    private const SPLIT_GROUPS = [
        'cds-core-pre'    => [ 'cds-style', 'cds-editorial', 'cds-finish', 'cds32-composition', 'cds43-navigation', 'cds-responsive-45' ],
        'cds-home-banner' => [ 'cds-banner-mobile-44' ],
        'cds-achadinhos'  => [ 'cds-achad-native' ],
        'cds-reserva-ink' => [ 'cds-reserva-ink' ],
        'cds-core-post'   => [ 'cds33-refinement', 'cds36-experience', 'cds37-mobile', 'cds38-design', 'cds39-editorial', 'cds46-responsive', 'cds479-mobile-chrome', 'cds50-fixes', 'cds51-header-custom', 'cds513-mobile', 'cds514-menu', 'cds5113-responsive' ],
        'cds-single'      => [ 'cds34-layout', 'cds35-reading', 'cds42-share' ],
        'cds-skin-classic'=> [ 'cds56-modern-polish', 'cds563-editorial-hub' ],
        'cds-skin-creator'=> [ 'cds563-editorial-hub', 'cds52-skin-creator' ],
    ];

    public static function boot(): void {
        // Depois de TODOS os enqueues legados (o mais tardio usa prioridade 20000).
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'swap' ], PHP_INT_MAX );
        add_action( 'after_switch_theme', [ __CLASS__, 'build' ] );
    }

    /** Fontes existentes, na ordem. */
    private static function sources(): array {
        $dir = get_template_directory();
        $out = [];
        foreach ( self::LAYERS as $handle => $rel ) {
            if ( is_readable( $dir . '/' . $rel ) ) {
                $out[ $handle ] = $dir . '/' . $rel;
            }
        }
        return $out;
    }

    private static function is_stale(): bool {
        $bundle = get_template_directory() . '/' . self::BUNDLE;
        if ( ! is_readable( $bundle ) ) {
            return true;
        }
        $built = (int) filemtime( $bundle );
        foreach ( self::sources() as $file ) {
            if ( (int) filemtime( $file ) > $built ) {
                return true;
            }
        }
        return false;
    }

    /** Minificação conservadora: só comentários e espaços. Nenhuma regra é reescrita. */
    private static function minify( string $css ): string {
        $css = preg_replace( '#/\*(?!!).*?\*/#s', '', $css );
        $css = preg_replace( '/\s+/', ' ', $css );
        $css = preg_replace( '/\s*([{};,>])\s*/', '$1', $css );
        $css = str_replace( ';}', '}', $css );
        return trim( $css );
    }

    /** Gera o bundle completo + sub-pacotes condicionais em assets/dist/. Retorna false se não conseguir gravar. */
    public static function build(): bool {
        $sources = self::sources();
        $minMap  = [];
        $parts   = [];
        foreach ( $sources as $handle => $file ) {
            $css = (string) file_get_contents( $file );
            if ( $handle === 'cds-style' ) {
                // Remove o cabeçalho do tema (comentário obrigatório do WP).
                $css = preg_replace( '#^\s*/\*.*?\*/#s', '', $css, 1 );
            }
            $chunk             = '/*! ' . $handle . ' */' . self::minify( $css );
            $minMap[ $handle ] = $chunk;
            $parts[]           = $chunk;
        }
        $target = get_template_directory() . '/' . self::BUNDLE;
        if ( ! is_dir( dirname( $target ) ) && ! wp_mkdir_p( dirname( $target ) ) ) {
            return false;
        }
        $write_atomic = static function ( string $path, string $content ): bool {
            $tmp = $path . '.' . wp_generate_password( 6, false ) . '.tmp';
            if ( false === @file_put_contents( $tmp, $content ) ) {
                return false;
            }
            return @rename( $tmp, $path );
        };

        if ( ! $write_atomic( $target, implode( "\n", $parts ) ) ) {
            return false;
        }

        // Sub-pacotes por contexto/skin para eliminar CSS não usado no front-end (v5.6.4).
        $dist_dir = dirname( $target );
        foreach ( self::SPLIT_GROUPS as $slug => $handles ) {
            $grp = [];
            foreach ( $handles as $h ) {
                if ( isset( $minMap[ $h ] ) ) {
                    $grp[] = $minMap[ $h ];
                }
            }
            $write_atomic( $dist_dir . '/' . $slug . '.min.css', implode( "\n", $grp ) );
        }

        return true;
    }

    public static function swap(): void {
        if ( is_admin() || is_customize_preview() && ! apply_filters( 'cds_bundle_in_customizer', true ) ) {
            return;
        }
        if ( ! apply_filters( 'cds_use_css_bundle', true ) ) {
            self::legacy_fallback();
            return;
        }
        if ( self::is_stale() && ! self::build() ) {
            self::legacy_fallback();
            return;
        }

        $styles       = wp_styles();
        $has_reserva  = wp_style_is( 'cds-reserva-ink', 'enqueued' );
        $has_achad    = wp_style_is( 'cds-achad-native', 'enqueued' );
        $inline       = [];
        foreach ( array_keys( self::LAYERS ) as $handle ) {
            $after = $styles->get_data( $handle, 'after' );
            if ( is_array( $after ) ) {
                $inline = array_merge( $inline, $after );
            }
            wp_dequeue_style( $handle );
        }

        $dir      = get_template_directory();
        $uri      = get_template_directory_uri();
        $dist_dir = $dir . '/assets/dist/';
        $dist_uri = $uri . '/assets/dist/';

        // No Customizer ao vivo (ou se algum sub-pacote não existir), entrega o bundle completo para troca instantânea de skin.
        $use_split = ! is_customize_preview()
            && apply_filters( 'cds_use_split_css', true )
            && is_readable( $dist_dir . 'cds-core-pre.min.css' )
            && is_readable( $dist_dir . 'cds-core-post.min.css' )
            && is_readable( $dist_dir . 'cds-skin-classic.min.css' )
            && is_readable( $dist_dir . 'cds-skin-creator.min.css' );

        if ( ! $use_split ) {
            $bundle = $dir . '/' . self::BUNDLE;
            wp_enqueue_style( 'cds-bundle', $uri . '/' . self::BUNDLE, [], CDS_VERSION . '-' . (string) filemtime( $bundle ) );
            if ( $inline ) {
                wp_add_inline_style( 'cds-bundle', implode( "\n", $inline ) );
            }
            return;
        }

        // Ordem exata de cascata preservada, carregando APENAS os grupos usados nesta página.
        $is_creator = function_exists( 'cds_skin_current' ) && strpos( (string) cds_skin_current(), 'creator' ) === 0;
        $queue      = [ 'cds-core-pre' ];

        if ( ( is_home() || is_front_page() ) && get_theme_mod( 'cds_banner_enabled', true ) ) {
            $queue[] = 'cds-home-banner';
        }
        if ( $has_achad ) {
            $queue[] = 'cds-achadinhos';
        }
        if ( $has_reserva ) {
            $queue[] = 'cds-reserva-ink';
        }
        $queue[] = 'cds-core-post';
        if ( is_singular() ) {
            $queue[] = 'cds-single';
        }
        $queue[] = $is_creator ? 'cds-skin-creator' : 'cds-skin-classic';

        $prev = [];
        $last = 'cds-core-pre';
        foreach ( $queue as $slug ) {
            $file = $dist_dir . $slug . '.min.css';
            if ( ! is_readable( $file ) || filesize( $file ) === 0 ) {
                continue;
            }
            $handle = ( 'cds-core-pre' === $slug ) ? 'cds-bundle' : ( $slug . '-dist' );
            wp_enqueue_style( $handle, $dist_uri . $slug . '.min.css', $prev, CDS_VERSION . '-' . (string) filemtime( $file ) );
            $prev = [ $handle ];
            $last = $handle;
        }

        if ( $inline ) {
            // Variáveis CSS do Personalizador sempre por último para vencer todas as camadas.
            wp_add_inline_style( $last, implode( "\n", $inline ) );
        }
    }

    /** Sem bundle: mantém camadas e garante que as correções carreguem em todas as páginas. */
    private static function legacy_fallback(): void {
        $uri = get_template_directory_uri();
        $dir = get_template_directory();
        wp_enqueue_style( 'cds50-fixes', $uri . '/assets/css/fixes-5-0.css', [ 'cds479-mobile-chrome' ], (string) filemtime( $dir . '/assets/css/fixes-5-0.css' ) );
        $header_custom = $dir . '/assets/css/header-custom-5-1.css';
        if ( is_readable( $header_custom ) ) {
            wp_enqueue_style( 'cds51-header-custom', $uri . '/assets/css/header-custom-5-1.css', [ 'cds50-fixes' ], (string) filemtime( $header_custom ) );
        }
        $mobile_513 = $dir . '/assets/css/mobile-5-1-3.css';
        if ( is_readable( $mobile_513 ) ) {
            wp_enqueue_style( 'cds513-mobile', $uri . '/assets/css/mobile-5-1-3.css', [ 'cds51-header-custom' ], (string) filemtime( $mobile_513 ) );
        }
        /* 5.1.13: o menu (5.1.4) e a camada responsiva só existiam no bundle;
           sem bundle gravável o menu ficava sem estilo. Entram aqui, em ordem. */
        $prev = 'cds513-mobile';
        foreach ( [ 'cds514-menu' => 'assets/css/menu-5-1-4.css', 'cds5113-responsive' => 'assets/css/responsive-5-1-13.css', 'cds52-skin-creator' => 'assets/css/skin-creator-5-2.css' ] as $h => $rel ) {
            if ( is_readable( $dir . '/' . $rel ) && ! wp_style_is( $h, 'enqueued' ) ) {
                wp_enqueue_style( $h, $uri . '/' . $rel, [ $prev ], (string) filemtime( $dir . '/' . $rel ) );
                $prev = $h;
            }
        }
    }
}

CDS_Assets_Bundle::boot();

/* ──────────────────────────────────────────────────────────────────────────
   5.1.16 — mod_pagespeed (servidor) x JavaScript do tema.
   O servidor do site roda Google PageSpeed, que reescreve/combina/adia JS
   conforme o aparelho. No Samsung Internet (Galaxy) isso quebrava o player de
   áudio; com ?PageSpeed=off funcionava. O cabeçalho abaixo desliga SÓ os
   filtros de JavaScript; imagens e CSS continuam otimizados.
   Docs: modpagespeed.com/doc/experiment (PageSpeedFilters via response header)
   ────────────────────────────────────────────────────────────────────────── */
add_action( 'send_headers', static function () {
    if ( is_admin() || headers_sent() ) return;
    header( 'PageSpeedFilters: -defer_javascript,-combine_javascript,-rewrite_javascript,-inline_javascript,-outline_javascript,-canonicalize_javascript_libraries,-move_css_above_scripts' );
} );

/* Marcadores para o PageSpeed e otimizadores não adiarem os scripts do tema. */
add_filter( 'script_loader_tag', static function ( $tag, $handle ) {
    if ( strpos( $handle, 'cds' ) !== 0 || strpos( $tag, 'data-pagespeed-no-defer' ) !== false ) return $tag;
    return str_replace( '<script ', '<script data-pagespeed-no-defer ', $tag );
}, 20, 2 );
add_filter( 'wp_inline_script_attributes', static function ( $attrs ) {
    if ( isset( $attrs['id'] ) && strpos( $attrs['id'], 'cds' ) === 0 ) {
        $attrs['data-pagespeed-no-defer'] = true;
        $attrs['data-no-defer'] = '1';
    }
    return $attrs;
} );

/* ──────────────────────────────────────────────────────────────────────────
   5.1.20 — Migração de configurações entre pastas do tema.
   O site público rodava uma cópia ANTIGA do tema em outra pasta; os uploads
   iam para "cidadedosims-theme" (inativa). O WordPress guarda o Personalizador
   e o CSS adicional POR PASTA, então ativar a pasta nova abriria o site sem as
   configurações. Ao ativar este tema vindo de outra variação do Cidade dos
   Sims, tudo é copiado: theme_mods (cores, header, menus, chaves) + CSS adicional.
   ────────────────────────────────────────────────────────────────────────── */
add_action( 'after_switch_theme', static function ( $old_name, $old_theme = null ) {
    if ( ! $old_theme instanceof WP_Theme ) return;
    $new_slug = get_option( 'stylesheet' );
    $old_slug = $old_theme->get_stylesheet();
    if ( ! $old_slug || $old_slug === $new_slug ) return;
    $is_cds = $old_theme->get( 'TextDomain' ) === 'cidadedosims' || stripos( (string) $old_theme->get( 'Name' ), 'Cidade dos Sims' ) !== false;
    if ( ! $is_cds ) return;

    $old = get_option( 'theme_mods_' . $old_slug );
    if ( is_array( $old ) && $old ) {
        $cur = get_option( 'theme_mods_' . $new_slug );
        $cur = is_array( $cur ) ? $cur : [];
        // Valem as do tema antigo (as que o site usa hoje); o que só existe no novo é mantido.
        $old = array_filter( $old, static fn( $v ) => $v !== '' && $v !== null ); // vazio no antigo não apaga o novo
        update_option( 'theme_mods_' . $new_slug, array_merge( $cur, $old ) );
    }
    if ( function_exists( 'wp_get_custom_css_post' ) ) {
        $css = wp_get_custom_css_post( $old_slug );
        if ( $css && trim( $css->post_content ) !== '' && ! wp_get_custom_css_post( $new_slug ) ) {
            wp_update_custom_css_post( $css->post_content, [ 'stylesheet' => $new_slug ] );
        }
    }
    update_option( 'cds_theme_mods_migrated_from', [ 'from' => $old_slug, 'to' => $new_slug, 'at' => time() ], false );
}, 10, 2 );


/* ──────────────────────────────────────────────────────────────────────────
   5.2.0 — Visual do tema: "Clássico" (padrão) ou "Creator" (painel de
   criadores, escuro e editorial). Personalizar → Visual do tema.
   ────────────────────────────────────────────────────────────────────────── */
add_action( 'customize_register', static function ( $wp_customize ) {
    $wp_customize->add_section( 'cds_skin_section', [
        'title'       => 'Visual do tema',
        'priority'    => 21,
        'description' => 'Troca o visual do site inteiro sem mexer no conteúdo. A loja Reserva Ink não muda.',
    ] );
    $wp_customize->add_setting( 'cds_skin', [
        'default'           => defined( 'CDS_DEFAULT_SKIN' ) ? CDS_DEFAULT_SKIN : 'classic',
        'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'classic', 'creator', 'creator-light' ], true ) ? $v : 'classic',
    ] );
    $wp_customize->add_control( 'cds_skin', [
        'section' => 'cds_skin_section',
        'label'   => 'Visual',
        'type'    => 'radio',
        'choices' => [
            'classic' => 'Clássico (atual)',
            'creator'       => 'Creator escuro: painel de criadores, contorno e sombra verde',
            'creator-light' => 'Creator claro: fundo creme, contorno preto',
        ],
    ] );
    $wp_customize->add_setting( 'cds_creator_logo', [ 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ] );
    $wp_customize->add_control( 'cds_creator_logo', [
        'section' => 'cds_skin_section', 'type' => 'checkbox',
        'label'   => 'Cabeçalho: usar os dois logotipos separados (Cidade dos Sims + canal)',
    ] );
    // 5.3.5: dois logotipos separados no cabeçalho (independentes do rodapé)
    $wp_customize->add_setting( 'cds_lk_main_img', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'cds_lk_main_img', [ 'section' => 'cds_skin_section', 'label' => 'Cabeçalho — Logo principal (vazio = logo Cidade dos Sims do tema)' ] ) );
    $wp_customize->add_setting( 'cds_lk_channel_img', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'cds_lk_channel_img', [ 'section' => 'cds_skin_section', 'label' => 'Cabeçalho — Segundo logo (vazio = Elvis Play Live do tema)' ] ) );
    $wp_customize->add_setting( 'cds_lk_channel_url', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( 'cds_lk_channel_url', [ 'section' => 'cds_skin_section', 'type' => 'url', 'label' => 'Cabeçalho — Link do segundo logo (vazio = página inicial)' ] );
    foreach ( [
        'cds_lk_h_desk'     => [ 'Cabeçalho — Altura do logo principal no computador (px)', 46, 20, 120 ],
        'cds_lk_h_mob'      => [ 'Cabeçalho — Altura do logo principal no celular (px)', 28, 16, 80 ],
        'cds_lk_h_chan'     => [ 'Cabeçalho — Altura do segundo logo no computador (px)', 42, 16, 120 ],
        'cds_lk_h_chan_mob' => [ 'Cabeçalho — Altura do segundo logo no celular (px)', 25, 14, 64 ],
        'cds_lk_gap'        => [ 'Cabeçalho — Espaço entre os dois logos no computador (px)', 14, 0, 60 ],
        'cds_lk_gap_mob'    => [ 'Cabeçalho — Espaço entre os dois logos no celular (px)', 10, 2, 36 ],
        'cds_mob_header_h'  => [ 'Celular — Altura da barra do cabeçalho (px)', 64, 50, 92 ],
        'cds_mob_header_px' => [ 'Celular — Margem lateral do cabeçalho (px)', 12, 6, 28 ],
        'cds_mob_btn_size'  => [ 'Celular — Tamanho dos botões de busca/tema/menu (px)', 36, 30, 48 ],
        'cds_mob_btn_gap'   => [ 'Celular — Espaço entre os botões da direita (px)', 6, 2, 18 ],
    ] as $id => [ $label, $def, $min, $max ] ) {
        $wp_customize->add_setting( $id, [ 'default' => $def, 'sanitize_callback' => 'absint' ] );
        $wp_customize->add_control( $id, [ 'section' => 'cds_skin_section', 'label' => $label, 'type' => 'number', 'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => 1 ] ] );
    }
    $wp_customize->add_setting( 'cds_mob_search_placeholder', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_mob_search_placeholder', [
        'section'     => 'cds_skin_section',
        'label'       => 'Busca — Texto de dica no campo de pesquisa',
        'description' => 'Vazio = "Buscar no Cidade dos Sims…"',
        'type'        => 'text',
    ] );
    $wp_customize->add_setting( 'cds_lk_sep', [ 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ] );
    $wp_customize->add_control( 'cds_lk_sep', [ 'section' => 'cds_skin_section', 'type' => 'checkbox', 'label' => 'Cabeçalho — Filete verde/roxo entre os dois logos' ] );
    $wp_customize->add_setting( 'cds_lk_fx', [ 'default' => 'tilt', 'sanitize_callback' => static fn( $v ) => in_array( $v, [ 'tilt', 'glow', 'none' ], true ) ? $v : 'tilt' ] );
    $wp_customize->add_control( 'cds_lk_fx', [ 'section' => 'cds_skin_section', 'type' => 'select', 'label' => 'Efeito ao passar o mouse nos logos', 'choices' => [ 'tilt' => 'Inclinar', 'glow' => 'Brilho verde', 'none' => 'Nenhum' ] ] );
    $wp_customize->add_setting( 'cds_show_channel_logo', [ 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ] );
    $wp_customize->add_control( 'cds_show_channel_logo', [ 'section' => 'cds_skin_section', 'type' => 'checkbox', 'label' => 'Cabeçalho — Mostrar o segundo logo (Elvis Play Live) ao lado' ] );
    $wp_customize->add_setting( 'cds_lk_chan_mobile', [ 'default' => true, 'sanitize_callback' => 'wp_validate_boolean' ] );
    $wp_customize->add_control( 'cds_lk_chan_mobile', [ 'section' => 'cds_skin_section', 'type' => 'checkbox', 'label' => 'Cabeçalho — Mostrar os dois logos também no celular pequeno' ] );
    $wp_customize->add_setting( 'cds_brand_sub', [ 'default' => 'Elvis Play Live', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_brand_sub', [
        'section'     => 'cds_skin_section',
        'label'       => 'Assinatura ao lado do nome do site',
        'description' => 'Aparece num selo verde ao lado de "Cidade dos Sims" no visual Creator. Deixe vazio para esconder.',
        'type'        => 'text',
    ] );
} );
add_filter( 'body_class', static function ( $classes ) {
    $skin = function_exists( 'cds_skin_current' ) ? cds_skin_current() : 'classic';
    if ( $skin === 'creator' || $skin === 'creator-light' ) $classes[] = 'cds-skin-creator';
    if ( $skin === 'creator-light' ) $classes[] = 'cds-skin-light';
    return $classes;
} );

/* 5.2.1 — Fontes do visual Creator (títulos pesados + texto legível). */
add_action( 'wp_enqueue_scripts', static function () {
    $skin = cds_skin_current();
    if ( strpos( (string) $skin, 'creator' ) !== 0 ) return;
    $sub = trim( (string) get_theme_mod( 'cds_brand_sub', 'Elvis Play Live' ) );
    $css = 'body.cds-skin-creator{--cds-brand-sub:' . ( $sub === '' ? 'none' : '"' . addcslashes( $sub, '"\\' ) . '"' ) . '}';
    wp_register_style( 'cds-creator-brand', false, [], null );
    wp_enqueue_style( 'cds-creator-brand' );
    wp_add_inline_style( 'cds-creator-brand', $css );
    wp_enqueue_style( 'cds-creator-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Rubik:wght@700;800;900&display=swap', [], null );
}, 30 );


/* ──────────────────────────────────────────────────────────────────────────
   5.2.4 — Logotipo do visual Creator: selo próprio (losango com a cidade
   dentro, verde do plumbob → roxo do canal) + nome em duas linhas
   ("Cidade dos Sims" com "dos" em verde, assinatura embaixo).
   Arte original: sem plumbob nem logo da EA.
   ────────────────────────────────────────────────────────────────────────── */
function cds_skin_current(): string {
    $skin = (string) get_theme_mod( 'cds_skin', defined( 'CDS_DEFAULT_SKIN' ) ? CDS_DEFAULT_SKIN : 'classic' );
    if ( isset( $_GET['cds_skin'] ) && current_user_can( 'edit_theme_options' ) ) $skin = sanitize_key( wp_unslash( $_GET['cds_skin'] ) );
    return $skin;
}
/**
 * v5.3.5 — Dois logotipos separados (portal + canal) para cabeçalho e rodapé.
 * Cada logotipo tem seu próprio link e configurações independentes entre header e footer.
 */
function cds_render_brand_logos( string $area = 'header' ): string {
    $is_footer = ( $area === 'footer' );

    if ( $is_footer ) {
        if ( ! get_theme_mod( 'cds_ftr_dual_logo', true ) ) {
            return '';
        }
    } else {
        if ( ! get_theme_mod( 'cds_creator_logo', true ) ) {
            return '';
        }
    }

    $dir = get_template_directory() . '/assets/img/brand/';
    $uri = get_template_directory_uri() . '/assets/img/brand/';

    $main_custom = $is_footer
        ? (string) get_theme_mod( 'cds_ftr_logo_main_img', '' )
        : (string) get_theme_mod( 'cds_lk_main_img', '' );
    if ( $is_footer && $main_custom === '' ) {
        $main_custom = (string) get_theme_mod( 'cds_lk_main_img', '' );
    }

    $chan_custom = $is_footer
        ? (string) get_theme_mod( 'cds_ftr_logo_channel_img', '' )
        : (string) get_theme_mod( 'cds_lk_channel_img', '' );
    if ( $is_footer && $chan_custom === '' ) {
        $chan_custom = (string) get_theme_mod( 'cds_lk_channel_img', '' );
    }

    $show_chan = $is_footer
        ? (bool) get_theme_mod( 'cds_ftr_show_channel_logo', true )
        : (bool) get_theme_mod( 'cds_show_channel_logo', true );
    $show_sep  = $is_footer
        ? (bool) get_theme_mod( 'cds_ftr_logo_sep', true )
        : (bool) get_theme_mod( 'cds_lk_sep', true );

    $chan_url = $is_footer
        ? (string) get_theme_mod( 'cds_ftr_logo_channel_url', '' )
        : (string) get_theme_mod( 'cds_lk_channel_url', '' );
    if ( $is_footer && $chan_url === '' ) {
        $chan_url = (string) get_theme_mod( 'cds_lk_channel_url', '' );
    }

    $has_main = ( $main_custom !== '' ) || is_readable( $dir . 'cidade-dos-sims.png' );
    $has_chan = $show_chan && ( ( $chan_custom !== '' ) || is_readable( $dir . 'elvis-play-live.png' ) );

    if ( $has_main ) {
        $loading_attr = $is_footer ? ' loading="lazy" decoding="async"' : ' decoding="async" fetchpriority="high"';

        $build_picture = static function ( string $file_base, string $alt, string $cls, string $custom ) use ( $dir, $uri, $loading_attr ): string {
            if ( $custom !== '' ) {
                [ $cw, $ch ] = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
                    ? \CidadeDoSims\Theme\Performance\CoreWebVitals::resolve_image_dims( $custom )
                    : [ 0, 0 ];
                return '<picture class="' . esc_attr( $cls ) . '"><img src="' . esc_url( $custom ) . '" alt="' . esc_attr( $alt ) . '"'
                     . ( $cw ? ' width="' . (int) $cw . '"' : '' )
                     . ( $ch ? ' height="' . (int) $ch . '"' : '' )
                     . $loading_attr . '></picture>';
            }
            [ $w, $h ] = @getimagesize( $dir . $file_base . '.png' ) ?: [ 0, 0 ];
            $webp      = is_readable( $dir . $file_base . '.webp' )
                ? '<source srcset="' . esc_url( $uri . $file_base . '.webp' ) . '" type="image/webp">'
                : '';
            return '<picture class="' . esc_attr( $cls ) . '">' . $webp
                 . '<img src="' . esc_url( $uri . $file_base . '.png' ) . '" alt="' . esc_attr( $alt ) . '"'
                 . ( $w ? ' width="' . (int) $w . '"' : '' )
                 . ( $h ? ' height="' . (int) $h . '"' : '' )
                 . $loading_attr . '></picture>';
        };

        $h_desk     = $is_footer
            ? max( 18, (int) get_theme_mod( 'cds_ftr_logo_h', 40 ) )
            : max( 20, (int) get_theme_mod( 'cds_lk_h_desk', 46 ) );
        $h_mob      = $is_footer
            ? max( 18, (int) round( $h_desk * 0.85 ) )
            : max( 16, min( 80, (int) get_theme_mod( 'cds_lk_h_mob', 28 ) ) );
        $h_chan     = $is_footer
            ? max( 16, (int) get_theme_mod( 'cds_ftr_logo_h_chan', 36 ) )
            : max( 16, (int) get_theme_mod( 'cds_lk_h_chan', 42 ) );
        $h_chan_mob = $is_footer
            ? max( 14, (int) round( $h_chan * 0.85 ) )
            : max( 14, min( 64, (int) get_theme_mod( 'cds_lk_h_chan_mob', 25 ) ) );
        $gap        = $is_footer
            ? (int) get_theme_mod( 'cds_ftr_logo_gap', 14 )
            : (int) get_theme_mod( 'cds_lk_gap', 14 );
        $gap_mob    = $is_footer
            ? max( 4, (int) round( $gap * 0.7 ) )
            : max( 2, min( 36, (int) get_theme_mod( 'cds_lk_gap_mob', 10 ) ) );

        $vars = sprintf( '--lk-h:%dpx;--lk-hm:%dpx;--lk-hc:%dpx;--lk-hcm:%dpx;--lk-gap:%dpx;--lk-gapm:%dpx', $h_desk, $h_mob, $h_chan, $h_chan_mob, $gap, $gap_mob );
        $fx   = (string) get_theme_mod( 'cds_lk_fx', 'tilt' );

        $wrap_cls = 'cds-lk cds-lk--img cds-lk--dual cds-lk--' . ( $is_footer ? 'footer' : 'header' ) . ' cds-lk--fx-' . esc_attr( $fx );
        if ( ! $is_footer && get_theme_mod( 'cds_lk_chan_mobile', true ) ) {
            $wrap_cls .= ' has-mob-channel';
        }

        $home_href = esc_url( home_url( '/' ) );
        $site_name = (string) get_bloginfo( 'name' );

        $out = '<div class="' . esc_attr( $wrap_cls ) . '" style="' . esc_attr( $vars ) . '">';
        $out .= '<a href="' . $home_href . '" class="cds-lk-item cds-lk-main-link" rel="home" aria-label="' . esc_attr( $site_name ) . '">'
              . $build_picture( 'cidade-dos-sims', $site_name, 'cds-lk-main', $main_custom )
              . '</a>';

        if ( $has_chan ) {
            if ( $show_sep ) {
                $out .= '<span class="cds-lk-sep" aria-hidden="true"></span>';
            }
            $c_href   = $chan_url !== '' ? esc_url( $chan_url ) : $home_href;
            $home_h   = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
            $chan_h   = $chan_url !== '' ? wp_parse_url( $chan_url, PHP_URL_HOST ) : $home_h;
            $is_ext   = $chan_url !== '' && $chan_h && $home_h && strtolower( (string) $chan_h ) !== strtolower( (string) $home_h );
            $ext_attr = $is_ext ? ' target="_blank" rel="noopener noreferrer"' : ' rel="home"';
            $out     .= '<a href="' . $c_href . '" class="cds-lk-item cds-lk-channel-link"' . $ext_attr . ' aria-label="Elvis Play Live">'
                      . $build_picture( 'elvis-play-live', 'Elvis Play Live', 'cds-lk-channel', $chan_custom )
                      . '</a>';
        }

        return $out . '</div>';
    }

    if ( $is_footer || strpos( cds_skin_current(), 'creator' ) !== 0 ) {
        return '';
    }

    $name = trim( (string) get_bloginfo( 'name' ) );
    $sub  = trim( (string) get_theme_mod( 'cds_brand_sub', 'Elvis Play Live' ) );
    if ( preg_match( '/^(.+?)\s+[-–|·]\s+(.+)$/u', $name, $m ) ) {
        $name = $m[1];
        if ( $sub === '' ) {
            $sub = $m[2];
        }
    }
    $words = esc_html( $name );
    $words = preg_replace( '/\b(dos|das|de|da|do)\b/u', '<span class="cds-lk-dos">$1</span>', $words, 1 );
    $svg   = '<svg class="cds-lk-mark" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
           . '<defs><linearGradient id="cdsLkG" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3ddc56"/><stop offset="1" stop-color="#8b6cf0"/></linearGradient></defs>'
           . '<rect x="9" y="9" width="30" height="30" rx="7" transform="rotate(45 24 24)" fill="url(#cdsLkG)"/>'
           . '<rect x="9" y="9" width="30" height="30" rx="7" transform="rotate(45 24 24)" fill="none" stroke="#0b0718" stroke-width="2.5"/>'
           . '<path d="M14.5 30.5V25h4v-3.5h3.6V17h4.2v6h3.4v-2.6h3.8v10.1z" fill="#0b0718"/>'
           . '<circle cx="34" cy="13.5" r="2.2" fill="#f5f1ff"/></svg>';
    return '<a href="' . esc_url( home_url( '/' ) ) . '" class="cds-logo-text cds-lk" rel="home" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '">'
         . $svg . '<span class="cds-lk-txt"><span class="cds-lk-name">' . $words . '</span>'
         . ( $sub !== '' ? '<span class="cds-lk-sub">' . esc_html( $sub ) . '</span>' : '' )
         . '</span></a>';
}

function cds_creator_logo(): string {
    return cds_render_brand_logos( 'header' );
}
