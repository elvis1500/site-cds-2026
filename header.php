<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#05082b">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<!-- Skip link — primeiro elemento focável da página (a11y) -->
<a href="#content" class="screen-reader-text"><?php esc_html_e( 'Pular para o conteúdo', 'cidadedosims' ); ?></a>

<?php if ( is_singular( 'post' ) ) : ?>
<div id="cds-reading-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="<?php esc_attr_e( 'Progresso de leitura', 'cidadedosims' ); ?>"></div>
<?php endif; ?>

<div class="cds-site-wrapper">

    <?php if ( get_theme_mod( 'cds_topbar_enabled', true ) ) : ?>
        <?php // role="marquee" não existe na especificação ARIA — foi removido. ?>
        <div class="cds-topbar">
            <div class="cds-container" style="display:flex;align-items:center;">
                <span class="cds-topbar-label"><?php echo esc_html( get_theme_mod( 'cds_topbar_label', 'Breaking' ) ); ?></span>
                <div class="cds-topbar-ticker">
                    <span class="cds-ticker-inner">
                    <?php
                    $custom_text = get_theme_mod( 'cds_topbar_text', '' );
                    if ( $custom_text ) {
                        echo wp_kses_post( $custom_text );
                    } else {
                        $recent = cds_get_topbar_posts();
                        /*
                         * A segunda cópia existe só para o efeito de rolagem
                         * infinita. Marcá-la aria-hidden impede que o leitor de
                         * tela anuncie cada manchete duas vezes, e tabindex="-1"
                         * a tira da ordem de tabulação.
                         */
                        foreach ( [ false, true ] as $is_duplicate ) {
                            foreach ( $recent as $p ) {
                                printf(
                                    '<a href="%s"%s>%s</a>',
                                    esc_url( get_permalink( $p ) ),
                                    $is_duplicate ? ' aria-hidden="true" tabindex="-1"' : '',
                                    esc_html( $p->post_title )
                                );
                            }
                        }
                    }
                    ?>
                    </span>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===== HEADER ORIGINAL v4.2+ ===== -->
    <header class="cds-header" role="banner" id="cds-header">
        <div class="cds-container">
            <div class="cds-header-inner">

                <!-- LOGO / NOME DO SITE -->
                <div class="cds-logo">
                    <?php
                    if ( function_exists( 'cds_render_brand_logos' ) && ( $cds_lk = cds_render_brand_logos( 'header' ) ) ) {
                        echo $cds_lk; // 5.3.5: dois logotipos separados no cabeçalho (montado com esc_*)
                    } elseif ( has_custom_logo() ) {
                        the_custom_logo();
                    } else {
                        echo '<a href="' . esc_url( home_url( '/' ) ) . '" class="cds-logo-text" rel="home">'
                           . esc_html( get_bloginfo( 'name' ) )
                           . '</a>';
                    }
                    ?>
                </div>

                <!-- NAVEGAÇÃO PRINCIPAL -->
                <nav class="cds-nav-primary" id="cds-primary-nav" role="navigation"
                     aria-label="<?php esc_attr_e( 'Menu principal', 'cidadedosims' ); ?>">
                    <div class="cds-drawer-header">
                        <div class="cds-drawer-id">
                            <span class="cds-drawer-brand"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
                            <?php $cds_dr_tag = get_bloginfo( 'description' ); if ( $cds_dr_tag ) : ?>
                                <span class="cds-drawer-tagline"><?php echo esc_html( wp_trim_words( $cds_dr_tag, 7, '…' ) ); ?></span>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="cds-drawer-close" aria-label="<?php esc_attr_e( 'Fechar menu', 'cidadedosims' ); ?>">
                            <?php echo cds_icon( 'close', '', [ 'size' => 18 ] ); ?>
                        </button>
                    </div>
                    <?php if ( get_theme_mod( 'elv_header_51_mobile_search', true ) ) : ?>
                    <div class="cds-drawer-search">
                        <?php get_search_form(); ?>
                    </div>
                    <?php endif; ?>
                    <?php
                    wp_nav_menu( [
                        'theme_location' => 'primary',
                        'container'      => false,
                        'fallback_cb'    => false,
                        'depth'          => 2,
                    ] );
                    ?>
                    <?php
                    if ( get_theme_mod( 'elv_header_51_mobile_cta', true ) && get_theme_mod( 'elv_header_show_cta', true ) ) :
                        $dr_cta_label = get_theme_mod( 'elv_header_cta_label', __( 'Assista Agora', 'cidadedosims' ) );
                        $dr_cta_url   = get_theme_mod( 'elv_header_cta_url' ) ?: ( get_theme_mod( 'cds_hdr_twitch_url' ) ?: get_theme_mod( 'cds_social_twitch' ) );
                        if ( $dr_cta_url ) : ?>
                            <div class="cds-drawer-cta">
                                <a href="<?php echo esc_url( $dr_cta_url ); ?>" target="_blank" rel="noopener noreferrer">
                                    <?php echo cds_icon( 'play_circle', '', [ 'size' => 16 ] ); ?>
                                    <span><?php echo esc_html( $dr_cta_label ); ?></span>
                                </a>
                            </div>
                        <?php endif;
                    endif;
                    ?>
                    <!-- Redes sociais dentro do drawer mobile — renderizadas dinamicamente -->
                    <?php cds_render_drawer_socials(); ?>
                </nav>

                <!-- ÁREA DIREITA: Sociais + Facebook Destaque + CTA + Busca + Toggle -->
                <div class="cds-header-end">

                    <?php if ( get_theme_mod( 'elv_header_show_socials', true ) ) : ?>
                    <!-- Ícones sociais (desktop) — renderizados dinamicamente com todas as customizações -->
                    <?php cds_render_header_socials(); ?>
                    <?php endif; ?>

                    <?php if ( get_theme_mod( 'elv_header_show_cta', true ) ) :
                        $cta_label = get_theme_mod( 'elv_header_cta_label', __( 'Assista Agora', 'cidadedosims' ) );
                        $cta_url   = get_theme_mod( 'elv_header_cta_url' ) ?: ( get_theme_mod( 'cds_hdr_twitch_url' ) ?: get_theme_mod( 'cds_social_twitch' ) );
                        if ( $cta_url ) : ?>
                            <a href="<?php echo esc_url( $cta_url ); ?>"
                               class="cds-header-cta"
                               target="_blank"
                               rel="noopener noreferrer"
                               aria-label="<?php echo esc_attr( $cta_label ); ?>">
                                <?php echo esc_html( $cta_label ); ?>
                            </a>
                        <?php endif;
                    endif; ?>

                    <?php if ( get_theme_mod( 'elv_header_show_search', true ) ) : ?>
                    <!-- Busca -->
                    <div class="cds-header-search">
                        <button id="cds-search-open"
                                aria-label="<?php esc_attr_e( 'Abrir busca', 'cidadedosims' ); ?>"
                                title="<?php esc_attr_e( 'Buscar', 'cidadedosims' ); ?>">
                            <?php echo cds_icon( 'search', '', [ 'size' => 20 ] ); ?>
                        </button>
                    </div>
                    <?php endif; ?>

                    <div class="cds-header-actions">
                        <?php if ( get_theme_mod( 'elv_header_show_theme_toggle', true ) ) : ?>
                        <!-- Dark / Light toggle -->
                        <button class="cds-theme-toggle" id="cds-theme-toggle"
                                aria-label="<?php esc_attr_e( 'Alternar modo claro/escuro', 'cidadedosims' ); ?>"
                                aria-pressed="false"
                                title="<?php esc_attr_e( 'Alternar tema', 'cidadedosims' ); ?>">
                            <?php echo cds_icon( 'light_mode', 'ms-fill', [ 'size' => 20 ] ); ?>
                        </button>
                        <?php endif; ?>

                        <!-- Hambúrguer (sempre visível em tablet/mobile) -->
                        <button class="cds-menu-toggle" id="cds-menu-toggle"
                                aria-label="<?php esc_attr_e( 'Abrir menu', 'cidadedosims' ); ?>"
                                aria-expanded="false"
                                aria-controls="cds-primary-nav">
                            <?php echo cds_icon( 'menu', '', [ 'size' => 20 ] ); ?>
                        </button>
                    </div>

                </div><!-- /.cds-header-end -->

            </div><!-- /.cds-header-inner -->
        </div><!-- /.cds-container -->

    </header><!-- /.cds-header -->

    <!-- Overlay de busca -->
    <div class="cds-search-overlay" id="cds-search-overlay" role="dialog" aria-label="<?php esc_attr_e( 'Buscar no site', 'cidadedosims' ); ?>" aria-modal="true" aria-hidden="true">
        <div class="cds-container">
            <div class="cds-search-overlay-inner">
                <div class="cds-search-overlay-bar">
                    <?php get_search_form(); ?>
                    <button type="button" class="cds-search-close" id="cds-search-close" aria-label="<?php esc_attr_e( 'Fechar busca', 'cidadedosims' ); ?>">
                        <?php echo cds_icon( 'close', '', [ 'size' => 22 ] ); ?>
                    </button>
                </div>
                <?php
                $cds_search_cats = get_categories( [ 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC', 'number' => 5 ] );
                if ( ! empty( $cds_search_cats ) ) : ?>
                <div class="cds-search-overlay-meta">
                    <span class="cds-search-overlay-label"><?php esc_html_e( 'Explorar:', 'cidadedosims' ); ?></span>
                    <div class="cds-search-overlay-chips">
                        <?php foreach ( $cds_search_cats as $cds_sc ) : ?>
                            <a href="<?php echo esc_url( get_category_link( $cds_sc ) ); ?>" class="cds-search-chip" style="--chip-color:<?php echo esc_attr( cds_cat_color( $cds_sc->term_id ) ); ?>">
                                <span class="cds-search-chip-dot" aria-hidden="true"></span>
                                <span><?php echo esc_html( $cds_sc->name ); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <kbd class="cds-search-esc-hint" aria-hidden="true">ESC</kbd>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Banner Hero com Scroll Automático -->
    <?php
    if ( is_home() && ! is_paged() && get_theme_mod( 'cds_banner_enabled', true ) ) {
        $num_posts    = absint( get_theme_mod( 'cds_banner_num_posts', 8 ) );
        $banner_query = cds_get_banner_posts( $num_posts );
        if ( $banner_query->have_posts() ) :
    ?>
    <?php
    $cds_banner_pos     = sanitize_html_class( get_theme_mod( 'cds_banner_text_position', 'bottom-left' ) );
    $cds_banner_trans   = sanitize_html_class( get_theme_mod( 'cds_banner_transition', 'slide' ) );
    $cds_banner_overlay = sanitize_html_class( get_theme_mod( 'cds_banner_overlay_style', 'gradient' ) );
    $cds_banner_width   = sanitize_html_class( get_theme_mod( 'cds_banner_width', 'contained' ) );
    $cds_banner_total   = (int) $banner_query->post_count;
    ?>
    <div class="<?php echo esc_attr( 'cds-banner-hero cds-pos-' . $cds_banner_pos . ' cds-trans-' . $cds_banner_trans . ' cds-overlay-' . $cds_banner_overlay . ' cds-bw-' . $cds_banner_width ); ?>"
         id="cds-banner-hero" role="region" aria-label="<?php esc_attr_e( 'Notícias em destaque', 'cidadedosims' ); ?>">
        <div class="cds-banner-topbar" aria-hidden="true">
            <span class="cds-banner-kicker">
                <span class="cds-banner-kicker-dot"></span>
                <?php esc_html_e( 'Em Destaque', 'cidadedosims' ); ?>
            </span>
            <?php if ( $cds_banner_total > 1 ) : ?>
            <span class="cds-banner-counter" id="cds-banner-counter"><?php echo esc_html( sprintf( '01 / %02d', $cds_banner_total ) ); ?></span>
            <?php endif; ?>
        </div>
        <div class="cds-banner-track" id="cds-banner-track">
            <?php
            $banner_ids = [];
            while ( $banner_query->have_posts() ) : $banner_query->the_post();
                $banner_ids[] = get_the_ID();
                $cat       = get_the_category();
                $cat_color = $cat ? cds_cat_color( $cat[0]->term_id ) : 'var(--cds-color-primary)';
            ?>
            <article class="cds-banner-slide" data-post-id="<?php the_ID(); ?>">
                <?php if ( has_post_thumbnail() ) : ?>
                    <?php
                    $is_first_slide = ( 0 === count( $banner_ids ) - 1 );
                    the_post_thumbnail( 'cds-hero', [
                        'loading'       => $is_first_slide ? 'eager' : 'lazy',
                        'fetchpriority' => $is_first_slide ? 'high' : 'auto',
                        'decoding'      => $is_first_slide ? 'sync' : 'async',
                        'sizes'         => '(max-width: 767px) 100vw, 1240px',
                    ] );
                    ?>
                <?php else : ?>
                    <div style="background:linear-gradient(135deg,var(--cds-color-primary) 0%,var(--cds-color-accent) 100%);width:100%;height:100%;"></div>
                <?php endif; ?>
                <a href="<?php the_permalink(); ?>" class="cds-banner-link" tabindex="-1" aria-hidden="true"></a>
                <div class="cds-banner-overlay">
                    <div class="cds-banner-content">
                        <?php if ( $cat ) : ?>
                            <span class="cds-banner-cat" style="background:<?php echo esc_attr( $cat_color ); ?>">
                                <?php echo cds_icon( 'label', '', [ 'size' => 13 ] ); ?>
                                <?php echo esc_html( $cat[0]->name ); ?>
                            </span>
                        <?php endif; ?>
                        <h2 class="cds-banner-title">
                            <a href="<?php the_permalink(); ?>" style="color:inherit;text-decoration:none;"><?php the_title(); ?></a>
                        </h2>
                        <p class="cds-banner-excerpt"><?php echo wp_trim_words( get_the_excerpt(), 20, '…' ); ?></p>
                        <div class="cds-banner-meta">
                            <span class="cds-banner-meta-item">
                                <?php echo cds_icon( 'calendar_today', '', [ 'size' => 13 ] ); ?>
                                <?php echo esc_html( get_the_date( 'j M' ) ); ?>
                            </span>
                            <?php if ( cds_show_reading_time() ) : ?>
                            <span class="cds-banner-meta-item">
                                <?php echo cds_icon( 'schedule', '', [ 'size' => 13 ] ); ?>
                                <?php echo esc_html( cds_reading_time( get_the_ID() ) ); ?>
                            </span>
                            <?php endif; ?>
                            <span class="cds-banner-read-cue" aria-hidden="true">
                                <?php esc_html_e( 'Ler notícia', 'cidadedosims' ); ?>
                                <span class="cds-banner-read-arrow">→</span>
                            </span>
                        </div>
                    </div>
                </div>
            </article>
            <?php endwhile; ?>
        </div>

        <div class="cds-banner-indicators" id="cds-banner-indicators" role="tablist"></div>

        <button class="cds-banner-nav prev" id="cds-banner-prev" aria-label="<?php esc_attr_e( 'Slide anterior', 'cidadedosims' ); ?>">
            <?php echo cds_icon( 'chevron_left', '', [ 'size' => 20 ] ); ?>
        </button>
        <button class="cds-banner-nav next" id="cds-banner-next" aria-label="<?php esc_attr_e( 'Próximo slide', 'cidadedosims' ); ?>">
            <?php echo cds_icon( 'chevron_right', '', [ 'size' => 20 ] ); ?>
        </button>
        <?php if ( $cds_banner_total > 1 ) : ?>
        <div class="cds-banner-progress" aria-hidden="true">
            <span class="cds-banner-progress-fill" id="cds-banner-progress-fill"></span>
        </div>
        <?php endif; ?>
    </div>
    <?php
        wp_reset_postdata();
        if ( ! empty( $banner_ids ) ) {
            set_transient( 'cds_banner_post_ids', $banner_ids, HOUR_IN_SECONDS );
        }
        endif;
    }
    ?>

    <div id="content" class="cds-container">

