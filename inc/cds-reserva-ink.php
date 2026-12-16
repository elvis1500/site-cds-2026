<?php
/**
 * CDS 5.5.1 — Loja Reserva INK nativa (vitrine da home, widget e shortcode).
 * Sincronização, extração inteligente, UX premium adaptável ao tema e personalização ao vivo.
 */
defined( 'ABSPATH' ) || exit;

final class CDS_Reserva_INK {
    private static $home_rendered = false;
    private static $assets_enqueued = false;
    private const CACHE_PREFIX = 'cds_reserva_ink_v3_';
    private const PREV_CACHE_PREFIX = 'cds_reserva_ink_v2_';
    private const LEGACY_CACHE_PREFIX = 'cds_reserva_ink_';
    private const LAST_SYNC_OPTION = 'cds_reserva_ink_last_sync';

    public static function boot(): void {
        add_filter( 'body_class', [ __CLASS__, 'native_store_body_class' ] );
        add_action( 'customize_register', [ __CLASS__, 'register_customizer' ], 30 );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ], 110 );
        add_action( 'widgets_init', [ __CLASS__, 'register_widget' ] );
        // Migração única da posição inicial + bloqueio apenas do plugin legado antigo.
        add_action( 'init', [ __CLASS__, 'migrate_home_position' ], 1 );
        add_action( 'init', [ __CLASS__, 'register_shortcodes' ], PHP_INT_MAX );
        add_action( 'wp', [ __CLASS__, 'disable_legacy_plugin_hooks' ], 1 );
        add_filter( 'pre_do_shortcode_tag', [ __CLASS__, 'block_legacy_shortcodes' ], 10, 4 );
        add_action( 'admin_menu', [ __CLASS__, 'register_tools_page' ] );
        add_action( 'admin_post_cds_reserva_clear_cache', [ __CLASS__, 'clear_cache_action' ] );
    }

    public static function register_widget(): void {
        if ( class_exists( 'CDS_Reserva_INK_Widget' ) ) {
            register_widget( 'CDS_Reserva_INK_Widget' );
        }
    }

    public static function native_store_body_class( array $classes ): array {
        if ( ( is_home() || is_front_page() ) && ! is_paged() && self::mod( 'enabled' ) ) {
            $classes[] = 'cds-reserva-native-active';
        }
        return $classes;
    }

    public static function migrate_home_position(): void {
        $migration = 'cds_reserva_position_migrated_507';
        if ( get_option( $migration ) ) {
            return;
        }
        set_theme_mod( 'cds_reserva_position', 'before_news' );
        update_option( $migration, 1, false );
    }

    public static function disable_legacy_plugin_hooks(): void {
        if ( class_exists( 'Elvis_Reserva_INK' ) && method_exists( 'Elvis_Reserva_INK', 'instance' ) ) {
            remove_shortcode( 'elvis_reserva_produtos' );
            add_shortcode( 'elvis_reserva_produtos', '__return_empty_string' );
            if ( is_single() ) {
                self::remove_legacy_single_content_callbacks();
            }
        }
    }

    private static function remove_legacy_single_content_callbacks(): void {
        global $wp_filter;
        if ( empty( $wp_filter['the_content'] ) || ! ( $wp_filter['the_content'] instanceof WP_Hook ) ) {
            return;
        }
        foreach ( $wp_filter['the_content']->callbacks as $priority => $callbacks ) {
            foreach ( $callbacks as $entry ) {
                $callback = $entry['function'] ?? null;
                if ( ! is_array( $callback ) || ! isset( $callback[0] ) ) {
                    continue;
                }
                $owner = $callback[0];
                $is_legacy = is_object( $owner )
                    ? is_a( $owner, 'Elvis_Reserva_INK' )
                    : ( is_string( $owner ) && is_a( ltrim( $owner, '\\' ), 'Elvis_Reserva_INK', true ) );
                if ( $is_legacy ) {
                    remove_filter( 'the_content', $callback, (int) $priority );
                }
            }
        }
    }

    public static function register_shortcodes(): void {
        // Mantém bloqueado apenas o shortcode do plugin legado antigo para evitar duplicação.
        add_shortcode( 'elvis_reserva_produtos', '__return_empty_string' );
        // Shortcode oficial do tema para usar a vitrine em páginas, posts ou Elementor.
        add_shortcode( 'cds_reserva_ink', [ __CLASS__, 'shortcode_callback' ] );
    }

    public static function block_legacy_shortcodes( $output, $tag, $attr, $m ) {
        if ( 'elvis_reserva_produtos' === $tag ) {
            return '';
        }
        return $output;
    }

    public static function shortcode_callback( $atts = [] ): string {
        $a = shortcode_atts( [
            'limit'           => '',
            'filter'          => '',
            'sort'            => '',
            'title'           => '',
            'subtitle'        => '',
            'eyebrow'         => '',
            'columns_desktop' => '',
            'card_theme'      => '',
            'image_fit'       => '',
            'image_ratio'     => '',
            'title_align'     => '',
            'button_style'    => '',
            'preset'          => '',
            'scroll_mode'     => '',
            'accent'          => '',
            'avatar'          => '',
            'cover'           => '',
            'cover_height'    => '',
            'banner'          => '',
            'banner_link'     => '',
            'banner_alt'      => '',
            'banner_pos'      => '',
            'context'         => 'shortcode',
        ], (array) $atts, 'cds_reserva_ink' );

        $overrides = [ 'context' => sanitize_key( (string) $a['context'] ) ?: 'shortcode', 'force_enable' => true ];
        $map = [
            'limit'           => 'limit',
            'filter'          => 'filter',
            'sort'            => 'sort',
            'title'           => 'title',
            'subtitle'        => 'subtitle',
            'eyebrow'         => 'eyebrow_text',
            'columns_desktop' => 'columns_desktop',
            'card_theme'      => 'card_theme',
            'image_fit'       => 'image_fit',
            'image_ratio'     => 'image_ratio',
            'title_align'     => 'title_align',
            'button_style'    => 'button_style',
            'preset'          => 'preset',
            'scroll_mode'     => 'scroll_mode',
            'accent'          => 'accent_color',
            'avatar'          => 'avatar_url',
            'cover'           => 'cover_url',
            'cover_height'    => 'cover_height',
            'banner'          => 'promo_banner_url',
            'banner_link'     => 'promo_banner_link',
            'banner_alt'      => 'promo_banner_alt',
            'banner_pos'      => 'promo_banner_pos',
        ];
        foreach ( $map as $attr_k => $ov_k ) {
            if ( '' !== trim( (string) $a[ $attr_k ] ) ) {
                $overrides[ $ov_k ] = $a[ $attr_k ];
            }
        }
        return self::render( $overrides );
    }

    public static function defaults(): array {
        return [
            'enabled'                 => true,
            'shop_url'                => 'https://reserva.ink/elvisplaylive',
            'position'                => 'before_news',
            'sort'                    => 'sales',
            'filter'                  => '',
            'limit'                   => 8,
            'cache_hours'             => 6,
            'eyebrow_text'            => 'Loja Oficial · Reserva INK',
            'title'                   => 'Loja Elvis Play Live',
            'subtitle'                => 'Estampas exclusivas para quem vive The Sims, games e internet.',
            'all_label'               => 'Ver loja completa',
            'button_label'            => 'Ver produto',
            'new_tab'                 => true,
            'show_eyebrow'            => true,
            'show_title'              => true,
            'show_subtitle'           => true,
            'show_all'                => true,
            'show_old_price'          => true,
            'show_price'              => true,
            'show_installment'        => true,
            'show_discount'           => true,
            'show_savings'            => true,
            'show_button'             => true,
            'show_swatches'           => true,
            'show_dots'               => true,
            'show_trust'              => true,
            // Identidade da loja: Avatar, Capa e Banner promocional (v5.6.0)
            'avatar_url'              => '',
            'avatar_size'             => 62,
            'avatar_shape'            => 'circle',
            'cover_url'               => '',
            'cover_height'            => 150,
            'cover_position'          => 'center',
            'cover_overlay'           => 55,
            'promo_banner_url'        => '',
            'promo_banner_link'       => '',
            'promo_banner_alt'        => '',
            'promo_banner_pos'        => 'above_products',
            'promo_banner_radius'     => 14,
            'layout'                  => 'carousel',
            'preset'                  => 'premium',
            'scroll_mode'             => 'smooth',
            'scroll_step'             => 'card',
            'nav_position'            => 'header',
            'indicator_style'         => 'progress',
            'show_advanced'           => false,
            'card_theme'              => 'auto',
            'image_fit'               => 'contain',
            'autoplay'                => true,
            'autoplay_seconds'        => 5,
            'show_arrows'             => true,
            'columns_desktop'         => 4,
            'columns_tablet'          => 3,
            'columns_mobile'          => 1,
            'image_ratio'             => 'portrait',
            'title_align'             => 'left',
            'button_style'            => 'solid',
            'radius'                  => 18,
            // Espaçamento responsivo da vitrine.
            'gap_desktop'             => 14,
            'gap_tablet'              => 12,
            'gap_mobile'              => 10,
            'padding_x_desktop'       => 0,
            'padding_x_tablet'        => 0,
            'padding_x_mobile'        => 0,
            'padding_y_desktop'       => 0,
            'padding_y_tablet'        => 0,
            'padding_y_mobile'        => 0,
            'margin_top_desktop'      => 24,
            'margin_top_tablet'       => 20,
            'margin_top_mobile'       => 16,
            'margin_bottom_desktop'   => 24,
            'margin_bottom_tablet'    => 20,
            'margin_bottom_mobile'    => 16,
            // Chaves legadas preservadas para instalações anteriores.
            'gap'                     => 16,
            'section_padding'         => 0,
            'section_bg'              => '',
            'card_bg'                 => '',
            'text_color'              => '',
            'muted_color'             => '',
            'accent_color'            => '',
            'button_bg'               => '',
            'button_text'             => '',
            'border_color'            => '',
        ];
    }

    public static function mod( string $key ) {
        $defaults = self::defaults();
        return get_theme_mod( 'cds_reserva_' . $key, $defaults[ $key ] ?? '' );
    }

    public static function register_customizer( $wp_customize ): void {
        $wp_customize->add_section( 'cds_reserva_ink', [
            'title'       => __( 'Loja Reserva INK', 'cidadedosims' ),
            'description' => __( 'Vitrine oficial de camisetas integrada ao tema (Home, Widget e shortcode [cds_reserva_ink]). Checkout realizado na Reserva INK.', 'cidadedosims' ),
            'priority'    => 45,
        ] );

        self::add_checkbox( $wp_customize, 'enabled', 'Ativar vitrine automática da Reserva INK no site', true );

        self::add_setting_control( $wp_customize, 'shop_url', [
            'default'  => 'https://reserva.ink/elvisplaylive',
            'sanitize' => 'esc_url_raw',
            'label'    => 'URL da loja Reserva INK',
            'type'     => 'url',
        ] );

        self::add_select( $wp_customize, 'position', 'Posição da loja no site', 'before_news', [
            'before_news'      => 'Home: Antes de Últimas Notícias',
            'after_hero'       => 'Home: Logo abaixo do Banner Rotativo (largura total)',
            'after_news'       => 'Home: Depois da grade de notícias',
            'before_community' => 'Home: Antes da faixa Comunidade',
            'after_post'       => 'Posts: Abaixo do artigo (antes dos relacionados)',
            'home_and_posts'   => 'Home (antes das notícias) + Posts (abaixo do artigo)',
            'before_footer'    => 'Site inteiro: Acima do rodapé (largura total)',
            'hidden'           => 'Manual (usar apenas Widget ou shortcode [cds_reserva_ink])',
        ] );

        // Identidade visual: Avatar, Capa de topo e Banner promocional (v5.6.0)
        self::add_image( $wp_customize, 'avatar_url', 'Foto / Avatar da loja (opcional)', 'Exibido ao lado do título com anel de destaque.' );
        self::add_number( $wp_customize, 'avatar_size', 'Tamanho do avatar (px)', 62, 40, 104, 2 );
        self::add_select( $wp_customize, 'avatar_shape', 'Formato do avatar', 'circle', [
            'circle'  => 'Redondo (circular)',
            'rounded' => 'Quadrado arredondado',
        ] );

        self::add_image( $wp_customize, 'cover_url', 'Imagem de Capa no topo da loja (opcional)', 'Faixa visual no topo da vitrine, estilo banner de canal.' );
        self::add_number( $wp_customize, 'cover_height', 'Altura da capa (px)', 150, 80, 300, 5 );
        self::add_select( $wp_customize, 'cover_position', 'Enquadramento vertical da capa', 'center', [
            'center' => 'Centro',
            'top'    => 'Topo',
            'bottom' => 'Base',
        ] );
        self::add_number( $wp_customize, 'cover_overlay', 'Escurecimento sobre a capa (%)', 55, 10, 85, 5 );

        self::add_image( $wp_customize, 'promo_banner_url', 'Banner promocional personalizado (opcional)', 'Ex.: cupom, coleção especial ou lançamento clicável.' );
        self::add_setting_control( $wp_customize, 'promo_banner_link', [
            'default'     => '',
            'sanitize'    => 'esc_url_raw',
            'label'       => 'Link do banner promocional (vazio = abre a loja)',
            'type'        => 'url',
        ] );
        self::add_setting_control( $wp_customize, 'promo_banner_alt', [
            'default'  => '',
            'sanitize' => 'sanitize_text_field',
            'label'    => 'Descrição do banner promocional (acessibilidade)',
            'type'     => 'text',
        ] );
        self::add_select( $wp_customize, 'promo_banner_pos', 'Posição do banner promocional', 'above_products', [
            'above_products' => 'Acima das camisetas',
            'below_products' => 'Abaixo das camisetas',
        ] );
        self::add_number( $wp_customize, 'promo_banner_radius', 'Arredondamento do banner promocional (px)', 14, 0, 28, 1 );

        self::add_select( $wp_customize, 'sort', 'Ordenação dos produtos', 'sales', [
            'sales'         => 'Mais vendidos',
            'recent'        => 'Novidades',
            'promotions'    => 'Promoções',
            'lowest_price'  => 'Menor preço',
            'biggest_price' => 'Maior preço',
            'default'       => 'Padrão da loja',
        ] );

        self::add_setting_control( $wp_customize, 'filter', [
            'default'     => '',
            'sanitize'    => 'sanitize_text_field',
            'label'       => 'Filtrar produtos pelo nome',
            'description' => 'Opcional. Ex.: The Sims, Dona Morte, Motherlode. Deixe vazio para mostrar todos.',
            'type'        => 'text',
        ] );

        self::add_number( $wp_customize, 'limit', 'Quantidade de produtos', 8, 1, 24, 1 );
        self::add_number( $wp_customize, 'cache_hours', 'Atualizar vitrine a cada (horas)', 6, 1, 48, 1 );

        // Presets de 1 clique & motor de rolagem premium (v5.6.1)
        self::add_select( $wp_customize, 'preset', 'Estilo pronto da vitrine (1 clique)', 'premium', [
            'premium' => 'Premium Glass (vitrine luxuosa com estúdio iluminado)',
            'minimal' => 'Minimal Editorial (limpa estilo Apple Store)',
            'neon'    => 'Neon Gamer (bordas e progresso com brilho)',
            'compact' => 'Compacta (faixa enxuta sem subtítulo/rodapé)',
        ] );

        self::add_select( $wp_customize, 'scroll_mode', 'Tipo de rolagem / exibição', 'smooth', [
            'smooth'  => 'Carrossel fluido (swipe + arraste com inércia)',
            'marquee' => 'Esteira contínua suave (desliza devagar e pausa no mouse)',
            'grid'    => 'Grade fixa (sem rolagem horizontal)',
        ] );

        self::add_select( $wp_customize, 'scroll_step', 'Avanço ao clicar nas setas', 'card', [
            'card' => '1 produto por vez (mais suave)',
            'page' => 'Página inteira de produtos',
        ] );

        self::add_select( $wp_customize, 'nav_position', 'Posição das setas de navegação', 'header', [
            'header'  => 'No cabeçalho — limpo, sem cobrir produtos (recomendado)',
            'overlay' => 'Flutuantes sobre as fotos (vidro fosco)',
            'both'    => 'Cabeçalho + flutuantes sobre as fotos',
        ] );

        self::add_select( $wp_customize, 'indicator_style', 'Indicador de progresso', 'progress', [
            'progress' => 'Barra de progresso + contador (limpo e moderno)',
            'both'     => 'Barra de progresso + bolinhas + contador',
            'dots'     => 'Apenas bolinhas clássicas',
            'none'     => 'Ocultar indicadores',
        ] );

        // Estilo visual & enquadramento (v5.4.9)
        self::add_select( $wp_customize, 'card_theme', 'Visual da vitrine e cards', 'auto', [
            'auto'  => 'Integrado ao tema (adapta ao modo escuro, claro e Creator)',
            'dark'  => 'Vitrine escura premium (palco iluminado para estampas)',
            'light' => 'Cartões claros editoriais',
        ] );

        self::add_select( $wp_customize, 'image_fit', 'Enquadramento das camisetas', 'contain', [
            'contain' => 'Mostrar estampa inteira — sem cortar (recomendado)',
            'cover'   => 'Preencher área da foto (zoom editorial)',
        ] );

        self::add_select( $wp_customize, 'image_ratio', 'Proporção da área da foto', 'portrait', [
            'portrait'  => 'Retrato moda (4:5 — ideal para camisetas)',
            'square'    => 'Quadrada (1:1)',
            'landscape' => 'Horizontal (4:3)',
        ] );

        self::add_select( $wp_customize, 'title_align', 'Alinhamento do cabeçalho', 'left', [
            'left'   => 'Editorial (título à esquerda, controles à direita)',
            'center' => 'Centralizado',
        ] );

        self::add_select( $wp_customize, 'button_style', 'Estilo do botão dos cards', 'solid', [
            'solid'   => 'Preenchido vibrante',
            'outline' => 'Contorno elegante',
            'minimal' => 'Link minimalista',
        ] );

        self::add_number( $wp_customize, 'radius', 'Arredondamento dos cards (px)', 18, 0, 32, 1 );

        // Textos
        self::add_checkbox( $wp_customize, 'show_eyebrow', 'Mostrar selo oficial acima do título', true );
        self::add_setting_control( $wp_customize, 'eyebrow_text', [
            'default'  => 'Loja Oficial · Reserva INK',
            'sanitize' => 'sanitize_text_field',
            'label'    => 'Texto do selo oficial',
            'type'     => 'text',
        ] );
        self::add_setting_control( $wp_customize, 'title', [
            'default'  => 'Loja Elvis Play Live',
            'sanitize' => 'sanitize_text_field',
            'label'    => 'Título da seção',
            'type'     => 'text',
        ] );
        self::add_setting_control( $wp_customize, 'subtitle', [
            'default'  => 'Estampas exclusivas para quem vive The Sims, games e internet.',
            'sanitize' => 'sanitize_text_field',
            'label'    => 'Subtítulo',
            'type'     => 'text',
        ] );
        self::add_setting_control( $wp_customize, 'all_label', [
            'default'  => 'Ver loja completa',
            'sanitize' => 'sanitize_text_field',
            'label'    => 'Texto do botão "Ver loja completa"',
            'type'     => 'text',
        ] );
        self::add_setting_control( $wp_customize, 'button_label', [
            'default'  => 'Ver produto',
            'sanitize' => 'sanitize_text_field',
            'label'    => 'Texto do botão dos produtos',
            'type'     => 'text',
        ] );

        // Exibição e comportamento
        self::add_checkbox( $wp_customize, 'new_tab', 'Abrir produtos em nova aba', true );
        self::add_checkbox( $wp_customize, 'show_title', 'Mostrar título', true );
        self::add_checkbox( $wp_customize, 'show_subtitle', 'Mostrar subtítulo', true );
        self::add_checkbox( $wp_customize, 'show_all', 'Mostrar botão "Ver loja completa"', true );
        self::add_checkbox( $wp_customize, 'show_old_price', 'Mostrar preço anterior', true );
        self::add_checkbox( $wp_customize, 'show_price', 'Mostrar preço atual', true );
        self::add_checkbox( $wp_customize, 'show_installment', 'Mostrar parcelamento', true );
        self::add_checkbox( $wp_customize, 'show_discount', 'Mostrar selo de desconto (% OFF)', true );
        self::add_checkbox( $wp_customize, 'show_savings', 'Mostrar economia em reais (-R$)', true );
        self::add_checkbox( $wp_customize, 'show_swatches', 'Mostrar cores disponíveis (swatches)', true );
        self::add_checkbox( $wp_customize, 'show_button', 'Mostrar botão no card', true );
        self::add_checkbox( $wp_customize, 'show_arrows', 'Mostrar setas de navegação', true );
        self::add_checkbox( $wp_customize, 'show_dots', 'Mostrar indicadores de páginas (dots)', true );
        self::add_checkbox( $wp_customize, 'show_trust', 'Mostrar faixa de confiança no rodapé da vitrine', true );
        self::add_checkbox( $wp_customize, 'autoplay', 'Passar os produtos automaticamente', true );
        self::add_number( $wp_customize, 'autoplay_seconds', 'Tempo entre os slides (segundos)', 5, 2, 12, 1 );

        // Colunas por dispositivo
        self::add_number( $wp_customize, 'columns_desktop', 'Colunas no computador (recomendado: 4)', 4, 1, 6, 1 );
        self::add_number( $wp_customize, 'columns_tablet', 'Colunas no tablet', 3, 1, 4, 1 );
        self::add_number( $wp_customize, 'columns_mobile', 'Colunas no celular (1 = foco com espiada lateral)', 1, 1, 2, 1 );

        // Toggle para simplificar o Personalizador: esconde ajustes finos de pixels e cores até o usuário pedir
        self::add_checkbox( $wp_customize, 'show_advanced', 'Mostrar ajustes avançados (espaçamentos em px e cores manuais)', false );

        // Espaçamento responsivo — Desktop.
        self::add_number( $wp_customize, 'gap_desktop', 'Desktop — espaço entre produtos (px)', 18, 0, 64, 1 );
        self::add_number( $wp_customize, 'padding_x_desktop', 'Desktop — padding lateral extra (px)', 0, 0, 120, 1 );
        self::add_number( $wp_customize, 'padding_y_desktop', 'Desktop — padding vertical extra (px)', 0, 0, 120, 1 );
        self::add_number( $wp_customize, 'margin_top_desktop', 'Desktop — espaço acima da vitrine (px)', 36, 0, 160, 1 );
        self::add_number( $wp_customize, 'margin_bottom_desktop', 'Desktop — espaço abaixo da vitrine (px)', 36, 0, 160, 1 );

        // Espaçamento responsivo — Tablet.
        self::add_number( $wp_customize, 'gap_tablet', 'Tablet — espaço entre produtos (px)', 16, 0, 64, 1 );
        self::add_number( $wp_customize, 'padding_x_tablet', 'Tablet — padding lateral extra (px)', 0, 0, 100, 1 );
        self::add_number( $wp_customize, 'padding_y_tablet', 'Tablet — padding vertical extra (px)', 0, 0, 100, 1 );
        self::add_number( $wp_customize, 'margin_top_tablet', 'Tablet — espaço acima da vitrine (px)', 28, 0, 140, 1 );
        self::add_number( $wp_customize, 'margin_bottom_tablet', 'Tablet — espaço abaixo da vitrine (px)', 28, 0, 140, 1 );

        // Espaçamento responsivo — Mobile.
        self::add_number( $wp_customize, 'gap_mobile', 'Mobile — espaço entre produtos (px)', 12, 0, 48, 1 );
        self::add_number( $wp_customize, 'padding_x_mobile', 'Mobile — padding lateral extra (px)', 0, 0, 64, 1 );
        self::add_number( $wp_customize, 'padding_y_mobile', 'Mobile — padding vertical extra (px)', 0, 0, 64, 1 );
        self::add_number( $wp_customize, 'margin_top_mobile', 'Mobile — espaço acima da vitrine (px)', 20, 0, 100, 1 );
        self::add_number( $wp_customize, 'margin_bottom_mobile', 'Mobile — espaço abaixo da vitrine (px)', 20, 0, 100, 1 );

        // Cores personalizadas (opcional — vazio acompanha o visual escolhido)
        self::add_color( $wp_customize, 'section_bg', 'Fundo da seção (opcional)' );
        self::add_color( $wp_customize, 'card_bg', 'Fundo dos cards (opcional)' );
        self::add_color( $wp_customize, 'text_color', 'Cor principal do texto (opcional)' );
        self::add_color( $wp_customize, 'muted_color', 'Cor do texto secundário (opcional)' );
        self::add_color( $wp_customize, 'accent_color', 'Cor de destaque / selo de desconto (opcional)' );
        self::add_color( $wp_customize, 'button_bg', 'Cor do botão (opcional)' );
        self::add_color( $wp_customize, 'button_text', 'Cor do texto do botão (opcional)' );
        self::add_color( $wp_customize, 'border_color', 'Cor das bordas (opcional)' );
    }

    private static function add_setting_control( $wp_customize, string $key, array $args ): void {
        $id = 'cds_reserva_' . $key;
        $wp_customize->add_setting( $id, [
            'default'           => $args['default'],
            'sanitize_callback' => $args['sanitize'],
            'transport'         => 'refresh',
        ] );
        $control = [
            'label'   => __( $args['label'], 'cidadedosims' ),
            'section' => 'cds_reserva_ink',
            'type'    => $args['type'],
        ];
        if ( ! empty( $args['description'] ) ) {
            $control['description'] = __( $args['description'], 'cidadedosims' );
        }
        $wp_customize->add_control( $id, $control );
    }

    private static function add_checkbox( $wp_customize, string $key, string $label, bool $default ): void {
        self::add_setting_control( $wp_customize, $key, [
            'default'  => $default,
            'sanitize' => 'rest_sanitize_boolean',
            'label'    => $label,
            'type'     => 'checkbox',
        ] );
    }

    private static function add_number( $wp_customize, string $key, string $label, int $default, int $min, int $max, int $step ): void {
        $id = 'cds_reserva_' . $key;
        $wp_customize->add_setting( $id, [
            'default'           => $default,
            'sanitize_callback' => 'absint',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( $id, [
            'label'       => __( $label, 'cidadedosims' ),
            'section'     => 'cds_reserva_ink',
            'type'        => 'number',
            'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => $step ],
        ] );
    }

    private static function add_select( $wp_customize, string $key, string $label, string $default, array $choices ): void {
        $id = 'cds_reserva_' . $key;
        $wp_customize->add_setting( $id, [
            'default'           => $default,
            'sanitize_callback' => static function ( $value ) use ( $choices, $default ) {
                return array_key_exists( $value, $choices ) ? $value : $default;
            },
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( $id, [
            'label'   => __( $label, 'cidadedosims' ),
            'section' => 'cds_reserva_ink',
            'type'    => 'select',
            'choices' => $choices,
        ] );
    }

    private static function add_color( $wp_customize, string $key, string $label ): void {
        $id = 'cds_reserva_' . $key;
        $wp_customize->add_setting( $id, [
            'default'           => '',
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'refresh',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, [
            'label'   => __( $label, 'cidadedosims' ),
            'section' => 'cds_reserva_ink',
        ] ) );
    }

    private static function add_image( $wp_customize, string $key, string $label, string $desc = '' ): void {
        $id = 'cds_reserva_' . $key;
        $wp_customize->add_setting( $id, [
            'default'           => '',
            'sanitize_callback' => 'esc_url_raw',
            'transport'         => 'refresh',
        ] );
        $args = [
            'label'   => __( $label, 'cidadedosims' ),
            'section' => 'cds_reserva_ink',
        ];
        if ( '' !== $desc ) {
            $args['description'] = __( $desc, 'cidadedosims' );
        }
        $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, $id, $args ) );
    }

    public static function enqueue_assets(): void {
        $has_widget = is_active_widget( false, false, 'cds_reserva_ink_widget', true );
        $pos        = (string) self::mod( 'position' );
        $enabled    = (bool) self::mod( 'enabled' ) && 'hidden' !== $pos;
        $is_auto    = false;
        if ( $enabled ) {
            if ( 'before_footer' === $pos ) {
                $is_auto = true;
            } elseif ( is_singular( 'post' ) && in_array( $pos, [ 'after_post', 'home_and_posts' ], true ) ) {
                $is_auto = true;
            } elseif ( ( is_home() || is_front_page() ) && ! is_paged() && in_array( $pos, [ 'before_news', 'after_hero', 'after_news', 'before_community', 'home_and_posts' ], true ) ) {
                $is_auto = true;
            }
        }
        $has_sc = is_singular() && ( $p = get_post() ) && has_shortcode( (string) $p->post_content, 'cds_reserva_ink' );
        if ( ! $is_auto && ! $has_widget && ! $has_sc && ! is_customize_preview() ) {
            return;
        }
        self::ensure_assets();
    }

    public static function ensure_assets(): void {
        if ( self::$assets_enqueued ) {
            return;
        }
        self::$assets_enqueued = true;

        $file = get_template_directory() . '/assets/css/reserva-ink-4-7-5.css';
        $vars = self::css_variables();
        if ( did_action( 'wp_head' ) > 0 ) {
            // Shortcode ou widget renderizado tardiamente após wp_head: garante CSS da loja se o split não o incluiu no head.
            if ( ! wp_style_is( 'cds-reserva-ink-dist', 'enqueued' ) && ! wp_style_is( 'cds-reserva-ink', 'enqueued' ) ) {
                $late_css = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
                    ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/cds-reserva-ink.min.css', 'assets/css/reserva-ink-4-7-5.css' )
                    : [ 'url' => get_template_directory_uri() . '/assets/css/reserva-ink-4-7-5.css', 'ver' => CDS_VERSION ];
                wp_enqueue_style( 'cds-reserva-ink-late', $late_css['url'], [], $late_css['ver'] );
            }
            if ( $vars ) {
                add_action( 'wp_footer', static function () use ( $vars ): void {
                    echo '<style id="cds-reserva-late-vars">.cds-reserva{' . esc_html( $vars ) . '}</style>' . "\n";
                }, 5 );
            }
        } elseif ( file_exists( $file ) ) {
            wp_enqueue_style(
                'cds-reserva-ink',
                get_template_directory_uri() . '/assets/css/reserva-ink-4-7-5.css',
                [ 'cds-editorial' ],
                (string) filemtime( $file )
            );
            if ( $vars ) {
                wp_add_inline_style( 'cds-reserva-ink', '.cds-reserva{' . $vars . '}' );
            }
        }

        $script = get_template_directory() . '/assets/js/reserva-ink-4-7-5.js';
        if ( file_exists( $script ) ) {
            $res_js = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
                ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/reserva-ink.min.js', 'assets/js/reserva-ink-4-7-5.js' )
                : [ 'url' => get_template_directory_uri() . '/assets/js/reserva-ink-4-7-5.js', 'ver' => (string) filemtime( $script ) ];
            wp_enqueue_script(
                'cds-reserva-ink',
                $res_js['url'],
                [],
                $res_js['ver'],
                true
            );
        }
    }

    private static function css_variables(): string {
        $vars = [
            '--cds-reserva-cols-desktop'          => max( 1, min( 6, absint( self::mod( 'columns_desktop' ) ) ) ),
            '--cds-reserva-cols-tablet'           => max( 1, min( 4, absint( self::mod( 'columns_tablet' ) ) ) ),
            '--cds-reserva-cols-mobile'           => max( 1, min( 2, absint( self::mod( 'columns_mobile' ) ) ) ),
            '--cds-reserva-radius'                => max( 0, min( 32, absint( self::mod( 'radius' ) ) ) ) . 'px',
            '--cds-reserva-avatar-size'           => max( 40, min( 104, absint( self::mod( 'avatar_size' ) ) ) ) . 'px',
            '--cds-reserva-cover-h'               => max( 80, min( 300, absint( self::mod( 'cover_height' ) ) ) ) . 'px',
            '--cds-reserva-cover-overlay'         => ( max( 10, min( 85, absint( self::mod( 'cover_overlay' ) ) ) ) / 100 ),
            '--cds-reserva-banner-radius'         => max( 0, min( 28, absint( self::mod( 'promo_banner_radius' ) ) ) ) . 'px',
            '--cds-reserva-gap-desktop'           => max( 0, min( 64, absint( self::mod( 'gap_desktop' ) ) ) ) . 'px',
            '--cds-reserva-gap-tablet'            => max( 0, min( 64, absint( self::mod( 'gap_tablet' ) ) ) ) . 'px',
            '--cds-reserva-gap-mobile'            => max( 0, min( 48, absint( self::mod( 'gap_mobile' ) ) ) ) . 'px',
            '--cds-reserva-padding-x-desktop'     => max( 0, min( 120, absint( self::mod( 'padding_x_desktop' ) ) ) ) . 'px',
            '--cds-reserva-padding-x-tablet'      => max( 0, min( 100, absint( self::mod( 'padding_x_tablet' ) ) ) ) . 'px',
            '--cds-reserva-padding-x-mobile'      => max( 0, min( 64, absint( self::mod( 'padding_x_mobile' ) ) ) ) . 'px',
            '--cds-reserva-padding-y-desktop'     => max( 0, min( 120, absint( self::mod( 'padding_y_desktop' ) ) ) ) . 'px',
            '--cds-reserva-padding-y-tablet'      => max( 0, min( 100, absint( self::mod( 'padding_y_tablet' ) ) ) ) . 'px',
            '--cds-reserva-padding-y-mobile'      => max( 0, min( 64, absint( self::mod( 'padding_y_mobile' ) ) ) ) . 'px',
            '--cds-reserva-margin-top-desktop'    => max( 0, min( 160, absint( self::mod( 'margin_top_desktop' ) ) ) ) . 'px',
            '--cds-reserva-margin-top-tablet'     => max( 0, min( 140, absint( self::mod( 'margin_top_tablet' ) ) ) ) . 'px',
            '--cds-reserva-margin-top-mobile'     => max( 0, min( 100, absint( self::mod( 'margin_top_mobile' ) ) ) ) . 'px',
            '--cds-reserva-margin-bottom-desktop' => max( 0, min( 160, absint( self::mod( 'margin_bottom_desktop' ) ) ) ) . 'px',
            '--cds-reserva-margin-bottom-tablet'  => max( 0, min( 140, absint( self::mod( 'margin_bottom_tablet' ) ) ) ) . 'px',
            '--cds-reserva-margin-bottom-mobile'  => max( 0, min( 100, absint( self::mod( 'margin_bottom_mobile' ) ) ) ) . 'px',
        ];

        $color_map = [
            'section_bg'   => '--cds-reserva-section-bg',
            'card_bg'      => '--cds-reserva-card-bg',
            'text_color'   => '--cds-reserva-text',
            'muted_color'  => '--cds-reserva-muted',
            'accent_color' => '--cds-reserva-accent',
            'button_bg'    => '--cds-reserva-button-bg',
            'button_text'  => '--cds-reserva-button-text',
            'border_color' => '--cds-reserva-border',
        ];
        foreach ( $color_map as $key => $css_var ) {
            $color = sanitize_hex_color( self::mod( $key ) );
            if ( $color ) {
                $vars[ $css_var ] = $color;
            }
        }

        $out = '';
        foreach ( $vars as $name => $value ) {
            $out .= $name . ':' . $value . ';';
        }
        return $out;
    }

    private static function catalog_url( string $shop_url, string $sort ): string {
        $url     = trailingslashit( rtrim( $shop_url, '/' ) ) . 'products';
        $allowed = [ 'sales', 'recent', 'promotions', 'lowest_price', 'biggest_price' ];
        if ( in_array( $sort, $allowed, true ) ) {
            $url = add_query_arg( 'assortment', $sort, $url );
        }
        return $url;
    }

    private static function cache_key( string $shop_url, string $sort ): string {
        return self::CACHE_PREFIX . md5( $shop_url . '|' . $sort );
    }

    public static function fetch_products( bool $force = false, string $sort_override = '' ) {
        $shop_url = esc_url_raw( rtrim( (string) self::mod( 'shop_url' ), '/' ), [ 'https' ] );
        $host     = strtolower( (string) wp_parse_url( $shop_url, PHP_URL_HOST ) );
        $scheme   = strtolower( (string) wp_parse_url( $shop_url, PHP_URL_SCHEME ) );
        if ( 'https' !== $scheme || ! in_array( $host, [ 'reserva.ink', 'www.reserva.ink' ], true ) || ! wp_http_validate_url( $shop_url ) ) {
            return new WP_Error( 'cds_reserva_url', 'Configure uma URL HTTPS válida da Reserva INK.' );
        }
        $sort = sanitize_key( $sort_override !== '' ? $sort_override : (string) self::mod( 'sort' ) );
        $key  = self::cache_key( $shop_url, $sort );

        if ( ! $force ) {
            $cached = get_transient( $key );
            if ( is_array( $cached ) && $cached && self::has_product_images( $cached ) ) {
                return $cached;
            }
        }

        $response = wp_safe_remote_get( self::catalog_url( $shop_url, $sort ), [
            'timeout'             => 10,
            'redirection'         => 2,
            'sslverify'           => true,
            'reject_unsafe_urls'  => true,
            'limit_response_size' => 2 * MB_IN_BYTES,
            'headers'             => [
                'Accept'          => 'text/html,application/xhtml+xml',
                'Accept-Language' => 'pt-BR,pt;q=0.9,en;q=0.7',
                'User-Agent'      => 'Mozilla/5.0 (compatible; CidadeDosSims/5.5; +https://www.cidadedossims.com.br/)',
            ],
        ] );

        if ( is_wp_error( $response ) ) {
            return self::fallback_products( $key, $response );
        }

        $status = (int) wp_remote_retrieve_response_code( $response );
        $html   = (string) wp_remote_retrieve_body( $response );
        if ( $status < 200 || $status >= 300 || '' === $html ) {
            return self::fallback_products( $key, new WP_Error( 'cds_reserva_http', 'Reserva INK respondeu com HTTP ' . $status . '.' ) );
        }

        $products = self::parse_catalog( $html, $shop_url );
        if ( ! $products ) {
            return self::fallback_products( $key, new WP_Error( 'cds_reserva_parse', 'Não foi possível identificar os produtos da vitrine.' ) );
        }

        $hours = max( 1, min( 48, absint( self::mod( 'cache_hours' ) ) ) );
        set_transient( $key, $products, HOUR_IN_SECONDS * $hours );
        update_option( $key . '_fallback', $products, false );
        update_option( self::LAST_SYNC_OPTION, current_time( 'mysql' ), false );
        return $products;
    }

    private static function fallback_products( string $key, WP_Error $error ) {
        $fallback = get_option( $key . '_fallback', [] );
        if ( is_array( $fallback ) && $fallback ) {
            return $fallback;
        }
        return $error;
    }

    private static function has_product_images( array $products ): bool {
        foreach ( $products as $p ) {
            if ( ! empty( $p['image'] ) ) {
                return true;
            }
        }
        return false;
    }

    /* ============================================================
       PARSER MULTICAMADA v3 (v5.5.1)
       - Lê os cartões reais da vitrine (data-testid="product-card" / DOM)
         com fotos WebP, preços (<del> + atual), descontos, parcelas e cores.
       - Ignora mini-banners do topo (/images/banner/).
       - Usa JSON-LD apenas para enriquecer/fallback (nunca descarta fotos/preços!).
       ============================================================ */
    private static function parse_catalog( string $html, string $shop_url ): array {
        $json_map = self::parse_catalog_json_map( $html, $shop_url );

        $items = [];
        if ( class_exists( 'DOMDocument' ) && class_exists( 'DOMXPath' ) ) {
            $items = self::parse_catalog_dom( $html, $shop_url, $json_map );
        }

        if ( ! $items || ! self::has_product_images( $items ) ) {
            $regex_items = self::parse_catalog_regex( $html, $shop_url, $json_map );
            if ( $regex_items && ( ! $items || self::has_product_images( $regex_items ) ) ) {
                $items = $regex_items;
            }
        }

        if ( ! $items && $json_map ) {
            $items = array_values( $json_map );
        }

        return array_values( $items );
    }

    private static function parse_catalog_dom( string $html, string $shop_url, array $json_map ): array {
        $previous = libxml_use_internal_errors( true );
        $dom      = new DOMDocument();
        $loaded   = $dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( ! $loaded ) {
            return [];
        }

        $xpath = new DOMXPath( $dom );
        $items = [];
        $seen  = [];

        // 1) Prioridade máxima: cartões oficiais de produto da Reserva INK
        $cards = $xpath->query( '//*[@data-testid="product-card" or @data-ink-labs-anchor="product_card" or @data-suggestion-item]' );
        if ( $cards && $cards->length > 0 ) {
            foreach ( $cards as $card ) {
                if ( ! $card instanceof DOMElement ) {
                    continue;
                }
                $link = $xpath->query( './/a[contains(@href, "/product/")]', $card )->item( 0 );
                if ( ! $link instanceof DOMElement ) {
                    continue;
                }
                $item = self::extract_dom_product_item( $xpath, $link, $card, $shop_url, $json_map, $seen );
                if ( $item ) {
                    $items[]               = $item;
                    $seen[ $item['url'] ] = true;
                }
            }
        }

        // 2) Fallback genérico por âncoras /product/ (ignorando mini-banners sem preço)
        if ( ! $items ) {
            $anchors = $xpath->query( '//a[contains(@href, "/product/")]' );
            if ( $anchors ) {
                foreach ( $anchors as $anchor ) {
                    if ( ! $anchor instanceof DOMElement || self::is_banner_anchor( $xpath, $anchor ) ) {
                        continue;
                    }
                    $container = self::find_product_container( $anchor );
                    $item      = self::extract_dom_product_item( $xpath, $anchor, $container, $shop_url, $json_map, $seen );
                    if ( $item ) {
                        $items[]               = $item;
                        $seen[ $item['url'] ] = true;
                    }
                }
            }
        }

        return $items;
    }

    private static function is_banner_anchor( DOMXPath $xpath, DOMElement $anchor ): bool {
        $imgs = $xpath->query( './/img', $anchor );
        if ( ! $imgs || 0 === $imgs->length ) {
            return false;
        }
        foreach ( $imgs as $img ) {
            $alt = self::text_lower( trim( $img->getAttribute( 'alt' ) ) );
            $src = trim( $img->getAttribute( 'src' ) );
            if ( false !== strpos( $alt, 'mini banner' ) || false !== stripos( $src, '/images/banner/' ) ) {
                return true;
            }
        }
        return false;
    }

    private static function extract_dom_product_item( DOMXPath $xpath, DOMElement $anchor, ?DOMElement $container, string $shop_url, array $json_map, array $seen ): ?array {
        $href = trim( $anchor->getAttribute( 'href' ) );
        if ( '' === $href ) {
            return null;
        }
        $url = self::normalize_product_url( self::absolute_url( $href, $shop_url ) );
        if ( isset( $seen[ $url ] ) ) {
            return null;
        }

        $scope    = $container ?: $anchor;
        $raw_text = self::clean_text( $scope->textContent );
        $meta     = $json_map[ $url ] ?? [];

        $name = self::find_product_name( $xpath, $anchor, $container, $url );
        if ( self::is_invalid_product_name( $name ) && ! empty( $meta['name'] ) ) {
            $name = (string) $meta['name'];
        }
        $name = self::clean_product_name( $name );
        if ( self::is_invalid_product_name( $name ) ) {
            $name = self::name_from_url_slug( $url );
        }
        if ( '' === $name ) {
            return null;
        }

        $images = self::find_product_images( $xpath, $anchor, $container, $shop_url );
        $img0   = $images[0] ?? ( (string) ( $meta['image'] ?? '' ) );
        $img1   = $images[1] ?? ( (string) ( $meta['image_hover'] ?? '' ) );

        $prices = self::extract_prices_from_dom( $xpath, $scope, $raw_text );
        if ( '' === $prices['current'] && ! empty( $meta['price'] ) ) {
            $prices['current']     = (string) $meta['price'];
            $prices['old']         = (string) ( $meta['old_price'] ?? '' );
            $prices['current_num'] = (float) ( $meta['current_num'] ?? 0.0 );
            $prices['old_num']     = (float) ( $meta['old_num'] ?? 0.0 );
        }

        $discount = self::extract_discount( $raw_text, $prices['old_num'], $prices['current_num'] );
        if ( '' === $discount && ! empty( $meta['discount'] ) ) {
            $discount = (string) $meta['discount'];
        }
        $inst = self::extract_installment( $raw_text );
        if ( '' === $inst && ! empty( $meta['installment'] ) ) {
            $inst = (string) $meta['installment'];
        }

        return [
            'name'        => $name,
            'url'         => $url,
            'image'       => $img0,
            'image_hover' => $img1,
            'old_price'   => $prices['old'],
            'price'       => $prices['current'],
            'savings'     => self::format_savings( $prices['old_num'], $prices['current_num'] ),
            'installment' => $inst,
            'discount'    => $discount,
            'swatches'    => self::find_color_swatches( $xpath, $scope ),
        ];
    }

    private static function extract_prices_from_dom( DOMXPath $xpath, DOMElement $scope, string $raw_text ): array {
        $prices = self::extract_prices( $raw_text );
        // Refina old_price diretamente da tag <del> quando presente no cartão
        $del_node = $xpath->query( './/del', $scope )->item( 0 );
        if ( $del_node instanceof DOMElement && preg_match( '/R\$\s*([0-9\.]+,[0-9]{2})/u', self::clean_text( $del_node->textContent ), $dm ) ) {
            $del_num = self::parse_brl_number( $dm[1] );
            if ( $del_num > 0 && $prices['current_num'] > 0 && $del_num > $prices['current_num'] ) {
                $prices['old']     = 'R$ ' . $dm[1];
                $prices['old_num'] = $del_num;
            }
        }
        return $prices;
    }

    private static function find_color_swatches( DOMXPath $xpath, DOMElement $scope ): array {
        $nodes = $xpath->query( './/*[@data-ink-store--color-swatches-target="swatch"]', $scope );
        if ( ! $nodes || 0 === $nodes->length ) {
            return [];
        }
        $out  = [];
        $seen = [];
        foreach ( $nodes as $n ) {
            if ( ! $n instanceof DOMElement ) {
                continue;
            }
            $style = (string) $n->getAttribute( 'style' );
            if ( preg_match( '/background-color\s*:\s*(#[0-9a-f]{3,6})/i', $style, $m ) ) {
                $hex = strtoupper( $m[1] );
                if ( isset( $seen[ $hex ] ) ) {
                    continue;
                }
                $seen[ $hex ] = true;
                $out[]        = [
                    'hex'   => $hex,
                    'label' => trim( (string) $n->getAttribute( 'title' ) ),
                ];
                if ( count( $out ) >= 6 ) {
                    break;
                }
            }
        }
        return $out;
    }

    private static function parse_catalog_json_map( string $html, string $shop_url ): array {
        $map = [];

        if ( preg_match_all( '~<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>~isu', $html, $scripts ) ) {
            foreach ( $scripts[1] as $raw ) {
                $data = json_decode( trim( $raw ), true );
                if ( ! is_array( $data ) ) {
                    continue;
                }
                $nodes = [];
                if ( isset( $data['@type'] ) && 'ItemList' === $data['@type'] && ! empty( $data['itemListElement'] ) ) {
                    foreach ( (array) $data['itemListElement'] as $el ) {
                        $nodes[] = is_array( $el['item'] ?? null ) ? $el['item'] : $el;
                    }
                } elseif ( isset( $data['@graph'] ) && is_array( $data['@graph'] ) ) {
                    $nodes = $data['@graph'];
                } elseif ( isset( $data['@type'] ) && 'Product' === $data['@type'] ) {
                    $nodes[] = $data;
                }
                foreach ( $nodes as $node ) {
                    if ( ! is_array( $node ) ) {
                        continue;
                    }
                    $url = isset( $node['url'] ) ? self::normalize_product_url( self::absolute_url( (string) $node['url'], $shop_url ) ) : '';
                    if ( '' === $url || false === stripos( $url, '/product/' ) || isset( $map[ $url ] ) ) {
                        continue;
                    }
                    $name = self::clean_product_name( (string) ( $node['name'] ?? '' ) );
                    if ( self::is_invalid_product_name( $name ) ) {
                        $name = self::name_from_url_slug( $url );
                    }
                    $imgs = [];
                    if ( ! empty( $node['image'] ) ) {
                        foreach ( (array) $node['image'] as $im ) {
                            $im_url = is_array( $im ) ? (string) ( $im['url'] ?? '' ) : (string) $im;
                            if ( $im_url !== '' && self::is_valid_product_image( $im_url ) ) {
                                $imgs[] = self::absolute_url( $im_url, $shop_url );
                            }
                        }
                    }
                    $offers  = is_array( $node['offers'] ?? null ) ? $node['offers'] : [];
                    $cur_num = isset( $offers['price'] ) ? (float) $offers['price'] : 0.0;
                    $old_num = isset( $offers['highPrice'] ) ? (float) $offers['highPrice'] : 0.0;
                    if ( $old_num <= $cur_num ) {
                        $old_num = 0.0;
                    }
                    $map[ $url ] = [
                        'name'        => $name,
                        'url'         => $url,
                        'image'       => $imgs[0] ?? '',
                        'image_hover' => $imgs[1] ?? '',
                        'old_price'   => $old_num > 0 ? self::format_brl( $old_num ) : '',
                        'price'       => $cur_num > 0 ? self::format_brl( $cur_num ) : '',
                        'old_num'     => $old_num,
                        'current_num' => $cur_num,
                        'savings'     => self::format_savings( $old_num, $cur_num ),
                        'installment' => $cur_num >= 60 ? '6x de ' . self::format_brl( $cur_num / 6 ) . ' sem juros' : '',
                        'discount'    => self::extract_discount( '', $old_num, $cur_num ),
                        'swatches'    => [],
                    ];
                }
            }
        }
        return $map;
    }

    private static function parse_catalog_regex( string $html, string $shop_url, array $json_map = [] ): array {
        $pattern = '~<a\b[^>]*href=["\']([^"\']*/product/[^"\']+)["\'][^>]*>(.*?)</a>~isu';
        if ( ! preg_match_all( $pattern, $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
            return [];
        }

        $items       = [];
        $seen        = [];
        $html_length = strlen( $html );

        foreach ( $matches as $match ) {
            $inner = (string) $match[2][0];
            if ( false !== stripos( $inner, 'Mini banner' ) || false !== stripos( $inner, '/images/banner/' ) ) {
                continue;
            }
            $href = html_entity_decode( (string) $match[1][0], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            $url  = self::normalize_product_url( self::absolute_url( $href, $shop_url ) );
            if ( isset( $seen[ $url ] ) ) {
                continue;
            }

            $offset = max( 0, (int) $match[0][1] - 250 );
            $length = min( 3400, $html_length - $offset );
            $window = substr( $html, $offset, $length );
            $meta   = $json_map[ $url ] ?? [];

            $name = '';
            if ( preg_match( '~<p\b[^>]*text-storefront-title[^>]*>(.*?)</p>~isu', $window, $tm ) ) {
                $name = self::clean_product_name( wp_strip_all_tags( $tm[1] ) );
            }
            if ( self::is_invalid_product_name( $name ) ) {
                $name = self::clean_product_name( wp_strip_all_tags( $inner ) );
            }
            if ( self::is_invalid_product_name( $name ) ) {
                if ( preg_match( '~<img\b[^>]*alt=["\']([^"\']+)["\']~isu', $inner . $window, $alt_match ) ) {
                    $cand = self::clean_product_name( $alt_match[1] );
                    if ( ! self::is_invalid_product_name( $cand ) && false === stripos( $cand, 'banner' ) ) {
                        $name = $cand;
                    }
                }
            }
            if ( self::is_invalid_product_name( $name ) && ! empty( $meta['name'] ) ) {
                $name = (string) $meta['name'];
            }
            if ( self::is_invalid_product_name( $name ) ) {
                $name = self::name_from_url_slug( $url );
            }
            if ( '' === $name ) {
                continue;
            }

            $text   = self::clean_text( wp_strip_all_tags( $window ) );
            $prices = self::extract_prices( $text );

            $imgs = [];
            if ( preg_match_all( '~<img\b[^>]*(?:data-src|data-lazy-src|src|data-original)=["\']([^"\']+)["\']~isu', $inner . $window, $im_matches ) ) {
                foreach ( $im_matches[1] as $raw_src ) {
                    $cand = html_entity_decode( trim( $raw_src ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
                    if ( self::is_valid_product_image( $cand ) ) {
                        $abs = self::absolute_url( $cand, $shop_url );
                        if ( ! in_array( $abs, $imgs, true ) ) {
                            $imgs[] = $abs;
                            if ( count( $imgs ) >= 2 ) {
                                break;
                            }
                        }
                    }
                }
            }

            $items[] = [
                'name'        => $name,
                'url'         => $url,
                'image'       => $imgs[0] ?? ( (string) ( $meta['image'] ?? '' ) ),
                'image_hover' => $imgs[1] ?? ( (string) ( $meta['image_hover'] ?? '' ) ),
                'old_price'   => $prices['old'],
                'price'       => $prices['current'],
                'savings'     => self::format_savings( $prices['old_num'], $prices['current_num'] ),
                'installment' => self::extract_installment( $text ),
                'discount'    => self::extract_discount( $text, $prices['old_num'], $prices['current_num'] ),
                'swatches'    => [],
            ];
            $seen[ $url ] = true;
        }

        return array_values( $items );
    }

    private static function find_product_container( DOMElement $anchor ): ?DOMElement {
        $node = $anchor;
        $best = null;
        for ( $i = 0; $i < 8 && $node && $node->parentNode; $i++ ) {
            $node = $node->parentNode;
            if ( ! $node instanceof DOMElement ) {
                continue;
            }
            $text = self::clean_text( $node->textContent );
            if ( false !== strpos( $text, 'R$' ) ) {
                $best = $node;
                if ( self::text_len( $text ) < 850 ) {
                    break;
                }
            }
        }
        return $best ?: ( $anchor->parentNode instanceof DOMElement ? $anchor->parentNode : null );
    }

    private static function find_product_name( DOMXPath $xpath, DOMElement $anchor, ?DOMElement $container, string $url ): string {
        $scope = $container ?: $anchor;

        // 1) Headings ou elementos com classes semânticas de título/nome no card
        $heading_nodes = $xpath->query(
            './/h1 | .//h2 | .//h3 | .//h4 | .//h5 | .//*[contains(translate(@class,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"title") or contains(translate(@class,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"name")]',
            $scope
        );
        if ( $heading_nodes ) {
            foreach ( $heading_nodes as $node ) {
                $cand = self::clean_product_name( $node->textContent );
                if ( ! self::is_invalid_product_name( $cand ) ) {
                    return $cand;
                }
            }
        }

        // 2) Links do produto no card (ignorando badges de desconto / preços)
        $links = $xpath->query( './/a[contains(@href, "/product/")]', $scope );
        if ( $links ) {
            foreach ( $links as $link ) {
                $cand = self::clean_product_name( $link->textContent );
                if ( ! self::is_invalid_product_name( $cand ) ) {
                    return $cand;
                }
            }
        }

        // 3) Atributo title do próprio link ou alt das imagens do card
        $anchor_title = self::clean_product_name( $anchor->getAttribute( 'title' ) );
        if ( ! self::is_invalid_product_name( $anchor_title ) ) {
            return $anchor_title;
        }
        $images = $xpath->query( './/img[@alt]', $scope );
        if ( $images ) {
            foreach ( $images as $image ) {
                $alt = self::clean_product_name( $image->getAttribute( 'alt' ) );
                if ( ! self::is_invalid_product_name( $alt ) && false === stripos( $alt, 'image' ) && false === stripos( $alt, 'foto' ) ) {
                    return $alt;
                }
            }
        }

        // 4) Parágrafos/spans limpos dentro do card que não sejam preço, desconto ou botão
        $text_nodes = $xpath->query( './/p | .//span | .//div', $scope );
        if ( $text_nodes ) {
            foreach ( $text_nodes as $tn ) {
                if ( $tn->childNodes->length > 2 ) {
                    continue;
                }
                $cand = self::clean_product_name( $tn->textContent );
                if ( ! self::is_invalid_product_name( $cand ) && self::text_len( $cand ) >= 5 && self::text_len( $cand ) <= 95 ) {
                    return $cand;
                }
            }
        }

        // 5) Fallback infalível pelo slug da URL do produto
        return self::name_from_url_slug( $url );
    }

    private static function clean_product_name( string $text ): string {
        $text = self::clean_text( $text );
        if ( '' === $text ) {
            return '';
        }
        // Remove redundância "Camiseta Camisa ..." vinda do schema da loja
        $text = (string) preg_replace( '/^Camiseta\s+(?=Camisa\b)/iu', '', $text );
        // Remove badges de desconto grudados no início ou fim (ex.: "22% OFF Camiseta..." ou "... 15% OFF")
        $text = (string) preg_replace( '/(?:^|\s)-?\d{1,2}\s*%\s*(?:OFF|de\s+desconto)(?=\s|$)/iu', ' ', $text );
        // Remove blocos de preço / parcelamento se o link englobava o card inteiro
        $text = (string) preg_replace( '/R\$\s*[0-9\.]+,[0-9]{2}.*$/u', '', $text );
        $text = (string) preg_replace( '/(?:até\s*)?\d+x\s+de\s+R\$.*$/iu', '', $text );
        $text = (string) preg_replace( '/\s+/u', ' ', $text );
        return trim( $text, " \t\n\r\0\x0B-|·•" );
    }

    private static function is_invalid_product_name( string $text ): bool {
        $t = trim( $text );
        if ( self::text_len( $t ) < 3 || self::text_len( $t ) > 120 ) {
            return true;
        }
        $low = self::text_lower( $t );
        $blocked = [
            '', 'ver detalhes', 'comprar', 'ver produto', 'detalhes', 'saiba mais',
            'novo', 'novidade', 'lançamento', 'lancamento', 'oferta', 'promoção', 'promocao',
            'destaque', 'mais vendido', 'esgotado', 'indisponível', 'indisponivel',
            'frete grátis', 'frete gratis', 'off', 'desconto', 'reserva ink', 'produto',
        ];
        if ( in_array( $low, $blocked, true ) ) {
            return true;
        }
        // Apenas percentual/badge de desconto
        if ( preg_match( '/^-?\s*\d{1,3}\s*%\s*(?:off|de desconto)?$/iu', $t ) ) {
            return true;
        }
        // Apenas valor monetário ou número isolado
        if ( preg_match( '/^(?:R\$\s*)?[0-9\.,]+$/u', $t ) ) {
            return true;
        }
        // Parcelamento puro
        if ( preg_match( '/^(?:até\s*)?\d+x\s+de\b/iu', $t ) ) {
            return true;
        }
        return false;
    }

    private static function name_from_url_slug( string $url ): string {
        $path = (string) wp_parse_url( $url, PHP_URL_PATH );
        $slug = rawurldecode( basename( rtrim( $path, '/' ) ) );
        if ( '' === $slug ) {
            return '';
        }
        // Remove sufixos hex/numéricos longos de SKU se existirem (ex.: -65f1a2b3 ou -123456)
        $slug = (string) preg_replace( '/-(?:[0-9a-f]{7,}|[0-9]{5,})$/i', '', $slug );
        $words = preg_split( '/[-_\s]+/u', trim( $slug ) );
        if ( ! is_array( $words ) || ! $words ) {
            return '';
        }
        $lower_words = [ 'de', 'da', 'do', 'das', 'dos', 'e', 'em', 'no', 'na', 'nos', 'nas', 'com', 'para', 'por', 'a', 'o', 'as', 'os', 'um', 'uma' ];
        $out = [];
        foreach ( $words as $idx => $w ) {
            if ( '' === $w ) {
                continue;
            }
            $lw = self::text_lower( $w );
            if ( $idx > 0 && in_array( $lw, $lower_words, true ) ) {
                $out[] = $lw;
            } elseif ( function_exists( 'mb_convert_case' ) ) {
                $out[] = mb_convert_case( $lw, MB_CASE_TITLE, 'UTF-8' );
            } else {
                $out[] = ucfirst( $lw );
            }
        }
        return trim( implode( ' ', $out ) );
    }

    private static function normalize_product_url( string $url ): string {
        $parts = wp_parse_url( $url );
        if ( ! $parts || empty( $parts['host'] ) ) {
            return $url;
        }
        $scheme = $parts['scheme'] ?? 'https';
        $path   = isset( $parts['path'] ) ? rtrim( $parts['path'], '/' ) : '';
        return $scheme . '://' . $parts['host'] . $path;
    }

    private static function is_valid_product_image( string $src ): bool {
        if ( '' === $src || 0 === stripos( $src, 'data:image' ) ) {
            return false;
        }
        if ( preg_match( '/\.(svg)(\?|$)/i', $src ) ) {
            return false;
        }
        if ( preg_match( '/(?:\/images\/banner\/|logo|favicon|sprite|placeholder-icon|pixel|spinner)/i', $src ) ) {
            return false;
        }
        return true;
    }

    private static function find_product_images( DOMXPath $xpath, DOMElement $anchor, ?DOMElement $container, string $shop_url ): array {
        $contexts = [ $anchor ];
        if ( $container ) {
            $contexts[] = $container;
        }
        $found = [];
        foreach ( $contexts as $context ) {
            $images = $xpath->query( './/img', $context );
            if ( ! $images ) {
                continue;
            }
            foreach ( $images as $image ) {
                $chosen = '';
                $srcset = trim( $image->getAttribute( 'srcset' ) );
                if ( $srcset ) {
                    $parts = array_map( 'trim', explode( ',', $srcset ) );
                    $last  = end( $parts );
                    $cand  = trim( explode( ' ', (string) $last )[0] );
                    if ( self::is_valid_product_image( $cand ) ) {
                        $chosen = self::absolute_url( $cand, $shop_url );
                    }
                }
                if ( '' === $chosen ) {
                    foreach ( [ 'data-src', 'data-lazy-src', 'data-original', 'src' ] as $attr ) {
                        $cand = trim( $image->getAttribute( $attr ) );
                        if ( self::is_valid_product_image( $cand ) ) {
                            $chosen = self::absolute_url( $cand, $shop_url );
                            break;
                        }
                    }
                }
                if ( '' !== $chosen && ! in_array( $chosen, $found, true ) ) {
                    $found[] = $chosen;
                    if ( count( $found ) >= 2 ) {
                        return $found;
                    }
                }
            }
        }
        return $found;
    }

    private static function parse_brl_number( string $raw ): float {
        $clean = str_replace( [ '.', ',' ], [ '', '.' ], $raw );
        return (float) $clean;
    }

    private static function format_brl( float $value ): string {
        return 'R$ ' . number_format( $value, 2, ',', '.' );
    }

    private static function format_savings( float $old_num, float $current_num ): string {
        if ( $old_num <= 0 || $current_num <= 0 || $old_num <= $current_num ) {
            return '';
        }
        $diff = $old_num - $current_num;
        if ( $diff < 1 ) {
            return '';
        }
        $formatted = ( floor( $diff ) == $diff )
            ? number_format( $diff, 0, ',', '.' )
            : number_format( $diff, 2, ',', '.' );
        return '-R$ ' . $formatted;
    }

    private static function extract_prices( string $text ): array {
        // Remove valores dentro de parcelamentos ("6x de R$ 21,50") para não confundir com preço à vista!
        $no_inst = (string) preg_replace( '/(?:até\s*)?\d+x\s+de\s+R\$\s*[0-9\.]+,[0-9]{2}/iu', '', $text );
        $prices  = [];
        $nums    = [];

        if ( preg_match_all( '/R\$\s*([0-9\.]+,[0-9]{2})/u', $no_inst, $matches ) ) {
            foreach ( $matches[1] as $raw ) {
                $num = self::parse_brl_number( $raw );
                if ( $num <= 0 ) {
                    continue;
                }
                $formatted = 'R$ ' . $raw;
                if ( ! in_array( $formatted, $prices, true ) ) {
                    $prices[] = $formatted;
                    $nums[]   = $num;
                }
            }
        }

        if ( count( $prices ) >= 2 ) {
            // Garante sempre: old = maior valor, current = menor valor
            if ( $nums[0] >= $nums[1] ) {
                return [
                    'old'         => $prices[0],
                    'current'     => $prices[1],
                    'old_num'     => $nums[0],
                    'current_num' => $nums[1],
                ];
            }
            return [
                'old'         => $prices[1],
                'current'     => $prices[0],
                'old_num'     => $nums[1],
                'current_num' => $nums[0],
            ];
        }

        return [
            'old'         => '',
            'current'     => $prices[0] ?? '',
            'old_num'     => 0.0,
            'current_num' => $nums[0] ?? 0.0,
        ];
    }

    private static function extract_installment( string $text ): string {
        if ( preg_match( '/(?:até\s*)?(\d+)x\s+de\s+R\$\s*([0-9\.]+,[0-9]{2})/iu', $text, $match ) ) {
            return absint( $match[1] ) . 'x de R$ ' . $match[2] . ' sem juros';
        }
        return '';
    }

    private static function extract_discount( string $text, float $old_num = 0.0, float $current_num = 0.0 ): string {
        if ( '' !== $text && preg_match( '/(\d{1,2})\s*%\s*OFF/iu', $text, $match ) ) {
            $pct = absint( $match[1] );
            if ( $pct > 0 && $pct < 95 ) {
                return $pct . '% OFF';
            }
        }
        if ( $old_num > 0 && $current_num > 0 && $old_num > $current_num ) {
            $pct = (int) round( ( 1 - ( $current_num / $old_num ) ) * 100 );
            if ( $pct >= 2 && $pct < 95 ) {
                return $pct . '% OFF';
            }
        }
        return '';
    }

    private static function clean_text( $text ): string {
        $text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        $text = preg_replace( '/\s+/u', ' ', $text );
        return trim( (string) $text );
    }

    private static function text_len( string $text ): int {
        return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
    }

    private static function text_lower( string $text ): string {
        return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
    }

    private static function text_stripos( string $haystack, string $needle ) {
        return function_exists( 'mb_stripos' ) ? mb_stripos( $haystack, $needle, 0, 'UTF-8' ) : stripos( $haystack, $needle );
    }

    private static function absolute_url( string $url, string $base ): string {
        if ( preg_match( '#^https?://#i', $url ) ) {
            return $url;
        }
        if ( 0 === strpos( $url, '//' ) ) {
            return 'https:' . $url;
        }
        $parts = wp_parse_url( $base );
        if ( ! $parts || empty( $parts['host'] ) ) {
            return $url;
        }
        $scheme = $parts['scheme'] ?? 'https';
        if ( 0 === strpos( $url, '/' ) ) {
            return $scheme . '://' . $parts['host'] . $url;
        }
        $path = isset( $parts['path'] ) ? rtrim( dirname( $parts['path'] ), '/' ) : '';
        return $scheme . '://' . $parts['host'] . $path . '/' . ltrim( $url, '/' );
    }

    private static function filtered_products( array $products, string $filter_override = '' ): array {
        $filter = trim( '' !== $filter_override ? $filter_override : (string) self::mod( 'filter' ) );
        if ( '' === $filter ) {
            return $products;
        }
        return array_values( array_filter( $products, static function ( array $product ) use ( $filter ): bool {
            return false !== self::text_stripos( (string) ( $product['name'] ?? '' ), $filter );
        } ) );
    }

    /**
     * Renderiza a vitrine Reserva INK (Home, Widget ou Shortcode).
     */
    public static function render( array $overrides = [] ): string {
        $context      = isset( $overrides['context'] ) ? sanitize_key( (string) $overrides['context'] ) : 'home';
        $force_enable = ! empty( $overrides['force_enable'] );

        if ( 'home' === $context && ( self::$home_rendered || ! self::mod( 'enabled' ) ) ) {
            return '';
        }
        if ( ! $force_enable && ! self::mod( 'enabled' ) && 'home' === $context ) {
            return '';
        }

        self::ensure_assets();

        $sort_ov  = isset( $overrides['sort'] ) ? sanitize_key( (string) $overrides['sort'] ) : '';
        $products = self::fetch_products( false, $sort_ov );
        $shop_url = esc_url_raw( rtrim( (string) self::mod( 'shop_url' ), '/' ) );

        if ( is_wp_error( $products ) ) {
            if ( current_user_can( 'manage_options' ) ) {
                return '<div class="cds-reserva-notice">Reserva INK: ' . esc_html( $products->get_error_message() ) . '</div>';
            }
            return '';
        }

        $filter_ov = isset( $overrides['filter'] ) ? sanitize_text_field( (string) $overrides['filter'] ) : '';
        $products  = self::filtered_products( $products, $filter_ov );
        $limit     = isset( $overrides['limit'] ) ? absint( $overrides['limit'] ) : absint( self::mod( 'limit' ) );
        $limit     = max( 1, min( 24, $limit ) );
        $products  = array_slice( $products, 0, $limit );
        if ( ! $products ) {
            return current_user_can( 'manage_options' ) ? '<div class="cds-reserva-notice">Nenhum produto corresponde ao filtro atual.</div>' : '';
        }

        $title        = isset( $overrides['title'] ) && '' !== trim( (string) $overrides['title'] ) ? (string) $overrides['title'] : (string) self::mod( 'title' );
        $subtitle     = isset( $overrides['subtitle'] ) && '' !== trim( (string) $overrides['subtitle'] ) ? (string) $overrides['subtitle'] : (string) self::mod( 'subtitle' );
        $eyebrow      = isset( $overrides['eyebrow_text'] ) && '' !== trim( (string) $overrides['eyebrow_text'] ) ? trim( (string) $overrides['eyebrow_text'] ) : trim( (string) self::mod( 'eyebrow_text' ) );
        $image_ratio  = isset( $overrides['image_ratio'] ) && '' !== $overrides['image_ratio'] ? sanitize_key( (string) $overrides['image_ratio'] ) : ( sanitize_key( (string) self::mod( 'image_ratio' ) ) ?: 'portrait' );
        $image_fit    = isset( $overrides['image_fit'] ) && '' !== $overrides['image_fit'] ? sanitize_key( (string) $overrides['image_fit'] ) : ( sanitize_key( (string) self::mod( 'image_fit' ) ) ?: 'contain' );
        $card_theme   = isset( $overrides['card_theme'] ) && '' !== $overrides['card_theme'] ? sanitize_key( (string) $overrides['card_theme'] ) : ( sanitize_key( (string) self::mod( 'card_theme' ) ) ?: 'auto' );
        $title_align  = isset( $overrides['title_align'] ) && '' !== $overrides['title_align'] ? sanitize_key( (string) $overrides['title_align'] ) : ( sanitize_key( (string) self::mod( 'title_align' ) ) ?: 'left' );
        $button_style = isset( $overrides['button_style'] ) && '' !== $overrides['button_style'] ? sanitize_key( (string) $overrides['button_style'] ) : ( sanitize_key( (string) self::mod( 'button_style' ) ) ?: 'solid' );
        $preset       = isset( $overrides['preset'] ) && '' !== $overrides['preset'] ? sanitize_key( (string) $overrides['preset'] ) : ( sanitize_key( (string) self::mod( 'preset' ) ) ?: 'premium' );
        $scroll_mode  = isset( $overrides['scroll_mode'] ) && '' !== $overrides['scroll_mode'] ? sanitize_key( (string) $overrides['scroll_mode'] ) : ( sanitize_key( (string) self::mod( 'scroll_mode' ) ) ?: 'smooth' );
        $scroll_step  = sanitize_key( (string) self::mod( 'scroll_step' ) ) ?: 'card';
        $nav_pos      = sanitize_key( (string) self::mod( 'nav_position' ) ) ?: 'both';
        $ind_style    = sanitize_key( (string) self::mod( 'indicator_style' ) ) ?: 'both';
        $preset       = in_array( $preset, [ 'premium', 'minimal', 'neon', 'compact' ], true ) ? $preset : 'premium';
        $scroll_mode  = in_array( $scroll_mode, [ 'smooth', 'marquee', 'grid' ], true ) ? $scroll_mode : 'smooth';
        $scroll_step  = in_array( $scroll_step, [ 'card', 'page' ], true ) ? $scroll_step : 'card';
        $nav_pos      = in_array( $nav_pos, [ 'both', 'overlay', 'header' ], true ) ? $nav_pos : 'both';
        $ind_style    = in_array( $ind_style, [ 'both', 'progress', 'dots', 'none' ], true ) ? $ind_style : 'both';
        $cols_desk_ov = isset( $overrides['columns_desktop'] ) ? max( 1, min( 6, absint( $overrides['columns_desktop'] ) ) ) : 0;
        $cols_mob     = max( 1, min( 2, absint( self::mod( 'columns_mobile' ) ) ) );
        $target       = self::mod( 'new_tab' ) ? ' target="_blank" rel="noopener sponsored"' : ' rel="sponsored"';
        $show_arrows  = (bool) self::mod( 'show_arrows' ) && 'grid' !== $scroll_mode;
        $show_dots    = (bool) self::mod( 'show_dots' ) && 'grid' !== $scroll_mode && 'none' !== $ind_style;
        $show_trust   = array_key_exists( 'show_trust', $overrides ) ? (bool) $overrides['show_trust'] : ( (bool) self::mod( 'show_trust' ) && 'sidebar' !== $context );
        $show_price   = array_key_exists( 'show_price', $overrides ) ? (bool) $overrides['show_price'] : (bool) self::mod( 'show_price' );
        $show_disc    = array_key_exists( 'show_discount', $overrides ) ? (bool) $overrides['show_discount'] : (bool) self::mod( 'show_discount' );
        $show_swatch  = array_key_exists( 'show_swatches', $overrides ) ? (bool) $overrides['show_swatches'] : (bool) self::mod( 'show_swatches' );

        // Avatar, Capa e Banner promocional (v5.6.0 — herda do Personalizador ou sobrescreve por Widget/Shortcode)
        $avatar_url   = esc_url_raw( isset( $overrides['avatar_url'] ) && '' !== trim( (string) $overrides['avatar_url'] ) ? (string) $overrides['avatar_url'] : (string) self::mod( 'avatar_url' ) );
        $avatar_shape = in_array( (string) ( $overrides['avatar_shape'] ?? self::mod( 'avatar_shape' ) ), [ 'circle', 'rounded' ], true ) ? (string) ( $overrides['avatar_shape'] ?? self::mod( 'avatar_shape' ) ) : 'circle';
        $cover_url    = esc_url_raw( isset( $overrides['cover_url'] ) && '' !== trim( (string) $overrides['cover_url'] ) ? (string) $overrides['cover_url'] : (string) self::mod( 'cover_url' ) );
        $cover_pos    = in_array( (string) ( $overrides['cover_position'] ?? self::mod( 'cover_position' ) ), [ 'center', 'top', 'bottom' ], true ) ? (string) ( $overrides['cover_position'] ?? self::mod( 'cover_position' ) ) : 'center';
        $cover_h_ov   = isset( $overrides['cover_height'] ) && absint( $overrides['cover_height'] ) > 0 ? max( 80, min( 300, absint( $overrides['cover_height'] ) ) ) : 0;
        $banner_url   = esc_url_raw( isset( $overrides['promo_banner_url'] ) && '' !== trim( (string) $overrides['promo_banner_url'] ) ? (string) $overrides['promo_banner_url'] : (string) self::mod( 'promo_banner_url' ) );
        $banner_link  = esc_url_raw( isset( $overrides['promo_banner_link'] ) && '' !== trim( (string) $overrides['promo_banner_link'] ) ? (string) $overrides['promo_banner_link'] : (string) self::mod( 'promo_banner_link' ) );
        $banner_alt   = trim( (string) ( ( isset( $overrides['promo_banner_alt'] ) && '' !== $overrides['promo_banner_alt'] ) ? $overrides['promo_banner_alt'] : self::mod( 'promo_banner_alt' ) ) );
        $banner_pos   = in_array( (string) ( $overrides['promo_banner_pos'] ?? self::mod( 'promo_banner_pos' ) ), [ 'above_products', 'below_products' ], true ) ? (string) ( $overrides['promo_banner_pos'] ?? self::mod( 'promo_banner_pos' ) ) : 'above_products';
        $accent_ov    = isset( $overrides['accent_color'] ) ? (string) sanitize_hex_color( (string) $overrides['accent_color'] ) : '';

        $classes = [
            'cds-reserva',
            'cds-reserva--carousel',
            'cds-reserva--preset-' . $preset,
            'cds-reserva--mode-' . $scroll_mode,
            'cds-reserva--nav-' . $nav_pos,
            'cds-reserva--ind-' . $ind_style,
            'cds-reserva--ctx-' . $context,
            'cds-reserva--theme-' . ( in_array( $card_theme, [ 'auto', 'dark', 'light' ], true ) ? $card_theme : 'auto' ),
            'cds-reserva--fit-' . ( in_array( $image_fit, [ 'contain', 'cover' ], true ) ? $image_fit : 'contain' ),
            'cds-reserva--ratio-' . ( in_array( $image_ratio, [ 'portrait', 'square', 'landscape' ], true ) ? $image_ratio : 'portrait' ),
            'cds-reserva--align-' . ( in_array( $title_align, [ 'left', 'center' ], true ) ? $title_align : 'left' ),
            'cds-reserva--button-' . ( in_array( $button_style, [ 'solid', 'outline', 'minimal' ], true ) ? $button_style : 'solid' ),
            'cds-reserva--mob-' . $cols_mob,
        ];
        if ( '' !== $cover_url ) {
            $classes[] = 'cds-reserva--has-cover';
        }
        if ( '' !== $avatar_url ) {
            $classes[] = 'cds-reserva--has-avatar';
            $classes[] = 'cds-reserva--avatar-' . $avatar_shape;
        }
        $inline_parts = [];
        if ( $cols_desk_ov > 0 ) {
            $inline_parts[] = '--cds-reserva-cols-desktop:' . $cols_desk_ov;
        }
        if ( $cover_h_ov > 0 ) {
            $inline_parts[] = '--cds-reserva-cover-h:' . $cover_h_ov . 'px';
        }
        if ( '' !== $accent_ov ) {
            $inline_parts[] = '--cds-reserva-accent:' . $accent_ov;
        }
        $inline_style = $inline_parts ? ' style="' . esc_attr( implode( ';', $inline_parts ) . ';' ) . '"' : '';

        $render_promo_banner = static function () use ( $banner_url, $banner_link, $banner_alt, $shop_url, $target, $title ): string {
            if ( '' === $banner_url ) {
                return '';
            }
            $href = '' !== $banner_link ? $banner_link : $shop_url;
            $alt  = '' !== $banner_alt ? $banner_alt : sprintf( __( 'Banner promocional %s', 'cidadedosims' ), $title );
            [ $bw, $bh ] = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
                ? \CidadeDoSims\Theme\Performance\CoreWebVitals::resolve_image_dims( $banner_url )
                : [ 0, 0 ];
            return '<div class="cds-reserva__promo"><a class="cds-reserva__promo-link" href="' . esc_url( $href ) . '"' . $target . '>'
                 . '<img class="cds-reserva__promo-img" src="' . esc_url( $banner_url ) . '" alt="' . esc_attr( $alt ) . '" width="' . ( $bw ?: 1200 ) . '" height="' . ( $bh ?: 260 ) . '" loading="lazy" decoding="async">'
                 . '</a></div>';
        };

        $ico_bag   = '<svg class="cds-reserva__ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
        $ico_prev  = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>';
        $ico_next  = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';
        $ico_ext   = '<svg class="cds-reserva-card__btn-ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg>';
        $ico_arrow = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';

        ob_start();
        ?>
        <section class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"<?php echo $inline_style; ?> aria-label="<?php echo esc_attr( $title ); ?>" data-scroll-mode="<?php echo esc_attr( $scroll_mode ); ?>" data-scroll-step="<?php echo esc_attr( $scroll_step ); ?>" data-autoplay="<?php echo self::mod( 'autoplay' ) ? '1' : '0'; ?>" data-interval="<?php echo esc_attr( (string) ( max( 2, min( 12, absint( self::mod( 'autoplay_seconds' ) ) ) ) * 1000 ) ); ?>">
            <div class="cds-reserva__shell">
                <?php if ( '' !== $cover_url ) : ?>
                    <div class="cds-reserva__cover" style="background-image:url('<?php echo esc_url( $cover_url ); ?>');background-position:center <?php echo esc_attr( $cover_pos ); ?>;" aria-hidden="true"></div>
                <?php endif; ?>

                <div class="cds-reserva__inner">
                <?php if ( '' !== $avatar_url || self::mod( 'show_eyebrow' ) || self::mod( 'show_title' ) || self::mod( 'show_subtitle' ) || self::mod( 'show_all' ) || $show_arrows ) : ?>
                    <header class="cds-reserva__header">
                        <div class="cds-reserva__brand">
                            <?php if ( '' !== $avatar_url ) :
                                $av_dim = max( 40, min( 104, absint( self::mod( 'avatar_size' ) ) ) );
                            ?>
                                <a class="cds-reserva__avatar" href="<?php echo esc_url( $shop_url ); ?>"<?php echo $target; ?> aria-label="<?php echo esc_attr( $title ); ?>">
                                    <img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" width="<?php echo esc_attr( (string) $av_dim ); ?>" height="<?php echo esc_attr( (string) $av_dim ); ?>" loading="lazy" decoding="async">
                                </a>
                            <?php endif; ?>
                            <div class="cds-reserva__heading">
                                <?php if ( self::mod( 'show_eyebrow' ) && '' !== $eyebrow ) : ?>
                                    <span class="cds-reserva__eyebrow">
                                        <span class="cds-reserva__eyebrow-dot" aria-hidden="true"></span>
                                        <?php echo $ico_bag; ?>
                                        <span class="cds-reserva__eyebrow-txt"><?php echo esc_html( $eyebrow ); ?></span>
                                    </span>
                                <?php endif; ?>
                                <?php if ( self::mod( 'show_title' ) && '' !== $title ) : ?>
                                    <h2 class="cds-reserva__title"><?php echo esc_html( $title ); ?></h2>
                                <?php endif; ?>
                                <?php if ( self::mod( 'show_subtitle' ) && '' !== $subtitle ) : ?>
                                    <p class="cds-reserva__subtitle"><?php echo esc_html( $subtitle ); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ( self::mod( 'show_all' ) || $show_arrows ) : ?>
                            <div class="cds-reserva__actions">
                                <?php if ( self::mod( 'show_all' ) ) : ?>
                                    <a class="cds-reserva__all" href="<?php echo esc_url( $shop_url ); ?>"<?php echo $target; ?>>
                                        <span class="cds-reserva__all-txt"><?php echo esc_html( (string) self::mod( 'all_label' ) ); ?></span>
                                        <?php echo $ico_arrow; ?>
                                    </a>
                                <?php endif; ?>
                                <?php if ( $show_arrows ) : ?>
                                    <div class="cds-reserva__controls" aria-label="<?php esc_attr_e( 'Navegação da vitrine', 'cidadedosims' ); ?>">
                                        <button class="cds-reserva__nav cds-reserva__nav--prev" type="button" aria-label="<?php esc_attr_e( 'Produto anterior', 'cidadedosims' ); ?>"><?php echo $ico_prev; ?></button>
                                        <button class="cds-reserva__nav cds-reserva__nav--next" type="button" aria-label="<?php esc_attr_e( 'Próximo produto', 'cidadedosims' ); ?>"><?php echo $ico_next; ?></button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </header>
                <?php endif; ?>

                <?php if ( 'above_products' === $banner_pos ) { echo $render_promo_banner(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                <div class="cds-reserva__stage">
                <?php if ( $show_arrows ) : ?>
                    <button class="cds-reserva__side-nav cds-reserva__side-nav--prev cds-reserva__nav--prev" type="button" aria-label="<?php esc_attr_e( 'Produto anterior', 'cidadedosims' ); ?>"><?php echo $ico_prev; ?></button>
                    <button class="cds-reserva__side-nav cds-reserva__side-nav--next cds-reserva__nav--next" type="button" aria-label="<?php esc_attr_e( 'Próximo produto', 'cidadedosims' ); ?>"><?php echo $ico_next; ?></button>
                <?php endif; ?>
                <div class="cds-reserva__viewport">
                    <div class="cds-reserva__products" tabindex="0" role="group" aria-roledescription="carrossel" aria-label="<?php esc_attr_e( 'Produtos da loja', 'cidadedosims' ); ?>">
                    <?php foreach ( $products as $product ) :
                        $prod_url   = (string) ( $product['url'] ?? '' );
                        $prod_name  = self::clean_product_name( (string) ( $product['name'] ?? '' ) );
                        if ( self::is_invalid_product_name( $prod_name ) ) {
                            $prod_name = self::name_from_url_slug( $prod_url ) ?: __( 'Camiseta Elvis Play Live', 'cidadedosims' );
                        }
                        $prod_img   = (string) ( $product['image'] ?? '' );
                        $prod_hover = (string) ( $product['image_hover'] ?? '' );
                        $prod_disc  = (string) ( $product['discount'] ?? '' );
                        $prod_old   = (string) ( $product['old_price'] ?? '' );
                        $prod_price = (string) ( $product['price'] ?? '' );
                        $prod_save  = (string) ( $product['savings'] ?? '' );
                        $prod_inst  = (string) ( $product['installment'] ?? '' );
                        $prod_sw    = is_array( $product['swatches'] ?? null ) ? $product['swatches'] : [];
                    ?>
                        <article class="cds-reserva-card<?php echo $prod_hover ? ' has-hover-img' : ''; ?>">
                            <a class="cds-reserva-card__media" href="<?php echo esc_url( $prod_url ); ?>"<?php echo $target; ?> aria-label="<?php echo esc_attr( 'Ver ' . $prod_name ); ?>">
                                <?php if ( '' !== $prod_img ) : ?>
                                    <img class="cds-reserva-card__img cds-reserva-card__img--primary" src="<?php echo esc_url( $prod_img ); ?>" alt="<?php echo esc_attr( $prod_name ); ?>" width="480" height="528" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                    <?php if ( '' !== $prod_hover && $prod_hover !== $prod_img ) : ?>
                                        <img class="cds-reserva-card__img cds-reserva-card__img--hover" src="<?php echo esc_url( $prod_hover ); ?>" alt="" width="480" height="528" aria-hidden="true" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                                    <?php endif; ?>
                                <?php else : ?>
                                    <span class="cds-reserva-card__placeholder">Elvis Play Live</span>
                                <?php endif; ?>
                                <?php if ( $show_disc && '' !== $prod_disc ) : ?>
                                    <span class="cds-reserva-card__badge"><?php echo esc_html( $prod_disc ); ?></span>
                                <?php endif; ?>
                                <span class="cds-reserva-card__peek" aria-hidden="true"><?php esc_html_e( 'Ver estampa', 'cidadedosims' ); ?></span>
                            </a>

                            <div class="cds-reserva-card__body">
                                <h3 class="cds-reserva-card__name">
                                    <a href="<?php echo esc_url( $prod_url ); ?>"<?php echo $target; ?> title="<?php echo esc_attr( $prod_name ); ?>"><?php echo esc_html( $prod_name ); ?></a>
                                </h3>

                                <?php if ( $show_swatch && ! empty( $prod_sw ) ) : ?>
                                    <div class="cds-reserva-card__swatches" aria-label="<?php esc_attr_e( 'Cores disponíveis', 'cidadedosims' ); ?>">
                                        <?php foreach ( array_slice( $prod_sw, 0, 5 ) as $sw ) :
                                            $sw_hex = sanitize_hex_color( (string) ( $sw['hex'] ?? '' ) );
                                            if ( ! $sw_hex ) { continue; }
                                            $sw_lbl = (string) ( $sw['label'] ?? '' );
                                        ?>
                                            <span class="cds-reserva-card__swatch" style="background-color:<?php echo esc_attr( $sw_hex ); ?>"<?php echo '' !== $sw_lbl ? ' title="' . esc_attr( $sw_lbl ) . '"' : ''; ?>></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="cds-reserva-card__pricing">
                                    <?php if ( $show_price && self::mod( 'show_old_price' ) && '' !== $prod_old ) : ?>
                                        <div class="cds-reserva-card__old-row">
                                            <span class="cds-reserva-card__old"><?php echo esc_html( $prod_old ); ?></span>
                                            <?php if ( self::mod( 'show_savings' ) && '' !== $prod_save ) : ?>
                                                <span class="cds-reserva-card__savings"><?php echo esc_html( $prod_save ); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $show_price && '' !== $prod_price ) : ?>
                                        <div class="cds-reserva-card__price"><?php echo esc_html( $prod_price ); ?></div>
                                    <?php endif; ?>
                                    <?php if ( $show_price && self::mod( 'show_installment' ) && '' !== $prod_inst ) : ?>
                                        <div class="cds-reserva-card__installment"><?php echo esc_html( $prod_inst ); ?></div>
                                    <?php endif; ?>
                                </div>

                                <?php if ( self::mod( 'show_button' ) ) : ?>
                                    <a class="cds-reserva-card__button" href="<?php echo esc_url( $prod_url ); ?>"<?php echo $target; ?>>
                                        <span class="cds-reserva-card__btn-txt"><?php echo esc_html( (string) self::mod( 'button_label' ) ); ?></span>
                                        <?php echo $ico_ext; ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    </div>
                </div>
                </div><!-- /.cds-reserva__stage -->

                <?php if ( 'below_products' === $banner_pos ) { echo $render_promo_banner(); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

                <?php if ( $show_dots || $show_trust ) : ?>
                    <footer class="cds-reserva__footer">
                        <?php if ( $show_dots ) : ?>
                            <div class="cds-reserva__nav-strip">
                                <div class="cds-reserva__progress" aria-hidden="true"><span class="cds-reserva__progress-fill"></span></div>
                                <div class="cds-reserva__dots" role="tablist" aria-label="<?php esc_attr_e( 'Páginas da vitrine', 'cidadedosims' ); ?>"></div>
                                <span class="cds-reserva__counter" aria-live="polite" hidden></span>
                            </div>
                        <?php endif; ?>
                        <?php if ( $show_trust ) : ?>
                            <div class="cds-reserva__trust" aria-label="<?php esc_attr_e( 'Garantias da loja oficial', 'cidadedosims' ); ?>">
                                <span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg><?php esc_html_e( 'Produção oficial Reserva INK', 'cidadedosims' ); ?></span>
                                <span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg><?php esc_html_e( 'Até 6x sem juros', 'cidadedosims' ); ?></span>
                                <span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg><?php esc_html_e( 'Entrega em todo o Brasil', 'cidadedosims' ); ?></span>
                            </div>
                        <?php endif; ?>
                    </footer>
                <?php endif; ?>
                </div><!-- /.cds-reserva__inner -->
            </div>
        </section>
        <?php
        $html = (string) ob_get_clean();
        if ( '' !== $html && 'home' === $context ) {
            self::$home_rendered = true;
        }
        return $html;
    }

    public static function render_home_position( string $position ): void {
        self::render_site_position( $position );
    }

    /**
     * Renderiza a vitrine automaticamente na posição escolhida em qualquer parte do site (v5.6.0).
     */
    public static function render_site_position( string $slot ): void {
        static $rendered = false;
        if ( $rendered || ! self::mod( 'enabled' ) ) {
            return;
        }
        $pos = (string) self::mod( 'position' );
        if ( 'hidden' === $pos ) {
            return;
        }

        $is_home_first = ( is_home() || is_front_page() ) && ! is_paged();
        $match         = false;
        $ctx           = 'home';

        if ( 'before_footer' === $slot && 'before_footer' === $pos ) {
            $match = true;
            $ctx   = 'full';
        } elseif ( 'after_post' === $slot && is_singular( 'post' ) && in_array( $pos, [ 'after_post', 'home_and_posts' ], true ) ) {
            $match = true;
            $ctx   = 'post';
        } elseif ( $is_home_first ) {
            if ( $pos === $slot ) {
                $match = true;
                $ctx   = 'after_hero' === $slot ? 'full' : 'home';
            } elseif ( 'home_and_posts' === $pos && 'before_news' === $slot ) {
                $match = true;
                $ctx   = 'home';
            }
        }

        if ( ! $match ) {
            return;
        }

        $html = self::render( [ 'context' => $ctx, 'force_enable' => true ] );
        if ( '' !== $html ) {
            $rendered = true;
            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML sanitizado em render().
        }
    }

    public static function register_tools_page(): void {
        add_theme_page(
            __( 'Reserva INK', 'cidadedosims' ),
            __( 'Reserva INK', 'cidadedosims' ),
            'manage_options',
            'cds-reserva-ink',
            [ __CLASS__, 'tools_page' ]
        );
    }

    public static function tools_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $last_sync = get_option( self::LAST_SYNC_OPTION, '' );
        $products  = self::fetch_products( false );
        $cz_url    = admin_url( 'customize.php?autofocus[section]=cds_reserva_ink' );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Loja Reserva INK — Cidade dos Sims', 'cidadedosims' ); ?></h1>
            <p><?php esc_html_e( 'Vitrine integrada ao tema (Home, Widget "CDS — Loja Reserva INK" em Aparência → Widgets e shortcode [cds_reserva_ink]).', 'cidadedosims' ); ?></p>
            <p>
                <strong><?php esc_html_e( 'Vitrine na Home:', 'cidadedosims' ); ?></strong>
                <?php echo self::mod( 'enabled' ) ? '<span style="color:#16803a;font-weight:700">' . esc_html__( 'Ativada', 'cidadedosims' ) . '</span>' : '<span style="color:#b32d2e;font-weight:700">' . esc_html__( 'Desativada', 'cidadedosims' ) . '</span>'; ?>
                &nbsp;·&nbsp;
                <strong><?php esc_html_e( 'Última sincronização:', 'cidadedosims' ); ?></strong>
                <?php echo $last_sync ? esc_html( $last_sync ) : esc_html__( 'ainda não realizada', 'cidadedosims' ); ?>
            </p>
            <?php if ( isset( $_GET['cds_reserva_synced'] ) && 'ok' === $_GET['cds_reserva_synced'] ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Vitrine sincronizada com a Reserva INK (cache atualizado).', 'cidadedosims' ); ?></p></div>
            <?php elseif ( isset( $_GET['cds_reserva_synced'] ) && 'error' === $_GET['cds_reserva_synced'] ) : ?>
                <div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Não foi possível atualizar agora. Se existir uma sincronização anterior, o tema continua usando esses produtos.', 'cidadedosims' ); ?></p></div>
            <?php endif; ?>

            <div style="display:flex;gap:10px;align-items:center;margin:16px 0 22px;flex-wrap:wrap">
                <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0">
                    <input type="hidden" name="action" value="cds_reserva_clear_cache">
                    <?php wp_nonce_field( 'cds_reserva_clear_cache' ); ?>
                    <?php submit_button( __( 'Sincronizar catálogo agora', 'cidadedosims' ), 'primary', 'submit', false ); ?>
                </form>
                <a class="button button-secondary" href="<?php echo esc_url( $cz_url ); ?>"><?php esc_html_e( 'Personalizar visual ao vivo', 'cidadedosims' ); ?></a>
            </div>

            <?php if ( is_array( $products ) && $products ) : ?>
                <h2><?php printf( esc_html__( 'Prévia do catálogo sincronizado (%d produtos)', 'cidadedosims' ), count( $products ) ); ?></h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:14px;max-width:1100px;margin-top:12px">
                    <?php foreach ( array_slice( $products, 0, 12 ) as $p ) : ?>
                        <div style="background:#fff;border:1px solid #dcdcde;border-radius:12px;overflow:hidden;display:flex;flex-direction:column">
                            <?php if ( ! empty( $p['image'] ) ) : ?>
                                <div style="aspect-ratio:4/5;background:#f4f5f7;display:grid;place-items:center;padding:8px">
                                    <img src="<?php echo esc_url( $p['image'] ); ?>" alt="" style="max-width:100%;max-height:100%;object-fit:contain" referrerpolicy="no-referrer">
                                </div>
                            <?php endif; ?>
                            <div style="padding:10px 12px;display:flex;flex-direction:column;gap:4px">
                                <strong style="font-size:13px;line-height:1.3"><?php echo esc_html( $p['name'] ?? '' ); ?></strong>
                                <span style="font-size:12px;color:#059669;font-weight:700"><?php echo esc_html( trim( ( $p['price'] ?? '' ) . ' ' . ( ! empty( $p['discount'] ) ? '(' . $p['discount'] . ')' : '' ) ) ); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    public static function clear_cache_action(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Sem permissão.', 'cidadedosims' ) );
        }
        check_admin_referer( 'cds_reserva_clear_cache' );
        self::delete_cache();
        $result = self::fetch_products( true );
        $status = is_wp_error( $result ) ? 'error' : 'ok';
        wp_safe_redirect( add_query_arg( [ 'page' => 'cds-reserva-ink', 'cds_reserva_synced' => $status ], admin_url( 'themes.php' ) ) );
        exit;
    }

    private static function delete_cache(): void {
        global $wpdb;
        foreach ( [ self::CACHE_PREFIX, self::PREV_CACHE_PREFIX, self::LEGACY_CACHE_PREFIX ] as $prefix ) {
            $like_transient = $wpdb->esc_like( '_transient_' . $prefix ) . '%';
            $like_timeout   = $wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%';
            $like_fallback  = $wpdb->esc_like( $prefix ) . '%_fallback';
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
                $like_transient,
                $like_timeout,
                $like_fallback
            ) );
        }
    }
}

/**
 * Widget oficial WordPress: CDS — Loja Reserva INK (Camisas do Canal)
 * Funciona na Barra Lateral (modo compacto automático) e em Seções Compactas abaixo do conteúdo.
 */
class CDS_Reserva_INK_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'cds_reserva_ink_widget',
            __( 'CDS — Loja Reserva INK (Camisas)', 'cidadedosims' ),
            [
                'description' => __( 'Exibe o carrossel de camisetas oficiais da Loja Reserva INK na barra lateral ou nas seções compactas.', 'cidadedosims' ),
            ]
        );
    }

    public function widget( $args, $instance ): void {
        $is_sections = function_exists( 'cds_effective_sidebar_position' ) && 'sections' === cds_effective_sidebar_position();
        $context     = $is_sections ? 'section' : 'sidebar';
        $cols_desk   = $is_sections
            ? max( 1, min( 6, absint( $instance['columns'] ?? 4 ) ) )
            : 1;

        $ov = [
            'context'         => $context,
            'force_enable'    => true,
            'title'           => sanitize_text_field( (string) ( $instance['title'] ?? '' ) ),
            'subtitle'        => sanitize_text_field( (string) ( $instance['subtitle'] ?? '' ) ),
            'eyebrow_text'    => sanitize_text_field( (string) ( $instance['eyebrow_text'] ?? '' ) ),
            'limit'           => max( 1, min( 24, absint( $instance['limit'] ?? 8 ) ) ),
            'sort'            => sanitize_key( (string) ( $instance['sort'] ?? '' ) ),
            'filter'          => sanitize_text_field( (string) ( $instance['filter'] ?? '' ) ),
            'columns_desktop' => $cols_desk,
            'card_theme'      => sanitize_key( (string) ( $instance['card_theme'] ?? '' ) ),
            'image_fit'       => sanitize_key( (string) ( $instance['image_fit'] ?? '' ) ),
            'image_ratio'     => sanitize_key( (string) ( $instance['image_ratio'] ?? '' ) ),
            'title_align'     => sanitize_key( (string) ( $instance['title_align'] ?? '' ) ),
            'button_style'    => sanitize_key( (string) ( $instance['button_style'] ?? '' ) ),
            'preset'          => sanitize_key( (string) ( $instance['preset'] ?? '' ) ),
            'scroll_mode'     => sanitize_key( (string) ( $instance['scroll_mode'] ?? '' ) ),
            'accent_color'    => sanitize_hex_color( (string) ( $instance['accent_color'] ?? '' ) ) ?: '',
            'avatar_url'      => esc_url_raw( (string) ( $instance['avatar_url'] ?? '' ) ),
            'avatar_shape'    => sanitize_key( (string) ( $instance['avatar_shape'] ?? '' ) ) ?: 'circle',
            'cover_url'       => esc_url_raw( (string) ( $instance['cover_url'] ?? '' ) ),
            'cover_height'    => absint( $instance['cover_height'] ?? 0 ),
            'cover_position'  => sanitize_key( (string) ( $instance['cover_position'] ?? '' ) ) ?: 'center',
            'promo_banner_url'  => esc_url_raw( (string) ( $instance['promo_banner_url'] ?? '' ) ),
            'promo_banner_link' => esc_url_raw( (string) ( $instance['promo_banner_link'] ?? '' ) ),
            'promo_banner_pos'  => sanitize_key( (string) ( $instance['promo_banner_pos'] ?? '' ) ) ?: 'above_products',
        ];
        if ( isset( $instance['show_price'] ) )    { $ov['show_price']    = '1' === (string) $instance['show_price']; }
        if ( isset( $instance['show_discount'] ) ) { $ov['show_discount'] = '1' === (string) $instance['show_discount']; }
        if ( isset( $instance['show_swatches'] ) ) { $ov['show_swatches'] = '1' === (string) $instance['show_swatches']; }
        if ( isset( $instance['show_trust'] ) )    { $ov['show_trust']    = '1' === (string) $instance['show_trust']; }

        $html = CDS_Reserva_INK::render( $ov );
        if ( '' === $html ) {
            return;
        }
        echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public function form( $instance ): void {
        $title         = (string) ( $instance['title'] ?? '' );
        $subtitle      = (string) ( $instance['subtitle'] ?? '' );
        $eyebrow       = (string) ( $instance['eyebrow_text'] ?? '' );
        $limit         = absint( $instance['limit'] ?? 8 );
        $columns       = absint( $instance['columns'] ?? 4 );
        $sort          = (string) ( $instance['sort'] ?? '' );
        $filter        = (string) ( $instance['filter'] ?? '' );
        $avatar_url    = (string) ( $instance['avatar_url'] ?? '' );
        $avatar_shape  = (string) ( $instance['avatar_shape'] ?? 'circle' );
        $cover_url     = (string) ( $instance['cover_url'] ?? '' );
        $cover_height  = absint( $instance['cover_height'] ?? 140 );
        $cover_pos     = (string) ( $instance['cover_position'] ?? 'center' );
        $banner_url    = (string) ( $instance['promo_banner_url'] ?? '' );
        $banner_link   = (string) ( $instance['promo_banner_link'] ?? '' );
        $banner_pos    = (string) ( $instance['promo_banner_pos'] ?? 'above_products' );
        $card_theme    = (string) ( $instance['card_theme'] ?? '' );
        $image_fit     = (string) ( $instance['image_fit'] ?? '' );
        $image_ratio   = (string) ( $instance['image_ratio'] ?? '' );
        $title_align   = (string) ( $instance['title_align'] ?? '' );
        $button_style  = (string) ( $instance['button_style'] ?? '' );
        $preset        = (string) ( $instance['preset'] ?? '' );
        $scroll_mode   = (string) ( $instance['scroll_mode'] ?? '' );
        $accent_color  = (string) ( $instance['accent_color'] ?? '' );
        $show_price    = (string) ( $instance['show_price'] ?? '1' );
        $show_discount = (string) ( $instance['show_discount'] ?? '1' );
        $show_swatches = (string) ( $instance['show_swatches'] ?? '1' );
        $show_trust    = (string) ( $instance['show_trust'] ?? '0' );

        $media_fn = function_exists( 'cds_render_widget_media_field' );
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Título (vazio = padrão do Personalizador):', 'cidadedosims' ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" placeholder="Loja Elvis Play Live">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'subtitle' ) ); ?>"><?php esc_html_e( 'Subtítulo (opcional):', 'cidadedosims' ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'subtitle' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'subtitle' ) ); ?>" type="text" value="<?php echo esc_attr( $subtitle ); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'eyebrow_text' ) ); ?>"><?php esc_html_e( 'Selo oficial acima do título (opcional):', 'cidadedosims' ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'eyebrow_text' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'eyebrow_text' ) ); ?>" type="text" value="<?php echo esc_attr( $eyebrow ); ?>" placeholder="Loja Oficial · Reserva INK">
        </p>

        <details open style="border:1px solid #dcdcde;border-radius:8px;padding:8px 10px;margin:10px 0;background:#f9fafb">
            <summary style="font-weight:700;cursor:pointer"><?php esc_html_e( 'Avatar, Capa e Banner Personalizado', 'cidadedosims' ); ?></summary>
            <?php
            if ( $media_fn ) {
                cds_render_widget_media_field( $this->get_field_id( 'avatar_url' ), $this->get_field_name( 'avatar_url' ), __( 'Foto / Avatar da loja:', 'cidadedosims' ), $avatar_url );
            } else {
                echo '<p><label>' . esc_html__( 'Foto / Avatar (URL):', 'cidadedosims' ) . '</label><input class="widefat" type="url" name="' . esc_attr( $this->get_field_name( 'avatar_url' ) ) . '" value="' . esc_attr( $avatar_url ) . '"></p>';
            }
            ?>
            <p>
                <label for="<?php echo esc_attr( $this->get_field_id( 'avatar_shape' ) ); ?>"><?php esc_html_e( 'Formato do avatar:', 'cidadedosims' ); ?></label>
                <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'avatar_shape' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'avatar_shape' ) ); ?>">
                    <option value="circle" <?php selected( $avatar_shape, 'circle' ); ?>><?php esc_html_e( 'Redondo', 'cidadedosims' ); ?></option>
                    <option value="rounded" <?php selected( $avatar_shape, 'rounded' ); ?>><?php esc_html_e( 'Quadrado arredondado', 'cidadedosims' ); ?></option>
                </select>
            </p>
            <?php
            if ( $media_fn ) {
                cds_render_widget_media_field( $this->get_field_id( 'cover_url' ), $this->get_field_name( 'cover_url' ), __( 'Imagem de Capa no topo:', 'cidadedosims' ), $cover_url );
            } else {
                echo '<p><label>' . esc_html__( 'Capa (URL):', 'cidadedosims' ) . '</label><input class="widefat" type="url" name="' . esc_attr( $this->get_field_name( 'cover_url' ) ) . '" value="' . esc_attr( $cover_url ) . '"></p>';
            }
            ?>
            <p style="display:flex;gap:8px;align-items:center">
                <label style="flex:1"><?php esc_html_e( 'Altura capa (px):', 'cidadedosims' ); ?>
                    <input class="widefat" type="number" min="80" max="300" name="<?php echo esc_attr( $this->get_field_name( 'cover_height' ) ); ?>" value="<?php echo esc_attr( (string) $cover_height ); ?>">
                </label>
                <label style="flex:1"><?php esc_html_e( 'Posição capa:', 'cidadedosims' ); ?>
                    <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'cover_position' ) ); ?>">
                        <option value="center" <?php selected( $cover_pos, 'center' ); ?>>Centro</option>
                        <option value="top" <?php selected( $cover_pos, 'top' ); ?>>Topo</option>
                        <option value="bottom" <?php selected( $cover_pos, 'bottom' ); ?>>Base</option>
                    </select>
                </label>
            </p>
            <?php
            if ( $media_fn ) {
                cds_render_widget_media_field( $this->get_field_id( 'promo_banner_url' ), $this->get_field_name( 'promo_banner_url' ), __( 'Banner promocional clicável:', 'cidadedosims' ), $banner_url );
            } else {
                echo '<p><label>' . esc_html__( 'Banner promocional (URL):', 'cidadedosims' ) . '</label><input class="widefat" type="url" name="' . esc_attr( $this->get_field_name( 'promo_banner_url' ) ) . '" value="' . esc_attr( $banner_url ) . '"></p>';
            }
            ?>
            <p>
                <label for="<?php echo esc_attr( $this->get_field_id( 'promo_banner_link' ) ); ?>"><?php esc_html_e( 'Link do banner (vazio = abre a loja):', 'cidadedosims' ); ?></label>
                <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'promo_banner_link' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'promo_banner_link' ) ); ?>" type="url" value="<?php echo esc_attr( $banner_link ); ?>" placeholder="https://reserva.ink/elvisplaylive">
            </p>
            <p>
                <label for="<?php echo esc_attr( $this->get_field_id( 'promo_banner_pos' ) ); ?>"><?php esc_html_e( 'Onde exibir o banner promocional:', 'cidadedosims' ); ?></label>
                <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'promo_banner_pos' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'promo_banner_pos' ) ); ?>">
                    <option value="above_products" <?php selected( $banner_pos, 'above_products' ); ?>><?php esc_html_e( 'Acima das camisetas', 'cidadedosims' ); ?></option>
                    <option value="below_products" <?php selected( $banner_pos, 'below_products' ); ?>><?php esc_html_e( 'Abaixo das camisetas', 'cidadedosims' ); ?></option>
                </select>
            </p>
        </details>

        <details style="border:1px solid #dcdcde;border-radius:8px;padding:8px 10px;margin:10px 0;background:#f9fafb">
            <summary style="font-weight:700;cursor:pointer"><?php esc_html_e( 'Catálogo, Colunas e Visual dos Cards', 'cidadedosims' ); ?></summary>
            <p style="display:flex;gap:8px">
                <label style="flex:1"><?php esc_html_e( 'Qtd. camisetas:', 'cidadedosims' ); ?>
                    <input class="widefat" type="number" min="1" max="24" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" value="<?php echo esc_attr( (string) $limit ); ?>">
                </label>
                <label style="flex:1"><?php esc_html_e( 'Colunas (seções):', 'cidadedosims' ); ?>
                    <input class="widefat" type="number" min="1" max="6" name="<?php echo esc_attr( $this->get_field_name( 'columns' ) ); ?>" value="<?php echo esc_attr( (string) $columns ); ?>">
                </label>
            </p>
            <p>
                <label><?php esc_html_e( 'Ordenação:', 'cidadedosims' ); ?></label>
                <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'sort' ) ); ?>">
                    <option value="" <?php selected( $sort, '' ); ?>>Padrão do Personalizador</option>
                    <option value="sales" <?php selected( $sort, 'sales' ); ?>>Mais vendidos</option>
                    <option value="recent" <?php selected( $sort, 'recent' ); ?>>Novidades</option>
                    <option value="promotions" <?php selected( $sort, 'promotions' ); ?>>Promoções</option>
                    <option value="lowest_price" <?php selected( $sort, 'lowest_price' ); ?>>Menor preço</option>
                    <option value="biggest_price" <?php selected( $sort, 'biggest_price' ); ?>>Maior preço</option>
                </select>
            </p>
            <p>
                <label><?php esc_html_e( 'Filtrar por palavra no nome:', 'cidadedosims' ); ?></label>
                <input class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'filter' ) ); ?>" type="text" value="<?php echo esc_attr( $filter ); ?>" placeholder="Ex.: The Sims, Motherlode">
            </p>
            <p style="display:flex;gap:8px">
                <label style="flex:1"><?php esc_html_e( 'Preset visual:', 'cidadedosims' ); ?>
                    <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'preset' ) ); ?>">
                        <option value="" <?php selected( $preset, '' ); ?>>Padrão</option>
                        <option value="premium" <?php selected( $preset, 'premium' ); ?>>Premium Glass</option>
                        <option value="minimal" <?php selected( $preset, 'minimal' ); ?>>Minimal</option>
                        <option value="neon" <?php selected( $preset, 'neon' ); ?>>Neon Gamer</option>
                        <option value="compact" <?php selected( $preset, 'compact' ); ?>>Compacta</option>
                    </select>
                </label>
                <label style="flex:1"><?php esc_html_e( 'Rolagem:', 'cidadedosims' ); ?>
                    <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'scroll_mode' ) ); ?>">
                        <option value="" <?php selected( $scroll_mode, '' ); ?>>Padrão</option>
                        <option value="smooth" <?php selected( $scroll_mode, 'smooth' ); ?>>Fluida</option>
                        <option value="marquee" <?php selected( $scroll_mode, 'marquee' ); ?>>Esteira contínua</option>
                        <option value="grid" <?php selected( $scroll_mode, 'grid' ); ?>>Grade fixa</option>
                    </select>
                </label>
            </p>
            <p>
                <label><?php esc_html_e( 'Visual dos cards:', 'cidadedosims' ); ?></label>
                <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'card_theme' ) ); ?>">
                    <option value="" <?php selected( $card_theme, '' ); ?>>Padrão do Personalizador</option>
                    <option value="auto" <?php selected( $card_theme, 'auto' ); ?>>Integrado ao tema (auto)</option>
                    <option value="dark" <?php selected( $card_theme, 'dark' ); ?>>Escuro premium</option>
                    <option value="light" <?php selected( $card_theme, 'light' ); ?>>Claro editorial</option>
                </select>
            </p>
            <p style="display:flex;gap:8px">
                <label style="flex:1"><?php esc_html_e( 'Foto:', 'cidadedosims' ); ?>
                    <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'image_fit' ) ); ?>">
                        <option value="" <?php selected( $image_fit, '' ); ?>>Padrão</option>
                        <option value="contain" <?php selected( $image_fit, 'contain' ); ?>>Inteira (contain)</option>
                        <option value="cover" <?php selected( $image_fit, 'cover' ); ?>>Preencher (cover)</option>
                    </select>
                </label>
                <label style="flex:1"><?php esc_html_e( 'Proporção:', 'cidadedosims' ); ?>
                    <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'image_ratio' ) ); ?>">
                        <option value="" <?php selected( $image_ratio, '' ); ?>>Padrão</option>
                        <option value="portrait" <?php selected( $image_ratio, 'portrait' ); ?>>4:5 Retrato</option>
                        <option value="square" <?php selected( $image_ratio, 'square' ); ?>>1:1 Quadrada</option>
                        <option value="landscape" <?php selected( $image_ratio, 'landscape' ); ?>>4:3 Horizontal</option>
                    </select>
                </label>
            </p>
            <p style="display:flex;gap:8px">
                <label style="flex:1"><?php esc_html_e( 'Cabeçalho:', 'cidadedosims' ); ?>
                    <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'title_align' ) ); ?>">
                        <option value="" <?php selected( $title_align, '' ); ?>>Padrão</option>
                        <option value="left" <?php selected( $title_align, 'left' ); ?>>Esquerda</option>
                        <option value="center" <?php selected( $title_align, 'center' ); ?>>Centralizado</option>
                    </select>
                </label>
                <label style="flex:1"><?php esc_html_e( 'Botão:', 'cidadedosims' ); ?>
                    <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'button_style' ) ); ?>">
                        <option value="" <?php selected( $button_style, '' ); ?>>Padrão</option>
                        <option value="solid" <?php selected( $button_style, 'solid' ); ?>>Sólido</option>
                        <option value="outline" <?php selected( $button_style, 'outline' ); ?>>Contorno</option>
                        <option value="minimal" <?php selected( $button_style, 'minimal' ); ?>>Minimal</option>
                    </select>
                </label>
            </p>
            <p>
                <label><?php esc_html_e( 'Cor de destaque (opcional — vazio usa padrão):', 'cidadedosims' ); ?></label><br>
                <input type="text" class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'accent_color' ) ); ?>" value="<?php echo esc_attr( $accent_color ); ?>" placeholder="#10b981">
            </p>
            <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_price' ) ); ?>" value="1" <?php checked( $show_price, '1' ); ?>> <?php esc_html_e( 'Mostrar preços e parcelas', 'cidadedosims' ); ?></label></p>
            <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_discount' ) ); ?>" value="1" <?php checked( $show_discount, '1' ); ?>> <?php esc_html_e( 'Mostrar selo de desconto (% OFF)', 'cidadedosims' ); ?></label></p>
            <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_swatches' ) ); ?>" value="1" <?php checked( $show_swatches, '1' ); ?>> <?php esc_html_e( 'Mostrar bolinhas de cores disponíveis', 'cidadedosims' ); ?></label></p>
            <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_trust' ) ); ?>" value="1" <?php checked( $show_trust, '1' ); ?>> <?php esc_html_e( 'Mostrar faixa de garantias no rodapé', 'cidadedosims' ); ?></label></p>
        </details>
        <?php
    }

    public function update( $new, $old ): array {
        return [
            'title'             => sanitize_text_field( $new['title'] ?? '' ),
            'subtitle'          => sanitize_text_field( $new['subtitle'] ?? '' ),
            'eyebrow_text'      => sanitize_text_field( $new['eyebrow_text'] ?? '' ),
            'limit'             => max( 1, min( 24, absint( $new['limit'] ?? 8 ) ) ),
            'columns'           => max( 1, min( 6, absint( $new['columns'] ?? 4 ) ) ),
            'sort'              => sanitize_key( $new['sort'] ?? '' ),
            'filter'            => sanitize_text_field( $new['filter'] ?? '' ),
            'avatar_url'        => esc_url_raw( $new['avatar_url'] ?? '' ),
            'avatar_shape'      => in_array( $new['avatar_shape'] ?? 'circle', [ 'circle', 'rounded' ], true ) ? (string) $new['avatar_shape'] : 'circle',
            'cover_url'         => esc_url_raw( $new['cover_url'] ?? '' ),
            'cover_height'      => absint( $new['cover_height'] ?? 0 ),
            'cover_position'    => in_array( $new['cover_position'] ?? 'center', [ 'center', 'top', 'bottom' ], true ) ? (string) $new['cover_position'] : 'center',
            'promo_banner_url'  => esc_url_raw( $new['promo_banner_url'] ?? '' ),
            'promo_banner_link' => esc_url_raw( $new['promo_banner_link'] ?? '' ),
            'promo_banner_pos'  => in_array( $new['promo_banner_pos'] ?? 'above_products', [ 'above_products', 'below_products' ], true ) ? (string) $new['promo_banner_pos'] : 'above_products',
            'card_theme'        => in_array( $new['card_theme'] ?? '', [ '', 'auto', 'dark', 'light' ], true ) ? (string) $new['card_theme'] : '',
            'image_fit'         => in_array( $new['image_fit'] ?? '', [ '', 'contain', 'cover' ], true ) ? (string) $new['image_fit'] : '',
            'image_ratio'       => in_array( $new['image_ratio'] ?? '', [ '', 'portrait', 'square', 'landscape' ], true ) ? (string) $new['image_ratio'] : '',
            'title_align'       => in_array( $new['title_align'] ?? '', [ '', 'left', 'center' ], true ) ? (string) $new['title_align'] : '',
            'button_style'      => in_array( $new['button_style'] ?? '', [ '', 'solid', 'outline', 'minimal' ], true ) ? (string) $new['button_style'] : '',
            'preset'            => in_array( $new['preset'] ?? '', [ '', 'premium', 'minimal', 'neon', 'compact' ], true ) ? (string) $new['preset'] : '',
            'scroll_mode'       => in_array( $new['scroll_mode'] ?? '', [ '', 'smooth', 'marquee', 'grid' ], true ) ? (string) $new['scroll_mode'] : '',
            'accent_color'      => sanitize_hex_color( $new['accent_color'] ?? '' ) ?: '',
            'show_price'        => ! empty( $new['show_price'] ) ? '1' : '0',
            'show_discount'     => ! empty( $new['show_discount'] ) ? '1' : '0',
            'show_swatches'     => ! empty( $new['show_swatches'] ) ? '1' : '0',
            'show_trust'        => ! empty( $new['show_trust'] ) ? '1' : '0',
        ];
    }
}

CDS_Reserva_INK::boot();
