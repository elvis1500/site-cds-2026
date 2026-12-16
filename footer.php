<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
    <?php if ( function_exists( 'cds_render_home_duo' ) ) { cds_render_home_duo( 'before_footer' ); } ?>
    <?php if ( class_exists( 'CDS_Reserva_INK' ) ) { CDS_Reserva_INK::render_site_position( 'before_footer' ); } ?>
    <?php do_action( 'cds_agenda_slot_before_footer' ); ?>
    </div><!-- /#content .cds-container -->

    <footer class="cds-footer" role="contentinfo">

        <!-- Linha decorativa superior — gradiente triplo -->
        <div class="cds-footer-topline" aria-hidden="true"></div>

        <!-- Corpo principal -->
        <div class="cds-footer-body">
            <div class="cds-container">
                <div class="cds-footer-grid cds-footer-grid-v2">

                    <!-- COL 1: Sobre Mim + Redes Sociais + Facebook -->
                    <div class="cds-footer-brand">

                        <!-- Logo ou nome -->
                        <div class="cds-footer-logo">
                            <?php
                            if ( function_exists( 'cds_render_brand_logos' ) && ( $cds_ftr_lk = cds_render_brand_logos( 'footer' ) ) ) {
                                echo $cds_ftr_lk; // 5.3.5: dois logotipos separados no rodapé (independentes do cabeçalho)
                            } elseif ( has_custom_logo() ) {
                                the_custom_logo();
                            } else {
                                echo '<a href="' . esc_url( home_url( '/' ) ) . '" class="cds-footer-site-name" rel="home">'
                                   . esc_html( get_bloginfo( 'name' ) )
                                   . '</a>';
                            }
                            ?>
                        </div>

                        <p class="cds-footer-tagline">
                            <?php echo esc_html( get_theme_mod( 'cds_footer_about_text',
                                __( 'Criador de conteúdo dedicado a jogos de simulação. Acompanhe transmissões ao vivo, dicas de gameplay e muito mais!', 'cidadedosims' )
                            ) ); ?>
                        </p>

                        <!-- Redes sociais (renderizadas via sistema por área) -->
                        <?php cds_render_footer_socials(); ?>


                    </div><!-- /.cds-footer-brand -->

                    <!-- COL 2: Destaque — YouTube + Twitch (só renderiza com ao menos 1 link ativo) -->
                    <?php
                    $cds_hl_on = ( get_theme_mod( 'cds_ftr_youtube_url', '' ) && get_theme_mod( 'cds_ftr_youtube_enabled', false ) )
                        || ( get_theme_mod( 'cds_ftr_twitch_url', '' ) && get_theme_mod( 'cds_ftr_twitch_enabled', false ) );
                    if ( $cds_hl_on ) : ?>
                    <div class="cds-footer-col">
                        <h4 class="cds-footer-col-title">
                            <?php echo esc_html( get_theme_mod( 'cds_footer_highlight_title', __( 'Acompanhe as Lives', 'cidadedosims' ) ) ); ?>
                        </h4>
                        <div class="cds-footer-highlight">
                            <?php
                            $yt_url = get_theme_mod( 'cds_ftr_youtube_url', '' );
                            if ( $yt_url && get_theme_mod( 'cds_ftr_youtube_enabled', false ) ) : ?>
                                <a href="<?php echo esc_url( $yt_url ); ?>"
                                   class="cds-footer-hl-btn cds-footer-hl-yt"
                                   target="_blank" rel="noopener noreferrer"
                                   aria-label="YouTube">
                                    <span class="cds-footer-hl-icon"><?php echo cds_social_mark_area( 'youtube', 'ftr', 20 ); ?></span>
                                    <span class="cds-footer-hl-text">
                                        <strong>YouTube</strong>
                                        <small><?php esc_html_e( 'Veja os vídeos', 'cidadedosims' ); ?></small>
                                    </span>
                                </a>
                            <?php endif; ?>
                            <?php
                            $tw_url = get_theme_mod( 'cds_ftr_twitch_url', '' );
                            if ( $tw_url && get_theme_mod( 'cds_ftr_twitch_enabled', false ) ) : ?>
                                <a href="<?php echo esc_url( $tw_url ); ?>"
                                   class="cds-footer-hl-btn cds-footer-hl-tw"
                                   target="_blank" rel="noopener noreferrer"
                                   aria-label="Twitch">
                                    <span class="cds-footer-hl-icon"><?php echo cds_social_mark_area( 'twitch', 'ftr', 20 ); ?></span>
                                    <span class="cds-footer-hl-text">
                                        <strong>Twitch</strong>
                                        <small><?php esc_html_e( 'Ao vivo aqui', 'cidadedosims' ); ?></small>
                                    </span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- COL 3: Menu de Navegação -->
                    <div class="cds-footer-col" data-footer-col="1">
                        <?php if ( is_active_sidebar( 'footer-2' ) ) : ?>
                            <?php dynamic_sidebar( 'footer-2' ); ?>
                        <?php else : ?>
                            <h4 class="cds-footer-col-title">
                                <?php echo esc_html( get_theme_mod( 'cds_footer_col1_title', __( 'Navegar', 'cidadedosims' ) ) ); ?>
                            </h4>
                            <?php wp_nav_menu( [
                                'theme_location' => 'footer',
                                'container'      => false,
                                'fallback_cb'    => false,
                                'depth'          => 1,
                            ] ); ?>
                        <?php endif; ?>
                    </div>

                    <!-- COL 4: Categorias / Jogos -->
                    <div class="cds-footer-col" data-footer-col="2">
                        <?php if ( is_active_sidebar( 'footer-3' ) ) : ?>
                            <?php dynamic_sidebar( 'footer-3' ); ?>
                        <?php else : ?>
                            <h4 class="cds-footer-col-title">
                                <?php echo esc_html( get_theme_mod( 'cds_footer_col2_title', __( 'Jogos', 'cidadedosims' ) ) ); ?>
                            </h4>
                            <ul>
                                <li><a href="#">The Sims 4</a></li>
                                <li><a href="#">The Sims Project X</a></li>
                                <li><a href="#">InZOI</a></li>
                                <li><a href="#">Life by You</a></li>
                            </ul>
                        <?php endif; ?>
                    </div>

                    <!-- COL 5: Informações Legais -->
                    <div class="cds-footer-col" data-footer-col="3">
                        <?php if ( is_active_sidebar( 'footer-4' ) ) : ?>
                            <?php dynamic_sidebar( 'footer-4' ); ?>
                        <?php else : ?>
                            <h4 class="cds-footer-col-title">
                                <?php echo esc_html( get_theme_mod( 'cds_footer_col3_title', __( 'Informações', 'cidadedosims' ) ) ); ?>
                            </h4>
                            <ul>
                                <li><a href="#"><?php esc_html_e( 'Política de Privacidade', 'cidadedosims' ); ?></a></li>
                                <li><a href="#"><?php esc_html_e( 'Termos de Uso', 'cidadedosims' ); ?></a></li>
                                <li><a href="#"><?php esc_html_e( 'Contato', 'cidadedosims' ); ?></a></li>
                                <li><a href="#"><?php esc_html_e( 'Anuncie aqui', 'cidadedosims' ); ?></a></li>
                            </ul>
                        <?php endif; ?>
                    </div>

                </div><!-- /.cds-footer-grid -->
            </div>
        </div><!-- /.cds-footer-body -->

        <!-- ÁREA DE ANÚNCIOS — Google AdSense + Banner -->
        <?php
        $adsense_code = get_theme_mod( 'cds_footer_ads_adsense' );
        $banner_img   = get_theme_mod( 'cds_footer_ads_banner_img' );
        $banner_url   = get_theme_mod( 'cds_footer_ads_banner_url' );
        $has_ads      = ! empty( $adsense_code ) || ! empty( $banner_img );
        if ( $has_ads ) : ?>
        <div class="cds-footer-ads-area">
            <div class="cds-container">
                <div class="cds-footer-ads-grid">
                    <?php if ( ! empty( $adsense_code ) ) : ?>
                        <div class="cds-footer-ads-adsense"><?php echo wp_kses_post( $adsense_code ); ?></div>
                    <?php endif; ?>
                    <?php if ( ! empty( $banner_img ) ) :
                        [ $fb_w, $fb_h ] = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
                            ? \CidadeDoSims\Theme\Performance\CoreWebVitals::resolve_image_dims( (string) $banner_img )
                            : [ 0, 0 ];
                    ?>
                        <div class="cds-footer-ads-banner">
                            <?php if ( ! empty( $banner_url ) ) : ?>
                                <a href="<?php echo esc_url( $banner_url ); ?>" target="_blank" rel="noopener noreferrer" class="cds-footer-ads-banner-link">
                            <?php endif; ?>
                                <img src="<?php echo esc_url( $banner_img ); ?>" alt="<?php esc_attr_e( 'Banner', 'cidadedosims' ); ?>" width="<?php echo esc_attr( (string) ( $fb_w ?: 728 ) ); ?>" height="<?php echo esc_attr( (string) ( $fb_h ?: 90 ) ); ?>" loading="lazy" decoding="async">
                            <?php if ( ! empty( $banner_url ) ) : ?>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Barra inferior: Copyright + Credits -->
        <div class="cds-footer-bottom">
            <div class="cds-container">
                <div class="cds-footer-bottom-inner">
                    <span class="cds-footer-copy">
                        <?php echo wp_kses_post( get_theme_mod( 'cds_footer_copy', '© ' . date('Y') . ' ' . get_bloginfo('name') . '. Todos os direitos reservados.' ) ); ?>
                    </span>
                </div>
            </div>
        </div>

    </footer>

