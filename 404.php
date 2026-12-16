<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php get_header(); ?>

<div class="cds-content-area cds-404-area">
    <main class="cds-main" id="main" role="main">

        <section class="cds-404">
            <div class="cds-404-stage">
                <?php echo cds50_prisma( [ 'size' => 236, 'class' => 'cds-404-prisma' ] ); ?>
            </div>
            <h1 class="cds-404-code">404</h1>
            <h2 class="cds-404-title"><?php esc_html_e( 'Página não encontrada', 'cidadedosims' ); ?></h2>
            <p class="cds-404-text">
                <?php esc_html_e( 'A página que você procura pode ter sido movida, removida ou o link está incorreto. Tente buscar ou voltar ao início.', 'cidadedosims' ); ?>
            </p>

            <div class="cds-404-actions">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="cds-404-home">
                    <?php echo cds_icon( 'home', '', [ 'size' => 18 ] ); ?>
                    <?php esc_html_e( 'Voltar ao início', 'cidadedosims' ); ?>
                </a>
            </div>

            <div class="cds-404-search"><?php get_search_form(); ?></div>

            <?php
            $cats = get_categories( [ 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 8 ] );
            if ( $cats ) : ?>
                <div class="cds-404-cats">
                    <span class="cds-404-cats-label"><?php esc_html_e( 'Explore por categoria', 'cidadedosims' ); ?></span>
                    <div class="cds-cat-nav-track">
                        <?php foreach ( $cats as $cat ) : ?>
                            <a href="<?php echo esc_url( get_category_link( $cat ) ); ?>"
                               class="cds-cat-chip" style="--chip-color:<?php echo esc_attr( cds_cat_color( $cat->term_id ) ); ?>">
                                <span class="cds-cat-chip-dot" aria-hidden="true"></span>
                                <span><?php echo esc_html( $cat->name ); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

    </main>
</div>

<?php get_footer();
