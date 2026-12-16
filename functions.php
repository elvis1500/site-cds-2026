<?php
/**
 * CidadeDosims Theme — functions.php
 * Suporta PHP 8.1+ e WordPress 6.4+
 */

defined( 'ABSPATH' ) || exit;

define( 'CDS_VERSION',   '5.6.4' );
define( 'CDS_THEME_DIR', get_template_directory() );
define( 'CDS_THEME_URI', get_template_directory_uri() );

// Camada modular de segurança e hardening (v5.6.4)
require_once CDS_THEME_DIR . '/inc/security.php';
// Motor de performance & Core Web Vitals (v5.6.4)
require_once CDS_THEME_DIR . '/inc/performance.php';

/* ============================================================
   0. BOOTSTRAP OO (Composer PSR-4, com fallback sem build)
   ------------------------------------------------------------
   Prefere o autoloader do Composer quando existe; caso contrário
   registra um autoloader PSR-4 próprio. A camada src/ absorve, de
   forma incremental, o que hoje ainda vive neste functions.php.
   ============================================================ */
if ( is_readable( CDS_THEME_DIR . '/vendor/autoload.php' ) ) {
    require_once CDS_THEME_DIR . '/vendor/autoload.php';
} else {
    require_once CDS_THEME_DIR . '/src/Autoloader.php';
    ( new \CidadeDoSims\Theme\Autoloader(
        'CidadeDoSims\\Theme\\',
        CDS_THEME_DIR . '/src/'
    ) )->register();
}

\CidadeDoSims\Theme\Theme::boot( CDS_VERSION, CDS_THEME_DIR, CDS_THEME_URI );

/* ============================================================
   1. SETUP  →  migrado para src/Setup/ThemeSetup.php
   ============================================================ */

/* ============================================================
   2. SCRIPTS & STYLES
   ============================================================ */
/**
 * Preconnect ao Google Fonts pelo mecanismo nativo do core.
 *
 * A versão anterior registrava dois <link rel="stylesheet"> falsos e os
 * reescrevia num filtro de style_loader_tag. Funcionava, mas poluía o grafo
 * de dependências do WP com dois handles fantasma.
 *
 * fonts.gstatic.com serve os arquivos de fonte e exige crossorigin;
 * fonts.googleapis.com serve apenas CSS — marcá-lo como crossorigin abriria
 * uma segunda conexão desnecessária.
 */
add_filter( 'wp_resource_hints', function ( array $hints, string $relation ): array {
    if ( $relation === 'preconnect' ) {
        $hints[] = 'https://fonts.googleapis.com';
        $hints[] = [ 'href' => 'https://fonts.gstatic.com', 'crossorigin' ];
    }

    return $hints;
}, 10, 2 );

add_action( 'wp_enqueue_scripts', function () {
    // Google Fonts — no visual Creator (DM Sans + Rubik) evita baixar Outfit sem uso; no Clássico baixa só os pesos usados.
    $font_family = sanitize_text_field( get_theme_mod( 'cds_font_family', 'Outfit' ) );
    $is_creator  = function_exists( 'cds_skin_current' ) && strpos( (string) cds_skin_current(), 'creator' ) === 0;
    $font_deps   = [];
    if ( ! $is_creator ) {
        if ( 'custom' === $font_family ) {
            $custom_url = esc_url_raw( get_theme_mod( 'cds_font_custom_url', '' ), [ 'https' ] );
            if ( $custom_url && wp_http_validate_url( $custom_url ) ) {
                wp_enqueue_style( 'cds-gfonts', $custom_url, [], null );
                $font_deps[] = 'cds-gfonts';
            }
        } else {
            $font_slug = rawurlencode( $font_family );
            wp_enqueue_style(
                'cds-gfonts',
                "https://fonts.googleapis.com/css2?family={$font_slug}:wght@400;500;600;700;800&display=swap",
                [],
                null
            );
            $font_deps[] = 'cds-gfonts';
        }
    }

    // Nunca deixar o CSS principal depender de uma fonte não registrada.
    wp_enqueue_style( 'cds-style', get_stylesheet_uri(), $font_deps, CDS_VERSION );

    /*
     * Fonte Material Symbols REMOVIDA do front: todos os consumidores
     * (templates PHP via cds_icon(), header.php e main.js) agora usam SVG
     * inline. Menos um CSS bloqueante do Google e uma fonte variável a
     * menos para baixar. Para reverter, basta reenfileirar:
     * https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:...
     */

    // Design editorial v2 — carrega após style.css
    wp_enqueue_style( 'cds-editorial', CDS_THEME_URI . '/css/editorial.css', [ 'cds-style' ], CDS_VERSION );

    $main_js = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
        ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/main.min.js', 'js/main.js' )
        : [ 'url' => CDS_THEME_URI . '/js/main.js', 'ver' => CDS_VERSION ];
    wp_enqueue_script( 'cds-main', $main_js['url'], [], $main_js['ver'], true );

    wp_localize_script( 'cds-main', 'cdsData', [
        'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
        'nonce'       => wp_create_nonce( 'cds_nonce' ),
        'viewNonce'   => wp_create_nonce( 'cds_view' ),
        'postId'      => is_singular() ? get_the_ID() : 0,
        'isEditor'    => current_user_can( 'edit_posts' ) ? true : false,
        'siteUrl'     => home_url(),
        'loadMore'    => __( 'Carregar Mais', 'cidadedosims' ),
        'loading'     => __( 'Carregando…', 'cidadedosims' ),
        'noMore'      => __( 'Sem mais posts', 'cidadedosims' ),
        'copyOk'      => __( 'Link copiado!', 'cidadedosims' ),
        'bannerSpeed'          => absint( get_theme_mod( 'cds_banner_scroll_speed', 6 ) ),
        'bannerTransition'     => sanitize_text_field( get_theme_mod( 'cds_banner_transition', 'slide' ) ),
        'bannerTextPos'        => sanitize_text_field( get_theme_mod( 'cds_banner_text_position', 'bottom-left' ) ),
        'bannerOverlay'        => sanitize_text_field( get_theme_mod( 'cds_banner_overlay_style', 'gradient' ) ),
        'bannerKenBurns'       => (bool) get_theme_mod( 'cds_banner_ken_burns', false ),
        'bannerImgFilter'      => sanitize_text_field( get_theme_mod( 'cds_banner_img_filter', 'none' ) ),
        'bannerCaptionAnim'    => sanitize_text_field( get_theme_mod( 'cds_banner_caption_anim', 'fade-up' ) ),
        'bannerIndicatorStyle' => sanitize_text_field( get_theme_mod( 'cds_banner_indicator_style', 'bars' ) ),
        'colorScheme'          => sanitize_text_field( get_theme_mod( 'cds_color_scheme', 'dark-gaming' ) ),
        'defaultTheme'         => sanitize_text_field( get_theme_mod( 'cds_default_color_mode', 'dark' ) ),
    ] );

    // O índice do artigo roda isolado para não interferir no menu ou nos demais módulos.
    if ( is_singular( 'post' ) && get_theme_mod( 'cds_toc_enabled', true ) ) {
        $toc_js = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
            ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/toc.min.js', 'js/toc.js' )
            : [ 'url' => CDS_THEME_URI . '/js/toc.js', 'ver' => CDS_VERSION ];
        wp_enqueue_script( 'cds-toc', $toc_js['url'], [ 'cds-main' ], $toc_js['ver'], true );
    }

    // TTS Reader CSS legado (dispensado quando o Ouvir Notícia integrado está ativo)
    if ( ! defined( 'CDSOV_VERSION' ) && is_singular( 'post' ) && get_theme_mod( 'cds_tts_enabled', true ) ) {
        wp_enqueue_style( 'cds-tts', CDS_THEME_URI . '/assets/css/tts-reader.css', [ 'cds-style' ], CDS_VERSION );
    }

    if ( is_singular() && comments_open() ) {
        wp_enqueue_script( 'comment-reply' );
    }
} );

/* ============================================================
   COMENTÁRIOS — DESATIVADOS POR PADRÃO (ativável no Customizer)
   Customizer → Conteúdo do Post → "Ativar comentários nos posts"
   ============================================================ */
function cds_comments_enabled(): bool {
    return (bool) get_theme_mod( 'cds_comments_enabled', false );
}

// Só aplica os bloqueios quando os comentários estão DESATIVADOS.
if ( ! cds_comments_enabled() ) {
    // Fecha comentários e pings em todo conteúdo (front-end).
    add_filter( 'comments_open', '__return_false', 20 );
    add_filter( 'pings_open',    '__return_false', 20 );
    // Esconde comentários existentes.
    add_filter( 'comments_array', '__return_empty_array', 20 );
    // Remove suporte a comentários dos tipos de post.
    add_action( 'init', function () {
        foreach ( get_post_types() as $pt ) {
            if ( post_type_supports( $pt, 'comments' ) ) {
                remove_post_type_support( $pt, 'comments' );
                remove_post_type_support( $pt, 'trackbacks' );
            }
        }
    }, 100 );
    // Remove o menu "Comentários" e o widget do painel admin.
    add_action( 'admin_menu', function () {
        remove_menu_page( 'edit-comments.php' );
    } );
    add_action( 'admin_init', function () {
        // Redireciona a tela de comentários, se acessada diretamente.
        global $pagenow;
        if ( $pagenow === 'edit-comments.php' ) {
            wp_safe_redirect( admin_url() );
            exit;
        }
    } );
    // Remove o ícone de comentários da barra de admin.
    add_action( 'wp_before_admin_bar_render', function () {
        if ( is_admin_bar_showing() ) {
            $GLOBALS['wp_admin_bar']->remove_menu( 'comments' );
        }
    } );
}

add_action( 'admin_enqueue_scripts', function () {
    wp_enqueue_style( 'cds-admin', CDS_THEME_URI . '/css/admin.css', [], CDS_VERSION );
} );

/* ============================================================
   3. WIDGET AREAS
   ============================================================ */
add_action( 'widgets_init', function () {
    $sidebars = [
        'sidebar-main'   => __( 'Sidebar Principal', 'cidadedosims' ),
        'sidebar-single' => __( 'Sidebar Post Individual', 'cidadedosims' ),
        'footer-1'       => __( 'Rodapé Coluna 1', 'cidadedosims' ),
        'footer-2'       => __( 'Rodapé Coluna 2', 'cidadedosims' ),
        'footer-3'       => __( 'Rodapé Coluna 3', 'cidadedosims' ),
        'footer-4'       => __( 'Rodapé Coluna 4', 'cidadedosims' ),
    ];

    foreach ( $sidebars as $id => $name ) {
        register_sidebar( [
            'name'          => $name,
            'id'            => $id,
            'before_widget' => '<div id="%1$s" class="widget %2$s">',
            'after_widget'  => '</div>',
            'before_title'  => '<h3 class="widget-title cds-section-title">',
            'after_title'   => '</h3>',
        ] );
    }
} );

/* ============================================================
   3B. CUSTOMIZER — Controle de categorias (checkboxes)
   Registrado dentro do hook pois WP_Customize_Control só existe lá
   ============================================================ */
function cds_register_category_picker(): void {
    if ( class_exists( 'CDS_Category_Picker' ) || ! class_exists( 'WP_Customize_Control' ) ) {
        return;
    }

    class CDS_Category_Picker extends WP_Customize_Control {
        public $type = 'cds_category_picker';
        /** v5.0.1: mesmo controle serve para categorias e tags. */
        public $taxonomy = 'category';

        public function render_content(): void {
            $cats    = get_terms( [ 'taxonomy' => $this->taxonomy, 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ] );
            $cats    = is_wp_error( $cats ) ? [] : $cats;
            $current = array_filter( array_map( 'trim', explode( ',', (string) $this->value() ) ) );
            $uid     = 'cds-cpicker-' . esc_attr( $this->id );
            ?>
            <span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
            <?php if ( $this->description ) : ?>
                <span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
            <?php endif; ?>
            <?php if ( count( $cats ) > 8 ) : ?>
                <input type="search" placeholder="<?php esc_attr_e( 'Filtrar…', 'cidadedosims' ); ?>" style="width:100%;margin-top:6px;" oninput="var q=this.value.toLowerCase();document.querySelectorAll('#<?php echo esc_js( $uid ); ?> label').forEach(function(l){l.style.display=l.textContent.toLowerCase().indexOf(q)>-1?'flex':'none';});">
            <?php endif; ?>
            <div id="<?php echo $uid; ?>" style="max-height:200px;overflow-y:auto;border:1px solid #8c8f94;padding:8px 10px;border-radius:4px;margin-top:6px;background:#fff;">
                <?php if ( empty( $cats ) ) : ?>
                    <em style="font-size:12px;color:#666;"><?php esc_html_e( 'Nenhuma categoria encontrada.', 'cidadedosims' ); ?></em>
                <?php else : foreach ( $cats as $cat ) : ?>
                    <label style="display:flex;align-items:center;gap:8px;padding:4px 0;cursor:pointer;font-size:13px;color:#1d2327;">
                        <input type="checkbox" value="<?php echo esc_attr( $cat->term_id ); ?>"
                               data-picker="<?php echo $uid; ?>"
                               <?php checked( in_array( (string) $cat->term_id, $current ) ); ?>>
                        <span><?php echo esc_html( $cat->name ); ?></span>
                        <span style="color:#999;font-size:11px;">(<?php echo esc_html( $cat->count ); ?> posts)</span>
                    </label>
                <?php endforeach; endif; ?>
            </div>
            <input type="hidden" id="<?php echo $uid; ?>-val" <?php $this->link(); ?> value="<?php echo esc_attr( $this->value() ); ?>">
            <script>
            (function(){
                var picker = document.getElementById(<?php echo wp_json_encode( $uid ); ?>);
                var hidden = document.getElementById(<?php echo wp_json_encode( $uid . '-val' ); ?>);
                if(!picker||!hidden) return;
                picker.addEventListener('change',function(){
                    var checked = picker.querySelectorAll('input:checked');
                    hidden.value = Array.from(checked).map(function(c){return c.value;}).join(',');
                    hidden.dispatchEvent(new Event('change'));
                });
            })();
            </script>
            <?php
        }
    }
}

/* ============================================================
   3B. ESQUEMAS DE CORES — paletas pré-definidas
   ============================================================ */
function cds_get_color_schemes(): array {
    // Cada esquema tem tokens completos. 'light' => true força modo claro (sem precisar do toggle).
    // Tokens: bg, card, sidebar, primary, primary_hover, accent, accent2, text, muted, border, green, tag_bg, tag_text
    return [
        'dark-gaming' => [
            'label'         => '🎮 Dark Gaming (padrão)',
            'bg'            => '#05082b',
            'card'          => '#0a0e3a',
            'sidebar'       => '#080b32',
            'primary'       => '#3a5bff',
            'primary_hover' => '#5a7bff',
            'accent'        => '#00e5ff',
            'accent2'       => '#ff4ddb',
            'text'          => '#e0e6ff',
            'muted'         => '#8892b0',
            'border'        => '#1a2060',
            'green'         => '#00e676',
            'tag_bg'        => 'rgba(58,91,255,.18)',
            'tag_text'      => '#a3b4ff',
        ],
        'midnight-purple' => [
            'label'         => '🌌 Midnight Purple',
            'bg'            => '#0d0a1a',
            'card'          => '#160d28',
            'sidebar'       => '#110b22',
            'primary'       => '#7c3aed',
            'primary_hover' => '#9d5cf5',
            'accent'        => '#a78bfa',
            'accent2'       => '#f472b6',
            'text'          => '#f1f0ff',
            'muted'         => '#9ca3af',
            'border'        => '#2d1f50',
            'green'         => '#34d399',
            'tag_bg'        => 'rgba(124,58,237,.2)',
            'tag_text'      => '#c4b5fd',
        ],
        'dark-ocean' => [
            'label'         => '🌊 Dark Ocean',
            'bg'            => '#041322',
            'card'          => '#072035',
            'sidebar'       => '#051a2e',
            'primary'       => '#0277bd',
            'primary_hover' => '#0369a1',
            'accent'        => '#22d3ee',
            'accent2'       => '#f0abfc',
            'text'          => '#e0f2fe',
            'muted'         => '#7dd3fc',
            'border'        => '#0c3a5c',
            'green'         => '#2dd4bf',
            'tag_bg'        => 'rgba(14,165,233,.18)',
            'tag_text'      => '#7dd3fc',
        ],
        'cyber-green' => [
            'label'         => '☢️ Cyber Green',
            'bg'            => '#030a06',
            'card'          => '#061410',
            'sidebar'       => '#040e08',
            'primary'       => '#15803d',
            'primary_hover' => '#16a34a',
            'accent'        => '#4ade80',
            'accent2'       => '#facc15',
            'text'          => '#dcfce7',
            'muted'         => '#86efac',
            'border'        => '#14532d',
            'green'         => '#4ade80',
            'tag_bg'        => 'rgba(22,163,74,.2)',
            'tag_text'      => '#86efac',
        ],
        'dark-crimson' => [
            'label'         => 'Dark Crimson',
            'bg'            => '#150505',
            'card'          => '#200a0a',
            'sidebar'       => '#1a0606',
            'primary'       => '#dc2626',
            'primary_hover' => '#ef4444',
            'accent'        => '#f87171',
            'accent2'       => '#fb923c',
            'text'          => '#fff1f2',
            'muted'         => '#fca5a5',
            'border'        => '#450a0a',
            'green'         => '#34d399',
            'tag_bg'        => 'rgba(220,38,38,.2)',
            'tag_text'      => '#fca5a5',
        ],
        'neon-synthwave' => [
            'label'         => '🌆 Neon Synthwave',
            'bg'            => '#0a0012',
            'card'          => '#12001e',
            'sidebar'       => '#0d0018',
            'primary'       => '#b5179e',
            'primary_hover' => '#d946ef',
            'accent'        => '#00e5ff',
            'accent2'       => '#ffea00',
            'text'          => '#f8e8ff',
            'muted'         => '#ce93d8',
            'border'        => '#3d006a',
            'green'         => '#00e676',
            'tag_bg'        => 'rgba(224,64,251,.18)',
            'tag_text'      => '#ea80fc',
        ],
        'sims-pastel' => [
            'label'         => '🌸 Sims Pastel (claro)',
            'light'         => true,
            'bg'            => '#fdf4ff',
            'card'          => '#ffffff',
            'sidebar'       => '#f9f0ff',
            'primary'       => '#9333ea',
            'primary_hover' => '#7e22ce',
            'accent'        => '#be185d',
            'accent2'       => '#3b82f6',
            'text'          => '#1e0a2e',
            'muted'         => '#6b7280',
            'border'        => '#e9d5ff',
            'green'         => '#15803d',
            'tag_bg'        => '#f3e8ff',
            'tag_text'      => '#7e22ce',
        ],
        'light-clean' => [
            'label'         => '☀️ Modo Claro',
            'light'         => true,
            'bg'            => '#f8fafc',
            'card'          => '#ffffff',
            'sidebar'       => '#f1f5f9',
            'primary'       => '#2563eb',
            'primary_hover' => '#1d4ed8',
            'accent'        => '#0369a1',
            'accent2'       => '#e879f9',
            'text'          => '#0f172a',
            'muted'         => '#64748b',
            'border'        => '#e2e8f0',
            'green'         => '#15803d',
            'tag_bg'        => '#eff6ff',
            'tag_text'      => '#1d4ed8',
        ],
        /*
         * Esquemas "Plumbob" — identidade The Sims (verde do cristal).
         * Neutros com viés verde, acento único e nada de neon: a alternativa
         * ao visual template-gamer, mantendo os esquemas antigos intactos.
         */
        'plumbob-light' => [
            'label'         => '💎 Plumbob Claro',
            'light'         => true,
            'bg'            => '#f6f7f2',
            'card'          => '#ffffff',
            'sidebar'       => '#f1f3ea',
            'primary'       => '#0b7a42',
            'primary_hover' => '#096436',
            'accent'        => '#15803d',
            'accent2'       => '#2e6fb0',
            'text'          => '#17201a',
            'muted'         => '#5c6a5e',
            'border'        => '#e5e8de',
            'green'         => '#0b7a42',
            'tag_bg'        => '#e7f6ec',
            'tag_text'      => '#0b7340',
        ],
        'plumbob-dark' => [
            'label'         => '💎 Plumbob Escuro',
            'bg'            => '#12160f',
            'card'          => '#1a2018',
            'sidebar'       => '#161c14',
            'primary'       => '#15803d',
            'primary_hover' => '#16a34a',
            'accent'        => '#4ade64',
            'accent2'       => '#6ba8e0',
            'text'          => '#ecefe8',
            'muted'         => '#9ca894',
            'border'        => '#2a3227',
            'green'         => '#4ade64',
            'tag_bg'        => 'rgba(74,222,100,.12)',
            'tag_text'      => '#8fe8a8',
        ],
    ];
}

/* ============================================================
   4. CUSTOMIZER — Cores, tipografia, redes sociais, layout
   ============================================================ */
