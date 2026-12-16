<?php
/**
 * Tema Core - AdSense Manager
 * Substitui o antigo plugin cidadedosims-adsense, sem usar tabelas customizadas no banco.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CDS_Theme_Core_Adsense {

    public function __construct() {
        // Injetar script global no cabeçalho
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_global_script' ], 15 );

        // Renderizar lazy load script no rodapé
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_lazy_load_script' ], 20 );

        // Hook para as posições do AdSense
        add_action( 'init', [ $this, 'register_position_hooks' ] );

        // Shortcode [cds_ad slot="0"]
        add_shortcode( 'cds_ad', [ $this, 'render_shortcode' ] );
    }

    private function get_settings() {
        return get_option( 'cds_theme_settings', [] );
    }

    public static function get_positions() {
        return [
            'before_grid'    => __( 'Antes da grade de posts (Home)', 'cidadedosims' ),
            'mid_grid'       => __( 'Meio da grade de posts (Home)', 'cidadedosims' ),
            'before_post'    => __( 'Acima do post individual', 'cidadedosims' ),
            'after_title'    => __( 'Após o título do post', 'cidadedosims' ),
            'before_content' => __( 'Antes do conteúdo do post', 'cidadedosims' ),
            'after_content'  => __( 'Após o conteúdo do post', 'cidadedosims' ),
            'before_comments'=> __( 'Antes dos comentários', 'cidadedosims' ),
            'sidebar_top'    => __( 'Topo da sidebar', 'cidadedosims' ),
            'sidebar_mid'    => __( 'Meio da sidebar', 'cidadedosims' ),
            'sidebar_bottom' => __( 'Base da sidebar', 'cidadedosims' ),
        ];
    }

    /** Registra o AdSense via o gerenciador de scripts do WordPress. */
    public function enqueue_global_script() {
        $settings = $this->get_settings();
        if ( empty( $settings['ads_global']['global_script'] ) || ! empty( $settings['ads_global']['gdpr'] ) ) {
            return;
        }

        $pub_id = (string) ( $settings['ads_global']['pub_id'] ?? '' );
        if ( ! preg_match( '/^ca-pub-[0-9]{10,20}$/', $pub_id ) ) {
            return;
        }

        wp_enqueue_script(
            'cds-google-adsense',
            'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode( $pub_id ),
            [],
            null,
            [ 'strategy' => 'async', 'in_footer' => false ]
        );
        add_filter( 'script_loader_tag', static function ( $tag, $handle ) {
            if ( 'cds-google-adsense' === $handle ) {
                return str_replace( '<script ', '<script crossorigin="anonymous" ', $tag );
            }
            return $tag;
        }, 10, 2 );
    }

    public function register_position_hooks() {
        foreach ( array_keys( self::get_positions() ) as $position ) {
            add_action( "cds_ad_{$position}", function() use ( $position ) {
                $this->render_ads_for_position( $position );
            } );
        }
    }

    public function render_ads_for_position( string $position ) {
        $settings = $this->get_settings();
        
        if ( ! empty( $settings['ads_global']['gdpr'] ) && ! apply_filters( 'cds_ads_consent_given', false ) ) {
            return;
        }

        $slots = $settings['ads'] ?? [];
        if ( ! is_array( $slots ) ) return;

        $is_mobile = wp_is_mobile();

        foreach ( $slots as $slot ) {
            if ( empty( $slot['active'] ) ) continue;
            
            // Verifica se este slot deve aparecer nesta posição
            $positions = $slot['pos'] ?? [];
            if ( ! is_array( $positions ) || ! in_array( $position, $positions, true ) ) continue;

            $device = $slot['device'] ?? 'all';
            if ( $device === 'desktop' && $is_mobile ) continue;
            if ( $device === 'mobile'  && ! $is_mobile ) continue;

            $lazy = ! empty( $settings['ads_global']['lazy'] );
            $data = $lazy ? ' data-cds-lazy="1"' : '';

            echo '<div class="cds-ad-slot cds-ad-' . esc_attr( $position ) . '"' . $data . '>';
            echo '<span class="cds-ad-label">' . esc_html__( 'Anúncio', 'cidadedosims' ) . '</span>';
            // O código precisa ser decodificado, pois foi salvo escapado via JS/PHP JSON.
            echo wp_kses_post( $slot['code'] ?? '' );
            echo '</div>' . "\n";
        }
    }

    /** Mantém o lazy load no pipeline de scripts, sem script solto no rodapé. */
    public function enqueue_lazy_load_script() {
        $settings = $this->get_settings();
        if ( empty( $settings['ads_global']['lazy'] ) || ! empty( $settings['ads_global']['gdpr'] ) ) {
            return;
        }
        wp_register_script( 'cds-ads-lazy', false, [], CDS_VERSION, true );
        wp_enqueue_script( 'cds-ads-lazy' );
        wp_add_inline_script( 'cds-ads-lazy', <<<'JS'
(function(){
    'use strict';
    var ads=document.querySelectorAll('[data-cds-lazy="1"]');
    if(!ads.length||!('IntersectionObserver' in window))return;
    var obs=new IntersectionObserver(function(entries){
        entries.forEach(function(entry){
            if(!entry.isIntersecting)return;
            var element=entry.target;
            element.removeAttribute('data-cds-lazy');
            (window.adsbygoogle=window.adsbygoogle||[]).push({});
            obs.unobserve(element);
        });
    },{rootMargin:'300px'});
    ads.forEach(function(ad){obs.observe(ad);});
})();
JS
        );
    }

    public function render_shortcode( $atts ) {
        $atts = shortcode_atts( [ 'slot' => '' ], $atts, 'cds_ad' );
        $id   = $atts['slot'];
        if ( ! $id ) return '';

        $settings = $this->get_settings();
        $slots = $settings['ads'] ?? [];
        if ( ! is_array( $slots ) ) return '';

        foreach ( $slots as $slot ) {
            if ( (string) $slot['id'] === (string) $id && ! empty( $slot['active'] ) ) {
                return '<div class="cds-ad-slot cds-ad-shortcode">' . wp_kses_post( $slot['code'] ?? '' ) . '</div>';
            }
        }
        return '';
    }
}

new CDS_Theme_Core_Adsense();