</div><!-- /.cds-site-wrapper -->

<!-- Back to Top -->
<button class="cds-back-top" id="cds-back-top" aria-label="<?php esc_attr_e( 'Voltar ao topo', 'cidadedosims' ); ?>">
    <?php echo cds_icon( 'arrow_upward', '', [ 'size' => 20 ] ); ?>
</button>

<!-- Botão Flutuante CTA -->
<?php
$cta_url    = get_theme_mod( 'cds_cta_url', '' );
$cta_label  = sanitize_text_field( get_theme_mod( 'cds_cta_label', '' ) );
$cta_icon   = sanitize_text_field( get_theme_mod( 'cds_cta_icon', 'whatsapp' ) );
$cta_custom = esc_url( get_theme_mod( 'cds_cta_custom_icon', '' ) );
if ( $cta_url ) :
    $has_label = $cta_label !== '';
    $cls = 'cds-cta-btn' . ( $has_label ? ' has-label' : '' );
    if ( $cta_custom ) {
        $icon_html = '<img src="' . esc_url( $cta_custom ) . '" alt="" width="24" height="24" loading="lazy" decoding="async" style="pointer-events:none">';
    } elseif ( $cta_icon !== 'none' ) {
        $icon_html = cds_social_svg( $cta_icon, 22 );
    } else {
        $icon_html = '';
    }
?>
<a href="<?php echo esc_url( $cta_url ); ?>"
   class="<?php echo esc_attr( $cls ); ?>"
   target="_blank" rel="noopener noreferrer"
   aria-label="<?php echo esc_attr( $cta_label ?: $cta_icon ); ?>"
   title="<?php echo esc_attr( $cta_label ?: $cta_icon ); ?>">
    <?php echo $icon_html; ?>
    <?php if ( $has_label ) : ?><span><?php echo esc_html( $cta_label ); ?></span><?php endif; ?>
</a>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
