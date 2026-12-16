<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php get_header(); ?>

<?php
$is_home_first = is_home() && ! is_paged();
// Banner ativo controla se mostramos o hero sticky alternativo.
$banner_ativo = $is_home_first && get_theme_mod( 'cds_banner_enabled', true );

// Slots de largura total logo abaixo do banner rotativo (v5.6.0)
if ( $is_home_first ) {
    if ( function_exists( 'cds_render_home_duo' ) ) {
        cds_render_home_duo( 'after_hero' );
    }
    if ( class_exists( 'CDS_Reserva_INK' ) ) {
        CDS_Reserva_INK::render_site_position( 'after_hero' );
    }
}
?>

<div class="cds-content-area">
    <main class="cds-main" id="main" role="main">

        <?php if ( ! is_home() ) : ?>
            <?php cds_breadcrumb(); ?>
        <?php endif; ?>

        <?php
        // Hero com post fixo (sticky) — só na home sem banner ativo
        if ( $is_home_first && ! $banner_ativo ) :
            $sticky = get_option( 'sticky_posts', [] );
            if ( ! empty( $sticky ) ) {
                $hero_query = new WP_Query( [
                    'posts_per_page'      => 1,
                    'post__in'            => $sticky,
                    'ignore_sticky_posts' => 0,
                    'no_found_rows'       => true,
                ] );
            } else {
                $hero_query = new WP_Query( [ 'posts_per_page' => 1, 'no_found_rows' => true ] );
            }
            if ( ! $hero_query->have_posts() ) {
                $hero_query = new WP_Query( [ 'posts_per_page' => 1, 'no_found_rows' => true ] );
            }
            if ( $hero_query->have_posts() && has_post_thumbnail( $hero_query->posts[0]->ID ) ) :
                $hero_query->the_post(); ?>
                <article class="cds-hero" aria-label="<?php esc_attr_e( 'Destaque', 'cidadedosims' ); ?>">
                    <div class="cds-hero-slide">
                        <a href="<?php the_permalink(); ?>">
                            <?php the_post_thumbnail( 'cds-hero', [ 'loading' => 'eager', 'alt' => get_the_title() ] ); ?>
                        </a>
                        <div class="cds-hero-overlay">
                            <?php $cats = get_the_category(); if ( $cats ) : ?>
                                <a class="cds-hero-cat" href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>">
                                    <?php echo esc_html( $cats[0]->name ); ?>
                                </a>
                            <?php endif; ?>
                            <h2 class="cds-hero-title">
                                <a href="<?php the_permalink(); ?>" style="color:inherit;"><?php the_title(); ?></a>
                            </h2>
                            <div class="cds-hero-meta">
                                <span><?php echo esc_html( get_the_author() ); ?></span>
                                <span>·</span>
                                <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
                                <?php if ( cds_show_reading_time() ) : ?>
                                <span>·</span>
                                <span><?php echo esc_html( cds_reading_time( get_the_ID() ) ); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endif;
            wp_reset_postdata();
        endif;
        ?>

        <?php if ( is_category() || is_tag() || is_archive() || is_search() ) : ?>
            <?php cds_archive_hero(); ?>
        <?php endif; ?>

        <?php if ( $is_home_first && function_exists( 'cds_render_home_duo' ) ) : ?>
            <?php cds_render_home_duo( 'before_news' ); ?>
        <?php endif; ?>

        <?php if ( $is_home_first && class_exists( 'CDS_Reserva_INK' ) ) : ?>
            <?php CDS_Reserva_INK::render_home_position( 'before_news' ); ?>
        <?php endif; ?>

        <?php if ( $is_home_first && class_exists( 'CDS_Theme_Achadinhos' ) ) CDS_Theme_Achadinhos::render_home( 'before_news' ); ?>

        <?php if ( $is_home_first ) do_action( 'cds_agenda_slot_home_before_news' ); ?>

        <?php if ( $is_home_first && function_exists( 'cds_render_editorial_sections' ) ) { cds_render_editorial_sections( 'before_news' ); } ?>

        <?php do_action( 'cds_ad_before_grid' ); ?>

        <?php if ( have_posts() ) : ?>

            <?php if ( $is_home_first ) :
                $cds_news_icon = (string) get_theme_mod( 'cds_home_news_icon', 'newspaper' );
                $cds_news_sub  = trim( (string) get_theme_mod( 'cds_home_news_subtitle', '' ) );
                $cds_news_acc  = sanitize_hex_color( (string) get_theme_mod( 'cds_home_news_accent', '' ) );
            ?>
                <!-- Cabeçalho de seção -->
                <div class="cds-section-head cds-news-section-head"<?php echo $cds_news_acc ? ' style="--cds-news-accent:' . esc_attr( $cds_news_acc ) . ';"' : ''; ?>>
                    <h2 class="cds-section-title">
                        <?php if ( $cds_news_icon && 'none' !== $cds_news_icon && function_exists( 'cds_editorial_icon_svg' ) ) : ?>
                            <span class="cds-sec-ico-badge" aria-hidden="true"><?php echo cds_editorial_icon_svg( $cds_news_icon, 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                        <?php endif; ?>
                        <span class="cds-home-news-title-txt"><?php echo esc_html( cds50_home_news_title() ); ?></span>
                    </h2>
                    <?php if ( '' !== $cds_news_sub ) : ?>
                        <p class="cds-section-subtitle cds-home-news-subtitle-txt"><?php echo esc_html( $cds_news_sub ); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php
            // Na home (página 1), o primeiro post ganha tratamento editorial de destaque (personalizável: split | overlay | magazine | none).
            $feat_style    = (string) get_theme_mod( 'cds_featured_card_style', 'split' );
            $feature_first = $is_home_first
                && get_theme_mod( 'cds32_post_layout', 'editorial' ) === 'editorial'
                && 'none' !== $feat_style;
            $i = 0;
            ?>
            <div class="cds-posts-grid<?php echo $feature_first ? ' cds-grid-featured' : ''; ?>" id="cds-posts-grid">
                <?php
                while ( have_posts() ) : the_post();
                    if ( $feature_first && $i === 0 ) {
                        get_template_part( 'template-parts/content/post', 'featured' );
                    } else {
                        get_template_part( 'template-parts/content/post', 'card' );
                    }
                    $i++;
                endwhile;
                ?>
            </div>
        <?php else : ?>
            <div class="cds-notice info">
                <p><?php esc_html_e( 'Nenhum post encontrado.', 'cidadedosims' ); ?></p>
            </div>
        <?php endif; ?>

        <?php if ( $is_home_first && function_exists( 'cds_render_home_duo' ) ) : ?>
            <?php cds_render_home_duo( 'after_news' ); ?>
        <?php endif; ?>

        <?php if ( $is_home_first && class_exists( 'CDS_Reserva_INK' ) ) : ?>
            <?php CDS_Reserva_INK::render_home_position( 'after_news' ); ?>
        <?php endif; ?>

        <?php if ( $is_home_first && class_exists( 'CDS_Theme_Achadinhos' ) ) CDS_Theme_Achadinhos::render_home( 'after_news' ); ?>

        <?php if ( $is_home_first ) do_action( 'cds_agenda_slot_home_after_news' ); ?>

        <?php do_action( 'cds_ad_mid_grid' ); ?>

        <?php
        wp_reset_postdata();
        global $wp_query;
        $cds_max_pages = max( 1, (int) $wp_query->max_num_pages );
        if ( $cds_max_pages > 1 ) : ?>
            <div class="cds-load-more-wrap">
                <button type="button"
                    class="cds-load-more-btn"
                    id="cds-load-more"
                    data-page="2"
                    data-max="<?php echo esc_attr( (string) $cds_max_pages ); ?>"
                    data-cat="<?php echo esc_attr( is_category() ? (string) get_queried_object_id() : '' ); ?>"
                    data-tag="<?php echo esc_attr( is_tag() ? (string) get_queried_object()->slug : '' ); ?>"
                    data-search="<?php echo esc_attr( is_search() ? get_search_query( false ) : '' ); ?>"
                    data-author="<?php echo esc_attr( is_author() ? (string) get_queried_object_id() : '' ); ?>"
                    data-home="<?php echo ( is_home() || is_front_page() ) ? '1' : ''; ?>"
                    data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
                    data-rest-url="<?php echo esc_url( rest_url( 'cds/v1/load-more' ) ); ?>">
                    <span class="cds-lm-ico" aria-hidden="true"><?php echo cds_icon( 'expand_more', '', [ 'size' => 18 ] ); ?></span>
                    <span class="cds-lm-txt"><?php esc_html_e( 'Carregar Mais Notícias', 'cidadedosims' ); ?></span>
                </button>
            </div>
        <?php endif; ?>

        <?php if ( $is_home_first && function_exists( 'cds_render_editorial_sections' ) ) { cds_render_editorial_sections( 'after_news' ); } ?>

        <?php if ( $is_home_first && class_exists( 'CDS_Reserva_INK' ) ) : ?>
            <?php CDS_Reserva_INK::render_home_position( 'before_community' ); ?>
        <?php endif; ?>

        <?php if ( $is_home_first && class_exists( 'CDS_Theme_Achadinhos' ) ) CDS_Theme_Achadinhos::render_home( 'before_community' ); ?>

        <?php if ( $is_home_first ) : ?>
            <?php cds_community_cta(); ?>
        <?php endif; ?>

    </main>

    <?php get_sidebar(); ?>

</div>

<?php get_footer();
