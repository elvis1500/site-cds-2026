<?php
/**
 * Cidade dos Sims 4.5 — adaptação responsiva e acesso ao Personalizador.
 * Sem alterar templates existentes ou opções salvas.
 */
defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', static function (): void {
    $path = get_template_directory() . '/assets/css/responsive-4-5.css';
    if ( is_readable( $path ) ) {
        wp_enqueue_style(
            'cds-responsive-45',
            get_template_directory_uri() . '/assets/css/responsive-4-5.css',
            [ 'cds-banner-mobile-44', 'cds43-navigation' ],
            (string) filemtime( $path )
        );
    }
}, 99 );

/** Access only for editors who have permission to customize the theme. */
function cds45_customizer_link(): string {
    return add_query_arg( 'url', home_url( '/' ), admin_url( 'customize.php' ) );
}

add_action( 'admin_bar_menu', static function ( WP_Admin_Bar $bar ): void {
    if ( ! current_user_can( 'customize' ) || is_admin() ) {
        return;
    }
    $bar->add_node( [
        'id'    => 'cds45-live-editor',
        'title' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-2px;margin-right:5px"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>Editar tema ao vivo',
        'href'  => esc_url( cds45_customizer_link() ),
        'meta'  => [ 'title' => 'Abrir a personalização com prévia do Cidade dos Sims' ],
    ] );
}, 80 );

add_action( 'wp_footer', static function (): void {
    if ( ! current_user_can( 'customize' ) || is_customize_preview() || !( is_front_page() || is_home() ) ) {
        return;
    }
    printf(
        '<a class="cds45-live-editor" href="%s" aria-label="Editar tema ao vivo no Personalizador"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-2px;margin-right:5px"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg> %s</a>',
        esc_url( cds45_customizer_link() ),
        esc_html__( 'Editar tema ao vivo', 'cidadedosims' )
    );
}, 90 );
