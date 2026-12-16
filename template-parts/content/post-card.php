<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php
/**
 * Template part: card de post (grade)
 * Card inteiro clicável via stretched link. Sem botão "Saiba mais".
 */
$cats      = get_the_category();
$cat_color = $cats ? cds_cat_color( $cats[0]->term_id ) : 'var(--cds-color-primary)';
$rd_time   = cds_reading_time( get_the_ID() );
$avatar    = get_avatar( get_the_author_meta( 'email' ), 22, '', '', [ 'loading' => 'lazy' ] );
?>
<article id="post-<?php the_ID(); ?>"
         <?php post_class( 'cds-post-card' ); ?>
         style="--cat-color:<?php echo esc_attr( $cat_color ); ?>"
         aria-label="<?php echo esc_attr( get_the_title() ); ?>">

    <!-- Stretched link — card inteiro clicável -->
    <a href="<?php the_permalink(); ?>" class="cds-card-main-link" tabindex="-1" aria-hidden="true"></a>

    <!-- Thumbnail -->
    <div class="cds-post-card-thumb">
        <?php if ( has_post_thumbnail() ) : ?>
            <?php the_post_thumbnail( 'cds-card', [
                'class'   => 'cds-lqip',
                'alt'     => get_the_title(),
                'loading' => 'lazy',
                'decoding'=> 'async',
            ] ); ?>
        <?php else : ?>
            <?php // v5.0.1: capa reserva desenhada (mesma linguagem visual do tema) no lugar do ícone solto. ?>
            <img class="cds-placeholder-img" src="<?php echo esc_url( apply_filters( 'cds_placeholder_image', get_template_directory_uri() . '/assets/images/cds-placeholder.jpg' ) ); ?>" alt="" width="1280" height="720" loading="lazy" decoding="async">
        <?php endif; ?>

        <?php if ( $cats && get_theme_mod( 'cds32_show_post_category', true ) ) : ?>
            <a href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>"
               class="cds-cat-badge"
               rel="category">
                <?php echo esc_html( $cats[0]->name ); ?>
            </a>
        <?php endif; ?>
    </div>

    <!-- Corpo -->
    <div class="cds-post-card-body">

        <h2 class="cds-post-card-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h2>

        <?php if ( get_theme_mod( 'cds32_show_excerpt', false ) ) : ?>
          <p class="cds32-post-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 22, '…' ) ); ?></p>
        <?php endif; ?>
        <?php if ( get_theme_mod( 'cds32_show_post_meta', true ) ) : ?>
        <div class="cds-post-card-meta">
            <?php if ( $avatar ) echo $avatar; ?>
            <a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>">
                <?php echo esc_html( get_the_author() ); ?>
            </a>
            <span class="cds-meta-sep">·</span>
            <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                <?php echo esc_html( get_the_date( 'j M' ) ); ?>
            </time>
            <?php if ( $rd_time ) : ?>
            <span class="cds-meta-sep">·</span>
            <?php echo cds_icon( 'schedule', '', [ 'size' => 12 ] ); ?>
            <?php echo esc_html( $rd_time ); ?>
            <?php endif; ?>
        </div>

        <?php endif; ?>
        <?php
        $tags = get_the_tags();
        if ( $tags && get_theme_mod( 'cds32_show_post_tags', true ) ) :
            $tag = $tags[0];
            printf(
                '<div class="cds-post-card-tags"><a href="%s" class="cds-tag">%s</a></div>',
                esc_url( get_tag_link( $tag ) ),
                esc_html( $tag->name )
            );
        endif;
        ?>

    </div>

</article>
