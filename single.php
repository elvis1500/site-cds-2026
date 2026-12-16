<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<?php get_header(); ?>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>

    <?php
    $cats      = get_the_category();
    $cat_color = $cats ? cds_cat_color( $cats[0]->term_id ) : 'var(--cds-color-primary)';
    $has_thumb = has_post_thumbnail();
    $image_layout = get_post_meta( get_the_ID(), '_cds34_featured_layout', true );
    if ( ! in_array( $image_layout, [ 'overlay', 'above', 'below', 'left', 'right', 'hidden' ], true ) ) {
        $image_layout = get_theme_mod( 'cds34_featured_layout', 'overlay' );
    }
    if ( ! in_array( $image_layout, [ 'overlay', 'above', 'below', 'left', 'right', 'hidden' ], true ) ) $image_layout = 'overlay';
    $image_fit = get_theme_mod( 'cds34_image_fit', 'cover' );
    if ( ! in_array( $image_fit, [ 'cover', 'contain' ], true ) ) $image_fit = 'cover';
    ?>

    <?php do_action( 'cds_ad_before_post' ); ?>

    <!-- Hero full-bleed com imagem + título sobreposto -->
    <div class="cds-article-hero cds34-featured-<?php echo esc_attr( $image_layout ); ?> cds34-fit-<?php echo esc_attr( $image_fit ); ?>" style="--cat-color:<?php echo esc_attr( $cat_color ); ?>">

        <?php if ( $has_thumb && $image_layout !== 'hidden' ) : ?>
            <div class="cds-article-hero-img">
                <?php the_post_thumbnail( 'cds-hero', [
                    'loading'       => 'eager',
                    'decoding'      => 'sync',
                    'fetchpriority' => 'high',
                    'sizes'         => '(max-width: 767px) 100vw, 1240px',
                    'alt'           => get_the_title(),
                ] ); ?>
            </div>
        <?php endif; ?>

        <div class="cds-article-hero-overlay">
            <div class="cds-article-hero-content">

                <?php cds_breadcrumb(); ?>

                <?php if ( $cats ) : ?>
                    <a href="<?php echo esc_url( get_category_link( $cats[0] ) ); ?>"
                       class="cds-hero-cat"
                       style="background:<?php echo esc_attr( $cat_color ); ?>">
                        <?php echo cds_icon( 'label', '', [ 'size' => 12 ] ); ?>
                        <?php echo esc_html( $cats[0]->name ); ?>
                    </a>
                <?php endif; ?>

                <h1 class="cds-single-title"><?php the_title(); ?></h1>

                <div class="cds-single-meta">
                    <?php $avatar = get_avatar( get_the_author_meta( 'email' ), 30, '', '', [ 'loading' => 'eager' ] ); if ( $avatar ) echo $avatar; ?>
                    <a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>">
                        <?php echo esc_html( get_the_author() ); ?>
                    </a>
                    <span class="cds-meta-sep">·</span>
                    <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
                        <?php echo esc_html( get_the_date() ); ?>
                    </time>
                    <?php if ( cds_show_reading_time() ) : ?>
                    <span class="cds-meta-sep">·</span>
                    <span class="cds-reading-time">
                        <?php echo cds_icon( 'schedule', '', [ 'size' => 14 ] ); ?>
                        <?php echo esc_html( cds_reading_time( get_the_ID() ) ); ?>
                    </span>
                    <?php endif; ?>
                    <span class="cds-meta-sep">·</span>
                    <span>
                        <?php echo cds_icon( 'visibility', '', [ 'size' => 14 ] ); ?>
                        <span id="cds-view-count"><?php echo esc_html( number_format_i18n( (int) get_post_meta( get_the_ID(), 'cds_views', true ) ) ); ?></span>
                    </span>
                </div>

            </div>
        </div>
    </div>
    <!-- /Hero -->

    <!-- Nav de categorias — exibida apenas no post único -->

    <div class="cds-content-area">
        <main class="cds-main" id="main" role="main">

            <article id="post-<?php the_ID(); ?>" <?php post_class(); ?> style="--cat-color:<?php echo esc_attr( $cat_color ); ?>">

                <?php cds_cat_nav(); // 5.2.8: chips na mesma coluna da notícia ?>

                <?php if ( function_exists( 'cds_ouvir_render' ) ) cds_ouvir_render(); // 5.1.18: Ouvir + player logo após o título ?>

                <?php do_action( 'cds_ad_after_title' ); ?>

                <?php
                // Índice do artigo — configurável via Customizer (Conteúdo do Post).
                // v5.6.4 (Zero-CLS): conta headings no PHP antes da pintura inicial para nunca
                // injetar/empurrar o conteúdo após o carregamento no celular.
                if ( get_theme_mod( 'cds_toc_enabled', true ) ) :
                    $toc_title       = get_theme_mod( 'cds_toc_title', __( 'Neste artigo', 'cidadedosims' ) );
                    $toc_min         = max( 2, absint( get_theme_mod( 'cds_toc_min', 3 ) ) );
                    $toc_numbered    = get_theme_mod( 'cds_toc_numbered', true );
                    $toc_collapsible = get_theme_mod( 'cds_toc_collapsible', true );
                    $raw_post_body   = (string) get_post_field( 'post_content', get_the_ID() );
                    $toc_h_count     = (int) preg_match_all( '/<h[23]\b/i', $raw_post_body );
                    if ( $toc_h_count >= $toc_min ) :
                        $toc_classes = 'cds-toc-wrap' . ( $toc_collapsible ? '' : ' cds-hidden' );
                        if ( $toc_numbered )    $toc_classes .= ' cds-toc-numbered';
                        if ( $toc_collapsible ) $toc_classes .= ' cds-toc-collapsible cds-toc-closed';
                ?>
                <div class="<?php echo esc_attr( $toc_classes ); ?>" data-toc-min="<?php echo esc_attr( $toc_min ); ?>">
                    <?php if ( $toc_collapsible ) : ?>
                        <button type="button" class="cds-toc-title" id="cds-toc-heading" aria-expanded="false" aria-label="<?php esc_attr_e( 'Expandir índice do artigo', 'cidadedosims' ); ?>" aria-controls="cds-toc">
                            <span class="cds-toc-title-label">
                                <?php echo cds_icon( 'format_list_bulleted', '', [ 'size' => 16 ] ); ?>
                                <?php echo esc_html( $toc_title ); ?>
                                <span class="cds-toc-count"><?php echo esc_html( $toc_h_count . ( 1 === $toc_h_count ? ' tópico' : ' tópicos' ) ); ?></span>
                            </span>
                            <span class="cds-toc-chevron" aria-hidden="true"><?php echo cds_icon( 'expand_more', '', [ 'size' => 20 ] ); ?></span>
                        </button>
                    <?php else : ?>
                        <h2 id="cds-toc-heading" class="cds-toc-title">
                            <span class="cds-toc-title-label">
                                <?php echo cds_icon( 'format_list_bulleted', '', [ 'size' => 16 ] ); ?>
                                <?php echo esc_html( $toc_title ); ?>
                                <span class="cds-toc-count"><?php echo esc_html( $toc_h_count . ( 1 === $toc_h_count ? ' tópico' : ' tópicos' ) ); ?></span>
                            </span>
                        </h2>
                    <?php endif; ?>
                    <div class="cds-toc-progress" aria-hidden="true"><span></span></div>
                    <nav id="cds-toc" aria-labelledby="cds-toc-heading"<?php echo $toc_collapsible ? ' aria-hidden="true" inert' : ''; ?>></nav>
                </div>
                <?php endif; endif; ?>

                <?php do_action( 'cds_ad_before_content' ); ?>

                <?php cds_share_buttons( 'before_content' ); ?>

                <?php if ( class_exists( 'CDS_Theme_Achadinhos' ) ) CDS_Theme_Achadinhos::render_singular( 'before_content', get_the_ID() ); ?>
                <div class="cds-single-content">
                    <?php the_content(); ?>
                    <?php
                    wp_link_pages( [
                        'before' => '<div class="cds-pagination" style="margin-top:20px">',
                        'after'  => '</div>',
                    ] );
                    ?>
                </div>

                <?php if ( class_exists( 'CDS_Theme_Achadinhos' ) ) CDS_Theme_Achadinhos::render_singular( 'after_content', get_the_ID() ); ?>
                <?php cds_share_buttons( 'after_content' ); ?>

                <?php do_action( 'cds_ad_after_content' ); ?>
                <?php do_action( 'cds_agenda_slot_single_after_content' ); ?>

                <!-- Tags -->
                <?php $tags = get_the_tags(); if ( $tags ) : ?>
                    <div class="cds-article-tags" aria-label="<?php esc_attr_e( 'Tags', 'cidadedosims' ); ?>">
                        <?php echo cds_icon( 'sell', '', [ 'size' => 15 ] ); ?>
                        <?php foreach ( $tags as $tag ) : ?>
                            <a href="<?php echo esc_url( get_tag_link( $tag ) ); ?>" class="cds-tag">
                                <?php echo esc_html( $tag->name ); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php cds_share_buttons( 'after_tags' ); ?>

                <!-- Autor -->
                <div class="cds-author-box">
                    <?php echo get_avatar( get_the_author_meta( 'email' ), 76, '', '', [ 'loading' => 'lazy' ] ); ?>
                    <div>
                        <h4><?php echo esc_html( get_the_author() ); ?></h4>
                        <p><?php echo esc_html( get_the_author_meta( 'description' ) ?: __( 'Redator do CidadeDosims.', 'cidadedosims' ) ); ?></p>
                        <a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>" class="cds-read-more">
                            <?php esc_html_e( 'Ver todos os posts', 'cidadedosims' ); ?>
                            <?php echo cds_icon( 'arrow_forward', '', [ 'size' => 15 ] ); ?>
                        </a>
                    </div>
                </div>

            </article>

            <!-- Comentários — exibidos apenas se ativados no Customizer -->
            <?php
            if ( cds_comments_enabled() && ( comments_open() || get_comments_number() ) ) {
                comments_template();
            }
            ?>

            <!-- Posts relacionados — "Veja Também" configurável -->
            <?php
            if ( get_theme_mod( 'cds_related_enabled', true ) ) :
                $related_count = max( 2, absint( get_theme_mod( 'cds_related_count', 4 ) ) );
                $related_title = get_theme_mod( 'cds_related_title', __( 'Veja Também', 'cidadedosims' ) );
                $related = cds_get_related_posts( get_the_ID(), $related_count );
                if ( $related->have_posts() ) : ?>
                    <section class="cds-related" aria-label="<?php echo esc_attr( $related_title ); ?>">
                        <div class="cds-section-head">
                            <h2 class="cds-section-title">
                                <?php echo cds_icon( 'auto_awesome', '', [ 'size' => 18 ] ); ?>
                                <?php echo esc_html( $related_title ); ?>
                            </h2>
                        </div>
                        <div class="cds-posts-grid">
                            <?php while ( $related->have_posts() ) : $related->the_post(); ?>
                                <?php get_template_part( 'template-parts/content/post', 'card' ); ?>
                            <?php endwhile; wp_reset_postdata(); ?>
                        </div>
                    </section>
                <?php endif;
            endif; ?>

            <?php if ( class_exists( 'CDS_Reserva_INK' ) ) { CDS_Reserva_INK::render_site_position( 'after_post' ); } ?>

        </main>

        <?php get_sidebar( 'single' ); ?>

    </div>

<?php endwhile; endif; ?>

<?php get_footer();
