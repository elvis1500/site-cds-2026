<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php
/**
 * Formulário de busca do tema.
 * ID único por instância: header, sidebar e 404 podem coexistir na mesma página
 * sem duplicar IDs (o original repetia "cds-search-field" e quebrava o <label>).
 */
$cds_sf_id = wp_unique_id( 'cds-search-field-' );
$cds_sf_ph = trim( (string) get_theme_mod( 'cds_mob_search_placeholder', '' ) );
if ( $cds_sf_ph === '' ) {
    $cds_sf_ph = __( 'Buscar no Cidade dos Sims…', 'cidadedosims' );
}
?>
<form role="search" method="get" class="cds-search-form search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
    <label class="screen-reader-text" for="<?php echo esc_attr( $cds_sf_id ); ?>"><?php esc_html_e( 'Buscar:', 'cidadedosims' ); ?></label>
    <input type="search" id="<?php echo esc_attr( $cds_sf_id ); ?>" class="search-field" placeholder="<?php echo esc_attr( $cds_sf_ph ); ?>" value="<?php echo esc_attr( get_search_query( false ) ); ?>" name="s" autocomplete="off" enterkeyhint="search">
    <button type="submit" class="search-submit" aria-label="<?php esc_attr_e( 'Buscar', 'cidadedosims' ); ?>"><?php echo cds_icon( 'search', '', [ 'size' => 18 ] ); ?><span class="screen-reader-text"><?php esc_html_e( 'Buscar', 'cidadedosims' ); ?></span></button>
</form>
