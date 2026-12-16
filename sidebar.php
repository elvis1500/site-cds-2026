<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php
/**
 * Sidebar renderer.
 *
 * Keeps configured widget areas intact, but avoids treating an area full of
 * empty widget wrappers as usable content. This is especially important for
 * single posts, where an empty "Sidebar Post Individual" must not block the
 * populated primary sidebar or the safe built-in fallback.
 */
$sidebar_id = is_singular( 'post' ) ? 'sidebar-single' : 'sidebar-main';

/**
 * Decide whether captured widget markup contains something a visitor can see.
 * Empty widget wrappers, whitespace, comments and script/style-only output do
 * not count as visible sidebar content.
 */
$cds_sidebar_has_visible_content = static function ( string $html ): bool {
    if ( trim( $html ) === '' ) {
        return false;
    }

    $probe = preg_replace( '#<(script|style|noscript)\b[^>]*>.*?</\1>#is', '', $html );
    $probe = preg_replace( '#<!--.*?-->#s', '', (string) $probe );

    // Remove empty widget wrappers, including nested empty wrappers.
    $empty_widget_pattern = '#<([a-z][a-z0-9]*)\b(?=[^>]*\bclass\s*=\s*(["\'])[^"\']*\bwidget\b[^"\']*\2)[^>]*>\s*</\1>#is';
    do {
        $before = $probe;
        $probe  = preg_replace( $empty_widget_pattern, '', (string) $probe );
    } while ( $before !== $probe );

    $plain = html_entity_decode(
        strip_tags( (string) $probe ),
        ENT_QUOTES | ENT_HTML5,
        get_bloginfo( 'charset' ) ?: 'UTF-8'
    );
    $plain = preg_replace( '/[\s\x{00A0}]+/u', '', (string) $plain );

    // Image-, media-, form- and navigation-based widgets can be meaningful
    // even when they contain little or no plain text.
    $has_visual_or_interactive_content = (bool) preg_match(
        '#<(img|picture|iframe|video|audio|svg|canvas|form|input|button|table|ul|ol|nav|object|embed)\b#i',
        (string) $probe
    );

    $has_link = (bool) preg_match( '#<a\b[^>]*\bhref\s*=#i', (string) $probe );

    return $plain !== '' || $has_visual_or_interactive_content || $has_link;
};

/** Capture a configured widget area without changing its saved assignments. */
$cds_render_sidebar_area = static function ( string $area_id ) use ( $cds_sidebar_has_visible_content ): string {
    if ( ! is_active_sidebar( $area_id ) ) {
        return '';
    }

    ob_start();
    dynamic_sidebar( $area_id );
    $html = (string) ob_get_clean();

    return $cds_sidebar_has_visible_content( $html ) ? $html : '';
};

$sidebar_output = $cds_render_sidebar_area( $sidebar_id );

// A post-specific area may be empty or contain only empty widgets. In that
// case, reuse the primary sidebar rather than leaving the post without one.
if ( $sidebar_output === '' && $sidebar_id !== 'sidebar-main' ) {
    $sidebar_output = $cds_render_sidebar_area( 'sidebar-main' );
}

if ( $sidebar_output === '' ) {
    // Safe fallback: use the built-in popular/recent widgets only when neither
    // configured area produced visible content. No saved widget is deleted.
    $widget_args = [
        'before_widget' => '<div class="widget cds-sidebar-fallback-widget">',
        'after_widget'  => '</div>',
        'before_title'  => '<h3 class="widget-title cds-section-title">',
        'after_title'   => '</h3>',
    ];

    $render_builtin_widget = static function ( string $class_name, array $instance, array $args ) use ( $cds_sidebar_has_visible_content ): string {
        if ( ! class_exists( $class_name ) ) {
            return '';
        }

        ob_start();
        the_widget( $class_name, $instance, $args );
        $html = (string) ob_get_clean();

        return $cds_sidebar_has_visible_content( $html ) ? $html : '';
    };

    $popular_output = $render_builtin_widget(
        'CDS_Popular_Posts_Widget',
        [ 'title' => __( 'Notícias Mais Acessadas', 'cidadedosims' ), 'limit' => 5, 'months' => 4 ],
        $widget_args
    );

    // The popular widget can print its heading even when its query is empty.
    // Require at least one rendered post before preferring it over recents.
    $has_popular_items = (bool) preg_match( '#class=["\'][^"\']*\bcds-mini-post\b#i', $popular_output );
    if ( $has_popular_items ) {
        $sidebar_output = $popular_output;
    } else {
        $recent_output = $render_builtin_widget(
            'CDS_Recent_Posts_Widget',
            [ 'title' => __( 'Mais Notícias', 'cidadedosims' ), 'limit' => 5, 'cat' => 0 ],
            $widget_args
        );
        $has_recent_items = (bool) preg_match( '#class=["\'][^"\']*\bcds-mini-post\b#i', $recent_output );
        $sidebar_output = $has_recent_items ? $recent_output : $popular_output;
    }

    // Optional integrations are appended only when they return visible output.
    $sidebar_output .= $render_builtin_widget( 'CDS_Discord_Widget', [], $widget_args );
}

$sidebar_pos = function_exists( 'cds_effective_sidebar_position' )
    ? cds_effective_sidebar_position()
    : get_theme_mod( 'cds32_sidebar_position', 'right' );
if ( $sidebar_pos === 'none' ) {
    return;
}
if ( $sidebar_pos === 'sections' ) :
    $sec_title = trim( (string) get_theme_mod( 'cds_widgets_section_title', '' ) );
?>
<section class="cds-sidebar cds-widgets-sections" role="region" aria-label="<?php esc_attr_e( 'Seções do site', 'cidadedosims' ); ?>">
    <?php if ( $sec_title !== '' ) : ?>
        <div class="cds-section-head cds-widgets-sections-head">
            <h2 class="cds-section-title">
                <?php if ( function_exists( 'cds_icon' ) ) echo cds_icon( 'layers', '', [ 'size' => 18 ] ); ?>
                <span><?php echo esc_html( $sec_title ); ?></span>
            </h2>
        </div>
    <?php endif; ?>
    <div class="cds-widgets-sections-grid">
        <?php do_action( 'cds_agenda_slot_sidebar_top' ); ?>
        <?php echo $sidebar_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted theme/widget HTML captured from WordPress widgets. ?>
        <?php do_action( 'cds_agenda_slot_sidebar_bottom' ); ?>
    </div>
</section>
<?php else : ?>
<aside class="cds-sidebar" role="complementary" aria-label="<?php esc_attr_e( 'Barra lateral', 'cidadedosims' ); ?>">
    <?php do_action( 'cds_agenda_slot_sidebar_top' ); ?>
    <?php echo $sidebar_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted theme/widget HTML captured from WordPress widgets. ?>
    <?php do_action( 'cds_agenda_slot_sidebar_bottom' ); ?>
</aside>
<?php endif; ?>
