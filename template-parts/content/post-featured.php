<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php
/**
 * Template part: card de destaque editorial (primeiro post da home)
 * Ocupa toda a largura da grade — layout lado a lado imagem + texto.
 */
$cats       = get_the_category();
$cat_color  = $cats ? cds_cat_color( $cats[0]->term_id ) : 'var(--cds-color-primary)';
$rd_time    = cds_reading_time( get_the_ID() );
$avatar     = get_avatar( get_the_author_meta( 'email' ), 26, '', '', [ 'loading' => 'lazy' ] );
$feat_style = (string) get_theme_mod( 'cds_featured_card_style', 'split' );
if ( ! in_array( $feat_style, [ 'split', 'overlay', 'magazine' ], true ) ) {
    $feat_style = 'split';
}
$feat_label = trim( (string) get_theme_mod( 'cds_featured_card_label', '' ) ) ?: __( 'Destaque', 'cidadedosims' );
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'cds-post-featured cds-feat-style-' . $feat_style ); ?>
         style="--cat-color:<?php echo esc_attr( $cat_color ); ?>"
         aria-label="<?php echo esc_attr( get_the_title() ); ?>">

    <!-- Stretched link — card inteiro clicável -->
    <a href="<?php the_permalink(); ?>" class="cds-feat-anchor" tabindex="-1" aria-hidden="true"></a>

    <!-- Imagem -->
    <?php if ( has_post_thumbnail() ) : ?>
        <div class="cds-feat-img">
            <?php the_post_thumbnail( 'cds-hero', [
                'loading'  => 'eager',
                'decoding' => 'sync',
                'fetchpriority' => 'high',
                'alt'      => get_the_title(),
            ] ); ?>
        </div>
    <?php else : ?>
        <div class="cds-feat-img">
            <img class="cds-placeholder-img" src="<?php echo esc_url( apply_filters( 'cds_placeholder_image', get_template_directory_uri() . '/assets/images/cds-placeholder.jpg' ) ); ?>" alt="" width="1280" height="720" decoding="async">
        </div>
    <?php endif; ?>

    <!-- Corpo editorial -->
    <div class="cds-feat-body">

        <span class="cds-feat-label"><?php echo esc_html( $feat_label ); ?></span>

        <?php if ( $cats ) : ?>
            <div class="cds-feat-cats">
                <?php foreach ( array_slice( $cats, 0, 3 ) as $cat ) :
                    $c = cds_cat_color( $cat->term_id ); ?>
                    <a href="<?php echo esc_url( get_category_link( $cat ) ); ?>"
                       class="cds-feat-cat-badge"
                       style="background:<?php echo esc_attr($c); ?>"
                       rel="category">
                        <?php echo esc_html( $cat->name ); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="cds-feat-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h2>

        <p class="cds-feat-excerpt">
            <?php echo esc_html( wp_trim_words( get_the_excerpt(), 28, '…' ) ); ?>
        </p>

        <div class="cds-feat-meta">
            <?php if ( $avatar ) echo $avatar; ?>
            <a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>">
                <?php echo esc_html( get_the_author() ); ?>
            </a>
            <span class="cds-feat-meta-sep">·</span>
            <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                <?php echo esc_html( get_the_date() ); ?>
            </time>
            <?php if ( $rd_time ) : ?>
            <span class="cds-feat-meta-sep">·</span>
            <?php echo cds_icon( 'schedule', '', [ 'size' => 13 ] ); ?>
            <?php echo esc_html( $rd_time ); ?>
            <?php endif; ?>
        </div>

    </div>

</article>
