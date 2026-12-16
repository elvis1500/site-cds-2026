<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php get_header(); ?>

<div class="cds-content-area">
    <main class="cds-main" id="main" role="main">

        <?php cds_archive_hero(); ?>

        <?php if ( have_posts() ) : ?>
            <div class="cds-posts-grid" id="cds-posts-grid">
                <?php while ( have_posts() ) : the_post(); ?>
                    <?php get_template_part( 'template-parts/content/post', 'card' ); ?>
                <?php endwhile; ?>
            </div>
            <div class="cds-pagination"><?php the_posts_pagination(); ?></div>
        <?php else : ?>
            <div class="cds-empty-state">
                <span class="cds-empty-icon" aria-hidden="true"><?php echo cds_icon( 'search_off', '', [ 'size' => 40 ] ); ?></span>
                <h2><?php esc_html_e( 'Nenhum resultado encontrado', 'cidadedosims' ); ?></h2>
                <p><?php esc_html_e( 'Não encontramos nada para sua busca. Tente outro termo ou explore as categorias abaixo.', 'cidadedosims' ); ?></p>
                <div class="cds-empty-search"><?php get_search_form(); ?></div>
                <?php
                $sug = get_categories( [ 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 6 ] );
                if ( $sug ) : ?>
                    <div class="cds-empty-cats">
                        <?php foreach ( $sug as $cat ) : ?>
                            <a href="<?php echo esc_url( get_category_link( $cat ) ); ?>"
                               class="cds-cat-chip" style="--chip-color:<?php echo esc_attr( cds_cat_color( $cat->term_id ) ); ?>">
                                <span class="cds-cat-chip-dot" aria-hidden="true"></span>
                                <span><?php echo esc_html( $cat->name ); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </main>
    <?php get_sidebar(); ?>
</div>

<?php get_footer();