add_action( 'customize_register', function ( $wp_customize ) {

    // Garante que a classe do picker de categorias exista
    cds_register_category_picker();

    /* ────────────────────────────────────────────────────────
       PAINÉIS — Agrupamento ergonômico por área funcional
       ──────────────────────────────────────────────────────── */
    // Mantém 'cds_panel' como alias para compatibilidade com código legado
    $wp_customize->add_panel( 'cds_panel', [
        'title'    => __( 'CidadeDosims — Configurações', 'cidadedosims' ),
        'priority' => 30,
    ] );
    $wp_customize->add_panel( 'cds_panel_identity', [
        'title'       => __( 'Identidade da Marca', 'cidadedosims' ),
        'description' => __( 'Cores, tipografia e elementos visuais globais do tema.', 'cidadedosims' ),
        'priority'    => 31,
    ] );
    $wp_customize->add_panel( 'cds_panel_layout', [
        'title'       => __( 'Layout e Conteúdo', 'cidadedosims' ),
        'description' => __( 'Grade de posts, banner hero, larguras e estrutura das páginas.', 'cidadedosims' ),
        'priority'    => 32,
    ] );
    $wp_customize->add_panel( 'cds_panel_header', [
        'title'       => __( 'Cabeçalho e Navegação', 'cidadedosims' ),
        'description' => __( 'Logo, menu, sociais do topo e CTA do header.', 'cidadedosims' ),
        'priority'    => 33,
    ] );
    $wp_customize->add_panel( 'cds_panel_footer', [
        'title'       => __( 'Rodapé e Comunidade', 'cidadedosims' ),
        'description' => __( 'Colunas do rodapé, sociais, texto e elementos de comunidade.', 'cidadedosims' ),
        'priority'    => 34,
    ] );
    $wp_customize->add_panel( 'cds_panel_elements', [
        'title'       => __( 'Elementos Interativos', 'cidadedosims' ),
        'description' => __( 'Botão CTA flutuante, compartilhamento, Discord e Twitch.', 'cidadedosims' ),
        'priority'    => 35,
    ] );

    /* ── Seção: Esquemas de Cores → Painel Identidade ── */
    $wp_customize->add_section( 'cds_color_scheme_section', [
        'title'       => __( 'Esquemas de Cores', 'cidadedosims' ),
        'panel'       => 'cds_panel_identity',
        'priority'    => 5,
        'description' => __( 'Escolha um visual pronto. Esquemas claros ativam automaticamente o modo claro. Para ajuste fino use a seção "Cores" abaixo.', 'cidadedosims' ),
    ] );

    $scheme_choices = [];
    foreach ( cds_get_color_schemes() as $key => $s ) {
        $scheme_choices[ $key ] = $s['label'];
    }

    $wp_customize->add_setting( 'cds_color_scheme', [
        'default'           => 'dark-gaming',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( 'cds_color_scheme', [
        'label'   => __( 'Esquema de cores', 'cidadedosims' ),
        'section' => 'cds_color_scheme_section',
        'type'    => 'select',
        'choices' => $scheme_choices,
    ] );

    /* ── Modo padrão (claro / escuro / sistema) ── */
    $wp_customize->add_setting( 'cds_default_color_mode', [
        'default'           => 'dark',
        'sanitize_callback' => function ( $v ) {
            return in_array( $v, [ 'dark', 'light', 'system' ], true ) ? $v : 'dark';
        },
    ] );
    $wp_customize->add_control( 'cds_default_color_mode', [
        'label'       => __( 'Modo padrão de cor', 'cidadedosims' ),
        'description' => __( 'O visitante pode alternar, mas este é o modo exibido na primeira visita.', 'cidadedosims' ),
        'section'     => 'cds_color_scheme_section',
        'type'        => 'select',
        'choices'     => [
            'dark'   => __( '🌙 Escuro (padrão do tema)', 'cidadedosims' ),
            'light'  => __( '☀️ Claro', 'cidadedosims' ),
            'system' => __( '💻 Seguir o sistema operacional', 'cidadedosims' ),
        ],
    ] );

    /* ── Variantes de Estilo (Style Variations) ──
       Presets de layout que alteram densidade/coluna/banner em 1 clique.
       Implementação: setting → classe no <body> → CSS reage. */
    $wp_customize->add_setting( 'cds_layout_variant', [
        'default'           => 'editorial',
        'sanitize_callback' => function ( $v ) {
            return in_array( $v, [ 'editorial', 'minimal', 'magazine' ], true ) ? $v : 'editorial';
        },
    ] );
    $wp_customize->add_control( 'cds_layout_variant', [
        'label'       => __( 'Variante de layout', 'cidadedosims' ),
        'description' => __( 'Preset que muda densidade/colunas/banner. Cada variante é um conjunto de decisões de UX já validadas — escolha uma em vez de ajustar campo a campo.', 'cidadedosims' ),
        'section'     => 'cds_color_scheme_section',
        'type'        => 'select',
        'choices'     => [
            'editorial' => __( 'Editorial (padrão) - banner + 2 colunas + cards densos', 'cidadedosims' ),
            'minimal'   => __( 'Minimal - sem banner + sidebar oculto + tipografia ampla', 'cidadedosims' ),
            'magazine'  => __( 'Magazine - banner + grid 3 colunas + densidade média', 'cidadedosims' ),
        ],
    ] );

    /* helper: adiciona seção + setting + control de cor */
    $add_color = function ( $id, $label, $default, $section ) use ( $wp_customize ) {
        $wp_customize->add_setting( $id, [
            'default'           => $default,
            'sanitize_callback' => 'sanitize_hex_color',
            'transport'         => 'postMessage',
        ] );
        $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, $id, [
            'label'   => $label,
            'section' => $section,
        ] ) );
    };

    /* ── Seção: Cores ── */
    $wp_customize->add_section( 'cds_colors', [
        'title'    => __( 'Cores', 'cidadedosims' ),
        'panel'    => 'cds_panel_identity',
        'priority' => 10,
    ] );
    $add_color( 'cds_color_bg',      __( 'Fundo do site', 'cidadedosims' ),      '', 'cds_colors' );
    $add_color( 'cds_color_card',    __( 'Fundo dos cards', 'cidadedosims' ),     '', 'cds_colors' );
    $add_color( 'cds_color_primary', __( 'Cor primária', 'cidadedosims' ),        '', 'cds_colors' );
    $add_color( 'cds_color_accent',  __( 'Destaque (cyan)', 'cidadedosims' ),     '', 'cds_colors' );
    $add_color( 'cds_color_accent2', __( 'Destaque 2 (pink)', 'cidadedosims' ),   '', 'cds_colors' );
    $add_color( 'cds_color_text',    __( 'Texto principal', 'cidadedosims' ),     '', 'cds_colors' );
    $add_color( 'cds_color_muted',   __( 'Texto secundário', 'cidadedosims' ),    '', 'cds_colors' );
    $add_color( 'cds_color_border',  __( 'Bordas', 'cidadedosims' ),              '', 'cds_colors' );

    /* ── Seção: Cores das Categorias / Tags ── */
    $wp_customize->add_section( 'cds_cat_colors', [
        'title'       => __( 'Cores das Categorias / Tags', 'cidadedosims' ),
        'panel'       => 'cds_panel_identity',
        'priority'    => 12,
        'description' => __( 'Cores dos badges de categoria no banner e nos cards. Cada cor é atribuída automaticamente por categoria.', 'cidadedosims' ),
    ] );

    $cat_palette_defaults = [ '#4361ee', '#e63946', '#06d6a0', '#f77f00', '#9b5de5', '#00b4d8', '#ef476f', '#ffd166', '#26a269', '#e76f51' ];
    for ( $i = 0; $i < 10; $i++ ) {
        $add_color( "cds_cat_color_{$i}", sprintf( __( 'Cor %d', 'cidadedosims' ), $i + 1 ), $cat_palette_defaults[ $i ], 'cds_cat_colors' );
    }

    /* ── Seção: Fontes & Tipografia ── */
    $wp_customize->add_section( 'cds_typography', [
        'title'       => __( 'Fontes & Tipografia', 'cidadedosims' ),
        'panel'       => 'cds_panel_identity',
        'priority'    => 15,
        'description' => __( 'Uma fonte para todo o site — escolha a família e personalize os pesos e tamanhos.', 'cidadedosims' ),
    ] );

    /* Família de fonte */
    $google_fonts = [
        'Outfit'            => 'Outfit (padrão — moderno e versátil)',
        'Space Grotesk'     => 'Space Grotesk (tech & gaming)',
        'Plus Jakarta Sans' => 'Plus Jakarta Sans (editorial premium)',
        'DM Sans'           => 'DM Sans (clean & minimalista)',
        'Urbanist'          => 'Urbanist (elegante & amplo)',
        'Syne'              => 'Syne (bold editorial)',
        'Inter'             => 'Inter (profissional)',
        'Montserrat'        => 'Montserrat (clássico)',
        'Poppins'           => 'Poppins (arredondado)',
        'Barlow'            => 'Barlow (condensado)',
        'Raleway'           => 'Raleway (refinado)',
        'Nunito'            => 'Nunito (amigável)',
        'custom'            => 'URL personalizada (avançado)',
    ];
    $wp_customize->add_setting( 'cds_font_family', [ 'default' => 'Outfit', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_font_family', [
        'label'   => __( 'Família de fonte (Google Fonts)', 'cidadedosims' ),
        'section' => 'cds_typography',
        'type'    => 'select',
        'choices' => $google_fonts,
    ] );

    /* URL personalizada de fonte */
    $wp_customize->add_setting( 'cds_font_custom_url', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( 'cds_font_custom_url', [
        'label'       => __( 'URL do Google Fonts (quando "personalizada")', 'cidadedosims' ),
        'description' => __( 'Cole a URL completa do Google Fonts, ex: https://fonts.googleapis.com/css2?family=...', 'cidadedosims' ),
        'section'     => 'cds_typography',
        'type'        => 'url',
    ] );

    /* Nome da fonte personalizada */
    $wp_customize->add_setting( 'cds_font_custom_name', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_font_custom_name', [
        'label'       => __( 'Nome da fonte personalizada', 'cidadedosims' ),
        'description' => __( 'Ex: MyFont — deve corresponder à URL acima.', 'cidadedosims' ),
        'section'     => 'cds_typography',
    ] );

    /* Peso dos títulos */
    $wp_customize->add_setting( 'cds_font_weight_heading', [ 'default' => '800', 'sanitize_callback' => 'sanitize_text_field', 'transport' => 'postMessage' ] );
    $wp_customize->add_control( 'cds_font_weight_heading', [
        'label'   => __( 'Peso dos títulos', 'cidadedosims' ),
        'section' => 'cds_typography',
        'type'    => 'select',
        'choices' => [ '500' => 'Medium (500)', '600' => 'Semi-Bold (600)', '700' => 'Bold (700)', '800' => 'Extra-Bold (800)', '900' => 'Black (900)' ],
    ] );

    /* Peso do corpo */
    $wp_customize->add_setting( 'cds_font_weight_body', [ 'default' => '400', 'sanitize_callback' => 'sanitize_text_field', 'transport' => 'postMessage' ] );
    $wp_customize->add_control( 'cds_font_weight_body', [
        'label'   => __( 'Peso do texto', 'cidadedosims' ),
        'section' => 'cds_typography',
        'type'    => 'select',
        'choices' => [ '300' => 'Light (300)', '400' => 'Regular (400)', '500' => 'Medium (500)' ],
    ] );

    /* ── Range Sliders: Tamanhos de fonte ── */
    $font_sizes = [
        'cds_font_size_base' => [ __( 'Tamanho base da fonte (px)', 'cidadedosims' ), 16, 13, 22 ],
        'cds_font_size_h1'   => [ __( 'Tamanho H1 (px)', 'cidadedosims' ),           36, 24, 64 ],
        'cds_font_size_h2'   => [ __( 'Tamanho H2 (px)', 'cidadedosims' ),           28, 20, 48 ],
        'cds_font_size_h3'   => [ __( 'Tamanho H3 (px)', 'cidadedosims' ),           22, 16, 36 ],
    ];
    foreach ( $font_sizes as $id => [ $label, $default, $min, $max ] ) {
        $wp_customize->add_setting( $id, [ 'default' => $default, 'sanitize_callback' => 'absint', 'transport' => 'postMessage' ] );
        $wp_customize->add_control( $id, [
            'label'       => $label,
            'section'     => 'cds_typography',
            'type'        => 'range',
            'input_attrs' => [ 'min' => $min, 'max' => $max, 'step' => 1 ],
        ] );
    }

    /* ── Range Slider: Line Height ── */
    $wp_customize->add_setting( 'cds_typography_line_height', [ 'default' => 1.75, 'sanitize_callback' => function ( $v ) { return round( (float) $v, 2 ); }, 'transport' => 'postMessage' ] );
    $wp_customize->add_control( 'cds_typography_line_height', [
        'label'       => __( 'Altura de linha (corpo)', 'cidadedosims' ),
        'section'     => 'cds_typography',
        'type'        => 'range',
        'input_attrs' => [ 'min' => 1.2, 'max' => 2.2, 'step' => 0.05 ],
    ] );

    /* ── Range Slider: Letter Spacing ── */
    $wp_customize->add_setting( 'cds_typography_letter_spacing', [ 'default' => 0, 'sanitize_callback' => function ( $v ) { return round( (float) $v, 3 ); }, 'transport' => 'postMessage' ] );
    $wp_customize->add_control( 'cds_typography_letter_spacing', [
        'label'       => __( 'Espaçamento entre letras (em)', 'cidadedosims' ),
        'section'     => 'cds_typography',
        'type'        => 'range',
        'input_attrs' => [ 'min' => -0.05, 'max' => 0.1, 'step' => 0.005 ],
    ] );

    /* ── Range Slider: Word Spacing ── */
    $wp_customize->add_setting( 'cds_typography_word_spacing', [ 'default' => 0.02, 'sanitize_callback' => function ( $v ) { return round( (float) $v, 3 ); }, 'transport' => 'postMessage' ] );
    $wp_customize->add_control( 'cds_typography_word_spacing', [
        'label'       => __( 'Espaçamento entre palavras (em)', 'cidadedosims' ),
        'section'     => 'cds_typography',
        'type'        => 'range',
        'input_attrs' => [ 'min' => 0, 'max' => 0.1, 'step' => 0.005 ],
    ] );

    /* ── Seção: Layout ── */
    $wp_customize->add_section( 'cds_layout', [
        'title'    => __( 'Layout', 'cidadedosims' ),
        'panel'    => 'cds_panel_layout',
        'priority' => 20,
    ] );

    $wp_customize->add_setting( 'cds_sidebar_width', [ 'default' => '320', 'sanitize_callback' => 'absint', 'transport' => 'postMessage' ] );
    $wp_customize->add_control( 'cds_sidebar_width', [ 'label' => __( 'Largura da sidebar (px)', 'cidadedosims' ), 'section' => 'cds_layout', 'type' => 'number', 'input_attrs' => [ 'min' => 240, 'max' => 420 ] ] );

    $wp_customize->add_setting( 'cds_posts_per_page_grid', [ 'default' => '10', 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_posts_per_page_grid', [ 'label' => __( 'Posts por página (grade)', 'cidadedosims' ), 'section' => 'cds_layout', 'type' => 'number', 'input_attrs' => [ 'min' => 4, 'max' => 40 ] ] );

    $wp_customize->add_setting( 'cds_grid_cols_mobile', [ 'default' => '1', 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_grid_cols_mobile', [ 'label' => __( 'Colunas da grade no mobile', 'cidadedosims' ), 'section' => 'cds_layout', 'type' => 'select', 'choices' => [ '1' => '1 coluna', '2' => '2 colunas' ] ] );

    /* ── Seção: Topbar / Breaking News ── */
    $wp_customize->add_section( 'cds_topbar', [
        'title'    => __( 'Faixa Breaking News', 'cidadedosims' ),
        'panel'    => 'cds_panel_layout',
        'priority' => 25,
    ] );
    $wp_customize->add_setting( 'cds_topbar_enabled', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_topbar_enabled', [ 'label' => __( 'Ativar faixa de destaque', 'cidadedosims' ), 'section' => 'cds_topbar', 'type' => 'checkbox' ] );
    $wp_customize->add_setting( 'cds_topbar_label', [ 'default' => '🔥 Breaking', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_topbar_label', [ 'label' => __( 'Rótulo', 'cidadedosims' ), 'section' => 'cds_topbar' ] );
    $wp_customize->add_setting( 'cds_topbar_text', [ 'default' => '', 'sanitize_callback' => 'wp_kses_post' ] );
    $wp_customize->add_control( 'cds_topbar_text', [ 'label' => __( 'Texto / HTML (ou deixe vazio para auto-últimos posts)', 'cidadedosims' ), 'section' => 'cds_topbar', 'type' => 'textarea' ] );

    /* ════════════════════════════════════════════════════════════════
       REDES SOCIAIS — CONTROLES POR ÁREA (zero-clutter por padrão)
       Cada área é independente: Rodapé → cds_footer | Compartilhamento → cds_share
       Header → seção elv_header_custom (registrada em callback separado, linha ~2073)
       ════════════════════════════════════════════════════════════════ */

    // Lista mestre de redes de perfil (header + rodapé)
    $nets_profile = [
        'youtube'        => 'YouTube',
        'twitch'         => 'Twitch',
        'tiktok'         => 'TikTok',
        'instagram'      => 'Instagram',
        'twitter'        => 'X / Twitter',
        'facebook'       => 'Facebook (Página)',
        'facebook_group' => 'Facebook (Grupo)',
        'discord'        => 'Discord',
        'whatsapp'       => 'WhatsApp',
        'telegram'       => 'Telegram',
        'linkedin'       => 'LinkedIn',
    ];
    // Redes compartilháveis (post único — URLs geradas dinamicamente)
    $nets_share = [
        'twitter'  => 'X / Twitter',
        'facebook' => 'Facebook',
        'whatsapp' => 'WhatsApp',
        'telegram' => 'Telegram',
        'linkedin' => 'LinkedIn',
    ];

    /* ── RODAPÉ — Redes Sociais ────────────────────────────────── */
    $wp_customize->add_setting( 'cds_ftr_use_brand_colors', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_ftr_use_brand_colors', [
        'label'       => __( 'Sociais — Cores oficiais das marcas no hover', 'cidadedosims' ),
        'description' => __( 'Desative para usar a cor de hover personalizada abaixo.', 'cidadedosims' ),
        'section'     => 'cds_footer',
        'type'        => 'checkbox',
    ] );
    $wp_customize->add_setting( 'cds_ftr_icon_color', [ 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_ftr_icon_color', [
        'label'       => __( 'Sociais — Cor dos ícones (rodapé)', 'cidadedosims' ),
        'description' => __( 'Padrão: cor de texto do tema.', 'cidadedosims' ),
        'section'     => 'cds_footer',
    ] ) );
    $wp_customize->add_setting( 'cds_ftr_icon_hover_color', [ 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_ftr_icon_hover_color', [
        'label'       => __( 'Sociais — Cor de hover (rodapé)', 'cidadedosims' ),
        'description' => __( 'Ignorada quando "Cores oficiais" estiver ativo.', 'cidadedosims' ),
        'section'     => 'cds_footer',
    ] ) );
    foreach ( $nets_profile as $key => $name ) {
        $wp_customize->add_setting( "cds_ftr_{$key}_enabled", [ 'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
        $wp_customize->add_control( "cds_ftr_{$key}_enabled", [
            'label'   => $name . ' — Exibir no Rodapé',
            'section' => 'cds_footer',
            'type'    => 'checkbox',
        ] );
        $wp_customize->add_setting( "cds_ftr_{$key}_url", [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
        $wp_customize->add_control( "cds_ftr_{$key}_url", [
            'label'   => $name . ' — URL do Perfil',
            'section' => 'cds_footer',
            'type'    => 'url',
        ] );
        $wp_customize->add_setting( "cds_ftr_{$key}_icon", [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
        $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, "cds_ftr_{$key}_icon", [
            'label'       => $name . ' — Ícone Personalizado (PNG/SVG)',
            'description' => __( 'Deixe vazio para usar o ícone de marca padrão.', 'cidadedosims' ),
            'section'     => 'cds_footer',
        ] ) );
    }

    /* ── COMPARTILHAMENTO (POST ÚNICO) — Redes Sociais ─────────── */
    $wp_customize->add_setting( 'cds_shr_use_brand_colors', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_shr_use_brand_colors', [
        'label'   => __( 'Compartilhamento — Cores oficiais das marcas no hover', 'cidadedosims' ),
        'section' => 'cds_share',
        'type'    => 'checkbox',
    ] );
    $wp_customize->add_setting( 'cds_shr_icon_color', [ 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_shr_icon_color', [
        'label'   => __( 'Compartilhamento — Cor dos ícones', 'cidadedosims' ),
        'section' => 'cds_share',
    ] ) );
    $wp_customize->add_setting( 'cds_shr_icon_hover_color', [ 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_shr_icon_hover_color', [
        'label'   => __( 'Compartilhamento — Cor de hover', 'cidadedosims' ),
        'section' => 'cds_share',
    ] ) );
    $wp_customize->add_setting( 'cds_shr_copy_enabled', [ 'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_shr_copy_enabled', [
        'label'   => __( 'Exibir botão "Copiar link"', 'cidadedosims' ),
        'section' => 'cds_share',
        'type'    => 'checkbox',
    ] );
    foreach ( $nets_share as $key => $name ) {
        $wp_customize->add_setting( "cds_shr_{$key}_enabled", [ 'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
        $wp_customize->add_control( "cds_shr_{$key}_enabled", [
            'label'   => $name . ' — Exibir no Compartilhamento',
            'section' => 'cds_share',
            'type'    => 'checkbox',
        ] );
        $wp_customize->add_setting( "cds_shr_{$key}_icon", [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
        $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, "cds_shr_{$key}_icon", [
            'label'       => $name . ' — Ícone Personalizado (PNG/SVG)',
            'description' => __( 'Deixe vazio para usar o ícone de marca padrão.', 'cidadedosims' ),
            'section'     => 'cds_share',
        ] ) );
    }

    /* ── Seção: Discord Widget ── */
    $wp_customize->add_section( 'cds_discord', [
        'title'       => __( 'Widget Discord', 'cidadedosims' ),
        'description' => __( 'Valores padrão para o widget "CDS — Servidor Discord" (Barra lateral / Seções compactas em Aparência → Widgets) e para o shortcode [cds_discord].', 'cidadedosims' ),
        'panel'       => 'cds_panel_elements',
        'priority'    => 40,
    ] );
    $wp_customize->add_setting( 'cds_discord_server_id', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_discord_server_id', [ 'label' => __( 'ID do Servidor Discord', 'cidadedosims' ), 'section' => 'cds_discord', 'description' => __( 'Ex: 123456789012345678', 'cidadedosims' ) ] );
    $wp_customize->add_setting( 'cds_discord_invite',    [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( 'cds_discord_invite',    [ 'label' => __( 'Link de convite', 'cidadedosims' ), 'section' => 'cds_discord', 'type' => 'url' ] );
    $wp_customize->add_setting( 'cds_discord_label',     [ 'default' => 'Entrar no Servidor', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_discord_label',     [ 'label' => __( 'Texto do botão', 'cidadedosims' ), 'section' => 'cds_discord' ] );



    /* ── Seção: Rodapé (unificada) — conteúdo + cores + anúncios ──
       Nota: a seção cds_footer_custom foi fundida aqui para evitar duplicação. */

    /* ── Seção: Banner Hero com Scroll ── */
    $wp_customize->add_section( 'cds_hero_banner', [
        'title'    => __( 'Banner Hero com Scroll', 'cidadedosims' ),
        'panel'    => 'cds_panel_layout',
        'priority' => 45,
    ] );
    $wp_customize->add_setting( 'cds_banner_enabled', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_banner_enabled', [ 'label' => __( 'Ativar banner hero com scroll', 'cidadedosims' ), 'section' => 'cds_hero_banner', 'type' => 'checkbox' ] );

    $wp_customize->add_setting( 'cds_banner_categories', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( new CDS_Category_Picker( $wp_customize, 'cds_banner_categories', [
        'label'       => __( 'Categorias do Banner', 'cidadedosims' ),
        'section'     => 'cds_hero_banner',
        'description' => __( 'Selecione as categorias (vazio = todas).', 'cidadedosims' ),
    ] ) );

    $wp_customize->add_setting( 'cds_banner_scroll_speed', [ 'default' => '6', 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_banner_scroll_speed', [
        'label'       => __( 'Velocidade do scroll (segundos por slide)', 'cidadedosims' ),
        'section'     => 'cds_hero_banner',
        'type'        => 'number',
        'input_attrs' => [ 'min' => 3, 'max' => 15, 'step' => 1 ],
    ] );

    $wp_customize->add_setting( 'cds_banner_num_posts', [ 'default' => '8', 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_banner_num_posts', [
        'label'       => __( 'Número de posts no banner', 'cidadedosims' ),
        'section'     => 'cds_hero_banner',
        'type'        => 'number',
        'input_attrs' => [ 'min' => 3, 'max' => 20 ],
    ] );

    $add_color( 'cds_banner_bg', __( 'Fundo do banner', 'cidadedosims' ), '#05082b', 'cds_hero_banner' );
    $add_color( 'cds_banner_overlay', __( 'Overlay (cor de escurecimento)', 'cidadedosims' ), 'rgba(5,8,43,0.85)', 'cds_hero_banner' );

    $wp_customize->add_setting( 'cds_banner_height', [ 'default' => '', 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_banner_height', [
        'label'       => __( 'Altura do banner (px — vazio = automático ≈520px)', 'cidadedosims' ),
        'section'     => 'cds_hero_banner',
        'type'        => 'number',
        'input_attrs' => [ 'min' => 280, 'max' => 760, 'step' => 10, 'placeholder' => '520' ],
    ] );

    $wp_customize->add_setting( 'cds_banner_text_position', [ 'default' => 'bottom-left', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_banner_text_position', [
        'label'   => __( 'Posição do texto no banner', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type'    => 'select',
        'choices' => [
            'bottom-left'   => __( 'Baixo — Esquerda (padrão)', 'cidadedosims' ),
            'bottom-center' => __( 'Baixo — Centro', 'cidadedosims' ),
            'center'        => __( 'Centro — Esquerda', 'cidadedosims' ),
            'center-right'  => __( 'Centro — Direita', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_banner_transition', [ 'default' => 'slide', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_banner_transition', [
        'label'   => __( 'Efeito de transição entre slides', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type'    => 'select',
        'choices' => [
            'slide' => __( 'Deslizar (padrão)', 'cidadedosims' ),
            'fade'  => __( 'Desvanecer', 'cidadedosims' ),
            'zoom'  => __( 'Zoom suave', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_banner_overlay_style', [ 'default' => 'gradient', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_banner_overlay_style', [
        'label'   => __( 'Efeito de sobreposição (overlay)', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type'    => 'select',
        'choices' => [
            'gradient'     => __( 'Gradiente diagonal (padrão)', 'cidadedosims' ),
            'gradient-top' => __( 'Gradiente do topo', 'cidadedosims' ),
            'glass'        => __( 'Vidro fosco (glassmorphism)', 'cidadedosims' ),
            'solid'        => __( 'Cor sólida', 'cidadedosims' ),
            'neon'         => __( 'Neon glow (brilho neon)', 'cidadedosims' ),
            'cinema'       => __( 'Cinema (barras letterbox)', 'cidadedosims' ),
            'vignette'     => __( 'Vignette (escurecimento nas bordas)', 'cidadedosims' ),
            'spotlight'    => __( 'Spotlight (centro iluminado)', 'cidadedosims' ),
        ],
    ] );

    /* ── Largura do banner ── */
    $wp_customize->add_setting( 'cds_banner_width', [ 'default' => 'contained', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_banner_width', [
        'label'       => __( 'Largura do banner', 'cidadedosims' ),
        'description' => __( 'O padrão "Contido" alinha o banner ao mesmo limite do conteúdo abaixo do header.', 'cidadedosims' ),
        'section'     => 'cds_hero_banner',
        'type'        => 'select',
        'choices'     => [
            'contained' => __( 'Contido — alinhado ao conteúdo (padrão)', 'cidadedosims' ),
            'wide'      => __( 'Amplo — com cantos arredondados', 'cidadedosims' ),
            'full'      => __( 'Total — 100% da tela', 'cidadedosims' ),
        ],
    ] );

    /* ── Espaçamento do banner (margem superior/inferior) ── */
    $wp_customize->add_setting( 'cds_banner_spacing', [ 'default' => 16, 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_banner_spacing', [
        'label'       => __( 'Espaçamento do banner (px)', 'cidadedosims' ),
        'description' => __( 'Distância acima e abaixo do banner. Use a barra para ajustar.', 'cidadedosims' ),
        'section'     => 'cds_hero_banner',
        'type'        => 'range',
        'input_attrs' => [ 'min' => 0, 'max' => 80, 'step' => 2 ],
    ] );

    /* ── Largura máxima do banner (quando não full) ── */
    $wp_customize->add_setting( 'cds_banner_max_width', [ 'default' => '', 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_banner_max_width', [
        'label'       => __( 'Largura máxima personalizada (px — vazio = limite do conteúdo)', 'cidadedosims' ),
        'section'     => 'cds_hero_banner',
        'type'        => 'number',
        'input_attrs' => [ 'min' => 600, 'max' => 2000, 'step' => 10 ],
    ] );

    /* ── Efeitos avançados do banner ── */
    $wp_customize->add_setting( 'cds_banner_ken_burns', [ 'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_banner_ken_burns', [
        'label'   => __( 'Efeito Ken Burns — zoom/pan suave nas imagens', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type'    => 'checkbox',
    ] );

    $wp_customize->add_setting( 'cds_banner_img_filter', [ 'default' => 'none', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_banner_img_filter', [
        'label'   => __( 'Filtro nas imagens do banner', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type'    => 'select',
        'choices' => [
            'none'      => __( 'Nenhum (padrão)', 'cidadedosims' ),
            'cinematic' => __( 'Cinematográfico', 'cidadedosims' ),
            'warm'      => __( 'Tons quentes', 'cidadedosims' ),
            'cold'      => __( 'Tons frios', 'cidadedosims' ),
            'vibrant'   => __( 'Vibrante', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_banner_caption_anim', [ 'default' => 'fade-up', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_banner_caption_anim', [
        'label'   => __( 'Animação do texto do slide', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type'    => 'select',
        'choices' => [
            'fade-up'     => __( 'Fade + subir (padrão)', 'cidadedosims' ),
            'slide-right' => __( 'Deslizar da esquerda', 'cidadedosims' ),
            'zoom-in'     => __( 'Zoom in', 'cidadedosims' ),
            'none'        => __( 'Sem animação', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_banner_indicator_style', [ 'default' => 'bars', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_banner_indicator_style', [
        'label'   => __( 'Estilo dos indicadores de slides', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type'    => 'select',
        'choices' => [
            'bars'    => __( 'Barras (padrão)', 'cidadedosims' ),
            'dots'    => __( 'Bolinhas', 'cidadedosims' ),
            'numbers' => __( 'Números', 'cidadedosims' ),
            'lines'   => __( 'Linhas finas', 'cidadedosims' ),
        ],
    ] );

    /* ── Seção: Botão CTA Flutuante ── */
    $wp_customize->add_section( 'cds_floating_cta', [
        'title'       => __( 'Botão CTA Flutuante', 'cidadedosims' ),
        'description' => __( 'Botão fixo no canto inferior direito. Personalize texto, ícone, cores, borda e tamanho.', 'cidadedosims' ),
        'panel'       => 'cds_panel_elements',
        'priority'    => 35,
    ] );

    // ─ Conteúdo ─────────────────────────────────────────────
    $wp_customize->add_setting( 'cds_cta_url', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( 'cds_cta_url', [
        'label'       => __( 'URL do botão', 'cidadedosims' ),
        'description' => __( 'Preencha a URL para exibir o botão e liberar as opções de cor, tamanho e borda.', 'cidadedosims' ),
        'section'     => 'cds_floating_cta',
        'type'        => 'url',
    ] );

    $wp_customize->add_setting( 'cds_cta_label', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_cta_label', [
        'label'       => __( 'Texto do botão', 'cidadedosims' ),
        'description' => __( 'Deixe vazio para exibir somente o ícone (modo círculo).', 'cidadedosims' ),
        'section'     => 'cds_floating_cta',
    ] );

    $wp_customize->add_setting( 'cds_cta_icon', [ 'default' => 'whatsapp', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_cta_icon', [
        'label'   => __( 'Ícone', 'cidadedosims' ),
        'section' => 'cds_floating_cta',
        'type'    => 'select',
        'choices' => [
            'whatsapp'  => 'WhatsApp',
            'telegram'  => 'Telegram',
            'discord'   => 'Discord',
            'youtube'   => 'YouTube',
            'twitch'    => 'Twitch',
            'instagram' => 'Instagram',
            'tiktok'    => 'TikTok',
            'twitter'   => 'X / Twitter',
            'linkedin'  => 'LinkedIn',
            'none'      => __( 'Sem ícone', 'cidadedosims' ),
        ],
    ] );

    $wp_customize->add_setting( 'cds_cta_custom_icon', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'cds_cta_custom_icon', [
        'label'       => __( 'Ícone personalizado (substitui a seleção acima)', 'cidadedosims' ),
        'section'     => 'cds_floating_cta',
    ] ) );

    // ─ Tamanho ───────────────────────────────────────────────
    $wp_customize->add_setting( 'cds_cta_size', [ 'default' => 'md', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_cta_size', [
        'label'   => __( 'Tamanho', 'cidadedosims' ),
        'section' => 'cds_floating_cta',
        'type'    => 'select',
        'choices' => [
            'sm' => __( 'Pequeno — 40 px', 'cidadedosims' ),
            'md' => __( 'Médio — 52 px (padrão)', 'cidadedosims' ),
            'lg' => __( 'Grande — 64 px', 'cidadedosims' ),
        ],
    ] );

    // ─ Cores ─────────────────────────────────────────────────
    $add_color( 'cds_cta_bg',         __( 'Cor de fundo', 'cidadedosims' ),         '#25d366', 'cds_floating_cta' );
    $add_color( 'cds_cta_text_color', __( 'Cor do texto e ícone', 'cidadedosims' ), '#ffffff',  'cds_floating_cta' );
    $add_color( 'cds_cta_border_color', __( 'Cor da borda', 'cidadedosims' ),       '',         'cds_floating_cta' );

    // ─ Borda ─────────────────────────────────────────────────
    $wp_customize->add_setting( 'cds_cta_border_width', [ 'default' => 0, 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_cta_border_width', [
        'label'       => __( 'Espessura da borda (px)', 'cidadedosims' ),
        'section'     => 'cds_floating_cta',
        'type'        => 'number',
        'input_attrs' => [ 'min' => 0, 'max' => 8, 'step' => 1 ],
    ] );

    $wp_customize->add_setting( 'cds_cta_border_radius', [ 'default' => 50, 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_cta_border_radius', [
        'label'       => __( 'Arredondamento: 0 = quadrado · 50 = píldora/círculo', 'cidadedosims' ),
        'section'     => 'cds_floating_cta',
        'type'        => 'range',
        'input_attrs' => [ 'min' => 0, 'max' => 50, 'step' => 1 ],
    ] );

    /* ── Seção: Compartilhamento ── */
    $wp_customize->add_section( 'cds_share', [
        'title'       => __( 'Compartilhamento', 'cidadedosims' ),
        'panel'       => 'cds_panel_elements',
        'priority'    => 48,
        'description' => __( 'Configure a posição dos botões de compartilhamento no post.', 'cidadedosims' ),
    ] );
    $wp_customize->add_setting( 'cds_share_position', [
        'default'           => 'after_tags',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( 'cds_share_position', [
        'label'   => __( 'Posição dos botões', 'cidadedosims' ),
        'section' => 'cds_share',
        'type'    => 'select',
        'choices' => [
            'before_content' => __( 'Antes do conteúdo', 'cidadedosims' ),
            'after_content'  => __( 'Após o conteúdo', 'cidadedosims' ),
            'after_tags'     => __( 'Após as tags (padrão)', 'cidadedosims' ),
            'both'           => __( 'Antes + após o conteúdo', 'cidadedosims' ),
            'floating_left'  => __( 'Flutuante na lateral esquerda', 'cidadedosims' ),
            'hidden'         => __( 'Oculto', 'cidadedosims' ),
        ],
    ] );

    /* ── Seção: Comunidade (CTA da home) ── */
    $wp_customize->add_section( 'cds_community', [
        'title'       => __( 'Comunidade (CTA)', 'cidadedosims' ),
        'panel'       => 'cds_panel_footer',
        'priority'    => 49,
        'description' => __( 'Faixa de conversão na home com links das redes sociais cadastradas.', 'cidadedosims' ),
    ] );
    $wp_customize->add_setting( 'cds_community_enabled', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_community_enabled', [
        'label'   => __( 'Exibir faixa da comunidade na home', 'cidadedosims' ),
        'section' => 'cds_community',
        'type'    => 'checkbox',
    ] );
    $wp_customize->add_setting( 'cds_community_title', [ 'default' => __( 'Faça parte da comunidade', 'cidadedosims' ), 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_community_title', [ 'label' => __( 'Título', 'cidadedosims' ), 'section' => 'cds_community' ] );
    $wp_customize->add_setting( 'cds_community_text', [ 'default' => __( 'Acompanhe lives, novidades e converse com outros jogadores de simulação.', 'cidadedosims' ), 'sanitize_callback' => 'sanitize_textarea_field' ] );
    $wp_customize->add_control( 'cds_community_text', [ 'label' => __( 'Texto', 'cidadedosims' ), 'section' => 'cds_community', 'type' => 'textarea' ] );

    /* ── Seção: Rodapé ── */
    $wp_customize->add_section( 'cds_footer', [
        'title'    => __( 'Rodapé', 'cidadedosims' ),
        'panel'    => 'cds_panel_footer',
        'priority' => 42,
    ] );

    // ── Logotipos do Rodapé (v5.3.5 — separados e independentes do cabeçalho)
    $wp_customize->add_setting( 'cds_ftr_dual_logo', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_ftr_dual_logo', [
        'label'       => __( 'Usar dois logotipos separados no rodapé', 'cidadedosims' ),
        'description' => __( 'Exibe o logotipo do portal e o do canal lado a lado no rodapé, com imagens e tamanhos independentes do cabeçalho.', 'cidadedosims' ),
        'section'     => 'cds_footer',
        'type'        => 'checkbox',
    ] );
    $wp_customize->add_setting( 'cds_ftr_logo_main_img', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'cds_ftr_logo_main_img', [
        'label'   => __( 'Rodapé — Logo principal (vazio = padrão do site)', 'cidadedosims' ),
        'section' => 'cds_footer',
    ] ) );
    $wp_customize->add_setting( 'cds_ftr_logo_channel_img', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'cds_ftr_logo_channel_img', [
        'label'   => __( 'Rodapé — Segundo logo (vazio = padrão do canal)', 'cidadedosims' ),
        'section' => 'cds_footer',
    ] ) );
    $wp_customize->add_setting( 'cds_ftr_logo_channel_url', [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
    $wp_customize->add_control( 'cds_ftr_logo_channel_url', [
        'label'       => __( 'Rodapé — Link do segundo logo (vazio = página inicial)', 'cidadedosims' ),
        'section'     => 'cds_footer',
        'type'        => 'url',
    ] );
    $wp_customize->add_setting( 'cds_ftr_show_channel_logo', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_ftr_show_channel_logo', [
        'label'   => __( 'Rodapé — Mostrar o segundo logo ao lado', 'cidadedosims' ),
        'section' => 'cds_footer',
        'type'    => 'checkbox',
    ] );
    $wp_customize->add_setting( 'cds_ftr_logo_sep', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_ftr_logo_sep', [
        'label'   => __( 'Rodapé — Filete separador entre os dois logos', 'cidadedosims' ),
        'section' => 'cds_footer',
        'type'    => 'checkbox',
    ] );
    foreach ( [
        'cds_ftr_logo_h'      => [ __( 'Rodapé — Altura do logo principal (px)', 'cidadedosims' ), 40, 18, 120 ],
        'cds_ftr_logo_h_chan' => [ __( 'Rodapé — Altura do segundo logo (px)', 'cidadedosims' ), 36, 16, 120 ],
        'cds_ftr_logo_gap'    => [ __( 'Rodapé — Espaço entre os logos (px)', 'cidadedosims' ), 14, 0, 60 ],
    ] as $fid => [ $flabel, $fdef, $fmin, $fmax ] ) {
        $wp_customize->add_setting( $fid, [ 'default' => $fdef, 'sanitize_callback' => 'absint' ] );
        $wp_customize->add_control( $fid, [
            'label'       => $flabel,
            'section'     => 'cds_footer',
            'type'        => 'number',
            'input_attrs' => [ 'min' => $fmin, 'max' => $fmax, 'step' => 1 ],
        ] );
    }

    // ── Conteúdo: Sobre Mim
    $wp_customize->add_setting( 'cds_footer_about_title', [
        'default'           => __( 'Sobre Elvis PlayLive', 'cidadedosims' ),
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( 'cds_footer_about_title', [
        'label'   => __( 'Título — Sobre Mim', 'cidadedosims' ),
        'section' => 'cds_footer',
        'type'    => 'text',
    ] );
    $wp_customize->add_setting( 'cds_footer_about_text', [
        'default'           => __( 'Criador de conteúdo dedicado a jogos de simulação. Aqui você acompanha as minhas transmissões ao vivo, dicas de gameplay e muito mais!', 'cidadedosims' ),
        'sanitize_callback' => 'sanitize_textarea_field',
    ] );
    $wp_customize->add_control( 'cds_footer_about_text', [
        'label'   => __( 'Texto — Sobre Mim', 'cidadedosims' ),
        'section' => 'cds_footer',
        'type'    => 'textarea',
    ] );

    // ── Conteúdo: Destaque
    $wp_customize->add_setting( 'cds_footer_highlight_title', [
        'default'           => __( 'Acompanhe as Lives', 'cidadedosims' ),
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( 'cds_footer_highlight_title', [
        'label'   => __( 'Título — Destaque', 'cidadedosims' ),
        'section' => 'cds_footer',
        'type'    => 'text',
    ] );

    // ── Títulos de colunas
    $wp_customize->add_setting( 'cds_footer_col1_title', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_footer_col1_title', [ 'label' => __( 'Título da coluna Navegação', 'cidadedosims' ), 'section' => 'cds_footer' ] );
    $wp_customize->add_setting( 'cds_footer_col2_title', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_footer_col2_title', [ 'label' => __( 'Título da coluna Categorias', 'cidadedosims' ), 'section' => 'cds_footer' ] );
    $wp_customize->add_setting( 'cds_footer_col3_title', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_footer_col3_title', [ 'label' => __( 'Título da coluna Informações', 'cidadedosims' ), 'section' => 'cds_footer' ] );

    // ── Copyright
    $wp_customize->add_setting( 'cds_footer_copy', [
        'default'           => '© ' . date('Y') . ' CidadeDosims. Todos os direitos reservados.',
        'sanitize_callback' => 'wp_kses_post',
    ] );
    $wp_customize->add_control( 'cds_footer_copy', [
        'label'   => __( 'Texto de copyright', 'cidadedosims' ),
        'section' => 'cds_footer',
        'type'    => 'textarea',
    ] );

    // ── Cores do rodapé
    $add_color( 'cds_footer_bg',     __( 'Fundo do rodapé', 'cidadedosims' ),          '', 'cds_footer' );
    $add_color( 'cds_footer_text',   __( 'Cor do texto do rodapé', 'cidadedosims' ),    '', 'cds_footer' );
    $add_color( 'cds_footer_accent', __( 'Cor de destaque / links do rodapé', 'cidadedosims' ), '', 'cds_footer' );
    $add_color( 'cds_footer_border', __( 'Cor das bordas do rodapé', 'cidadedosims' ),  '', 'cds_footer' );

    // ── Anúncios
    $wp_customize->add_setting( 'cds_footer_ads_adsense', [
        'default'           => '',
        'sanitize_callback' => 'wp_kses_post',
    ] );
    $wp_customize->add_control( 'cds_footer_ads_adsense', [
        'label'       => __( 'Código AdSense (footer)', 'cidadedosims' ),
        'description' => __( 'Cole o código do Google AdSense. Será inserido no bloco de anúncios do rodapé.', 'cidadedosims' ),
        'section'     => 'cds_footer',
        'type'        => 'textarea',
    ] );
    $wp_customize->add_setting( 'cds_footer_ads_banner_img', [
        'default'           => '',
        'sanitize_callback' => 'esc_url_raw',
    ] );
    $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, 'cds_footer_ads_banner_img', [
        'label'       => __( 'Banner/Anúncio Personalizado', 'cidadedosims' ),
        'description' => __( 'Imagem (recomendado: 728x90px). Deixe vazio para desabilitar.', 'cidadedosims' ),
        'section'     => 'cds_footer',
    ] ) );
    $wp_customize->add_setting( 'cds_footer_ads_banner_url', [
        'default'           => '',
        'sanitize_callback' => 'esc_url_raw',
    ] );
    $wp_customize->add_control( 'cds_footer_ads_banner_url', [
        'label'   => __( 'Link do Banner Personalizado', 'cidadedosims' ),
        'section' => 'cds_footer',
        'type'    => 'url',
    ] );

    /* ── Seção: Conteúdo do Post (Relacionados) ──
       ToC + tipografia do single foram migrados para a classe
       CDS_Single_Post_Customizer em inc/class-single-customizer.php */
    $wp_customize->add_section( 'cds_post_content', [
        'title'       => __( 'Veja Também (Posts Relacionados)', 'cidadedosims' ),
        'panel'       => 'cds_panel_layout',
        'priority'    => 48,
        'description' => __( 'Configurações da seção "Veja Também" no final do post.', 'cidadedosims' ),
    ] );

    // ── Veja Também (Relacionados) ──
    $wp_customize->add_setting( 'cds_related_enabled', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_related_enabled', [
        'label'   => __( 'Exibir seção "Veja Também"', 'cidadedosims' ),
        'section' => 'cds_post_content',
        'type'    => 'checkbox',
    ] );
    $wp_customize->add_setting( 'cds_related_title', [ 'default' => __( 'Veja Também', 'cidadedosims' ), 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp_customize->add_control( 'cds_related_title', [ 'label' => __( 'Título da seção', 'cidadedosims' ), 'section' => 'cds_post_content' ] );
    $wp_customize->add_setting( 'cds_related_count', [ 'default' => 4, 'sanitize_callback' => 'absint' ] );
    $wp_customize->add_control( 'cds_related_count', [
        'label'       => __( 'Quantidade de posts relacionados', 'cidadedosims' ),
        'section'     => 'cds_post_content',
        'type'        => 'range',
        'input_attrs' => [ 'min' => 2, 'max' => 8, 'step' => 1 ],
    ] );

    // ── Tempo de leitura ──
    $wp_customize->add_setting( 'cds_reading_time_enabled', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_reading_time_enabled', [
        'label'       => __( 'Exibir tempo de leitura', 'cidadedosims' ),
        'description' => __( 'Mostra "X min de leitura" nos posts, cards e banner.', 'cidadedosims' ),
        'section'     => 'cds_post_content',
        'type'        => 'checkbox',
    ] );

    // ── Comentários ──
    $wp_customize->add_setting( 'cds_comments_enabled', [ 'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_comments_enabled', [
        'label'       => __( 'Ativar comentários nos posts', 'cidadedosims' ),
        'description' => __( 'Quando desativado, os comentários ficam ocultos em todo o site e no painel.', 'cidadedosims' ),
        'section'     => 'cds_post_content',
        'type'        => 'checkbox',
    ] );

    /* ── Seção: Redes de Compartilhamento ── */
    $share_networks = [
        'twitter'  => 'X / Twitter',
        'facebook' => 'Facebook',
        'whatsapp' => 'WhatsApp',
        'telegram' => 'Telegram',
        'copy'     => __( 'Copiar link', 'cidadedosims' ),
    ];
    foreach ( $share_networks as $key => $name ) {
        // Por padrão todas habilitadas
        $wp_customize->add_setting( "cds_share_net_{$key}", [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
        $wp_customize->add_control( "cds_share_net_{$key}", [
            'label'   => sprintf( __( 'Compartilhar: %s', 'cidadedosims' ), $name ),
            'section' => 'cds_share',
            'type'    => 'checkbox',
        ] );
    }

} );

/* Range Slider: exibir valor atual no Customizer */
add_action( 'customize_controls_enqueue_scripts', function () {
    wp_add_inline_script( 'customize-controls', "
        wp.customize.bind('ready', function() {
            document.querySelectorAll('#customize-controls input[type=range]').forEach(function(r) {
                var out = document.createElement('output');
                out.className = 'cds-range-output';
                out.textContent = r.value;
                out.style.cssText = 'display:inline-block;margin-left:8px;font-weight:600;color:#2271b1;min-width:40px;';
                r.parentNode.insertBefore(out, r.nextSibling);
                r.addEventListener('input', function() { out.textContent = r.value; });
            });
        });
    " );
} );

/* ============================================================
   5. CSS DINÂMICO (Customizer → CSS vars inline)
   ============================================================ */
add_action( 'wp_head', function () {
    // Esquema de cores — tokens completos. Esquemas 'light' recebem seletor diferente.
    $scheme_key = sanitize_text_field( get_theme_mod( 'cds_color_scheme', 'dark-gaming' ) );
    $schemes    = cds_get_color_schemes();
    if ( isset( $schemes[ $scheme_key ] ) ) {
        $s  = $schemes[ $scheme_key ];
        $sv = "--cds-color-bg:{$s['bg']};"
            . "--cds-color-bg-card:{$s['card']};"
            . "--cds-color-bg-sidebar:{$s['sidebar']};"
            . "--cds-color-primary:{$s['primary']};"
            . "--cds-color-primary-hover:{$s['primary_hover']};"
            . "--cds-color-accent:{$s['accent']};"
            . "--cds-color-accent2:{$s['accent2']};"
            . "--cds-color-text:{$s['text']};"
            . "--cds-color-text-muted:{$s['muted']};"
            . "--cds-color-border:{$s['border']};"
            . "--cds-color-green:{$s['green']};"
            . "--cds-color-tag-bg:{$s['tag_bg']};"
            . "--cds-color-tag-text:{$s['tag_text']};";
        if ( ! empty( $s['light'] ) ) {
            // Esquema claro: aplica em :root e sobrepõe o modo escuro
            echo "<style id=\"cds-scheme-vars\">:root{{$sv}}[data-theme=\"dark\"]{{$sv}}</style>\n";
        } else {
            // Esquema escuro: aplica em :root mas não sobrepõe data-theme="light" (escolha do visitante)
            echo "<style id=\"cds-scheme-vars\">:root,html:not([data-theme=\"light\"]){{$sv}}</style>\n";
        }
    }

    // Overrides individuais (só aplicados se o usuário salvou explicitamente)
    $map = [
        'cds_color_bg'         => '--cds-color-bg',
        'cds_color_card'       => '--cds-color-bg-card',
        'cds_color_primary'    => '--cds-color-primary',
        'cds_color_accent'     => '--cds-color-accent',
        'cds_color_accent2'    => '--cds-color-accent2',
        'cds_color_text'       => '--cds-color-text',
        'cds_color_muted'      => '--cds-color-text-muted',
        'cds_color_border'     => '--cds-color-border',
    ];
    $vars = '';
    foreach ( $map as $setting => $var ) {
        $val = get_theme_mod( $setting, '' );
        if ( $val ) $vars .= "{$var}:{$val};";
    }

    // Sistema de fontes unificado
    $font_family = sanitize_text_field( get_theme_mod( 'cds_font_family', 'Outfit' ) );
    $font_name   = $font_family === 'custom'
        ? sanitize_text_field( get_theme_mod( 'cds_font_custom_name', '' ) )
        : $font_family;
    if ( $font_name ) $vars .= "--cds-font:'{$font_name}',sans-serif;";

    $fwh = sanitize_text_field( get_theme_mod( 'cds_font_weight_heading', '800' ) );
    $fwb = sanitize_text_field( get_theme_mod( 'cds_font_weight_body', '400' ) );
    if ( $fwh ) $vars .= "--cds-weight-heading:{$fwh};";
    if ( $fwb ) $vars .= "--cds-weight-body:{$fwb};";

    $fs = absint( get_theme_mod( 'cds_font_size_base', 16 ) );
    $sw = absint( get_theme_mod( 'cds_sidebar_width', 300 ) );
    if ( $fs ) $vars .= "--cds-font-size-base:{$fs}px;";
    if ( $sw ) $vars .= "--cds-sidebar-width:{$sw}px;";

    // Tamanhos de fonte por heading
    $fs_h1 = absint( get_theme_mod( 'cds_font_size_h1', 36 ) );
    $fs_h2 = absint( get_theme_mod( 'cds_font_size_h2', 28 ) );
    $fs_h3 = absint( get_theme_mod( 'cds_font_size_h3', 22 ) );
    if ( $fs_h1 ) $vars .= "--cds-font-size-h1:{$fs_h1}px;";
    if ( $fs_h2 ) $vars .= "--cds-font-size-h2:{$fs_h2}px;";
    if ( $fs_h3 ) $vars .= "--cds-font-size-h3:{$fs_h3}px;";

    // Tipografia avançada (line-height, letter-spacing, word-spacing)
    $lh = (float) get_theme_mod( 'cds_typography_line_height', 1.75 );
    $vars .= "--cds-line-height-body:{$lh};";

    $ls = (float) get_theme_mod( 'cds_typography_letter_spacing', 0 );
    $vars .= "--cds-letter-spacing-body:{$ls}em;";

    $ws = (float) get_theme_mod( 'cds_typography_word_spacing', 0.02 );
    $vars .= "--cds-word-spacing-body:{$ws}em;";

    // Banner largura máxima personalizada
    $bmw = absint( get_theme_mod( 'cds_banner_max_width', 0 ) );
    if ( $bmw >= 600 ) $vars .= "--cds-banner-max-width:{$bmw}px;";

    // Banner espaçamento (margem superior/inferior)
    $bsp = absint( get_theme_mod( 'cds_banner_spacing', 16 ) );
    $vars .= "--cds-banner-spacing:{$bsp}px;";

    $mc = absint( get_theme_mod( 'cds_grid_cols_mobile' ) );
    if ( $mc === 2 ) $vars .= '--cds-grid-cols-mobile:2;';

    // Banner hero colors + height
    $bb = get_theme_mod( 'cds_banner_bg' );
    if ( $bb ) $vars .= "--cds-banner-bg:{$bb};";
    $bh = absint( get_theme_mod( 'cds_banner_height' ) );
    if ( $bh >= 280 ) $vars .= "--cds-banner-height:{$bh}px;";

    // CTA button — cores, borda, tamanho
    $cta_bg  = sanitize_hex_color( get_theme_mod( 'cds_cta_bg', '' ) );
    $cta_tx  = sanitize_hex_color( get_theme_mod( 'cds_cta_text_color', '' ) );
    $cta_bc  = sanitize_hex_color( get_theme_mod( 'cds_cta_border_color', '' ) );
    $cta_bw  = absint( get_theme_mod( 'cds_cta_border_width', 0 ) );
    $cta_br  = absint( get_theme_mod( 'cds_cta_border_radius', 50 ) );
    $cta_sz  = sanitize_text_field( get_theme_mod( 'cds_cta_size', 'md' ) );
    $cta_sizes = [
        'sm' => [ 'btn' => '40px', 'fs' => '0.8rem',   'ic' => '18px' ],
        'md' => [ 'btn' => '52px', 'fs' => '0.875rem', 'ic' => '22px' ],
        'lg' => [ 'btn' => '64px', 'fs' => '1rem',     'ic' => '28px' ],
    ];
    $sz = isset( $cta_sizes[ $cta_sz ] ) ? $cta_sizes[ $cta_sz ] : $cta_sizes['md'];
    if ( $cta_bg ) $vars .= "--cds-cta-bg:{$cta_bg};";
    if ( $cta_tx ) $vars .= "--cds-cta-text:{$cta_tx};";
    if ( $cta_bc ) $vars .= "--cds-cta-border:{$cta_bc};";
    $vars .= "--cds-cta-bw:{$cta_bw}px;";
    $vars .= "--cds-cta-br:" . ( $cta_br >= 50 ? '9999px' : "{$cta_br}px" ) . ";";
    $vars .= "--cds-cta-size:{$sz['btn']};";
    $vars .= "--cds-cta-fs:{$sz['fs']};";
    $vars .= "--cds-cta-ic:{$sz['ic']};";

    // Footer custom colors
    $fb = sanitize_hex_color( get_theme_mod( 'cds_footer_bg', '' ) );
    $ft = sanitize_hex_color( get_theme_mod( 'cds_footer_text', '' ) );
    $fa = sanitize_hex_color( get_theme_mod( 'cds_footer_accent', '' ) );
    $fbo = sanitize_hex_color( get_theme_mod( 'cds_footer_border', '' ) );
    if ( $fb )  $vars .= "--cds-footer-bg:{$fb};";
    if ( $ft )  $vars .= "--cds-footer-text:{$ft};";
    if ( $fa )  $vars .= "--cds-footer-accent:{$fa};";
    if ( $fbo ) $vars .= "--cds-footer-border:{$fbo};";

    // Header CTA custom colors
    $hca_bg = sanitize_hex_color( get_theme_mod( 'elv_header_cta_bg', '' ) );
    $hca_tx = sanitize_hex_color( get_theme_mod( 'elv_header_cta_text_color', '' ) );
    if ( $hca_bg ) $vars .= "--cds-header-cta-bg:{$hca_bg};";
    if ( $hca_tx ) $vars .= "--cds-header-cta-text:{$hca_tx};";

    if ( $vars ) {
        echo "<style id=\"cds-customizer-vars\">:root{{$vars}}</style>\n";
    }
}, 20 );

/* ============================================================
   6. AJAX + REST: LOAD MORE POSTS (resiliente a cache de página v5.6.3)
   ============================================================ */
add_action( 'wp_ajax_cds_load_more',        'cds_ajax_load_more' );
add_action( 'wp_ajax_nopriv_cds_load_more', 'cds_ajax_load_more' );

add_action( 'rest_api_init', static function (): void {
    register_rest_route( 'cds/v1', '/load-more', [
        'methods'             => [ 'GET', 'POST' ],
        'permission_callback' => '__return_true',
        'callback'            => static function ( WP_REST_Request $req ): WP_REST_Response {
            $res = cds_build_load_more_payload( [
                'page'   => $req->get_param( 'page' ),
                'cat'    => $req->get_param( 'cat' ),
                'tag'    => $req->get_param( 'tag' ),
                's'      => $req->get_param( 's' ),
                'author' => $req->get_param( 'author' ),
                'home'   => $req->get_param( 'home' ),
            ] );
            return new WP_REST_Response( [ 'success' => true, 'data' => $res ], 200 );
        },
    ] );
} );

function cds_build_load_more_payload( array $raw ): array {
    $page     = max( 1, min( 200, absint( $raw['page'] ?? 2 ) ) );
    $cat      = absint( $raw['cat'] ?? 0 );
    $tag      = sanitize_title( (string) ( $raw['tag'] ?? '' ) );
    $per_page = max( 1, min( 24, absint( get_theme_mod( 'cds_posts_per_page_grid', 10 ) ) ) );
    $search   = sanitize_text_field( (string) ( $raw['s'] ?? '' ) );
    $author   = absint( $raw['author'] ?? 0 );
    $is_home  = ! empty( $raw['home'] );

    $args = [
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => $per_page,
        'paged'               => $page,
        'ignore_sticky_posts' => true,
    ];

    if ( $cat )    $args['cat'] = $cat;
    if ( $tag )    $args['tag'] = $tag;
    if ( $author ) $args['author'] = $author;
    if ( $search !== '' ) {
        $args['s']         = $search;
        $args['post_type'] = 'post';
    }
    if ( $is_home && function_exists( 'cds50_home_news_args' ) ) {
        $args = array_merge( $args, cds50_home_news_args() );
    }

    $query = new WP_Query( $args );

    if ( ! $query->have_posts() ) {
        return [ 'html' => '', 'hasMore' => false, 'maxPages' => (int) $query->max_num_pages ];
    }

    ob_start();
    while ( $query->have_posts() ) {
        $query->the_post();
        get_template_part( 'template-parts/content/post', 'card' );
    }
    wp_reset_postdata();
    $html = (string) ob_get_clean();

    return [
        'html'     => $html,
        'hasMore'  => $page < (int) $query->max_num_pages,
        'maxPages' => (int) $query->max_num_pages,
    ];
}

function cds_ajax_load_more(): void {
    // Endpoint somente leitura de posts públicos publicados: tolera nonce vencido em páginas em cache (LiteSpeed/CDN).
    $nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
    if ( '' !== $nonce && ! wp_verify_nonce( $nonce, 'cds_nonce' ) && is_user_logged_in() && current_user_can( 'edit_posts' ) ) {
        // Usuários anônimos com HTML em cache continuam carregando posts públicos normalmente.
    }
    $payload = cds_build_load_more_payload( [
        'page'   => $_POST['page'] ?? 2,
        'cat'    => $_POST['cat'] ?? 0,
        'tag'    => isset( $_POST['tag'] ) ? wp_unslash( $_POST['tag'] ) : '',
        's'      => isset( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : '',
        'author' => $_POST['author'] ?? 0,
        'home'   => $_POST['home'] ?? '',
    ] );
    wp_send_json_success( $payload );
}

/* ============================================================
   7. BREADCRUMB
   ============================================================ */
function cds_breadcrumb(): void {
    $sep = '<span class="sep" aria-hidden="true">›</span>';
    echo '<nav class="cds-breadcrumb" aria-label="' . esc_attr__( 'Caminho', 'cidadedosims' ) . '">';
    echo '<a href="' . esc_url( home_url() ) . '">' . esc_html__( 'Início', 'cidadedosims' ) . '</a>' . $sep;

    if ( is_single() ) {
        $cats = get_the_category();
        if ( $cats ) {
            echo '<a href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>' . $sep;
        }
        echo '<span class="current">' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_category() ) {
        echo '<span class="current">' . esc_html( single_cat_title( '', false ) ) . '</span>';
    } elseif ( is_tag() ) {
        echo '<span class="current">Tag: ' . esc_html( single_tag_title( '', false ) ) . '</span>';
    } elseif ( is_page() ) {
        echo '<span class="current">' . esc_html( get_the_title() ) . '</span>';
    } elseif ( is_search() ) {
        echo '<span class="current">' . sprintf( esc_html__( 'Busca: %s', 'cidadedosims' ), esc_html( get_search_query() ) ) . '</span>';
    } elseif ( is_archive() ) {
        echo '<span class="current">' . esc_html( get_the_archive_title() ) . '</span>';
    }

    echo '</nav>';
}

/* ============================================================
   8. SOCIAL ICONS HELPER
   ============================================================ */
function cds_social_icons( string $class = '' ): void {
    $socials = [
        'youtube'   => 'YouTube',
        'twitch'    => 'Twitch',
        'tiktok'    => 'TikTok',
        'instagram' => 'Instagram',
        'twitter'   => 'X/Twitter',
        'facebook'  => 'Facebook',
        'discord'   => 'Discord',
        'whatsapp'  => 'WhatsApp',
    ];

    echo '<div class="cds-header-socials ' . esc_attr( $class ) . '">';

    // Destaque: Grupo do Facebook como botão rotulado (aparece primeiro).
    $fb_group = get_theme_mod( 'cds_social_facebook_group' );
    if ( $fb_group ) {
        echo '<a class="cds-social-highlight" href="' . esc_url( $fb_group ) . '" target="_blank" rel="noopener noreferrer" '
           . 'aria-label="' . esc_attr__( 'Entrar no Grupo do Facebook', 'cidadedosims' ) . '" data-social="facebook_group">'
           . cds_social_mark( 'facebook_group', 16 )
           . '<span>' . esc_html__( 'Grupo FB', 'cidadedosims' ) . '</span></a>';
    }

    foreach ( $socials as $key => $name ) {
        $url = get_theme_mod( "cds_social_{$key}" );
        if ( ! $url ) continue;
        echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" aria-label="' . esc_attr( $name ) . '" data-social="' . esc_attr( $key ) . '">';
        echo cds_social_mark( $key, 18 );
        echo '</a>';
    }
    echo '</div>';
}

/* ============================================================
   8B. MATERIAL SYMBOL HELPER + SOCIAL ICON MAPPER
   ============================================================ */
function cds_icon( string $name, string $class = '', array $opts = [] ): string {
    /*
     * Ícones mapeados saem como SVG inline (src/Assets/Icons.php): pintam no
     * primeiro paint, sem o flash do nome cru enquanto a fonte de ícones
     * carrega. Nomes fora do mapa seguem no Material Symbols de sempre.
     */
    $svg = \CidadeDoSims\Theme\Assets\Icons::render( $name, $class, $opts );
    if ( $svg !== null ) {
        return $svg;
    }

    /*
     * v5.0: a fonte Material Symbols não é mais carregada no front, então o
     * fallback antigo imprimia o NOME do ícone como texto ("category", "person"…).
     * Nome desconhecido agora vira um ponto neutro em SVG — nunca texto cru.
     */
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        error_log( 'CDS: ícone sem SVG mapeado: ' . $name );
    }
    return (string) \CidadeDoSims\Theme\Assets\Icons::render( 'dot', $class, $opts );
}

function cds_social_icon_name( string $platform ): string {
    $map = [
        'youtube'   => 'youtube',
        'twitch'    => 'play_circle',
        'tiktok'    => 'music_note',
        'instagram' => 'image',
        'twitter'   => 'share',
        'facebook'  => 'thumbs_up',
        'discord'   => 'chat_bubble',
        'whatsapp'  => 'message',
    ];
    return $map[ $platform ] ?? 'link';
}

/**
 * Ícones de marca (SVG real). Material Symbols não possui logos de redes sociais,
 * então usamos SVGs oficiais com currentColor para herdar a cor do tema.
 */
function cds_social_svg( string $platform, int $size = 18 ): string {
    $paths = [
        // Grupo do Facebook — ícone de "comunidade" (3 pessoas), distinto da página
        'facebook_group' => '<path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>',
        'youtube'   => '<path d="M23.5 6.2a3.02 3.02 0 0 0-2.12-2.14C19.5 3.55 12 3.55 12 3.55s-7.5 0-9.38.51A3.02 3.02 0 0 0 .5 6.2C0 8.07 0 12 0 12s0 3.93.5 5.8a3.02 3.02 0 0 0 2.12 2.14c1.88.51 9.38.51 9.38.51s7.5 0 9.38-.51a3.02 3.02 0 0 0 2.12-2.14C24 15.93 24 12 24 12s0-3.93-.5-5.8zM9.6 15.6V8.4l6.2 3.6-6.2 3.6z"/>',
        'twitch'    => '<path d="M4.27 0 1 3.27v17.46h5.45V24h3.27l3.27-3.27h4.36L23 14.18V0H4.27zM21.18 13.36 18 16.54h-5.45l-3 3v-3H4.27V1.82h16.9v11.54zM16.64 5.27h1.82v5.46h-1.82V5.27zm-5 0h1.82v5.46h-1.82V5.27z"/>',
        'tiktok'    => '<path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64c.3 0 .59.05.86.13V9.4a6.33 6.33 0 0 0-1-.05A6.34 6.34 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1.04-.1z"/>',
        'instagram' => '<path d="M12 2.16c3.2 0 3.58.01 4.85.07 3.25.15 4.77 1.69 4.92 4.92.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.15 3.23-1.66 4.77-4.92 4.92-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-3.26-.15-4.77-1.7-4.92-4.92-.06-1.27-.07-1.65-.07-4.85s.01-3.58.07-4.85c.15-3.23 1.66-4.77 4.92-4.92C8.42 2.17 8.8 2.16 12 2.16zM12 0C8.74 0 8.33.01 7.05.07 2.7.27.27 2.69.07 7.05.01 8.33 0 8.74 0 12s.01 3.67.07 4.95c.2 4.36 2.62 6.78 6.98 6.98C8.33 23.99 8.74 24 12 24s3.67-.01 4.95-.07c4.35-.2 6.78-2.62 6.98-6.98.06-1.28.07-1.69.07-4.95s-.01-3.67-.07-4.95c-.2-4.35-2.62-6.78-6.98-6.98C15.67.01 15.26 0 12 0zm0 5.84a6.16 6.16 0 1 0 0 12.32 6.16 6.16 0 0 0 0-12.32zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.4-11.85a1.44 1.44 0 1 0 0 2.88 1.44 1.44 0 0 0 0-2.88z"/>',
        'twitter'   => '<path d="M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.68l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23zm-1.16 17.52h1.83L7.08 4.13H5.12l11.96 15.64z"/>',
        'facebook'  => '<path d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07c0 6 3.9 11 9.1 11.93v-8.43H6.36v-3.5H9.1V9.4c0-2.7 1.6-4.2 4.07-4.2 1.18 0 2.42.21 2.42.21v2.67h-1.36c-1.34 0-1.76.84-1.76 1.7v2.04h3l-.48 3.5h-2.52V24c5.2-.93 9.1-5.92 9.1-11.93z"/>',
        'discord'   => '<path d="M20.32 4.37A19.79 19.79 0 0 0 15.43 2.86a.07.07 0 0 0-.08.04c-.21.37-.44.86-.61 1.25a18.27 18.27 0 0 0-5.48 0 12.6 12.6 0 0 0-.62-1.25.08.08 0 0 0-.08-.04 19.74 19.74 0 0 0-4.89 1.51.07.07 0 0 0-.03.03C.53 9.05-.32 13.58.1 18.06a.08.08 0 0 0 .03.06 19.9 19.9 0 0 0 5.99 3.03.08.08 0 0 0 .09-.03 14.1 14.1 0 0 0 1.22-1.99.08.08 0 0 0-.04-.11 13.1 13.1 0 0 1-1.87-.89.08.08 0 0 1 0-.13l.37-.29a.07.07 0 0 1 .08-.01c3.93 1.79 8.18 1.79 12.06 0a.07.07 0 0 1 .08.01l.37.29a.08.08 0 0 1 0 .13c-.6.35-1.22.65-1.87.89a.08.08 0 0 0-.04.11c.36.7.77 1.36 1.22 1.99a.08.08 0 0 0 .09.03 19.84 19.84 0 0 0 6-3.03.08.08 0 0 0 .03-.05c.5-5.18-.84-9.67-3.55-13.66a.06.06 0 0 0-.03-.03zM8.02 15.33c-1.18 0-2.16-1.08-2.16-2.42s.96-2.42 2.16-2.42c1.21 0 2.18 1.1 2.16 2.42 0 1.33-.96 2.42-2.16 2.42zm7.97 0c-1.18 0-2.15-1.08-2.15-2.42s.95-2.42 2.15-2.42c1.21 0 2.18 1.1 2.16 2.42 0 1.33-.95 2.42-2.16 2.42z"/>',
        'whatsapp'  => '<path d="M17.5 14.4c-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.49 0 1.47 1.07 2.89 1.22 3.09.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.62.71.23 1.36.2 1.87.12.57-.08 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35zM12.04 2.5c-5.26 0-9.54 4.28-9.54 9.54 0 1.68.44 3.32 1.28 4.77L2.5 21.5l4.82-1.26a9.5 9.5 0 0 0 4.72 1.2c5.26 0 9.54-4.28 9.54-9.54s-4.28-9.4-9.54-9.4zm0 17.49a7.9 7.9 0 0 1-4.03-1.1l-.29-.17-2.86.75.76-2.79-.19-.3a7.93 7.93 0 0 1-1.22-4.24c0-4.38 3.56-7.94 7.95-7.94 2.12 0 4.12.83 5.62 2.33a7.9 7.9 0 0 1 2.33 5.62c0 4.38-3.57 7.94-7.95 7.94z"/>',
        'telegram'  => '<path d="M23.95 4.57c.28-1.4-.94-2.5-2.27-1.98L1.36 10.5c-1.52.6-1.5 2.78.03 3.35l4.93 1.84 1.9 6.12c.24.77 1.18 1.05 1.8.53l2.86-2.41 4.82 3.55c.76.56 1.85.15 2.05-.78l3.2-15.13zM6.4 13.6l11.2-6.92c.2-.13.4.15.23.3l-9.2 8.32c-.32.3-.53.7-.6 1.13l-.32 2.07-1.31-4.9z"/>',
        'linkedin'  => '<path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 0 1-2.063-2.065 2.064 2.064 0 1 1 2.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>',
    ];
    if ( ! isset( $paths[ $platform ] ) ) {
        return cds_icon( cds_social_icon_name( $platform ), '', [ 'size' => $size ] );
    }
    return '<svg class="cds-social-svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">' . $paths[ $platform ] . '</svg>';
}

/**
 * Marca/ícone de uma rede social: usa o ícone personalizado (upload) se houver,
 * senão o SVG de marca embutido. Centraliza a renderização para header/rodapé/CTA.
 */
function cds_social_mark( string $platform, int $size = 18 ): string {
    $custom = get_theme_mod( "cds_social_icon_{$platform}" );
    if ( $custom ) {
        return '<img class="cds-social-img" src="' . esc_url( $custom ) . '" alt="" '
             . 'width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async">';
    }
    return cds_social_svg( $platform, $size );
}

/* ============================================================
   8C. SOCIAIS DINÂMICAS — SISTEMA POR ÁREA (hdr / ftr / shr)
   Zero-clutter: nenhum HTML renderizado se rede não ativada + URL.
   Três áreas independentes: header, rodapé, compartilhamento.
   ============================================================ */

/**
 * Lista mestre de redes: chave → [name, brand_bg, brand_text, share_tpl].
 */
function cds_get_networks(): array {
    return [
        'youtube'        => [ 'name' => 'YouTube',        'brand_bg' => '#FF0000', 'brand_text' => '#fff', 'share_tpl' => '' ],
        'twitch'         => [ 'name' => 'Twitch',         'brand_bg' => '#9146FF', 'brand_text' => '#fff', 'share_tpl' => '' ],
        'tiktok'         => [ 'name' => 'TikTok',         'brand_bg' => '#000000', 'brand_text' => '#fff', 'share_tpl' => '' ],
        'instagram'      => [ 'name' => 'Instagram',      'brand_bg' => 'instagram', 'brand_text' => '#fff', 'share_tpl' => '' ],
        'twitter'        => [ 'name' => 'X / Twitter',    'brand_bg' => '#000000', 'brand_text' => '#fff', 'share_tpl' => 'https://twitter.com/intent/tweet?url={url}&text={title}' ],
        'facebook'       => [ 'name' => 'Facebook',       'brand_bg' => '#1877F2', 'brand_text' => '#fff', 'share_tpl' => 'https://www.facebook.com/sharer/sharer.php?u={url}' ],
        'facebook_group' => [ 'name' => 'Grupo Facebook', 'brand_bg' => '#1877F2', 'brand_text' => '#fff', 'share_tpl' => '' ],
        'discord'        => [ 'name' => 'Discord',        'brand_bg' => '#5865F2', 'brand_text' => '#fff', 'share_tpl' => '' ],
        'whatsapp'       => [ 'name' => 'WhatsApp',       'brand_bg' => '#25D366', 'brand_text' => '#fff', 'share_tpl' => 'https://api.whatsapp.com/send?text={title}+{url}' ],
        'telegram'       => [ 'name' => 'Telegram',       'brand_bg' => '#0088CC', 'brand_text' => '#fff', 'share_tpl' => 'https://t.me/share/url?url={url}&text={title}' ],
        'linkedin'       => [ 'name' => 'LinkedIn',       'brand_bg' => '#0A66C2', 'brand_text' => '#fff', 'share_tpl' => 'https://www.linkedin.com/shareArticle?mini=true&url={url}&title={title}' ],
    ];
}

/**
 * Ícone de uma rede: ícone personalizado por área → SVG de marca embutido.
 */
function cds_social_mark_area( string $platform, string $area, int $size = 18 ): string {
    $custom = get_theme_mod( "cds_{$area}_{$platform}_icon", '' );
    if ( $custom ) {
        return '<img class="cds-social-img" src="' . esc_url( $custom ) . '" alt="" '
             . 'width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy" decoding="async">';
    }
    return cds_social_svg( $platform, $size );
}

/**
 * Redes ativas e configuradas para uma área de perfil (hdr ou ftr).
 */
function cds_get_area_socials( string $area ): array {
    $active = [];
    foreach ( cds_get_networks() as $key => $data ) {
        if ( ! (bool) get_theme_mod( "cds_{$area}_{$key}_enabled", false ) ) continue;
        $url = esc_url_raw( get_theme_mod( "cds_{$area}_{$key}_url", '' ) );
        if ( ! $url ) continue;
        $active[ $key ] = array_merge( $data, [ 'url' => $url ] );
    }
    return $active;
}

/**
 * Container de ícones sociais para uma área de perfil (hdr ou ftr).
 * Não renderiza absolutamente nada se não há redes ativas.
 */
function cds_render_socials( string $area, int $size = 18, string $extra_cls = '' ): void {
    $socials = cds_get_area_socials( $area );
    if ( empty( $socials ) ) return;

    $use_brand   = (bool) get_theme_mod( "cds_{$area}_use_brand_colors", true );
    $icon_color  = sanitize_hex_color( get_theme_mod( "cds_{$area}_icon_color", '' ) );
    $hover_color = sanitize_hex_color( get_theme_mod( "cds_{$area}_icon_hover_color", '' ) );

    $cls  = trim( "cds-socials cds-socials--{$area} {$extra_cls}" );
    $attr = ' data-brand="' . ( $use_brand ? '1' : '0' ) . '"';
    $svars = [];
    if ( $icon_color )  $svars[] = "--cds-socials-color:{$icon_color}";
    if ( $hover_color ) $svars[] = "--cds-socials-hover:{$hover_color}";
    if ( $svars )       $attr   .= ' style="' . esc_attr( implode( ';', $svars ) ) . '"';
    echo '<div class="' . esc_attr( $cls ) . '"' . $attr . '>';    foreach ( $socials as $key => $cfg ) {
        echo '<a href="' . esc_url( $cfg['url'] ) . '" '
           . 'target="_blank" rel="noopener noreferrer" '
           . 'data-social="' . esc_attr( $key ) . '" '
           . 'aria-label="' . esc_attr( $cfg['name'] ) . '">';
        echo cds_social_mark_area( $key, $area, $size );
        echo '</a>';    }
    echo '</div>';}

/** Header (desktop): renderiza ícones sociais. Sem output se vazio. */
function cds_render_header_socials(): void {
    cds_render_socials( 'hdr', 18, 'cds-header-socials' );
}

/** Drawer mobile: mesmas redes do header, wrapper `.cds-nav-mobile-socials`. */
function cds_render_drawer_socials(): void {
    $socials   = cds_get_area_socials( 'hdr' );
    if ( empty( $socials ) ) return;
    $use_brand = (bool) get_theme_mod( 'cds_hdr_use_brand_colors', true );
    echo '<div class="cds-nav-mobile-socials" data-brand="' . ( $use_brand ? '1' : '0' ) . '">';
    foreach ( $socials as $key => $cfg ) {
        echo '<a href="' . esc_url( $cfg['url'] ) . '" '
           . 'target="_blank" rel="noopener noreferrer" '
           . 'data-social="' . esc_attr( $key ) . '" '
           . 'aria-label="' . esc_attr( $cfg['name'] ) . '">';
        echo cds_social_mark_area( $key, 'hdr', 20 );
        echo '</a>';    }
    echo '</div>';}

/** Rodapé: renderiza ícones sociais. Sem output se vazio. */
function cds_render_footer_socials(): void {
    cds_render_socials( 'ftr', 17, 'cds-footer-socials' );
}

/* ============================================================
   8C. CATEGORIA — COR DINÂMICA (determinística por ID)
   ============================================================ */
/* ────────────────────────────────────────────────────────────
   Twitch — fonte única de configuração (Customizer)
   Helper consumido pelo widget CDS_Schedule_Widget.
   ──────────────────────────────────────────────────────────── */


function cds_cat_color( int $cat_id ): string {
    if ( function_exists( 'cds_editorial_cat_color' ) ) {
        return cds_editorial_cat_color( $cat_id );
    }
    $defaults = [
        '#00C853', '#00B8D4', '#8B5CF6', '#2979FF',
        '#FF5C8A', '#F59E0B', '#EC4899', '#6366F1',
        '#14B8A6', '#9146FF',
    ];
    // Prioridade: term_meta (escolha manual) → automático por term_id
    $manual = get_term_meta( $cat_id, 'cds_color_index', true );
    $idx = ( $manual !== '' && is_numeric( $manual ) && $manual >= 0 && $manual <= 9 )
        ? (int) $manual
        : $cat_id % 10;
    return get_theme_mod( "cds_cat_color_{$idx}", $defaults[ $idx ] );
}

/* ────────────────────────────────────────────────────────────
   Admin: Seletor de cor por categoria (term_meta)
   Permite editores escolherem qual slot 0–9 a categoria usa,
   sem precisar do term_id matemático. Aparece em Categorias →
   Editar categoria. Vazio = automático.
   ──────────────────────────────────────────────────────────── */
add_action( 'category_edit_form_fields', 'cds_cat_color_field', 10, 1 );
add_action( 'category_add_form_fields',  'cds_cat_color_field_add', 10, 1 );
add_action( 'edited_category',           'cds_cat_color_save', 10, 1 );
add_action( 'create_category',           'cds_cat_color_save', 10, 1 );

function cds_cat_color_field( $term ): void {
    $current = get_term_meta( $term->term_id, 'cds_color_index', true );
    $defaults = [ '#4361ee', '#e63946', '#06d6a0', '#f77f00', '#9b5de5', '#00b4d8', '#ef476f', '#ffd166', '#26a269', '#e76f51' ];
    ?>
    <tr class="form-field">
        <th scope="row"><label for="cds_color_index"><?php esc_html_e( 'Cor da categoria (CidadeDosims)', 'cidadedosims' ); ?></label></th>
        <td>
            <?php wp_nonce_field( 'cds_cat_color_save', 'cds_cat_color_nonce' ); ?>
            <select name="cds_color_index" id="cds_color_index" style="min-width:280px">
                <option value=""><?php esc_html_e( '— Automático (por ID) —', 'cidadedosims' ); ?></option>
                <?php for ( $i = 0; $i < 10; $i++ ) :
                    $color = get_theme_mod( "cds_cat_color_{$i}", $defaults[ $i ] ); ?>
                    <option value="<?php echo esc_attr( $i ); ?>" <?php selected( (string) $current, (string) $i ); ?>>
                        <?php printf( esc_html__( 'Cor %d', 'cidadedosims' ), $i + 1 ); ?> — <?php echo esc_html( $color ); ?>
                    </option>
                <?php endfor; ?>
            </select>
            <p class="description">
                <?php esc_html_e( 'Escolha qual cor da paleta (Customizer → Identidade → Cores das Categorias) esta categoria usa. Deixe em "Automático" para o tema decidir.', 'cidadedosims' ); ?>
            </p>
            <?php $current_color = cds_cat_color( $term->term_id ); ?>
            <span style="display:inline-block;width:18px;height:18px;vertical-align:middle;border-radius:4px;border:1px solid #ccd;background:<?php echo esc_attr( $current_color ); ?>"></span>
            <code style="margin-left:6px"><?php echo esc_html( $current_color ); ?></code>
        </td>
    </tr>
    <?php
}

function cds_cat_color_field_add( $taxonomy ): void {
    $defaults = [ '#4361ee', '#e63946', '#06d6a0', '#f77f00', '#9b5de5', '#00b4d8', '#ef476f', '#ffd166', '#26a269', '#e76f51' ];
    ?>
    <div class="form-field">
        <?php wp_nonce_field( 'cds_cat_color_save', 'cds_cat_color_nonce' ); ?>
        <label for="cds_color_index"><?php esc_html_e( 'Cor da categoria (CidadeDosims)', 'cidadedosims' ); ?></label>
        <select name="cds_color_index" id="cds_color_index">
            <option value=""><?php esc_html_e( '— Automático —', 'cidadedosims' ); ?></option>
            <?php for ( $i = 0; $i < 10; $i++ ) :
                $color = get_theme_mod( "cds_cat_color_{$i}", $defaults[ $i ] ); ?>
                <option value="<?php echo esc_attr( $i ); ?>"><?php printf( esc_html__( 'Cor %d', 'cidadedosims' ), $i + 1 ); ?> — <?php echo esc_html( $color ); ?></option>
            <?php endfor; ?>
        </select>
    </div>
    <?php
}

function cds_cat_color_save( int $term_id ): void {
    if ( ! current_user_can( 'manage_categories' ) ) return;
    if ( ! isset( $_POST['cds_cat_color_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cds_cat_color_nonce'] ) ), 'cds_cat_color_save' ) ) {
        return;
    }
    if ( ! isset( $_POST['cds_color_index'] ) ) return;
    $val = sanitize_text_field( wp_unslash( $_POST['cds_color_index'] ) );
    if ( $val === '' ) {
        delete_term_meta( $term_id, 'cds_color_index' );
    } elseif ( is_numeric( $val ) && (int) $val >= 0 && (int) $val <= 9 ) {
        update_term_meta( $term_id, 'cds_color_index', (int) $val );
    }
}

/* ============================================================
   8D. NAV DE CATEGORIAS — chips horizontais (home moderna)
   ============================================================ */
/**
 * Renderiza a navegação de categorias.
 *
 * Aceita override por parâmetros (ex. shortcode/template) ou cai no Customizer.
 *
 * @param array $args {
 *     @type int        $limit       Máximo a exibir. 0 = sem limite. Default: Customizer cds_catnav_limit (6).
 *     @type string|int[] $include   IDs ou Slugs específicos. Default: Customizer cds_catnav_include (vazio = top por contagem).
 *     @type bool       $show_home   Mostrar chip "Início". Default: true.
 * }
 */
function cds_cat_nav( array $args = [] ): void {
    $defaults = [
        'limit'     => absint( get_theme_mod( 'cds_catnav_limit', 6 ) ),
        'include'   => get_theme_mod( 'cds_catnav_include', '' ),
        'show_home' => true,
    ];
    $args  = wp_parse_args( $args, $defaults );
    $limit = max( 0, (int) $args['limit'] );

    // Normalize include items: can be IDs or slugs
    $include_raw = [];
    if ( ! empty( $args['include'] ) ) {
        $include_raw = is_array( $args['include'] ) ? $args['include'] : explode( ',', (string) $args['include'] );
    }

    $include_ids = [];
    foreach ( $include_raw as $item ) {
        $item = trim( $item );
        if ( empty( $item ) ) {
            continue;
        }
        if ( is_numeric( $item ) ) {
            $include_ids[] = absint( $item );
        } else {
            $term = get_term_by( 'slug', $item, 'category' );
            if ( $term ) {
                $include_ids[] = $term->term_id;
            }
        }
    }

    // Selecionadas → ordem do array; senão → top por contagem
    if ( ! empty( $include_ids ) ) {
        $cats = get_categories( [
            'hide_empty' => false,
            'include'    => $include_ids,
            'orderby'    => 'include',
        ] );
    } else {
        $cats = get_categories( [
            'hide_empty' => true,
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => $limit > 0 ? $limit : 12,
        ] );
    }

    // Clamp final pelo limit (caso include tenha mais que o limit)
    if ( $limit > 0 && count( $cats ) > $limit ) {
        $cats = array_slice( $cats, 0, $limit );
    }
    if ( empty( $cats ) ) return;

    $current = is_category() ? get_queried_object_id() : 0;
    ?>
    <nav class="cds-cat-nav" aria-label="<?php esc_attr_e( 'Categorias', 'cidadedosims' ); ?>">
        <div class="cds-cat-nav-track" role="list">
            <?php if ( $args['show_home'] ) : ?>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>" role="listitem"
               class="cds-cat-chip<?php echo ( ! $current && ( is_home() || is_front_page() ) ) ? ' is-active' : ''; ?>">
                <?php echo cds_icon( 'home', '', [ 'size' => 15 ] ); ?>
                <span><?php esc_html_e( 'Início', 'cidadedosims' ); ?></span>
            </a>
            <?php endif; ?>
            <?php foreach ( $cats as $cat ) :
                $color  = cds_cat_color( $cat->term_id );
                $active = ( $current === $cat->term_id ) ? ' is-active' : '';
            ?>
                <a href="<?php echo esc_url( get_category_link( $cat ) ); ?>" role="listitem"
                   class="cds-cat-chip<?php echo $active; ?>"
                   style="--chip-color:<?php echo esc_attr( $color ); ?>">
                    <span class="cds-cat-chip-dot" aria-hidden="true"></span>
                    <span><?php echo esc_html( $cat->name ); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
    <?php
}

/** Shortcode: [cds_cat_nav limit="4" include="3,7,12"] */
add_shortcode( 'cds_cat_nav', function ( $atts ) {
    $a = shortcode_atts( [ 'limit' => '', 'include' => '', 'show_home' => '1' ], $atts, 'cds_cat_nav' );
    ob_start();
    cds_cat_nav( [
        'limit'     => $a['limit'] !== '' ? (int) $a['limit'] : null,
        'include'   => $a['include'] !== '' ? $a['include'] : '',
        'show_home' => (bool) $a['show_home'],
    ] );
    return ob_get_clean();
} );

/* ============================================================
   8E. SEÇÃO COMUNIDADE — CTA de conversão (home)
   ============================================================ */
function cds_community_cta(): void {
    if ( ! get_theme_mod( 'cds_community_enabled', true ) ) return;

    $title   = get_theme_mod( 'cds_community_title', __( 'Faça parte da comunidade', 'cidadedosims' ) );
    $text    = get_theme_mod( 'cds_community_text', __( 'Acompanhe lives, novidades e converse com outros jogadores de simulação.', 'cidadedosims' ) );
    $targets = [ 'discord', 'youtube', 'twitch', 'whatsapp', 'telegram', 'instagram' ];

    $links = [];
    foreach ( $targets as $key ) {
        // Usa URL do rodapé como primária, com fallback para o header
        $url = get_theme_mod( "cds_ftr_{$key}_url", '' )
            ?: get_theme_mod( "cds_hdr_{$key}_url", '' );
        if ( $url ) $links[ $key ] = $url;
    }
    if ( empty( $links ) ) return;

    $labels = [
        'discord' => 'Discord', 'youtube' => 'YouTube', 'twitch' => 'Twitch',
        'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'instagram' => 'Instagram',
    ];
    ?>
    <section class="cds-community" aria-labelledby="cds-community-title">
        <div class="cds-community-inner">
            <div class="cds-community-text">
                <h2 id="cds-community-title" class="cds-community-heading"><?php echo esc_html( $title ); ?></h2>
                <p><?php echo esc_html( $text ); ?></p>
            </div>
            <div class="cds-community-actions">
                <?php foreach ( $links as $key => $url ) : ?>
                    <a href="<?php echo esc_url( $url ); ?>" class="cds-community-btn" data-social="<?php echo esc_attr( $key ); ?>"
                       target="_blank" rel="noopener noreferrer"
                       aria-label="<?php echo esc_attr( sprintf( __( 'Seguir no %s', 'cidadedosims' ), $labels[ $key ] ?? $key ) ); ?>">
                        <?php echo cds_social_mark( $key, 18 ); ?>
                        <span><?php echo esc_html( $labels[ $key ] ?? ucfirst( $key ) ); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php
}

/* ============================================================
   8F. ARCHIVE HERO — cabeçalho rico para categoria/tag/busca
   ============================================================ */
function cds_archive_hero(): void {
    global $wp_query;
    $icon  = 'tag';
    $kicker = '';
    $title = '';
    $desc  = '';
    $color = 'var(--cds-color-primary)';
    $count = (int) ( $wp_query->found_posts ?? 0 );

    if ( is_category() ) {
        $obj    = get_queried_object();
        $icon   = 'category';
        $kicker = __( 'Categoria', 'cidadedosims' );
        $title  = single_cat_title( '', false );
        $desc   = term_description();
        if ( $obj ) $color = cds_cat_color( $obj->term_id );
    } elseif ( is_tag() ) {
        $icon   = 'sell';
        $kicker = __( 'Tag', 'cidadedosims' );
        $title  = single_tag_title( '', false );
        $desc   = term_description();
    } elseif ( is_search() ) {
        $icon   = 'search';
        $kicker = __( 'Resultados da busca', 'cidadedosims' );
        $raw_q  = trim( (string) get_search_query() );
        $title  = $raw_q !== '' ? sprintf( '“%s”', $raw_q ) : __( 'Pesquisar no portal', 'cidadedosims' );
    } elseif ( is_author() ) {
        $icon   = 'person';
        $kicker = __( 'Autor', 'cidadedosims' );
        $title  = get_the_author();
        $desc   = get_the_author_meta( 'description' );
    } elseif ( is_date() ) {
        $icon   = 'calendar_month';
        $kicker = __( 'Arquivo', 'cidadedosims' );
        $title  = get_the_archive_title();
    } else {
        $title  = get_the_archive_title();
        $desc   = get_the_archive_description();
    }
    ?>
    <header class="cds-archive-hero<?php echo is_search() ? ' is-search-hero' : ''; ?>" style="--hero-color:<?php echo esc_attr( $color ); ?>">
        <span class="cds-archive-hero-icon" aria-hidden="true"><?php echo cds_icon( $icon, '', [ 'size' => 22 ] ); ?></span>
        <div class="cds-archive-hero-body">
            <?php if ( $kicker ) : ?>
                <span class="cds-archive-hero-kicker"><?php echo esc_html( $kicker ); ?></span>
            <?php endif; ?>
            <h1 class="cds-archive-hero-title"><?php echo esc_html( $title ); ?></h1>
            <?php if ( $desc ) : ?>
                <p class="cds-archive-hero-desc"><?php echo esc_html( wp_strip_all_tags( $desc ) ); ?></p>
            <?php endif; ?>
            <?php if ( ! is_author() ) : ?>
                <span class="cds-archive-hero-count">
                    <?php printf(
                        esc_html( _n( '%s publicação encontrada', '%s publicações encontradas', $count, 'cidadedosims' ) ),
                        '<strong>' . esc_html( number_format_i18n( $count ) ) . '</strong>'
                    ); ?>
                </span>
            <?php endif; ?>
            <?php if ( is_search() && $count > 0 ) : ?>
                <div class="cds-archive-hero-search">
                    <?php get_search_form(); ?>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <?php
}

/* ============================================================
   9. SHARE BUTTONS — ícones reais + posição personalizável
   ============================================================ */

/**
 * Normaliza texto em slug SEO-friendly (mesma lógica do JS main.js cdsSlugify).
 */
function cds_slugify_heading( string $text ): string {
    $text = mb_strtolower( $text, 'UTF-8' );
    $map  = [ 'à' => 'a','á' => 'a','â' => 'a','ã' => 'a','ä' => 'a','å' => 'a',
               'è' => 'e','é' => 'e','ê' => 'e','ë' => 'e',
               'ì' => 'i','í' => 'i','î' => 'i','ï' => 'i',
               'ò' => 'o','ó' => 'o','ô' => 'o','õ' => 'o','ö' => 'o',
               'ù' => 'u','ú' => 'u','û' => 'u','ü' => 'u',
               'ç' => 'c','ñ' => 'n' ];
    $text = strtr( $text, $map );
    $text = preg_replace( '/[^a-z0-9\s-]/', '', $text );
    $text = preg_replace( '/\s+/', '-', trim( $text ) );
    $text = preg_replace( '/-+/', '-', $text );
    return 'h-' . $text;
}

/**
 * JSON-LD ItemList para o índice do artigo — emitido no <head>.
 */
add_action( 'wp_head', function () {
    if ( ! is_singular( 'post' ) ) return;
    $content = get_post_field( 'post_content', get_the_ID() );
    preg_match_all( '/<h([23])[^>]*>(.*?)<\/h\1>/is', $content, $m );
    if ( count( $m[2] ) < 2 ) return;
    $items = [];
    foreach ( $m[2] as $idx => $raw ) {
        $clean   = wp_strip_all_tags( $raw );
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $idx + 1,
            'name'     => $clean,
            'url'      => get_permalink() . '#' . cds_slugify_heading( $clean ),
        ];
    }
    echo '<script type="application/ld+json">' . wp_json_encode( [
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => get_the_title() . ' — Índice',
        'url'             => get_permalink(),
        'itemListElement' => $items,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
}, 5 );

/**
 * Decide se os botões de compartilhamento devem renderizar no contexto atual.
 */
function cds_share_should_render( string $position, string $context ): bool {
    switch ( $position ) {
        case 'before_content': return $context === 'before_content';
        case 'after_content':  return $context === 'after_content';
        case 'after_tags':     return $context === 'after_tags';
        case 'both':           return in_array( $context, [ 'before_content', 'after_content' ], true );
        case 'floating_left':  return $context === 'after_content';
        case 'hidden':         return false;
        default:               return $context === 'after_tags';
    }
}

/**
 * Renderiza os botões de compartilhamento do post único.
 * Cada rede é ativada individualmente via Customizer → Compartilhamento.
 * Por padrão todas estão DESATIVADAS (zero-clutter).
 *
 * @param string $context  Ponto: 'before_content', 'after_content', 'after_tags'.
 */
function cds_share_buttons( string $context = 'after_tags' ): void {
    $position = sanitize_text_field( get_theme_mod( 'cds_share_position', 'after_tags' ) );
    if ( ! cds_share_should_render( $position, $context ) ) return;

    // Redes compartilháveis e seus templates de URL
    $share_nets = [
        'twitter'  => 'https://twitter.com/intent/tweet?url={url}&text={title}',
        'facebook' => 'https://www.facebook.com/sharer/sharer.php?u={url}',
        'whatsapp' => 'https://api.whatsapp.com/send?text={title}+{url}',
        'telegram' => 'https://t.me/share/url?url={url}&text={title}',
        'linkedin' => 'https://www.linkedin.com/shareArticle?mini=true&url={url}&title={title}',
    ];
    $networks    = cds_get_networks();
    $copy_active = (bool) get_theme_mod( 'cds_shr_copy_enabled', false );

    // Filtra só redes ativas no Customizer
    $active = [];
    foreach ( $share_nets as $key => $tpl ) {
        if ( (bool) get_theme_mod( "cds_shr_{$key}_enabled", false ) ) {
            $active[ $key ] = $tpl;
        }
    }
    if ( empty( $active ) && ! $copy_active ) return;

    $enc_url   = urlencode( (string) get_permalink() );
    $enc_title = urlencode( (string) get_the_title() );
    $raw_url   = (string) get_permalink();

    $use_brand   = (bool) get_theme_mod( 'cds_shr_use_brand_colors', true );
    $icon_color  = sanitize_hex_color( get_theme_mod( 'cds_shr_icon_color', '' ) );
    $hover_color = sanitize_hex_color( get_theme_mod( 'cds_shr_icon_hover_color', '' ) );

    $classes = 'cds-share-bar cds-socials cds-socials--shr';
    if ( $position === 'floating_left' ) $classes .= ' cds-share-floating';

    $attr  = ' data-brand="' . ( $use_brand ? '1' : '0' ) . '"';
    $svars = [];
    if ( $icon_color )  $svars[] = "--cds-socials-color:{$icon_color}";
    if ( $hover_color ) $svars[] = "--cds-socials-hover:{$hover_color}";
    if ( $svars )       $attr   .= ' style="' . esc_attr( implode( ';', $svars ) ) . '"';
    ?>
    <div class="<?php echo esc_attr( $classes ); ?> cds-share-icons-only" role="group"<?php echo $attr; ?> aria-label="<?php esc_attr_e( 'Compartilhar este artigo', 'cidadedosims' ); ?>">
        <?php foreach ( $active as $key => $tpl ) :
            $share_url = str_replace( [ '{url}', '{title}' ], [ $enc_url, $enc_title ], $tpl );
            $net_name  = $networks[ $key ]['name'] ?? ucfirst( $key );
        ?>
        <a class="cds-share-btn cds-share-<?php echo esc_attr( $key ); ?>"
           href="<?php echo esc_url( $share_url ); ?>"
           target="_blank" rel="noopener noreferrer"
           data-social="<?php echo esc_attr( $key ); ?>"
           aria-label="<?php echo esc_attr( sprintf( __( 'Compartilhar no %s', 'cidadedosims' ), $net_name ) ); ?>"
           title="<?php echo esc_attr( sprintf( __( 'Compartilhar no %s', 'cidadedosims' ), $net_name ) ); ?>">
            <?php echo cds_social_mark_area( $key, 'shr', 20 ); ?>
        </a>
        <?php endforeach; ?>
        <?php if ( $copy_active ) : ?>
        <button class="cds-share-btn cds-share-copy copy" type="button"
                data-url="<?php echo esc_attr( $raw_url ); ?>"
                aria-label="<?php esc_attr_e( 'Copiar link', 'cidadedosims' ); ?>"
                title="<?php esc_attr_e( 'Copiar link', 'cidadedosims' ); ?>">
            <svg class="cds-social-svg cds-icon-copy" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
            <svg class="cds-social-svg cds-icon-check" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><polyline points="20 6 9 17 4 12"></polyline></svg>
        </button>
        <?php endif; ?>
    </div>
    <?php
}

/* ============================================================
   10. EXCERPT CUSTOMIZADO
   ============================================================ */
add_filter( 'excerpt_length', fn() => 22 );
add_filter( 'excerpt_more',   fn() => '…' );

/* ============================================================
   10B. BANNER HERO — GET POSTS
   ============================================================ */
function cds_get_banner_posts( int $limit = 8 ): WP_Query {
    // v5.6.4: memoiza por requisição para que o preload LCP no <head> e o header.php compartilhem 1 única query.
    static $memo = [];
    if ( isset( $memo[ $limit ] ) && $memo[ $limit ] instanceof WP_Query ) {
        $memo[ $limit ]->rewind_posts();
        return $memo[ $limit ];
    }
    // v5.0.1: categorias E/OU tags (Personalizador → Banner rotativo).
    $memo[ $limit ] = new WP_Query( cds50_banner_query_args( $limit ) );
    return $memo[ $limit ];
}

/* ============================================================
   EXCLUDE BANNER POSTS FROM MAIN GRID
   ============================================================ */
add_action( 'pre_get_posts', function ( WP_Query $query ) {
    if ( is_admin() || ! $query->is_main_query() ) {
        return;
    }
    /*
     * v5.0: "Posts por página (grade)" do Personalizador nunca chegava à query
     * principal — só ao AJAX. A página 2 do "Carregar mais" pulava ou repetia
     * posts quando o valor diferia de Configurações → Leitura.
     */
    if ( $query->is_home() || $query->is_archive() || $query->is_search() ) {
        $query->set( 'posts_per_page', max( 1, min( 24, absint( get_theme_mod( 'cds_posts_per_page_grid', 10 ) ) ) ) );
    }
    if ( $query->is_home() ) {
        foreach ( cds50_home_news_args() as $k => $v ) {
            $query->set( $k, $v );
        }
    }
} );

/* ============================================================
   11. QUERY VARS EXTRAS
   ============================================================ */
add_filter( 'query_vars', function ( $vars ) {
    $vars[] = 'cds_load_page';
    return $vars;
} );

/* ============================================================
   12. CUSTOM POST TYPE: Agenda de Lives
   ============================================================ */
add_action( 'init', function () {
    register_post_type( 'cds_live', [
        'labels'        => [
            'name'          => __( 'Agenda de Lives', 'cidadedosims' ),
            'singular_name' => __( 'Live', 'cidadedosims' ),
            'add_new_item'  => __( 'Agendar Nova Live', 'cidadedosims' ),
        ],
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_icon'     => 'dashicons-video-alt3',
        'supports'      => [ 'title', 'custom-fields' ],
        'menu_position' => 25,
    ] );
} );

/* ============================================================
   13. META BOXES (Live schedule)
   ============================================================ */
add_action( 'add_meta_boxes', function () {
    add_meta_box( 'cds_live_meta', __( 'Detalhes da Live', 'cidadedosims' ), 'cds_live_meta_cb', 'cds_live', 'normal' );
} );

function cds_live_meta_cb( WP_Post $post ): void {
    wp_nonce_field( 'cds_live_save', 'cds_live_nonce' );
    $fields = [
        'cds_live_date'     => [ __( 'Data (AAAA-MM-DD)', 'cidadedosims' ), 'date' ],
        'cds_live_time'     => [ __( 'Hora (HH:MM)', 'cidadedosims' ),      'time' ],
        'cds_live_game'     => [ __( 'Jogo / Tema', 'cidadedosims' ),        'text' ],
        'cds_live_platform' => [ __( 'Plataforma', 'cidadedosims' ),         'text' ],
        'cds_live_url'      => [ __( 'Link da Live', 'cidadedosims' ),        'url' ],
    ];
    echo '<table class="form-table">';
    foreach ( $fields as $key => [ $label, $type ] ) {
        $val = get_post_meta( $post->ID, $key, true );
        echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th>';
        echo '<td><input type="' . esc_attr( $type ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( (string) $val ) . '" class="regular-text"></td></tr>';
    }
    echo '</table>';
}

add_action( 'save_post_cds_live', function ( $post_id ) {
    if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    $nonce = $_POST['cds_live_nonce'] ?? '';
    if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'cds_live_save' ) ) {
        return;
    }
    foreach ( [ 'cds_live_date', 'cds_live_time', 'cds_live_game', 'cds_live_platform', 'cds_live_url' ] as $key ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
            continue;
        }
        $value = wp_unslash( $_POST[ $key ] );
        $value = 'cds_live_url' === $key ? esc_url_raw( $value, [ 'https' ] ) : sanitize_text_field( $value );
        update_post_meta( $post_id, $key, $value );
    }
} );

/* ============================================================
   14. HELPER: GET LIVES PARA SIDEBAR
   ============================================================ */
function cds_get_upcoming_lives( int $limit = 6 ): array {
    $posts = get_posts( [
        'post_type'      => 'cds_live',
        'posts_per_page' => $limit,
        'meta_key'       => 'cds_live_date',
        'orderby'        => 'meta_value',
        'order'          => 'ASC',
        'meta_query'     => [ [
            'key'     => 'cds_live_date',
            'value'   => current_time( 'Y-m-d' ),
            'compare' => '>=',
            'type'    => 'DATE',
        ] ],
    ] );
    return array_map( function ( $p ) {
        return [
            'title'    => $p->post_title,
            'date'     => get_post_meta( $p->ID, 'cds_live_date',     true ),
            'time'     => get_post_meta( $p->ID, 'cds_live_time',     true ),
            'game'     => get_post_meta( $p->ID, 'cds_live_game',     true ),
            'platform' => get_post_meta( $p->ID, 'cds_live_platform', true ),
            'url'      => get_post_meta( $p->ID, 'cds_live_url',      true ),
        ];
    }, $posts );
}

/* ============================================================
   15. PERFORMANCE
   ============================================================ */
remove_action( 'wp_head', 'wp_generator' );
remove_action( 'wp_head', 'wlwmanifest_link' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
add_filter( 'wp_lazy_load_skip_classes', fn( $c ) => array_merge( $c, [] ) );

// Desabilita Gutenberg no sidebar (widgets clássicos)
add_filter( 'gutenberg_use_widgets_block_editor', '__return_false' );
add_filter( 'use_widgets_block_editor',            '__return_false' );

/* ============================================================
   16. SCHEMA.ORG JSON-LD  →  migrado para src/Seo/SchemaGraph*
   ------------------------------------------------------------
   Substituído por um grafo @id conectado (Organization, WebSite,
   WebPage/Article, Person, BreadcrumbList, ImageObject) que cobre
   posts, páginas, categorias, tags e autor — não só is_single().
   O ItemList do índice do artigo (acima) segue independente.
   ============================================================ */

/* ============================================================
   17. READING TIME
   ============================================================ */
/** Tempo de leitura está habilitado? (Customizer → Conteúdo do Post). */
function cds_show_reading_time(): bool {
    return (bool) get_theme_mod( 'cds_reading_time_enabled', true );
}

function cds_reading_time( ?int $post_id = null ): string {
    if ( ! cds_show_reading_time() ) return '';
    $content   = get_post_field( 'post_content', $post_id );
    $content   = wp_strip_all_tags( $content );
    $words     = count( preg_split( '/\s+/u', trim( $content ), -1, PREG_SPLIT_NO_EMPTY ) );
    $minutes   = max( 1, (int) ceil( $words / 200 ) );
    return sprintf(
        _n( '%d min de leitura', '%d min de leitura', $minutes, 'cidadedosims' ),
        $minutes
    );
}

/* ============================================================
   18. AJAX: VIEWS (não quebra page cache)
   ============================================================ */
add_action( 'wp_ajax_cds_record_view',        'cds_ajax_record_view' );
add_action( 'wp_ajax_nopriv_cds_record_view', 'cds_ajax_record_view' );

function cds_ajax_record_view(): void {
    check_ajax_referer( 'cds_view', 'nonce' );

    $post_id = absint( $_POST['post_id'] ?? 0 );
    if ( ! $post_id || 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
        wp_send_json_error( [ 'message' => 'Post inválido.' ], 400 );
    }

    $remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
    $agent  = isset( $_SERVER['HTTP_USER_AGENT'] ) && is_string( $_SERVER['HTTP_USER_AGENT'] ) ? substr( $_SERVER['HTTP_USER_AGENT'], 0, 128 ) : '';
    // Nunca persistir IP ou user-agent em texto puro; o salt diferencia sites.
    $view_key = 'cds_view_dedupe_' . md5( $post_id . '|' . wp_hash( $remote . '|' . $agent ) );
    if ( false !== get_transient( $view_key ) ) {
        wp_send_json_success( [ 'views' => number_format_i18n( (int) get_post_meta( $post_id, 'cds_views', true ) ) ] );
    }
    set_transient( $view_key, 1, 5 * MINUTE_IN_SECONDS );

    global $wpdb;

    /*
     * Incremento atômico, resolvido pelo banco.
     *
     * O padrão anterior — get_post_meta() → $v++ → update_post_meta() — perde
     * contagens sob concorrência: dois visitantes simultâneos leem o mesmo
     * valor e gravam o mesmo resultado, e uma visualização desaparece.
     */
    $updated = $wpdb->query( $wpdb->prepare(
        "UPDATE {$wpdb->postmeta}
            SET meta_value = CAST( meta_value AS UNSIGNED ) + 1
          WHERE post_id = %d AND meta_key = 'cds_views'",
        $post_id
    ) );

    // Primeira visualização do post: a linha de meta ainda não existe.
    if ( ! $updated ) {
        add_post_meta( $post_id, 'cds_views', 1, true );
    }

    // O UPDATE foi direto ao banco: o cache de meta deste post está obsoleto.
    wp_cache_delete( $post_id, 'post_meta' );

    $views = (int) get_post_meta( $post_id, 'cds_views', true );

    wp_send_json_success( [ 'views' => number_format_i18n( $views ) ] );
}

/* ============================================================
   19. RELATED POSTS — sem orderby rand (usa tags/categorias)
   ============================================================ */
function cds_get_related_posts( int $post_id, int $limit = 4 ): WP_Query {
    $tags = wp_get_post_tags( $post_id, [ 'fields' => 'ids' ] );
    $cats = wp_get_post_categories( $post_id );

    // 1) Pool de candidatos por tag OU categoria (busca ampla para depois pontuar).
    $pool_args = [
        'post__not_in'        => [ $post_id ],
        'posts_per_page'      => 30,
        'post_status'         => 'publish',
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
        'fields'              => 'ids',
    ];
    $tax = [];
    if ( ! empty( $tags ) ) $tax[] = [ 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $tags ];
    if ( ! empty( $cats ) ) $tax[] = [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $cats ];
    if ( $tax ) {
        $tax['relation'] = 'OR';
        $pool_args['tax_query'] = $tax;
    }
    $pool = get_posts( $pool_args );

    /*
     * Aquece o cache de termos do pool inteiro em uma única query.
     *
     * Sem isto, cada iteração do loop de pontuação dispara duas consultas de
     * taxonomia — até 60 queries por renderização de post.
     */
    if ( $pool ) {
        update_object_term_cache( $pool, 'post' );
    }

    // 2) Pontuação: tag em comum vale 3, categoria em comum vale 1; desempate por data.
    $scored = [];
    foreach ( $pool as $pid ) {
        $score  = 0;
        $score += count( array_intersect( $tags, wp_get_post_tags( $pid, [ 'fields' => 'ids' ] ) ) ) * 3;
        $score += count( array_intersect( $cats, wp_get_post_categories( $pid ) ) ) * 1;
        $scored[ $pid ] = $score;
    }
    arsort( $scored );
    $ids = array_slice( array_keys( $scored ), 0, $limit );

    // 3) Fallback: completa com posts mais recentes se não houver relacionados suficientes.
    if ( count( $ids ) < $limit ) {
        $fill = get_posts( [
            'post__not_in'        => array_merge( [ $post_id ], $ids ),
            'posts_per_page'      => $limit - count( $ids ),
            'post_status'         => 'publish',
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
            'fields'              => 'ids',
        ] );
        $ids = array_merge( $ids, $fill );
    }

    if ( empty( $ids ) ) {
        return new WP_Query( [ 'post__in' => [ 0 ], 'posts_per_page' => 0 ] );
    }

    return new WP_Query( [
        'post__in'            => $ids,
        'orderby'             => 'post__in',
        'posts_per_page'      => $limit,
        'post_status'         => 'publish',
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
    ] );
}

/* ============================================================
   20. CACHE: TRANSIENT PARA TOPBAR
   ============================================================ */
function cds_get_topbar_posts(): array {
    $cached = get_transient( 'cds_topbar_posts' );
    if ( $cached !== false ) return $cached;
    $posts = get_posts( [ 'posts_per_page' => 6, 'post_status' => 'publish', 'no_found_rows' => true ] );
    set_transient( 'cds_topbar_posts', $posts, 5 * MINUTE_IN_SECONDS );
    return $posts;
}

// Invalida transient quando um post é publicado/atualizado
add_action( 'save_post',   fn() => delete_transient( 'cds_topbar_posts' ) );
add_action( 'delete_post', fn() => delete_transient( 'cds_topbar_posts' ) );

/* ============================================================
   21. INCLUIR MÓDULOS
   ============================================================ */
require_once CDS_THEME_DIR . '/inc/widgets.php';
require_once CDS_THEME_DIR . '/inc/class-single-customizer.php';
require_once CDS_THEME_DIR . '/inc/theme-core-features.php';
require_once CDS_THEME_DIR . '/inc/theme-twitch-api.php';
require_once CDS_THEME_DIR . '/inc/theme-seo.php';
require_once CDS_THEME_DIR . '/inc/theme-adsense.php';

/* Style Variations → classe no <body> */
add_filter( 'body_class', function ( array $classes ): array {
    $variant = sanitize_text_field( get_theme_mod( 'cds_layout_variant', 'editorial' ) );
    if ( in_array( $variant, [ 'editorial', 'minimal', 'magazine' ], true ) ) {
        $classes[] = 'cds-variant-' . $variant;
    }
    return $classes;
} );

/* ════════════════════════════════════════════════════════
   HEADER + FOOTER v4.2 — Customizer + Setup
   ════════════════════════════════════════════════════════ */


// Customizer — Header completo
add_action( 'customize_register', function( $wp_customize ) {
    // Seção Header — dentro do painel principal CDS
    if ( ! $wp_customize->get_section( 'elv_header_custom' ) ) {
        $wp_customize->add_section( 'elv_header_custom', [
            'title'    => __( 'Header', 'cidadedosims' ),
            'panel'    => 'cds_panel_header',
            'priority' => 35,
        ] );
    } else {
        // Atualiza seção existente para entrar no painel
        $section = $wp_customize->get_section( 'elv_header_custom' );
        $section->panel    = 'cds_panel_header';
        $section->title    = __( 'Header', 'cidadedosims' );
        $section->priority = 35;
    }

    // ── Visibilidade dos elementos
    $wp_customize->add_setting( 'elv_header_show_socials', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ] );
    $wp_customize->add_control( 'elv_header_show_socials', [
        'label'   => __( 'Mostrar ícones sociais (desktop)', 'cidadedosims' ),
        'section' => 'elv_header_custom',
        'type'    => 'checkbox',
    ] );

    $wp_customize->add_setting( 'elv_header_show_fb_group', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ] );
    $wp_customize->add_control( 'elv_header_show_fb_group', [
        'label'   => __( 'Mostrar destaque Grupo Facebook', 'cidadedosims' ),
        'section' => 'elv_header_custom',
        'type'    => 'checkbox',
    ] );

    $wp_customize->add_setting( 'elv_header_show_cta', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ] );
    $wp_customize->add_control( 'elv_header_show_cta', [
        'label'   => __( 'Mostrar botão CTA', 'cidadedosims' ),
        'section' => 'elv_header_custom',
        'type'    => 'checkbox',
    ] );

    $wp_customize->add_setting( 'elv_header_show_search', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ] );
    $wp_customize->add_control( 'elv_header_show_search', [
        'label'   => __( 'Mostrar botão de busca', 'cidadedosims' ),
        'section' => 'elv_header_custom',
        'type'    => 'checkbox',
    ] );

    $wp_customize->add_setting( 'elv_header_show_theme_toggle', [
        'default'           => true,
        'sanitize_callback' => 'rest_sanitize_boolean',
    ] );
    $wp_customize->add_control( 'elv_header_show_theme_toggle', [
        'label'   => __( 'Mostrar botão claro/escuro', 'cidadedosims' ),
        'section' => 'elv_header_custom',
        'type'    => 'checkbox',
    ] );

    // ── Botão CTA — conteúdo
    $wp_customize->add_setting( 'elv_header_cta_label', [
        'default'           => __( 'Assista Agora', 'cidadedosims' ),
        'sanitize_callback' => 'sanitize_text_field',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'elv_header_cta_label', [
        'label'   => __( 'Botão CTA — Texto', 'cidadedosims' ),
        'section' => 'elv_header_custom',
        'type'    => 'text',
    ] );
    $wp_customize->add_setting( 'elv_header_cta_url', [
        'default'           => '',
        'sanitize_callback' => 'esc_url_raw',
        'transport'         => 'postMessage',
    ] );
    $wp_customize->add_control( 'elv_header_cta_url', [
        'label'   => __( 'Botão CTA — URL de destino', 'cidadedosims' ),
        'section' => 'elv_header_custom',
        'type'    => 'url',
    ] );

    // ── Botão CTA — cores personalizadas
    $wp_customize->add_setting( 'elv_header_cta_bg', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_hex_color',
    ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'elv_header_cta_bg', [
        'label'       => __( 'Botão CTA — Cor de fundo', 'cidadedosims' ),
        'description' => __( 'Padrão: cor de destaque do tema.', 'cidadedosims' ),
        'section'     => 'elv_header_custom',
    ] ) );
    $wp_customize->add_setting( 'elv_header_cta_text_color', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_hex_color',
    ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'elv_header_cta_text_color', [
        'label'       => __( 'Botão CTA — Cor do texto', 'cidadedosims' ),
        'description' => __( 'Padrão: branco (#ffffff).', 'cidadedosims' ),
        'section'     => 'elv_header_custom',
    ] ) );

    /* ── Header: Redes Sociais ──────────────────────────────────── */
    $wp_customize->add_setting( 'cds_hdr_use_brand_colors', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp_customize->add_control( 'cds_hdr_use_brand_colors', [
        'label'       => __( 'Sociais — Cores oficiais das marcas no hover', 'cidadedosims' ),
        'description' => __( 'Desative para usar a cor de hover personalizada abaixo.', 'cidadedosims' ),
        'section'     => 'elv_header_custom',
        'type'        => 'checkbox',
    ] );
    $wp_customize->add_setting( 'cds_hdr_icon_color', [ 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_hdr_icon_color', [
        'label'       => __( 'Sociais — Cor dos ícones (header)', 'cidadedosims' ),
        'description' => __( 'Padrão: cor de texto do tema.', 'cidadedosims' ),
        'section'     => 'elv_header_custom',
    ] ) );
    $wp_customize->add_setting( 'cds_hdr_icon_hover_color', [ 'default' => '', 'sanitize_callback' => 'sanitize_hex_color' ] );
    $wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'cds_hdr_icon_hover_color', [
        'label'       => __( 'Sociais — Cor de hover (header)', 'cidadedosims' ),
        'description' => __( 'Ignorada quando "Cores oficiais" estiver ativo.', 'cidadedosims' ),
        'section'     => 'elv_header_custom',
    ] ) );
    $nets_hdr = [
        'youtube'        => 'YouTube',
        'twitch'         => 'Twitch',
        'tiktok'         => 'TikTok',
        'instagram'      => 'Instagram',
        'twitter'        => 'X / Twitter',
        'facebook'       => 'Facebook (Página)',
        'facebook_group' => 'Facebook (Grupo)',
        'discord'        => 'Discord',
        'whatsapp'       => 'WhatsApp',
        'telegram'       => 'Telegram',
        'linkedin'       => 'LinkedIn',
    ];
    foreach ( $nets_hdr as $key => $name ) {
        $wp_customize->add_setting( "cds_hdr_{$key}_enabled", [ 'default' => false, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
        $wp_customize->add_control( "cds_hdr_{$key}_enabled", [
            'label'   => $name . ' — Exibir no Header / Drawer Mobile',
            'section' => 'elv_header_custom',
            'type'    => 'checkbox',
        ] );
        $wp_customize->add_setting( "cds_hdr_{$key}_url", [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
        $wp_customize->add_control( "cds_hdr_{$key}_url", [
            'label'   => $name . ' — URL do Perfil',
            'section' => 'elv_header_custom',
            'type'    => 'url',
        ] );
        $wp_customize->add_setting( "cds_hdr_{$key}_icon", [ 'default' => '', 'sanitize_callback' => 'esc_url_raw' ] );
        $wp_customize->add_control( new WP_Customize_Image_Control( $wp_customize, "cds_hdr_{$key}_icon", [
            'label'       => $name . ' — Ícone Personalizado (PNG/SVG)',
            'description' => __( 'Deixe vazio para usar o ícone de marca padrão.', 'cidadedosims' ),
            'section'     => 'elv_header_custom',
        ] ) );
    }

    /* ── Navegação de Categorias ──────────────────────────────────── */
    $wp_customize->add_section( 'cds_cat_nav_section', [
        'title'    => __( 'Navegação de Categorias', 'cidadedosims' ),
        'panel'    => 'cds_panel_header',
        'priority' => 40,
    ] );

    $wp_customize->add_setting( 'cds_catnav_limit', [
        'default'           => 6,
        'sanitize_callback' => 'absint',
    ] );
    $wp_customize->add_control( 'cds_catnav_limit', [
        'label'       => __( 'Limite de Categorias', 'cidadedosims' ),
        'description' => __( 'Defina o número máximo de categorias a exibir na barra. Insira 0 para mostrar sem limite.', 'cidadedosims' ),
        'section'     => 'cds_cat_nav_section',
        'type'        => 'number',
        'input_attrs' => [
            'min' => 0,
            'max' => 50,
        ],
    ] );

    $wp_customize->add_setting( 'cds_catnav_include', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp_customize->add_control( new CDS_Category_Picker( $wp_customize, 'cds_catnav_include', [
        'label'       => __( 'Categorias da Barra de Navegação', 'cidadedosims' ),
        'description' => __( 'Marque as categorias que devem aparecer na barra. Se nenhuma for marcada, exibe automaticamente as mais populares.', 'cidadedosims' ),
        'section'     => 'cds_cat_nav_section',
    ] ) );
} );

// Live preview do Customizer
add_action( 'customize_preview_init', function() {
    wp_enqueue_script(
        'elv-customizer-preview',
        get_template_directory_uri() . '/js/customizer-preview.js',
        [ 'customize-preview' ],
        (string) filemtime( get_template_directory() . '/js/customizer-preview.js' ),
        true
    );
} );

// Enqueue do CSS/JS (já está em wp_enqueue_scripts via style.php, então só adicionamos se necessário)
// O CSS já está em editorial.css e o JS em main.js, então não precisa duplicar


/* Visual refinements and page layouts (v3.1) */
require_once CDS_THEME_DIR . '/inc/cds-design-controls.php';

/* ==============================================================
 * CDS 3.2 — opções reais de composição visual, sem plugins extras
 * ============================================================== */
add_action( 'customize_register', function( $customizer ) {
    $customizer->add_section( 'cds32_composition', [
        'title' => 'Layout e posição dos elementos',
        'description' => 'Organize a navegação, a barra lateral, a grade e a leitura de notícias.',
        'priority' => 38,
    ] );
    $options = [
        'cds32_sidebar_position'     => [ 'Organização da barra lateral / widgets', 'right', [ 'right'=>'Barra lateral à direita', 'left'=>'Barra lateral à esquerda', 'sections'=>'Seções compactas abaixo do conteúdo (sem barra lateral)', 'none'=>'Ocultar widgets' ] ],
        'cds_widgets_section_scope'  => [ 'Onde aplicar as seções abaixo do conteúdo', 'all', [ 'all'=>'Em todo o site (Home, Posts e Arquivos)', 'home'=>'Somente na Home e Arquivos (mantém barra lateral nos Posts)', 'posts'=>'Somente nos Posts únicos (mantém barra lateral na Home)' ] ],
        'cds_widgets_section_cols'   => [ 'Colunas das seções de widgets (quando abaixo)', 'auto', [ 'auto'=>'Automático (grade inteligente)', '1'=>'1 seção por linha (empilhadas)', '2'=>'2 colunas compactas', '3'=>'3 colunas compactas' ] ],
        'cds_widgets_section_style'  => [ 'Estilo visual das seções de widgets', 'cards', [ 'cards'=>'Cartões modernos (padrão)', 'elevated'=>'Cartões elevados com faixa de destaque', 'bands'=>'Faixas limpas e compactas (sem caixa pesada)' ] ],
        'cds_widgets_section_density'=> [ 'Densidade das seções de widgets', 'compact', [ 'compact'=>'Compacta (organizada e enxuta)', 'comfortable'=>'Confortável (espaçada)' ] ],
        'cds32_nav_position'         => [ 'Alinhamento do menu', 'right', [ 'right'=>'Direita', 'center'=>'Centro', 'left'=>'Esquerda' ] ],
        'cds32_post_layout' => [ 'Apresentação das notícias', 'editorial', [ 'editorial'=>'Editorial (primeiro destacado)', 'grid'=>'Grade uniforme', 'list'=>'Lista horizontal', 'compact'=>'Grade compacta' ] ],
        'cds32_grid_columns' => [ 'Colunas no computador', '2', [ '2'=>'2 colunas', '3'=>'3 colunas', '4'=>'4 colunas' ] ],
        'cds32_mobile_columns' => [ 'Colunas no celular', '1', [ '1'=>'1 coluna', '2'=>'2 colunas' ] ],
        'cds32_cards_style' => [ 'Estilo dos cards', 'subtle', [ 'subtle'=>'Discreto', 'borderless'=>'Sem bordas', 'boxed'=>'Com borda' ] ],
        'cds32_share_style' => [ 'Barra de compartilhamento', 'compact', [ 'compact'=>'Compacta', 'center'=>'Centralizada', 'minimal'=>'Sem caixa' ] ],
        'cds32_share_placement' => [ 'Alinhamento do compartilhamento', 'left', [ 'left'=>'Esquerda', 'center'=>'Centro', 'right'=>'Direita' ] ],
    ];
    foreach ( $options as $id => $spec ) {
        $customizer->add_setting( $id, [
            'default' => $spec[1],
            'sanitize_callback' => static function( $value ) use ( $spec ) {
                return array_key_exists( $value, $spec[2] ) ? $value : $spec[1];
            },
        ] );
        $customizer->add_control( $id, [
            'label' => $spec[0], 'section' => 'cds32_composition',
            'type' => 'select', 'choices' => $spec[2],
        ] );
    }
    foreach ( [
        'cds32_show_excerpt' => [ 'Mostrar resumo dos posts', false ],
        'cds32_show_post_meta' => [ 'Mostrar autor e data dos posts', true ],
        'cds32_show_post_tags' => [ 'Mostrar tag nos cards', true ],
        'cds32_show_post_category' => [ 'Mostrar categoria sobre a imagem', true ],
    ] as $id => $spec ) {
        $customizer->add_setting( $id, [ 'default' => $spec[1], 'sanitize_callback' => 'rest_sanitize_boolean' ] );
        $customizer->add_control( $id, [ 'label' => $spec[0], 'section' => 'cds32_composition', 'type' => 'checkbox' ] );
    }
    $customizer->add_setting( 'cds_widgets_section_title', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $customizer->add_control( 'cds_widgets_section_title', [
        'label'       => 'Título acima das seções de widgets (opcional)',
        'description' => 'Exibido quando a organização estiver em "Seções compactas abaixo do conteúdo".',
        'section'     => 'cds32_composition',
        'type'        => 'text',
    ] );
} );
function cds_effective_sidebar_position(): string {
    $pos = (string) get_theme_mod( 'cds32_sidebar_position', 'right' );
    if ( $pos === 'sections' ) {
        $scope = (string) get_theme_mod( 'cds_widgets_section_scope', 'all' );
        if ( $scope === 'home' && is_singular() ) {
            return 'right';
        }
        if ( $scope === 'posts' && ! is_singular() ) {
            return 'right';
        }
    }
    return in_array( $pos, [ 'right', 'left', 'sections', 'none' ], true ) ? $pos : 'right';
}
add_filter( 'body_class', function( $classes ) {
    $opts = [
        'cds32_nav_position' => 'nav',
        'cds32_post_layout' => 'posts', 'cds32_grid_columns' => 'cols',
        'cds32_mobile_columns' => 'mobile', 'cds32_cards_style' => 'cards',
        'cds32_share_style' => 'share', 'cds32_share_placement' => 'share-align',
    ];
    $classes[] = 'cds32-sidebar-' . sanitize_html_class( cds_effective_sidebar_position() );
    foreach ( $opts as $setting => $prefix ) {
        $value = get_theme_mod( $setting );
        if ( $value !== false && $value !== '' ) $classes[] = 'cds32-' . $prefix . '-' . sanitize_html_class( $value );
    }
    $wsec_cols  = get_theme_mod( 'cds_widgets_section_cols', 'auto' );
    $wsec_dens  = get_theme_mod( 'cds_widgets_section_density', 'compact' );
    $wsec_style = get_theme_mod( 'cds_widgets_section_style', 'cards' );
    $classes[]  = 'cds-wsec-cols-' . sanitize_html_class( in_array( $wsec_cols, [ 'auto', '1', '2', '3' ], true ) ? $wsec_cols : 'auto' );
    $classes[]  = 'cds-wsec-density-' . sanitize_html_class( in_array( $wsec_dens, [ 'compact', 'comfortable' ], true ) ? $wsec_dens : 'compact' );
    $classes[]  = 'cds-wsec-style-' . sanitize_html_class( in_array( $wsec_style, [ 'cards', 'elevated', 'bands' ], true ) ? $wsec_style : 'cards' );
    return $classes;
} );
add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_style( 'cds32-composition', get_template_directory_uri() . '/assets/css/composition-3-2.css', [ 'cds-editorial' ], CDS_VERSION );
}, 999 );

require_once get_template_directory() . '/inc/cds-refinement-3-3.php';

/* CDS 3.4: menu e posicionamento da imagem destacada. */
require_once get_template_directory() . '/inc/cds-layout-3-4.php';

/* CDS 3.5 — Organização do painel e refinamento de leitura */
require_once get_template_directory() . '/inc/cds-admin-3-5.php';

/* CDS 3.6 — identidade editorial, UX, desempenho e controles de layout. */
require_once get_template_directory() . '/inc/cds-experience-3-6.php';

/* CDS 3.7 - melhorias mobile e controles de leitura. */
require_once get_template_directory() . "/inc/cds-mobile-3-7.php";

/* CDS 3.8: categorized editorial design settings. */
require_once get_template_directory() . "/inc/cds-design-3-8.php";

/* CDS 3.9: refinamento visual compatível com a versão 3.8. */
require_once get_template_directory() . "/inc/cds-design-3-9.php";

// Customizer: organização por contexto, preservando todos os valores salvos.
require_once get_template_directory() . "/inc/cds-admin-4-0.php";

/* CDS 4.2 — acabamento acessível do compartilhamento nos artigos. */
add_action( 'wp_enqueue_scripts', static function () {
    if ( ! is_singular( 'post' ) ) return;
    $file = get_template_directory() . '/assets/css/share-4-2.css';
    if ( file_exists( $file ) ) {
        wp_enqueue_style( 'cds42-share', get_template_directory_uri() . '/assets/css/share-4-2.css', [ 'cds39-editorial' ], (string) filemtime( $file ) );
    }
}, 1000 );

/* CDS 4.3 — navegação sem recortes, com menus responsivos.
 * JS REMOVIDO (v5.1.4): main.js v2.1 cobre toda a funcionalidade
 * (drawer, accordion, chevrons, aria-expanded). Mantém apenas CSS
 * (overflow:visible + focus-visible) que está no bundle. */
add_action( 'wp_enqueue_scripts', static function () {
    $uri = get_template_directory_uri();
    $css = '/assets/css/navigation-4-3.css';
    wp_enqueue_style( 'cds43-navigation', $uri . $css, [ 'cds-editorial', 'cds32-composition' ], CDS_VERSION );
    // JS desativado — funcionalidade migrada para main.js (JS-M08)
}, 9999 );


/** CDS 4.4: opções responsivas do banner sem alterar configurações anteriores. */
add_action( 'customize_register', function ( $customizer ) {
    $customizer->add_setting( 'cds_banner_mobile_layout', [
        'default' => 'editorial',
        'sanitize_callback' => function ( $value ) {
            return in_array( $value, [ 'editorial', 'overlay' ], true ) ? $value : 'editorial';
        },
    ] );
    $customizer->add_control( 'cds_banner_mobile_layout', [
        'label' => __( 'Visual do banner no celular', 'cidadedosims' ),
        'description' => __( 'Editorial: imagem e texto em áreas separadas. Sobreposto: mantém o texto sobre a foto.', 'cidadedosims' ),
        'section' => 'cds_hero_banner',
        'type' => 'select',
        'choices' => [
            'editorial' => __( 'Editorial (recomendado)', 'cidadedosims' ),
            'overlay' => __( 'Texto sobre a imagem', 'cidadedosims' ),
        ],
    ] );
}, 50 );

add_filter( 'body_class', function ( $classes ) {
    $mode = get_theme_mod( 'cds_banner_mobile_layout', 'editorial' );
    $classes[] = 'cds-banner-mobile-' . ( 'overlay' === $mode ? 'overlay' : 'editorial' );
    return $classes;
} );

add_action( 'wp_enqueue_scripts', function () {
    wp_enqueue_style( 'cds-banner-mobile-44', get_template_directory_uri() . '/assets/css/banner-mobile-4-4.css', [ 'cds-editorial', 'cds32-composition' ], CDS_VERSION );
}, 100 );

// 4.5: ajustes responsivos e edição visual acessível pela home.
require_once get_template_directory() . '/inc/cds-responsive-editor-4-5.php';

/* 4.6: logo, banner margins, navigation responsiveness. */
require_once get_template_directory() . "/inc/cds-responsive-4-6.php";

/* 4.7.3: Reserva INK em carrossel responsivo de uma linha + autoplay. */
require_once get_template_directory() . '/inc/cds-reserva-ink.php';

require_once get_template_directory() . "/inc/cds-responsive-posts-4-8.php";

/* 4.7.9: correção final de largura/overflow no Chrome mobile. */
add_action( 'wp_enqueue_scripts', static function () {
    $file = get_template_directory() . '/assets/css/mobile-chrome-4-7-9.css';
    if ( is_readable( $file ) ) {
        wp_enqueue_style(
            'cds479-mobile-chrome',
            get_template_directory_uri() . '/assets/css/mobile-chrome-4-7-9.css',
            // v5.0: dependia de 'cds-reserva-ink' (só existe na home) → a folha sumia nas demais páginas.
            [ 'cds46-responsive' ],
            (string) filemtime( $file )
        );
    }
}, 20000 );

/* 4.8.3 — Achadinhos nativos: Amazon, Shopee, Mercado Livre, AliExpress, SHEIN e TikTok Shop. */
require_once get_template_directory() . '/inc/cds-achadinhos.php';

/* 5.0 — CSS consolidado (1 requisição) + camada final de correções. */
require_once get_template_directory() . '/inc/cds-assets-5-0.php';
require_once get_template_directory() . '/inc/cds-customizer-5-0.php';
require_once get_template_directory() . '/inc/cds-home-sources-5-0.php';
require_once get_template_directory() . '/inc/cds-prisma-5-0.php';
require_once get_template_directory() . '/inc/cds-header-customizer-5-1.php';

/* 5.3.5 — Ouvir Notícia 100% embutido no tema e automatizado.
   Se o plugin antigo cds-ouvir-noticia ainda estiver ativo, desativa sozinho na
   próxima carga do admin preservando todas as configurações e MP3s em cache. */
if ( ! class_exists( 'CDSOV' ) ) {
    require_once get_template_directory() . '/inc/cds-ouvir-noticia.php';
}

add_action( 'admin_init', static function (): void {
    $legacy = 'cds-ouvir-noticia/cds-ouvir-noticia.php';
    if ( ! function_exists( 'is_plugin_active' ) ) {
        $plug_file = ABSPATH . 'wp-admin/includes/plugin.php';
        if ( is_readable( $plug_file ) ) {
            require_once $plug_file;
        }
    }
    if ( function_exists( 'is_plugin_active' ) && function_exists( 'deactivate_plugins' ) && is_plugin_active( $legacy ) ) {
        deactivate_plugins( $legacy, true );
        delete_transient( 'cdsov_theme_tts' );
        set_transient( 'cds_ouvir_migrated_notice', '1', 5 * MINUTE_IN_SECONDS );
        do_action( 'litespeed_purge_all' );
        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
        }
    }

    if ( get_option( 'cds_theme_installed_ver' ) !== CDS_VERSION ) {
        update_option( 'cds_theme_installed_ver', CDS_VERSION, false );
        if ( class_exists( 'CDSOV' ) ) {
            CDSOV::auto_heal_on_upgrade();
        } else {
            delete_transient( 'cdsov_theme_tts' );
        }
        do_action( 'litespeed_purge_all' );
        if ( function_exists( 'wp_cache_flush' ) ) {
            wp_cache_flush();
        }
    }
}, 5 );

add_action( 'after_switch_theme', static function (): void {
    if ( class_exists( 'CDSOV' ) ) {
        CDSOV::auto_heal_on_upgrade();
    }
}, 20 );

add_action( 'admin_notices', static function (): void {
    if ( ! current_user_can( 'manage_options' ) || ! get_transient( 'cds_ouvir_migrated_notice' ) ) {
        return;
    }
    delete_transient( 'cds_ouvir_migrated_notice' );
    echo '<div class="notice notice-success is-dismissible"><p><strong>Ouvir Notícia integrado ao tema (v' . esc_html( CDS_VERSION ) . '):</strong> o plugin antigo foi desativado automaticamente e todas as suas configurações e áudios em cache foram mantidos.</p></div>';
} );
require_once get_template_directory() . '/inc/cds-ms-tts.php';
require_once get_template_directory() . '/inc/cds-tts-reader.php';


/* ============================================================
   5.3.2 — Nuvem de tags em pílulas + ícones SVG nos títulos de widgets
   ============================================================ */
add_filter( 'widget_tag_cloud_args', static function ( array $args ): array {
    $args['number']     = 24;
    $args['orderby']    = 'count';
    $args['order']      = 'DESC';
    $args['smallest']   = 13;
    $args['largest']    = 13;
    $args['unit']       = 'px';
    $args['show_count'] = true;
    return $args;
} );

add_filter( 'wp_generate_tag_cloud_data', static function ( array $tags_data ): array {
    foreach ( $tags_data as $i => &$tag ) {
        if ( ! is_array( $tag ) ) {
            continue;
        }
        $extra = $i < 5 ? ' cds-tag-pill is-top' : ' cds-tag-pill';
        $tag['class'] = trim( (string) ( $tag['class'] ?? '' ) . $extra );
    }
    unset( $tag );
    return $tags_data;
} );

/** Resolve o ícone SVG padronizado em pílula para títulos de widgets (clássicos e blocos WP). */
function cds_widget_title_icon( string $hint ): string {
    if ( ! class_exists( '\\CidadeDoSims\\Theme\\Assets\\Icons' ) ) {
        return '';
    }
    $id = function_exists( 'mb_strtolower' ) ? mb_strtolower( $hint, 'UTF-8' ) : strtolower( $hint );
    $icon = match ( true ) {
        str_contains( $id, 'popular' ) || str_contains( $id, 'acessad' ) || str_contains( $id, 'lida' ) => 'flame',
        str_contains( $id, 'recent' )  || str_contains( $id, 'notícia' ) || str_contains( $id, 'noticia' ) || str_contains( $id, 'última' ) => 'newspaper',
        str_contains( $id, 'tag' )     || str_contains( $id, 'nuvem' )   || str_contains( $id, 'assunto' ) => 'label',
        str_contains( $id, 'search' )  || str_contains( $id, 'pesquis' ) || str_contains( $id, 'busca' ) => 'search',
        str_contains( $id, 'cat' )     || str_contains( $id, 'editori' ) => 'category',
        str_contains( $id, 'archive' ) || str_contains( $id, 'arquiv' )  => 'calendar_month',
        str_contains( $id, 'comment' ) || str_contains( $id, 'coment' )  => 'forum',
        str_contains( $id, 'discord' ) || str_contains( $id, 'comunid' ) => 'users',
        str_contains( $id, 'sched' )   || str_contains( $id, 'agenda' )  || str_contains( $id, 'live' ) || str_contains( $id, 'twitch' ) => 'tv',
        default                                                          => 'layers',
    };
    return '<span class="cds-widget-ico-wrap" aria-hidden="true">'
         . \CidadeDoSims\Theme\Assets\Icons::ui( $icon, 16, 'cds-widget-ico' )
         . '</span>';
}

add_filter( 'dynamic_sidebar_params', static function ( array $params ): array {
    if ( is_admin() || empty( $params[0]['before_title'] ) ) {
        return $params;
    }
    if ( strpos( (string) $params[0]['before_title'], 'cds-widget-ico' ) !== false ) {
        return $params;
    }
    $wid = (string) ( $params[0]['widget_id'] ?? '' );
    $ico = cds_widget_title_icon( $wid );
    if ( $ico !== '' ) {
        $params[0]['before_title'] .= $ico . '<span class="cds-widget-title-txt">';
        $params[0]['after_title']   = '</span>' . (string) ( $params[0]['after_title'] ?? '' );
    }
    return $params;
} );

/** v5.3.7 / v5.4.8: aplica o mesmo ícone padronizado aos títulos de Widgets de Bloco do WordPress (Categorias, Tags, Arquivos, Busca). */
add_filter( 'widget_block_content', static function ( string $content ): string {
    if ( is_admin() || trim( $content ) === '' || strpos( $content, 'cds-widget-ico' ) !== false ) {
        return $content;
    }
    return (string) preg_replace_callback(
        '#<(h[2-4]|label)\s+([^>]*class="[^"]*\b(?:wp-block-heading|wp-block-search__label)\b[^"]*"[^>]*)>(.*?)</\1>#is',
        static function ( array $m ): string {
            $plain = trim( wp_strip_all_tags( $m[3] ) );
            if ( $plain === '' ) {
                return $m[0];
            }
            $ico   = cds_widget_title_icon( $plain );
            $attrs = preg_replace( '/class="([^"]*)"/i', 'class="$1 widget-title cds-section-title"', $m[2], 1 );
            return '<' . $m[1] . ' ' . $attrs . '>' . $ico . '<span class="cds-widget-title-txt">' . $m[3] . '</span></' . $m[1] . '>';
        },
        $content,
        1
    );
}, 20 );

/** v5.3.7 / v5.4.8: envolve a contagem (12) da lista de Categorias e Arquivos em um badge limpo para alinhamento à direita. */
add_filter( 'wp_list_categories', static function ( string $html ): string {
    return (string) preg_replace( '#</a>(?:&nbsp;|&\#160;|\s)*\((\d[\d.,]*)\)#i', ' <span class="cds-cat-count">$1</span></a>', $html );
} );
add_filter( 'get_archives_link', static function ( string $html ): string {
    return (string) preg_replace( '#</a>(?:&nbsp;|&\#160;|\s)*\((\d[\d.,]*)\)#i', ' <span class="cds-cat-count">$1</span></a>', $html );
} );

/* v5.6.0 — Personalização global de widgets + Bloco Agenda & Discord lado a lado na Home */
require_once CDS_THEME_DIR . '/inc/cds-home-duo-5-6.php';

/* v5.6.3 — Hub Editorial Profissional: 10 categorias principais, 3 seções em destaque e widget editorial */
require_once CDS_THEME_DIR . '/inc/cds-editorial-hub-5-6.php';

add_action( 'wp_enqueue_scripts', static function (): void {
    $f = CDS_THEME_DIR . '/assets/css/modern-polish-5-6.css';
    if ( file_exists( $f ) ) {
        wp_enqueue_style( 'cds56-modern-polish', CDS_THEME_URI . '/assets/css/modern-polish-5-6.css', [ 'cds5113-responsive' ], (string) filemtime( $f ) );
    }
}, 20050 );
