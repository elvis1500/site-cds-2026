<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php get_header(); ?>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>

    <?php $has_thumb = has_post_thumbnail(); ?>

    <!-- Hero da página -->
    <div class="cds-page-hero<?php echo $has_thumb ? ' has-thumb' : ''; ?>">
        <?php if ( $has_thumb ) : ?>
            <div class="cds-page-hero-img">
                <?php the_post_thumbnail( 'cds-hero', [ 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => get_the_title() ] ); ?>
            </div>
        <?php endif; ?>
        <div class="cds-page-hero-overlay">
            <div class="cds-container">
                <?php cds_breadcrumb(); ?>
                <h1 class="cds-page-title"><?php the_title(); ?></h1>
            </div>
        </div>
    </div>

    <div class="cds-content-area">
        <main class="cds-main" id="main" role="main">
            <article id="post-<?php the_ID(); ?>" <?php post_class( 'cds-page-article' ); ?>>
                <?php if ( class_exists( 'CDS_Theme_Achadinhos' ) ) CDS_Theme_Achadinhos::render_singular( 'before_content', get_the_ID() ); ?>
                <div class="cds-single-content">
                    <?php the_content(); ?>
                    <?php wp_link_pages( [
                        'before' => '<div class="cds-pagination" style="margin-top:20px">',
                        'after'  => '</div>',
                    ] ); ?>
                </div>
                <?php if ( class_exists( 'CDS_Theme_Achadinhos' ) ) CDS_Theme_Achadinhos::render_singular( 'after_content', get_the_ID() ); ?>
            </article>
        </main>
        <?php get_sidebar(); ?>
    </div>

<?php endwhile; endif; ?>

<?php get_footer();
