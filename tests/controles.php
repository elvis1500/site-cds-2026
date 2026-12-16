<?php
/**
 * Inventário do Personalizador. Use wp eval-file com o tema ativo
 * e uma conta local com permissão de editar opções do tema.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
if ( PHP_SAPI !== 'cli' || ! defined( 'ABSPATH' ) ) {
    exit( 1 );
}
if ( ! current_user_can( 'edit_theme_options' ) ) {
    throw new RuntimeException( 'Use uma conta local com permissão para editar o tema.' );
}
require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';

global $wp_customize;
if ( ! ( $wp_customize instanceof WP_Customize_Manager ) ) {
    $wp_customize = new WP_Customize_Manager();
}
if ( ! did_action( 'customize_register' ) ) {
    do_action( 'customize_register', $wp_customize );
}

$by_prefix = static function ( $item ): bool {
    $id = (string) $item->id;
    return str_starts_with( $id, 'cds' ) || str_starts_with( $id, 'elv_' );
};
$controls = array_filter( $wp_customize->controls(), $by_prefix );
$settings = array_filter( $wp_customize->settings(), $by_prefix );
printf( "%s | %d controles registrados | %d configurações registradas\n", get_stylesheet(), count( $controls ), count( $settings ) );
