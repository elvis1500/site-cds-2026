<?php
/**
 * Core Features - Cidade dos Sims (v5.3.2)
 * Unifica Painel de Opções organizado por tema, Agenda da Twitch com SSR + datas/ano
 * sem duplicação e Componentes Visuais.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CDS_Theme_Core_Features {

    private const PAGE_SLUG   = 'cds-core-options';
    private const OPTION_NAME = 'cds_theme_settings';

    private static int $agenda_instances = 0;

    public function __construct() {
        add_action( 'admin_menu', [ $this, 'register_admin_page' ] );
        add_action( 'rest_api_init', [ $this, 'register_api_endpoints' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_assets' ] );
        add_action( 'template_redirect', [ $this, 'maybe_serve_ics' ], 0 );

        add_shortcode( 'cds_agenda', [ $this, 'render_agenda_shortcode' ] );
        add_action( 'init', [ $this, 'register_agenda_position_hooks' ] );
    }

    /** Posições nativas do tema onde a Agenda pode aparecer automaticamente. */
    public static function get_agenda_positions(): array {
        return [
            'home_before_news'     => 'Home: acima da grade de notícias',
            'home_after_news'      => 'Home: abaixo da grade de notícias',
            'single_after_content' => 'Notícia: após o texto do artigo',
            'sidebar_top'          => 'Barra lateral: no topo',
            'sidebar_bottom'       => 'Barra lateral: na base',
            'before_footer'        => 'Antes do rodapé (largura total)',
        ];
    }

    /** Padrões visuais globais da Agenda (herdados por widgets, shortcodes e posições automáticas). */
    public static function default_agenda_ui(): array {
        return [
            'layout'      => 'auto',
            'surface'     => 'glass',
            'density'     => 'compact',
            'radius'      => '16',
            'limit'       => 0,
            'accent'      => '#9146FF',
            'bg'          => '',
            'note'        => 'Horários sujeitos a alteração.',
            'show_header' => true,
            'show_next'   => true,
            'cta'         => true,
            'daystrip'    => true,
            'show_past'   => true,
            'show_note'   => false,
            'player'      => true,
            'effects'     => true,
            'positions'   => [],
        ];
    }

    /** Lê e normaliza a configuração visual global da agenda. */
    public static function get_agenda_ui( ?array $settings = null ): array {
        $s  = $settings ?? get_option( self::OPTION_NAME, [] );
        $ui = is_array( $s['agenda_ui'] ?? null ) ? $s['agenda_ui'] : [];
        return array_merge( self::default_agenda_ui(), $ui );
    }

    /** Registra automaticamente a Agenda nas posições marcadas no painel do tema. */
    public function register_agenda_position_hooks(): void {
        $ui        = self::get_agenda_ui();
        $positions = is_array( $ui['positions'] ?? null ) ? $ui['positions'] : [];
        if ( empty( $positions ) ) {
            return;
        }
        $valid = array_keys( self::get_agenda_positions() );
        foreach ( $positions as $pos ) {
            if ( ! in_array( $pos, $valid, true ) ) {
                continue;
            }
            add_action( 'cds_agenda_slot_' . $pos, function () use ( $pos, $ui ): void {
                if ( function_exists( 'cds_home_duo_covers_agenda_slot' ) && cds_home_duo_covers_agenda_slot( $pos ) ) {
                    return;
                }
                $atts = [];
                $eff_layout = (string) get_theme_mod( 'cds_agenda_layout_style', 'showcase' );
                if ( 'panel' === $eff_layout ) {
                    $eff_layout = (string) ( $ui['layout'] ?? 'auto' );
                }
                if ( 'auto' === $eff_layout ) {
                    if ( in_array( $pos, [ 'sidebar_top', 'sidebar_bottom' ], true ) ) {
                        $atts['layout'] = 'card';
                    } elseif ( $pos === 'before_footer' ) {
                        $atts['layout'] = 'strip';
                    } else {
                        $atts['layout'] = 'wide';
                    }
                }
                echo '<div class="cds-agenda-auto-wrap cds-agenda-pos-' . esc_attr( $pos ) . '">'
                   . $this->render_agenda_shortcode( $atts ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                   . '</div>';
            } );
        }
    }

    /** Ícone SVG padronizado de interface (18x18 por padrão). */
    private static function icon( string $name, int $size = 18, string $class = '' ): string {
        if ( class_exists( '\\CidadeDoSims\\Theme\\Assets\\Icons' ) ) {
            return \CidadeDoSims\Theme\Assets\Icons::ui( $name, $size, $class );
        }
        return '';
    }

    /**
     * Calcula informações de data/semana no fuso America/Sao_Paulo (semana ISO: 1=Seg .. 7=Dom).
     *
     * @return array<string, mixed>
     */
    public static function week_context(): array {
        $tz     = new DateTimeZone( 'America/Sao_Paulo' );
        $now    = new DateTimeImmutable( 'now', $tz );
        $dow    = (int) $now->format( 'N' ); // 1 (Seg) .. 7 (Dom)
        $monday = $now->modify( '-' . ( $dow - 1 ) . ' days' )->setTime( 0, 0, 0 );
        $sunday = $monday->modify( '+6 days' );

        $dias_full  = [ 1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado', 7 => 'Domingo' ];
        $dias_short = [ 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom' ];
        $meses_full = [
            1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril',
            5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto',
            9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
        ];
        $meses_short = [
            1 => 'jan', 2 => 'fev', 3 => 'mar', 4 => 'abr',
            5 => 'mai', 6 => 'jun', 7 => 'jul', 8 => 'ago',
            9 => 'set', 10 => 'out', 11 => 'nov', 12 => 'dez',
        ];

        $m1 = (int) $monday->format( 'n' );
        $m2 = (int) $sunday->format( 'n' );
        $y1 = (int) $monday->format( 'Y' );
        $y2 = (int) $sunday->format( 'Y' );

        if ( $y1 !== $y2 ) {
            $week_label = sprintf(
                'Semana de %d de %s de %d a %d de %s de %d',
                (int) $monday->format( 'j' ),
                $meses_short[ $m1 ],
                $y1,
                (int) $sunday->format( 'j' ),
                $meses_short[ $m2 ],
                $y2
            );
        } elseif ( $m1 === $m2 ) {
            $week_label = sprintf(
                'Semana de %d a %d de %s de %d',
                (int) $monday->format( 'j' ),
                (int) $sunday->format( 'j' ),
                $meses_full[ $m2 ],
                $y2
            );
        } else {
            $week_label = sprintf(
                'Semana de %d de %s a %d de %s de %d',
                (int) $monday->format( 'j' ),
                $meses_short[ $m1 ],
                (int) $sunday->format( 'j' ),
                $meses_short[ $m2 ],
                $y2
            );
        }

        $today_label = sprintf(
            '%s, %d de %s de %d',
            $dias_full[ $dow ],
            (int) $now->format( 'j' ),
            $meses_full[ (int) $now->format( 'n' ) ],
            (int) $now->format( 'Y' )
        );

        $days_dates = [];
        for ( $d = 1; $d <= 7; $d++ ) {
            $dt               = $monday->modify( '+' . ( $d - 1 ) . ' days' );
            $days_dates[ $d ] = $dt->format( 'd/m/Y' );
        }

        return [
            'tz'          => $tz,
            'now'         => $now,
            'monday'      => $monday,
            'sunday'      => $sunday,
            'today_label' => $today_label,
            'week_label'  => $week_label,
            'days_dates'  => $days_dates,
            'dias_full'   => $dias_full,
            'dias_short'  => $dias_short,
            'meses_short' => $meses_short,
        ];
    }

    /**
     * Normaliza, ordena (dia ISO, hora, minuto) e remove duplicados da agenda.
     *
     * @param array<int, mixed> $items
     * @return array<int, array<string, mixed>>
     */
    public static function normalize_agenda( array $items ): array {
        $clean = [];
        $seen  = [];

        foreach ( array_slice( $items, 0, 30 ) as $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }
            $d    = max( 1, min( 7, absint( $item['d'] ?? 1 ) ) );
            $type = in_array( $item['type'] ?? 'oficial', [ 'oficial', 'extra', 'off' ], true ) ? $item['type'] : 'oficial';
            $h    = min( 23, absint( $item['h'] ?? 19 ) );
            $m    = min( 59, absint( $item['m'] ?? 30 ) );
            $t    = sanitize_text_field( (string) ( $item['t'] ?? '' ) );
            $g    = sanitize_text_field( (string) ( $item['g'] ?? '' ) );
            $img  = esc_url_raw( (string) ( $item['img'] ?? '' ) );

            $norm_title = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $t ), 'UTF-8' ) : strtolower( trim( $t ) );
            $key        = sprintf( '%d-%02d:%02d-%s', $d, $h, $m, $norm_title );
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $seen[ $key ] = true;

            $clean[] = [
                'd'    => $d,
                'type' => $type,
                'h'    => $h,
                'm'    => $m,
                't'    => $t,
                'g'    => $g,
                'img'  => $img,
            ];
        }

        usort( $clean, static function ( array $a, array $b ): int {
            return ( $a['d'] <=> $b['d'] ) ?: ( $a['h'] <=> $b['h'] ) ?: ( $a['m'] <=> $b['m'] );
        } );

        return $clean;
    }

    /** Verifica se o modo férias está ativo na data atual. */
    private static function vacation_mode( array $settings, DateTimeImmutable $now ): string {
        $vacation    = $settings['agenda_off'] ?? [];
        $is_vacation = ! empty( $vacation['active'] );
        $off_start   = ! empty( $vacation['start'] ) ? strtotime( (string) $vacation['start'] . ' 00:00:00' ) : 0;
        $off_end     = ! empty( $vacation['end'] ) ? strtotime( (string) $vacation['end'] . ' 23:59:59' ) : 0;
        $ts          = $now->getTimestamp();

        if ( $is_vacation ) {
            if ( ( $off_end && $ts > $off_end ) || ( $off_start && $ts < $off_start ) ) {
                return 'normal';
            }
            return 'vacation';
        }
        if ( $off_start && $off_end && $ts >= $off_start && $ts <= $off_end ) {
            return 'off';
        }
        return 'normal';
    }

    // --- 1. REGISTRO DO PAINEL ADMIN ---
    public function register_admin_page() {
        $menu_icon = class_exists( '\\CidadeDoSims\\Theme\\Assets\\Icons' )
            ? \CidadeDoSims\Theme\Assets\Icons::brand_data_uri()
            : 'dashicons-layout';

        add_menu_page(
            'Configurações do Tema',
            'Cidade dos Sims',
            'manage_options',
            self::PAGE_SLUG,
            [ $this, 'render_admin_page' ],
            $menu_icon,
            58
        );

        add_submenu_page( self::PAGE_SLUG, 'Visão geral', 'Visão geral', 'manage_options', self::PAGE_SLUG, [ $this, 'render_admin_page' ] );
        global $submenu;
        $submenu[ self::PAGE_SLUG ][] = [ 'Agenda de lives', 'manage_options', admin_url( 'admin.php?page=' . self::PAGE_SLUG . '#tab-agenda' ) ];
        $submenu[ self::PAGE_SLUG ][] = [ 'Comunidade & Discord', 'manage_options', admin_url( 'admin.php?page=' . self::PAGE_SLUG . '#tab-social' ) ];
        $submenu[ self::PAGE_SLUG ][] = [ 'SEO e Ouvir Notícia', 'manage_options', admin_url( 'admin.php?page=' . self::PAGE_SLUG . '#tab-seo' ) ];
        $submenu[ self::PAGE_SLUG ][] = [ 'AdSense', 'manage_options', admin_url( 'admin.php?page=' . self::PAGE_SLUG . '#tab-ads' ) ];
        $submenu[ self::PAGE_SLUG ][] = [ 'Personalizar ao vivo', 'customize', admin_url( 'customize.php' ) ];
    }

    public function enqueue_admin_assets( $hook ) {
        if ( $hook !== 'toplevel_page_' . self::PAGE_SLUG ) {
            return;
        }

        wp_enqueue_style( 'cds-core-css', get_template_directory_uri() . '/assets/css/theme-features.css', [], CDS_VERSION );
        wp_enqueue_script( 'cds-core-js', get_template_directory_uri() . '/assets/js/theme-features.js', [], CDS_VERSION, true );

        $ctx = self::week_context();
        wp_localize_script( 'cds-core-js', 'cdsCoreData', [
            'restUrl'    => esc_url_raw( rest_url( 'cds/v1/save-core' ) ),
            'gamesUrl'      => esc_url_raw( rest_url( 'cds/v1/twitch-games' ) ),
            'scheduleUrl'   => esc_url_raw( rest_url( 'cds/v1/twitch-schedule' ) ),
            'defaultAgenda' => self::default_agenda(),
            'ajaxUrl'    => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
            'ouvirNonce' => wp_create_nonce( 'cdsov_test' ),
            'nonce'      => wp_create_nonce( 'wp_rest' ),
            'isDir'      => 'admin',
            'todayLabel' => $ctx['today_label'],
            'weekLabel'  => $ctx['week_label'],
            'weekDates'  => $ctx['days_dates'],
        ] );
    }

    /** Registra os assets da agenda (apenas front-end minificado — sem CSS/JS de Admin!) e só os enfileira onde ela aparece. */
    public function enqueue_frontend_assets() {
        $front_css = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
            ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/cds-agenda-front.min.css', 'assets/css/theme-features.css' )
            : [ 'url' => get_template_directory_uri() . '/assets/css/theme-features.css', 'ver' => CDS_VERSION ];
        $front_js  = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
            ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/cds-agenda-front.min.js', 'assets/js/theme-features.js' )
            : [ 'url' => get_template_directory_uri() . '/assets/js/theme-features.js', 'ver' => CDS_VERSION ];

        wp_register_style( 'cds-core-front-css', $front_css['url'], [], $front_css['ver'] );
        wp_register_script( 'cds-core-front-js', $front_js['url'], [], $front_js['ver'], true );

        $settings = get_option( self::OPTION_NAME, [] );
        $agenda   = ! empty( $settings['agenda'] ) && is_array( $settings['agenda'] )
            ? self::normalize_agenda( $settings['agenda'] )
            : self::default_agenda();
        $ctx      = self::week_context();

        wp_localize_script( 'cds-core-front-js', 'cdsCoreData', [
            'isDir'      => 'front',
            'restUrl'    => esc_url_raw( rest_url( 'cds/v1/save-core' ) ),
            'agenda'     => $agenda,
            'todayLabel' => $ctx['today_label'],
            'weekLabel'  => $ctx['week_label'],
            'mondayIso'  => $ctx['monday']->format( 'Y-m-d' ),
        ] );

        if ( $this->agenda_is_present() ) {
            wp_enqueue_style( 'cds-core-front-css' );
            wp_enqueue_script( 'cds-core-front-js' );
        }
    }

    /** A agenda aparece nesta requisição? (v5.6.4: verifica o contexto real da página atual). */
    private function agenda_is_present(): bool {
        if ( is_customize_preview() ) {
            return true;
        }
        if ( is_active_widget( false, false, 'cds_schedule', true ) ) {
            return true;
        }

        // Bloco Agenda + Discord na Home
        if ( ( is_home() || is_front_page() ) && ! is_paged() && get_theme_mod( 'cds_home_duo_enabled', false ) ) {
            return true;
        }

        $ui  = self::get_agenda_ui();
        $pos = is_array( $ui['positions'] ?? null ) ? $ui['positions'] : [];
        if ( ! empty( $pos ) ) {
            if ( in_array( 'before_footer', $pos, true ) ) {
                return true;
            }
            if ( ( is_home() || is_front_page() ) && ( in_array( 'home_before_news', $pos, true ) || in_array( 'home_after_news', $pos, true ) ) ) {
                return true;
            }
            if ( is_singular( 'post' ) && in_array( 'single_after_content', $pos, true ) ) {
                return true;
            }
            if ( in_array( 'sidebar_top', $pos, true ) || in_array( 'sidebar_bottom', $pos, true ) ) {
                $sb = function_exists( 'cds_effective_sidebar_position' ) ? cds_effective_sidebar_position() : (string) get_theme_mod( 'cds32_sidebar_position', 'right' );
                if ( $sb !== 'none' ) {
                    return true;
                }
            }
        }

        $post = get_post();

        return is_singular() && $post instanceof WP_Post && has_shortcode( (string) $post->post_content, 'cds_agenda' );
    }

    // --- 2. REST API ENDPOINT (SALVAMENTO ASSÍNCRONO) ---
    public function register_api_endpoints() {
        register_rest_route( 'cds/v1', '/save-core', [
            'methods'             => 'POST',
            'callback'            => [ $this, 'save_core_settings' ],
            'permission_callback' => function () {
                return current_user_can( 'manage_options' );
            }
        ] );
    }

    public function save_core_settings( WP_REST_Request $request ) {
        $params = $request->get_json_params();

        if ( ! is_array( $params ) || ! isset( $params['agenda'], $params['social'] ) || ! is_array( $params['social'] ) || ! is_string( $params['agenda'] ) ) {
            return new WP_Error( 'invalid_data', 'Dados inválidos.', [ 'status' => 400 ] );
        }
        if ( strlen( $params['agenda'] ) > 50000 || ( isset( $params['ads'] ) && ( ! is_string( $params['ads'] ) || strlen( $params['ads'] ) > 100000 ) ) ) {
            return new WP_Error( 'too_large', 'Dados excedem o limite.', [ 'status' => 413 ] );
        }

        $agenda_data      = json_decode( $params['agenda'], true );
        $sanitized_agenda = is_array( $agenda_data ) ? self::normalize_agenda( $agenda_data ) : [];

        // v5.3.3: se o jogo foi digitado sem escolher na lista, busca a capa oficial na Twitch automaticamente
        if ( class_exists( 'CDS_Theme_Twitch_API' ) ) {
            foreach ( $sanitized_agenda as &$ag_item ) {
                if ( ! empty( $ag_item['g'] ) && empty( $ag_item['img'] ) ) {
                    $ag_item['img'] = CDS_Theme_Twitch_API::lookup_game_image( (string) $ag_item['g'] );
                }
            }
            unset( $ag_item );
        }

        $sanitized_social = [
            'twitch_user'          => sanitize_text_field( $params['social']['twitch_user'] ?? 'elvisplaylive' ),
            'twitch_client_id'     => sanitize_text_field( $params['social']['twitch_client_id'] ?? '' ),
            'twitch_client_secret' => sanitize_text_field( $params['social']['twitch_client_secret'] ?? '' ),
            'youtube_url'          => esc_url_raw( $params['social']['youtube_url'] ?? '' ),
            'discord_server_id'    => sanitize_text_field( $params['social']['discord_server_id'] ?? '707249726281482280' ),
            'discord_invite_code'  => sanitize_text_field( $params['social']['discord_invite_code'] ?? '' ),
        ];

        $sanitized_agenda_off = [];
        if ( isset( $params['agenda_off'] ) && is_array( $params['agenda_off'] ) ) {
            $sanitized_agenda_off = [
                'active'  => ! empty( $params['agenda_off']['active'] ),
                'start'   => sanitize_text_field( $params['agenda_off']['start'] ?? '' ),
                'end'     => sanitize_text_field( $params['agenda_off']['end'] ?? '' ),
                'message' => sanitize_text_field( $params['agenda_off']['message'] ?? 'Voltaremos logo!' )
            ];
        }

        $sanitized_seo = [];
        if ( isset( $params['seo'] ) && is_array( $params['seo'] ) ) {
            $sanitized_seo = [
                'title_sep'     => sanitize_text_field( $params['seo']['title_sep'] ?? '-' ),
                'twitter'       => sanitize_text_field( $params['seo']['twitter'] ?? '' ),
                'google_verify' => sanitize_text_field( $params['seo']['google_verify'] ?? '' ),
                'bing_verify'   => sanitize_text_field( $params['seo']['bing_verify'] ?? '' ),
                'ga_id'         => class_exists( '\\CidadeDoSims\\Theme\\Security\\Hardening' )
                    ? \CidadeDoSims\Theme\Security\Hardening::sanitize_ga_id( (string) ( $params['seo']['ga_id'] ?? '' ) )
                    : sanitize_text_field( $params['seo']['ga_id'] ?? '' ),
            ];
        }

        $sanitized_ads        = [];
        $sanitized_ads_global = [];
        if ( isset( $params['ads'] ) ) {
            $ads_data = json_decode( $params['ads'], true );
            if ( is_array( $ads_data ) ) {
                foreach ( array_slice( $ads_data, 0, 30 ) as $slot ) {
                    if ( ! is_array( $slot ) ) {
                        continue;
                    }
                    $sanitized_ads[] = [
                        'id'     => sanitize_text_field( $slot['id'] ?? uniqid() ),
                        'name'   => sanitize_text_field( $slot['name'] ?? '' ),
                        'code'   => wp_kses_post( $slot['code'] ?? '' ),
                        'pos'    => array_map( 'sanitize_key', (array) ( $slot['pos'] ?? [] ) ),
                        'device' => in_array( $slot['device'] ?? 'all', [ 'all', 'desktop', 'mobile' ], true ) ? $slot['device'] : 'all',
                        'active' => ! empty( $slot['active'] ),
                    ];
                }
            }
        }
        if ( isset( $params['ads_global'] ) && is_array( $params['ads_global'] ) ) {
            $sanitized_ads_global = [
                'pub_id'        => sanitize_text_field( $params['ads_global']['pub_id'] ?? '' ),
                'global_script' => ! empty( $params['ads_global']['global_script'] ),
                'lazy'          => ! empty( $params['ads_global']['lazy'] ),
                'gdpr'          => ! empty( $params['ads_global']['gdpr'] ),
            ];
        }

        $existing = get_option( self::OPTION_NAME, [] );

        // 2.2 Agenda UI Global (layout, superfície, densidade, posições no tema)
        $sanitized_agenda_ui = self::get_agenda_ui( is_array( $existing ) ? $existing : [] );
        if ( isset( $params['agenda_ui'] ) && is_array( $params['agenda_ui'] ) ) {
            $u          = $params['agenda_ui'];
            $valid_pos  = array_keys( self::get_agenda_positions() );
            $raw_pos    = is_array( $u['positions'] ?? null ) ? $u['positions'] : [];
            $clean_pos  = array_values( array_intersect( array_map( 'sanitize_key', $raw_pos ), $valid_pos ) );
            $bg_raw     = trim( (string) ( $u['bg'] ?? '' ) );
            $valid_layouts = [ 'showcase', 'spotlight', 'timeline', 'auto', 'card', 'wide', 'strip' ];
            $sanitized_agenda_ui = [
                'layout'      => in_array( $u['layout'] ?? 'showcase', $valid_layouts, true ) ? $u['layout'] : 'showcase',
                'surface'     => in_array( $u['surface'] ?? 'glass', [ 'glass', 'solid', 'minimal', 'creator' ], true ) ? $u['surface'] : 'glass',
                'density'     => in_array( $u['density'] ?? 'compact', [ 'compact', 'comfort' ], true ) ? $u['density'] : 'compact',
                'radius'      => in_array( (string) ( $u['radius'] ?? '16' ), [ '0', '10', '16', '22' ], true ) ? (string) $u['radius'] : '16',
                'limit'       => min( 14, absint( $u['limit'] ?? 0 ) ),
                'accent'      => sanitize_hex_color( (string) ( $u['accent'] ?? '' ) ) ?: '#9146FF',
                'bg'          => $bg_raw !== '' ? ( sanitize_hex_color( $bg_raw ) ?: '' ) : '',
                'note'        => sanitize_text_field( (string) ( $u['note'] ?? '' ) ),
                'show_header' => ! empty( $u['show_header'] ),
                'show_next'   => ! empty( $u['show_next'] ),
                'cta'         => ! empty( $u['cta'] ),
                'daystrip'    => ! empty( $u['daystrip'] ),
                'show_past'   => ! empty( $u['show_past'] ),
                'show_note'   => ! empty( $u['show_note'] ),
                'player'      => ! empty( $u['player'] ),
                'effects'     => ! empty( $u['effects'] ),
                'positions'   => $clean_pos,
            ];
            set_theme_mod( 'cds_agenda_layout_style', $sanitized_agenda_ui['layout'] );
        }

        update_option( self::OPTION_NAME, array_merge( is_array( $existing ) ? $existing : [], [
            'agenda'     => $sanitized_agenda,
            'agenda_off' => $sanitized_agenda_off,
            'agenda_ui'  => $sanitized_agenda_ui,
            'social'     => $sanitized_social,
            'seo'        => $sanitized_seo,
            'ads'        => $sanitized_ads,
            'ads_global' => $sanitized_ads_global,
        ] ) );

        // 5. Ouvir Notícia v2.0.0 (Azure F0, Google Chirp 3 HD, OpenAI/Kokoro/Piper e Aparelho)
        if ( isset( $params['ouvir'] ) && is_array( $params['ouvir'] ) && class_exists( 'CDSOV' ) ) {
            $cur_ov = get_option( CDSOV::OPT, [] );
            $cur_ov = is_array( $cur_ov ) ? $cur_ov : [];
            $ov_in  = array_merge( $cur_ov, [
                'enabled'       => ! empty( $params['ouvir']['enabled'] ) ? '1' : '0',
                'provider'      => (string) ( $params['ouvir']['provider'] ?? 'auto' ),
                'ignore_legacy' => ! empty( $params['ouvir']['ignore_legacy'] ) ? '1' : '0',
                'google_key'    => (string) ( $params['ouvir']['google_key'] ?? '' ),
                'google_voice'  => (string) ( $params['ouvir']['google_voice'] ?? 'pt-BR-Chirp3-HD-Aoede' ),
                'key'           => (string) ( $params['ouvir']['key'] ?? '' ),
                'region'        => (string) ( $params['ouvir']['region'] ?? 'brazilsouth' ),
                'voice'         => (string) ( $params['ouvir']['voice'] ?? 'FranciscaNeural' ),
                'quality'       => (string) ( $params['ouvir']['quality'] ?? '96k' ),
                'custom_url'    => (string) ( $params['ouvir']['custom_url'] ?? '' ),
                'custom_key'    => (string) ( $params['ouvir']['custom_key'] ?? '' ),
                'custom_model'  => (string) ( $params['ouvir']['custom_model'] ?? 'kokoro' ),
                'custom_voice'  => (string) ( $params['ouvir']['custom_voice'] ?? 'pf_dora' ),
                'label'         => (string) ( $params['ouvir']['label'] ?? 'Ouvir notícia' ),
                'sub'           => (string) ( $params['ouvir']['sub'] ?? 'Ouça esta notícia em voz alta' ),
            ] );
            update_option( CDSOV::OPT, CDSOV::sanitize( $ov_in ) );
        }

        return rest_ensure_response( [
            'success' => true,
            'agenda'  => $sanitized_agenda,
        ] );
    }

    // --- 3. RENDERIZAÇÃO DO PAINEL DE OPÇÕES ---
    public function render_admin_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $settings = get_option( self::OPTION_NAME, [
            'agenda' => [], 'agenda_off' => [], 'social' => [], 'seo' => [], 'ads' => [], 'ads_global' => []
        ] );

        $agenda_clean  = ! empty( $settings['agenda'] ) && is_array( $settings['agenda'] )
            ? self::normalize_agenda( $settings['agenda'] )
            : [];
        $agenda_json   = wp_json_encode( $agenda_clean );
        $ads_json      = wp_json_encode( $settings['ads'] ?? [] );
        $ads_positions = class_exists( 'CDS_Theme_Core_Adsense' ) ? CDS_Theme_Core_Adsense::get_positions() : [];

        $ctx        = self::week_context();
        $skin_key   = function_exists( 'cds_skin_current' ) ? cds_skin_current() : 'classic';
        $skin_names = [
            'creator'       => 'Creator escuro',
            'creator-light' => 'Creator claro',
            'classic'       => 'Clássico',
        ];
        $skin_label = $skin_names[ $skin_key ] ?? 'Clássico';
        $customize  = admin_url( 'customize.php' );
        $live_count = count( array_filter( $agenda_clean ?: self::default_agenda(), static fn( $i ) => ( $i['type'] ?? '' ) !== 'off' ) );

        $topic_groups = [
            'Estrutura e layout do site' => [
                'icon'  => 'layout',
                'topic' => 'layout',
                'cards' => [
                    [ 'home', 'layout', 'Página inicial e Seções Compactas', 'Grade de posts, barra lateral ou seções grandes embaixo do conteúdo.', $customize . '?autofocus[panel]=cds41_home' ],
                    [ 'file_text', 'single', 'Post único e leitura', 'Imagem destacada, leitura em voz, índice e compartilhamento.', $customize . '?autofocus[panel]=cds41_single' ],
                    [ 'layout', 'header', 'Cabeçalho, logos e busca mobile', 'Logos no PC/celular, espaçamento, menu e barra de busca.', $customize . '?autofocus[panel]=cds41_header' ],
                    [ 'panel_bottom', 'community', 'Rodapé e comunidade', 'Colunas do rodapé, redes sociais e copyright.', $customize . '?autofocus[panel]=cds41_footer' ],
                    [ 'image', 'layout', 'Banner rotativo', 'Slides de destaque, altura, velocidade e transições.', $customize . '?autofocus[panel]=cds41_slider' ],
                ],
            ],
            'Identidade visual e responsividade' => [
                'icon'  => 'palette',
                'topic' => 'visual',
                'cards' => [
                    [ 'palette', 'visual', 'Visual do tema e logotipos', 'Creator/Clássico, tamanhos dos logos e header mobile.', $customize . '?autofocus[section]=cds_skin_section' ],
                    [ 'sliders', 'visual', 'Cores, fontes e design', 'Paletas, cores das categorias, tipografia e Prisma 3D.', $customize . '?autofocus[panel]=cds41_visual' ],
                    [ 'smartphone', 'mobile', 'Mobile e responsividade', 'Margens, densidade, menu no celular e imagens.', $customize . '?autofocus[panel]=cds41_mobile' ],
                    [ 'plug', 'community', 'Integrações e recursos', 'Ajustes de Discord e botão flutuante.', $customize . '?autofocus[panel]=cds41_extra' ],
                    [ 'layers', 'shop', 'Achadinhos · Lojas e vitrines', 'Carrossel, lojas e aparência das vitrines nativas.', $customize . '?autofocus[panel]=cds_achad_panel' ],
                ],
            ],
            'Gestão, conteúdo e monetização' => [
                'icon'  => 'zap',
                'topic' => 'media',
                'cards' => [
                    [ 'calendar_month', 'community', 'Agenda de lives', 'Horários, sincronização Twitch, formato e posições automáticas.', admin_url( 'admin.php?page=cds-core-options#tab-agenda' ) ],
                    [ 'users', 'community', 'Comunidade e Discord', 'Redes sociais, Twitch, servidor Discord e engajamento.', admin_url( 'admin.php?page=cds-core-options#tab-social' ) ],
                    [ 'volume', 'media', 'SEO e Ouvir Notícia', 'Voz neural automática, cache MP3, Google/Azure e metadados.', admin_url( 'admin.php?page=cds-core-options#tab-seo' ) ],
                    [ 'megaphone', 'ads', 'AdSense e monetização', 'Publisher ID, consentimento e posições de anúncios.', admin_url( 'admin.php?page=cds-core-options#tab-ads' ) ],
                    [ 'layers', 'layout', 'Widgets e Seções do site', 'Gerencie cards de posts, tags, busca e Discord (barra ou seções).', admin_url( 'widgets.php' ) ],
                    [ 'menu', 'header', 'Menus do site', 'Organize itens e submenus da navegação principal.', admin_url( 'nav-menus.php' ) ],
                    [ 'newspaper', 'single', 'Publicações e categorias', 'Gerencie notícias, tags e destaques do portal.', admin_url( 'edit.php' ) ],
                ],
            ],
        ];
        ?>
        <div class="wrap cds-admin-wrap">
            <header class="cds-admin-header">
                <div class="cds-admin-brand">
                    <span class="cds-admin-logo-badge" aria-hidden="true"><?php echo self::icon( 'layers', 20 ); ?></span>
                    <div>
                        <h1>Cidade dos Sims <span class="cds-admin-ver">v<?php echo esc_html( CDS_VERSION ); ?></span></h1>
                        <p class="cds-admin-sub">Hoje: <?php echo esc_html( $ctx['today_label'] ); ?> &middot; <?php echo esc_html( $ctx['week_label'] ); ?></p>
                    </div>
                </div>
                <div class="cds-actions">
                    <span id="cds-save-status" role="status" aria-live="polite"></span>
                    <a href="<?php echo esc_url( $customize ); ?>" class="cds-btn-secondary">
                        <?php echo self::icon( 'edit', 16 ); ?>
                        <span>Personalizar ao vivo</span>
                    </a>
                    <button type="button" id="cds-save-btn" class="cds-btn-primary">
                        <?php echo self::icon( 'check', 16 ); ?>
                        <span>Salvar opções</span>
                    </button>
                </div>
            </header>

            <nav class="cds-tabs-nav" role="tablist" aria-label="Seções do painel do tema">
                <button type="button" class="cds-tab-btn active" data-target="tab-geral" data-topic="layout" role="tab" aria-selected="true">
                    <?php echo self::icon( 'layout', 18 ); ?><span>Visão geral</span>
                </button>
                <button type="button" class="cds-tab-btn" data-target="tab-agenda" data-topic="community" role="tab" aria-selected="false">
                    <?php echo self::icon( 'calendar_month', 18 ); ?><span>Agenda de lives</span>
                </button>
                <button type="button" class="cds-tab-btn" data-target="tab-social" data-topic="community" role="tab" aria-selected="false">
                    <?php echo self::icon( 'users', 18 ); ?><span>Comunidade</span>
                </button>
                <button type="button" class="cds-tab-btn" data-target="tab-seo" data-topic="media" role="tab" aria-selected="false">
                    <?php echo self::icon( 'volume', 18 ); ?><span>SEO e áudio</span>
                </button>
                <button type="button" class="cds-tab-btn" data-target="tab-ads" data-topic="ads" role="tab" aria-selected="false">
                    <?php echo self::icon( 'megaphone', 18 ); ?><span>AdSense</span>
                </button>
            </nav>

            <div class="cds-tabs-content">
                <!-- ABA 1: VISÃO GERAL E ATALHOS POR TEMA -->
                <div id="tab-geral" class="cds-tab-pane active">
                    <div class="cds-kpi-strip">
                        <div class="cds-kpi-card" data-topic="visual">
                            <span class="cds-kpi-ico"><?php echo self::icon( 'palette', 18 ); ?></span>
                            <div><small>Visual ativo</small><strong><?php echo esc_html( $skin_label ); ?></strong></div>
                        </div>
                        <div class="cds-kpi-card" data-topic="community">
                            <span class="cds-kpi-ico"><?php echo self::icon( 'tv', 18 ); ?></span>
                            <div><small>Lives na semana</small><strong><?php echo esc_html( (string) $live_count ); ?> agendadas</strong></div>
                        </div>
                        <div class="cds-kpi-card" data-topic="layout">
                            <span class="cds-kpi-ico"><?php echo self::icon( 'calendar_today', 18 ); ?></span>
                            <div><small>Calendário sincronizado</small><strong><?php echo esc_html( $ctx['monday']->format( 'Y' ) ); ?> (ISO Seg-Dom)</strong></div>
                        </div>
                        <div class="cds-kpi-card" data-topic="media">
                            <span class="cds-kpi-ico"><?php echo self::icon( 'zap', 18 ); ?></span>
                            <div><small>Versão instalada</small><strong>v<?php echo esc_html( CDS_VERSION ); ?></strong></div>
                        </div>
                    </div>

                    <?php foreach ( $topic_groups as $group_title => $group_data ) : ?>
                        <section class="cds-topic-group" data-topic="<?php echo esc_attr( $group_data['topic'] ); ?>">
                            <h2 class="cds-section-title">
                                <span class="cds-card-ico is-sm"><?php echo self::icon( $group_data['icon'], 15 ); ?></span>
                                <span><?php echo esc_html( $group_title ); ?></span>
                            </h2>
                            <div class="cds-topic-grid">
                                <?php foreach ( $group_data['cards'] as [ $ico, $topic, $title, $desc, $href ] ) : ?>
                                    <a class="cds-topic-card" data-topic="<?php echo esc_attr( $topic ); ?>" href="<?php echo esc_url( $href ); ?>">
                                        <span class="cds-topic-ico"><?php echo self::icon( $ico, 18 ); ?></span>
                                        <span class="cds-topic-body">
                                            <strong><?php echo esc_html( $title ); ?></strong>
                                            <span><?php echo esc_html( $desc ); ?></span>
                                        </span>
                                        <span class="cds-topic-arrow"><?php echo self::icon( 'chevron_right', 16 ); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    <?php endforeach; ?>
                </div>

                <!-- ABA 2: AGENDA GLOBAL 2026 -->
                <div id="tab-agenda" class="cds-tab-pane">
                    <?php
                    $ag_ui        = self::get_agenda_ui( $settings );
                    $ag_positions = self::get_agenda_positions();
                    ?>
                    <section class="cds-panel-card" data-topic="community">
                        <div class="cds-ag-topbar">
                            <div class="cds-card-head">
                                <span class="cds-card-ico"><?php echo self::icon( 'calendar_month', 18 ); ?></span>
                                <div>
                                    <h2 class="cds-section-title">Agenda Global 2026</h2>
                                    <p class="cds-hint" style="margin:2px 0 0">Semana atual: <strong><?php echo esc_html( $ctx['week_label'] ); ?></strong> &middot; Clique em <strong>Jogo</strong> para buscar a categoria oficial da Twitch com capa automática.</p>
                                </div>
                            </div>
                            <div class="cds-ag-summary" id="cds-ag-summary" aria-live="polite"></div>
                        </div>

                        <div class="cds-ag-toolbar">
                            <button type="button" id="cds-add-row" class="cds-btn-primary">
                                <?php echo self::icon( 'plus', 15 ); ?><span>Nova live</span>
                            </button>
                            <button type="button" id="cds-sync-twitch" class="cds-btn-secondary" title="Importa as transmissões cadastradas na sua Agenda da Twitch">
                                <?php echo self::icon( 'refresh', 15 ); ?><span>Sincronizar da Twitch</span>
                            </button>
                            <button type="button" id="cds-sort-dedup" class="cds-btn-secondary">
                                <?php echo self::icon( 'sort', 15 ); ?><span>Ordenar e limpar</span>
                            </button>
                            <button type="button" id="cds-load-default" class="cds-btn-ghost" title="Carrega a semana padrão sugerida">
                                <?php echo self::icon( 'calendar_today', 15 ); ?><span>Semana padrão</span>
                            </button>
                        </div>

                        <div class="cds-repeater-container cds-ag-builder">
                            <div class="cds-repeater-headers cds-ag-headers">
                                <span>Dia</span><span>Tipo</span><span>Horário</span><span>Título da live</span><span>Jogo / Categoria Twitch</span><span>Ações</span>
                            </div>
                            <div id="cds-agenda-rows" class="cds-agenda-rows"></div>
                        </div>
                        <input type="hidden" id="cds_agenda_data" value="<?php echo esc_attr( (string) $agenda_json ); ?>">
                    </section>

                    <section class="cds-panel-card" data-topic="visual">
                        <div class="cds-card-head">
                            <span class="cds-card-ico"><?php echo self::icon( 'sliders', 18 ); ?></span>
                            <div>
                                <h2 class="cds-section-title">Aparência e personalização para qualquer área do site</h2>
                                <p class="cds-hint" style="margin:2px 0 0">Defina o estilo global do card da agenda. Widgets e shortcodes herdam esses valores automaticamente e ainda podem sobrescrever cada opção.</p>
                            </div>
                        </div>

                        <div class="cds-form-grid cds-ag-ui-grid">
                            <div class="cds-form-group">
                                <label for="cds_ag_layout">Formato / Layout padrão</label>
                                <?php
                                $cur_ag_layout = (string) get_theme_mod( 'cds_agenda_layout_style', '' );
                                if ( '' === $cur_ag_layout || 'panel' === $cur_ag_layout ) {
                                    $cur_ag_layout = (string) ( $ag_ui['layout'] ?? 'showcase' );
                                }
                                ?>
                                <select id="cds_ag_layout">
                                    <option value="showcase" <?php selected( $cur_ag_layout, 'showcase' ); ?>>Vitrine Premium (Cartões com Capa + Pílulas) — Novo</option>
                                    <option value="spotlight" <?php selected( $cur_ag_layout, 'spotlight' ); ?>>Carrossel Streaming (Cards com Swipe Horizontal) — Novo</option>
                                    <option value="timeline" <?php selected( $cur_ag_layout, 'timeline' ); ?>>Linha do Tempo Editorial (Vertical Moderna) — Novo</option>
                                    <option value="auto" <?php selected( $cur_ag_layout, 'auto' ); ?>>Clássico Automático (adapta-se à largura da área)</option>
                                    <option value="card" <?php selected( $cur_ag_layout, 'card' ); ?>>Cartão vertical (barra lateral)</option>
                                    <option value="wide" <?php selected( $cur_ag_layout, 'wide' ); ?>>Horizontal 2 colunas (grade clássica)</option>
                                    <option value="strip" <?php selected( $cur_ag_layout, 'strip' ); ?>>Faixa ultra-compacta (topo ou rodapé)</option>
                                </select>
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_ag_surface">Estilo de superfície</label>
                                <select id="cds_ag_surface">
                                    <option value="glass" <?php selected( $ag_ui['surface'], 'glass' ); ?>>Vidro translúcido moderno (Glass)</option>
                                    <option value="solid" <?php selected( $ag_ui['surface'], 'solid' ); ?>>Sólido escuro de alto contraste</option>
                                    <option value="minimal" <?php selected( $ag_ui['surface'], 'minimal' ); ?>>Limpo e discreto</option>
                                    <option value="creator" <?php selected( $ag_ui['surface'], 'creator' ); ?>>Moldura editorial Creator</option>
                                </select>
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_ag_density">Densidade visual</label>
                                <select id="cds_ag_density">
                                    <option value="compact" <?php selected( $ag_ui['density'], 'compact' ); ?>>Compacta (recomendada)</option>
                                    <option value="comfort" <?php selected( $ag_ui['density'], 'comfort' ); ?>>Confortável</option>
                                </select>
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_ag_radius">Arredondamento das bordas</label>
                                <select id="cds_ag_radius">
                                    <option value="0" <?php selected( (string) $ag_ui['radius'], '0' ); ?>>Reto (0 px)</option>
                                    <option value="10" <?php selected( (string) $ag_ui['radius'], '10' ); ?>>Suave (10 px)</option>
                                    <option value="16" <?php selected( (string) $ag_ui['radius'], '16' ); ?>>Padrão (16 px)</option>
                                    <option value="22" <?php selected( (string) $ag_ui['radius'], '22' ); ?>>Arredondado (22 px)</option>
                                </select>
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_ag_limit">Limite de lives visíveis (0 = todas)</label>
                                <input type="number" id="cds_ag_limit" min="0" max="14" value="<?php echo esc_attr( (string) (int) $ag_ui['limit'] ); ?>">
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_ag_accent">Cor de destaque</label>
                                <div class="cds-color-row">
                                    <input type="color" id="cds_ag_accent" value="<?php echo esc_attr( $ag_ui['accent'] ?: '#9146FF' ); ?>">
                                    <span class="cds-color-val" id="cds_ag_accent_val"><?php echo esc_html( $ag_ui['accent'] ?: '#9146FF' ); ?></span>
                                </div>
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_ag_bg">Cor de fundo personalizada (vazio = padrão)</label>
                                <input type="text" id="cds_ag_bg" value="<?php echo esc_attr( $ag_ui['bg'] ); ?>" placeholder="Ex: #0c0a18 (opcional)">
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_ag_note">Aviso discreto no rodapé (opcional)</label>
                                <input type="text" id="cds_ag_note" value="<?php echo esc_attr( $ag_ui['note'] ); ?>" placeholder="Ex: Horários sujeitos a alteração.">
                            </div>
                        </div>

                        <div class="cds-ag-toggles">
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_show_header" <?php checked( ! empty( $ag_ui['show_header'] ) ); ?>><span>Cabeçalho com perfil</span></label>
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_show_next" <?php checked( ! empty( $ag_ui['show_next'] ) ); ?>><span>Barra "Próxima live"</span></label>
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_cta" <?php checked( ! empty( $ag_ui['cta'] ) ); ?>><span>Botões Avisar / Calendário</span></label>
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_daystrip" <?php checked( ! empty( $ag_ui['daystrip'] ) ); ?>><span>Faixa de 7 dias (Seg-Dom)</span></label>
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_show_past" <?php checked( ! empty( $ag_ui['show_past'] ) ); ?>><span>Lives anteriores recolhidas</span></label>
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_show_note" <?php checked( ! empty( $ag_ui['show_note'] ) ); ?>><span>Mostrar aviso no rodapé</span></label>
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_player" <?php checked( ! empty( $ag_ui['player'] ) ); ?>><span>Player Twitch ao vivo</span></label>
                            <label class="cds-toggle-pill"><input type="checkbox" id="cds_ag_effects" <?php checked( ! empty( $ag_ui['effects'] ) ); ?>><span>Efeitos quando ao vivo</span></label>
                        </div>
                    </section>

                    <section class="cds-panel-card" data-topic="layout">
                        <div class="cds-card-head">
                            <span class="cds-card-ico"><?php echo self::icon( 'map_pin', 18 ); ?></span>
                            <div>
                                <h2 class="cds-section-title">Onde exibir automaticamente no tema + Shortcode</h2>
                                <p class="cds-hint" style="margin:2px 0 0">Marque as posições do tema em que a agenda deve aparecer sozinha (sem precisar duplicar widgets) ou copie o shortcode pronto para Elementor e páginas.</p>
                            </div>
                        </div>

                        <div class="cds-pos-grid">
                            <?php foreach ( $ag_positions as $pk => $plabel ) : ?>
                                <label class="cds-pos-card">
                                    <input type="checkbox" class="cds-ag-pos" value="<?php echo esc_attr( $pk ); ?>" <?php checked( in_array( $pk, (array) $ag_ui['positions'], true ) ); ?>>
                                    <span><?php echo esc_html( $plabel ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="cds-sc-box">
                            <div class="cds-sc-label"><?php echo self::icon( 'code', 15 ); ?><span>Shortcode pronto (Elementor, páginas e posts)</span></div>
                            <div class="cds-sc-row">
                                <code id="cds-ag-shortcode-out">[cds_agenda]</code>
                                <button type="button" id="cds-ag-copy-sc" class="cds-btn-secondary">
                                    <?php echo self::icon( 'copy', 15 ); ?><span>Copiar</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    <section class="cds-panel-card cds-ag-vac-card">
                        <div class="cds-ag-vac-head">
                            <div class="cds-ag-vac-title">
                                <span class="cds-card-ico is-sm"><?php echo self::icon( 'schedule', 16 ); ?></span>
                                <strong>Modo férias / pausa na programação</strong>
                                <span id="cds-vac-badge" class="cds-ag-vac-badge<?php echo ! empty( $settings['agenda_off']['active'] ) ? ' is-on' : ''; ?>">
                                    <?php echo ! empty( $settings['agenda_off']['active'] ) ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </div>
                            <label class="cds-check-label">
                                <input type="checkbox" id="cds_agenda_off_active" <?php checked( ! empty( $settings['agenda_off']['active'] ) ); ?>>
                                <span>Suspender agenda nas datas abaixo</span>
                            </label>
                        </div>
                        <div class="cds-ag-vac-grid">
                            <div class="cds-form-group">
                                <label for="cds_agenda_off_start">Início</label>
                                <input type="date" id="cds_agenda_off_start" value="<?php echo esc_attr( $settings['agenda_off']['start'] ?? '' ); ?>">
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_agenda_off_end">Término</label>
                                <input type="date" id="cds_agenda_off_end" value="<?php echo esc_attr( $settings['agenda_off']['end'] ?? '' ); ?>">
                            </div>
                            <div class="cds-form-group">
                                <label for="cds_agenda_off_message">Mensagem de aviso</label>
                                <input type="text" id="cds_agenda_off_message" value="<?php echo esc_attr( $settings['agenda_off']['message'] ?? 'Voltaremos logo!' ); ?>" placeholder="Ex: Estamos de férias, voltamos dia 10!">
                            </div>
                        </div>
                    </section>
                </div>

                <!-- ABA 3: COMUNIDADE E REDES -->
                <div id="tab-social" class="cds-tab-pane">
                    <section class="cds-panel-card" data-topic="community">
                    <div class="cds-card-head"><span class="cds-card-ico"><?php echo self::icon( 'tv', 18 ); ?></span><div><h2 class="cds-section-title">Twitch e YouTube</h2><p class="cds-hint" style="margin:2px 0 0">Credenciais oficiais da API Helix para status ao vivo, capas dos jogos e sincronização da agenda.</p></div></div>
                    <div class="cds-form-grid">
                        <div class="cds-form-group">
                            <label for="cds_twitch_user">Usuário Twitch</label>
                            <input type="text" id="cds_twitch_user" value="<?php echo esc_attr( $settings['social']['twitch_user'] ?? 'elvisplaylive' ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_youtube_url">Link do YouTube</label>
                            <input type="url" id="cds_youtube_url" value="<?php echo esc_attr( $settings['social']['youtube_url'] ?? '' ); ?>" placeholder="https://www.youtube.com/@...">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_twitch_client_id">Twitch Client ID (Helix API)</label>
                            <input type="text" id="cds_twitch_client_id" value="<?php echo esc_attr( $settings['social']['twitch_client_id'] ?? '' ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_twitch_client_secret">Twitch Client Secret (Helix API)</label>
                            <input type="password" id="cds_twitch_client_secret" value="<?php echo esc_attr( $settings['social']['twitch_client_secret'] ?? '' ); ?>">
                        </div>
                    </div>

                    </section>

                    <section class="cds-panel-card" data-topic="community">
                    <div class="cds-card-head"><span class="cds-card-ico"><?php echo self::icon( 'users', 18 ); ?></span><div><h2 class="cds-section-title">Discord padrão do portal</h2><p class="cds-hint" style="margin:2px 0 0">Usado como padrão no widget "CDS - Servidor Discord" e no shortcode <code>[cds_discord]</code>. Os efeitos do botão de entrar ficam nas opções do widget.</p></div></div>
                    <div class="cds-form-grid">
                        <div class="cds-form-group">
                            <label for="cds_discord_server_id">ID do servidor Discord</label>
                            <input type="text" id="cds_discord_server_id" value="<?php echo esc_attr( $settings['social']['discord_server_id'] ?? '707249726281482280' ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_discord_invite_code">Código de convite (ex: VCmjKsp9)</label>
                            <input type="text" id="cds_discord_invite_code" value="<?php echo esc_attr( $settings['social']['discord_invite_code'] ?? '' ); ?>">
                        </div>
                    </div>
                    </section>
                </div>

                <!-- ABA 4: SEO E ÁUDIO -->
                <div id="tab-seo" class="cds-tab-pane">
                    <section class="cds-panel-card" data-topic="layout">
                    <div class="cds-card-head"><span class="cds-card-ico"><?php echo self::icon( 'search', 18 ); ?></span><div><h2 class="cds-section-title">SEO global e analytics</h2><p class="cds-hint" style="margin:2px 0 0">Metadados globais, códigos de verificação e Sitemap XML do portal.</p></div></div>
                    <div class="cds-form-grid">
                        <div class="cds-form-group">
                            <label for="cds_seo_sep">Separador do título</label>
                            <input type="text" id="cds_seo_sep" value="<?php echo esc_attr( $settings['seo']['title_sep'] ?? '-' ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_seo_twitter">Perfil do X / Twitter (@)</label>
                            <input type="text" id="cds_seo_twitter" value="<?php echo esc_attr( $settings['seo']['twitter'] ?? '' ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_seo_ga">Google Measurement ID (G-XXXX)</label>
                            <input type="text" id="cds_seo_ga" value="<?php echo esc_attr( $settings['seo']['ga_id'] ?? '' ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_seo_google">Código de verificação do Google</label>
                            <input type="text" id="cds_seo_google" value="<?php echo esc_attr( $settings['seo']['google_verify'] ?? '' ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_seo_bing">Código de verificação do Bing</label>
                            <input type="text" id="cds_seo_bing" value="<?php echo esc_attr( $settings['seo']['bing_verify'] ?? '' ); ?>">
                        </div>
                    </div>
                    <div class="cds-inline-actions" style="margin-top:16px">
                        <a href="<?php echo esc_url( home_url( '/sitemap.xml' ) ); ?>" target="_blank" rel="noopener" class="cds-btn-secondary">
                            <?php echo self::icon( 'external', 16 ); ?><span>Abrir Sitemap XML</span>
                        </a>
                    </div>

                    <?php if ( class_exists( 'CDSOV' ) ) :
                        $ov_opt     = get_option( CDSOV::OPT, [] );
                        $ov_opt     = is_array( $ov_opt ) ? $ov_opt : [];
                        $ov_diag    = CDSOV::diagnostics();
                        $ov_prov    = CDSOV::provider();
                        $ov_gkey    = CDSOV::google_key();
                        $ov_gvoice  = CDSOV::google_voice();
                        $ov_own_key = trim( (string) ( $ov_opt['key'] ?? '' ) );
                        $ov_region  = CDSOV::region();
                        $ov_voice   = CDSOV::voice();
                        $ov_quality = CDSOV::quality();
                        $ov_curl    = CDSOV::custom_url();
                        $ov_ckey    = CDSOV::custom_key();
                        $ov_cmodel  = CDSOV::custom_model();
                        $ov_cvoice  = CDSOV::custom_voice();
                        $ov_enabled = CDSOV::opt( 'enabled', '1' ) === '1';
                        $ov_ign_leg = CDSOV::ignore_legacy();
                        $ov_label   = CDSOV::opt( 'label', 'Ouvir notícia' );
                        $ov_sub     = CDSOV::opt( 'sub', 'Ouça esta notícia em voz alta' );
                        $src_map    = [
                            'panel'     => 'Salva neste painel',
                            'wp-config' => 'Definida no wp-config.php',
                            'none'      => 'Nenhuma chave Azure',
                        ];
                        $azure_src_txt = $src_map[ $ov_diag['azure_source'] ] ?? ( strpos( $ov_diag['azure_source'], 'legacy:' ) === 0 ? 'Herdada de tema antigo (' . substr( $ov_diag['azure_source'], 7 ) . ')' : 'Nenhuma' );
                    ?>
                    </section>

                    <section class="cds-panel-card" data-topic="media">
                    <div class="cds-card-head">
                        <span class="cds-card-ico"><?php echo self::icon( 'volume', 18 ); ?></span>
                        <div>
                            <h2 class="cds-section-title">Ouvir Notícia (integrado v<?php echo esc_html( CDSOV_VERSION ); ?>)</h2>
                            <p class="cds-hint" style="margin:2px 0 0">Motor ativo agora: <strong><?php echo esc_html( $ov_diag['engine_label'] ); ?></strong> &middot; Cache MP3: <strong><?php echo (int) $ov_diag['mp3_count']; ?> arquivo(s)</strong> (pasta <?php echo $ov_diag['writable'] ? 'gravável' : 'sem permissão de escrita'; ?>).</p>
                        </div>
                    </div>

                    <div class="cds-ov-diag-strip">
                        <div class="cds-ov-diag-item">
                            <small>Motor ativo</small>
                            <strong><?php echo esc_html( $ov_diag['engine_label'] ); ?></strong>
                        </div>
                        <div class="cds-ov-diag-item">
                            <small>Origem da chave Azure</small>
                            <strong><?php echo esc_html( $azure_src_txt ); ?></strong>
                        </div>
                        <div class="cds-ov-diag-item">
                            <small>Funcionamento automático</small>
                            <strong><?php echo ! empty( $ov_diag['cb_alerts'] ) ? 'Fallback ativo' : ( $ov_diag['cron_warm'] ? 'Pré-geração WP-Cron ativa' : 'Voz imediata (zero chave)' ); ?></strong>
                        </div>
                    </div>

                    <?php if ( ! empty( $ov_diag['auto_healed'] ) ) : ?>
                    <div class="cds-ov-guide-box" style="border-left:4px solid #22c55e;">
                        <strong>Auto-reparo concluído:</strong>
                        <p><?php echo esc_html( $ov_diag['auto_healed'] ); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ( ! empty( $ov_diag['cb_alerts'] ) ) : ?>
                    <div class="cds-ov-alert-box">
                        <strong>Proteção automática acionada (o site continua falando automaticamente pela voz do aparelho):</strong>
                        <p><?php echo esc_html( implode( ' | ', $ov_diag['cb_alerts'] ) ); ?></p>
                    </div>
                    <?php endif; ?>

                    <?php if ( $ov_diag['has_legacy'] ) : ?>
                    <div class="cds-ov-alert-box">
                        <strong>Chave antiga detectada em outro tema (causa comum do erro HTTP 401):</strong>
                        <p>O campo da chave Azure abaixo está vazio, mas existe uma chave antiga salva no banco (<code><?php echo esc_html( substr( $ov_diag['azure_source'], 7 ) ); ?></code>). Se ela estiver dando <strong>HTTP 401</strong>, clique em <strong>Remover chave antiga do tema</strong> para liberar a voz gratuita do aparelho imediatamente ou cole uma nova KEY 1 válida abaixo.</p>
                        <p style="margin-top:8px"><button type="button" id="cds-ov-clear-legacy" class="cds-btn-danger"><?php echo self::icon( 'trash', 15 ); ?><span>Remover chave antiga do tema</span></button></p>
                    </div>
                    <?php endif; ?>

                    <div class="cds-ov-guide-box">
                        <strong>Como ativar voz neural gratuita (ou usar sem chave):</strong>
                        <p>1. <strong>Sem chave (funciona na hora):</strong> escolha <em>Voz do aparelho</em> ou remova chaves inválidas.<br>
                        2. <strong>Microsoft Azure F0 (500 mil chars/mês grátis):</strong> acesse <a href="https://portal.azure.com" target="_blank" rel="noopener">portal.azure.com</a> -> crie <em>Speech</em> (Free F0) -> <em>Chaves e Ponto de Extremidade</em> -> cole <strong>KEY 1</strong> e <strong>Região</strong> (ex.: <code>brazilsouth</code>).<br>
                        3. <strong>Google Cloud TTS (1 milhão chars/mês grátis em Chirp 3 HD):</strong> acesse <a href="https://console.cloud.google.com" target="_blank" rel="noopener">console.cloud.google.com</a> -> ative <em>Cloud Text-to-Speech API</em> -> <em>Credenciais -> Chave de API</em>.<br>
                        4. <strong>Self-hosted / OpenAI (Kokoro-82M / Piper / OpenAI TTS):</strong> escolha <em>OpenAI / Self-Hosted</em> e informe o endpoint <code>/v1/audio/speech</code>.</p>
                    </div>

                    <div class="cds-form-grid cds-ov-grid">
                        <div class="cds-form-group" style="grid-column: 1 / -1;">
                            <label class="cds-check-label">
                                <input type="checkbox" id="cds_ov_enabled" <?php checked( $ov_enabled ); ?>>
                                Ativar o player unificado "Ouvir notícia" com linha do tempo no começo de cada notícia
                            </label>
                            <input type="hidden" id="cds_ov_ignore_legacy" value="<?php echo $ov_ign_leg ? '1' : '0'; ?>">
                        </div>
                        <div class="cds-form-group" style="grid-column: 1 / -1;">
                            <label for="cds_ov_provider">Tecnologia de voz (Grátis / Neural)</label>
                            <select id="cds_ov_provider">
                                <?php foreach ( CDSOV::PROVIDERS as $pid => $plabel ) : ?>
                                    <option value="<?php echo esc_attr( $pid ); ?>" <?php selected( $ov_prov, $pid ); ?>><?php echo esc_html( $plabel ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="cds-form-group cds-ov-afield">
                            <label for="cds_ov_key">Chave Azure Speech (KEY 1)</label>
                            <input type="password" id="cds_ov_key" autocomplete="off" value="<?php echo esc_attr( $ov_own_key ); ?>" placeholder="<?php echo $ov_diag['has_legacy'] ? 'Chave herdada de tema antigo' : 'Cole a KEY 1 do Azure Speech'; ?>">
                        </div>
                        <div class="cds-form-group cds-ov-afield">
                            <label for="cds_ov_region">Região do Azure</label>
                            <input type="text" id="cds_ov_region" value="<?php echo esc_attr( $ov_region ); ?>" placeholder="brazilsouth">
                        </div>
                        <div class="cds-form-group cds-ov-afield">
                            <label for="cds_ov_voice">Voz Azure (pt-BR)</label>
                            <select id="cds_ov_voice">
                                <?php foreach ( CDSOV::VOICES as $vid => $vname ) : ?>
                                    <option value="<?php echo esc_attr( $vid ); ?>" <?php selected( $ov_voice, $vid ); ?>><?php echo esc_html( $vname ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cds-form-group cds-ov-afield">
                            <label for="cds_ov_quality">Qualidade do MP3</label>
                            <select id="cds_ov_quality">
                                <?php foreach ( CDSOV::QUALITIES as $qid => $qinfo ) : ?>
                                    <option value="<?php echo esc_attr( $qid ); ?>" <?php selected( $ov_quality, $qid ); ?>><?php echo esc_html( $qinfo[1] ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="cds-form-group cds-ov-gfield">
                            <label for="cds_ov_gkey">Google TTS API Key (Chirp 3 HD)</label>
                            <input type="password" id="cds_ov_gkey" autocomplete="off" value="<?php echo esc_attr( $ov_gkey ); ?>" placeholder="AIza...">
                        </div>
                        <div class="cds-form-group cds-ov-gfield">
                            <label for="cds_ov_gvoice">Voz Google (pt-BR)</label>
                            <select id="cds_ov_gvoice">
                                <?php foreach ( CDSOV::GOOGLE_VOICES as $gvid => $gvname ) : ?>
                                    <option value="<?php echo esc_attr( $gvid ); ?>" <?php selected( $ov_gvoice, $gvid ); ?>><?php echo esc_html( $gvname ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="cds-form-group cds-ov-cfield">
                            <label for="cds_ov_curl">Endpoint TTS (OpenAI / Kokoro / Piper)</label>
                            <input type="url" id="cds_ov_curl" value="<?php echo esc_attr( $ov_curl ); ?>" placeholder="https://seu-servidor/v1/audio/speech">
                        </div>
                        <div class="cds-form-group cds-ov-cfield">
                            <label for="cds_ov_ckey">API Key do Endpoint (opcional)</label>
                            <input type="password" id="cds_ov_ckey" autocomplete="off" value="<?php echo esc_attr( $ov_ckey ); ?>" placeholder="sk-...">
                        </div>
                        <div class="cds-form-group cds-ov-cfield">
                            <label for="cds_ov_cmodel">Modelo TTS</label>
                            <input type="text" id="cds_ov_cmodel" value="<?php echo esc_attr( $ov_cmodel ); ?>" placeholder="kokoro ou gpt-4o-mini-tts">
                        </div>
                        <div class="cds-form-group cds-ov-cfield">
                            <label for="cds_ov_cvoice">Voz do Endpoint</label>
                            <input type="text" id="cds_ov_cvoice" value="<?php echo esc_attr( $ov_cvoice ); ?>" placeholder="pf_dora ou alloy">
                        </div>

                        <div class="cds-form-group">
                            <label for="cds_ov_label">Título do player</label>
                            <input type="text" id="cds_ov_label" value="<?php echo esc_attr( $ov_label ); ?>">
                        </div>
                        <div class="cds-form-group">
                            <label for="cds_ov_sub">Subtítulo do player</label>
                            <input type="text" id="cds_ov_sub" value="<?php echo esc_attr( $ov_sub ); ?>">
                        </div>
                    </div>

                    <div class="cds-inline-actions" style="margin-top:16px">
                        <button type="button" id="cds-ov-test-btn" class="cds-btn-secondary">
                            <?php echo self::icon( 'play_circle', 16 ); ?><span>Testar voz na nuvem</span>
                        </button>
                        <button type="button" id="cds-ov-test-browser" class="cds-btn-secondary">
                            <?php echo self::icon( 'volume', 16 ); ?><span>Testar voz do navegador (grátis)</span>
                        </button>
                        <button type="button" id="cds-ov-purge-btn" class="cds-btn-ghost">
                            <?php echo self::icon( 'trash', 16 ); ?><span>Limpar cache de áudios (MP3)</span>
                        </button>
                    </div>
                    <p id="cds-ov-test-out" class="cds-hint" style="margin-top:10px;min-height:1.3em"></p>
                    <audio id="cds-ov-test-audio" controls hidden style="width:100%;max-width:520px;margin-top:6px"></audio>
                    </section>
                    <?php else : ?>
                    </section>
                    <?php endif; ?>
                </div>

                <!-- ABA 5: ADSENSE -->
                <div id="tab-ads" class="cds-tab-pane">
                    <section class="cds-panel-card" data-topic="ads">
                    <div class="cds-card-head"><span class="cds-card-ico"><?php echo self::icon( 'megaphone', 18 ); ?></span><div><h2 class="cds-section-title">AdSense e estabilidade visual</h2><p class="cds-hint" style="margin:2px 0 0">Os blocos fixos reservam altura mínima para evitar salto de layout (CLS) e somem sozinhos quando não há anúncio preenchido.</p></div></div>
                    <div class="cds-form-grid" style="margin-bottom: 24px;">
                        <div class="cds-form-group">
                            <label for="cds_ads_pub_id">Publisher ID (ca-pub-...)</label>
                            <input type="text" id="cds_ads_pub_id" value="<?php echo esc_attr( $settings['ads_global']['pub_id'] ?? '' ); ?>">
                        </div>
                        <div class="cds-form-group cds-checks-col">
                            <label class="cds-check-label"><input type="checkbox" id="cds_ads_global_script" <?php checked( ! empty( $settings['ads_global']['global_script'] ) ); ?>> Inserir adsbygoogle.js no cabeçalho</label>
                            <label class="cds-check-label"><input type="checkbox" id="cds_ads_lazy" <?php checked( ! empty( $settings['ads_global']['lazy'] ) ); ?>> Habilitar carregamento tardio nos banners</label>
                            <label class="cds-check-label"><input type="checkbox" id="cds_ads_gdpr" <?php checked( ! empty( $settings['ads_global']['gdpr'] ) ); ?>> Exigir consentimento LGPD</label>
                        </div>
                    </div>

                    <div class="cds-pane-head">
                        <h3 class="cds-section-title"><?php echo self::icon( 'layers', 18 ); ?><span>Blocos de anúncio por posição</span></h3>
                        <button type="button" id="cds-add-ad" class="cds-btn-secondary">
                            <?php echo self::icon( 'plus', 16 ); ?><span>Adicionar anúncio</span>
                        </button>
                    </div>
                    <div class="cds-repeater-container">
                        <div id="cds-ads-rows" class="cds-ads-rows"></div>
                    </div>
                    <input type="hidden" id="cds_ads_data" value="<?php echo esc_attr( (string) $ads_json ); ?>">
                    <script>var cdsAdsPositions = <?php echo wp_json_encode( $ads_positions ); ?>;</script>
                    </section>
                </div>
            </div>
        </div>
        <?php
    }

    // --- 4. SHORTCODE WIDGET AGENDA TWITCH ---
    public static function ics_url(): string {
        return add_query_arg( 'cds_agenda_ics', '1', home_url( '/' ) );
    }

    public function maybe_serve_ics(): void {
        if ( empty( $_GET['cds_agenda_ics'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }
        $s      = get_option( self::OPTION_NAME, [] );
        $agenda = ! empty( $s['agenda'] ) && is_array( $s['agenda'] )
            ? self::normalize_agenda( $s['agenda'] )
            : self::default_agenda();
        $user   = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) ( $s['social']['twitch_user'] ?? '' ) ) ) ?: 'elvisplaylive';
        $name   = $user === 'elvisplaylive' ? 'ElvisPlayLive' : $user;
        $esc    = static fn( $t ) => preg_replace( '/([,;\\\\])/', '\\\\$1', str_replace( [ "\r", "\n" ], ' ', (string) $t ) );
        $days   = [ 1 => 'MO', 2 => 'TU', 3 => 'WE', 4 => 'TH', 5 => 'FR', 6 => 'SA', 7 => 'SU' ];
        $ctx    = self::week_context();
        $monday = $ctx['monday'];

        $L = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Cidade dos Sims//Agenda de Lives//PT',
            'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $esc( "Lives $name" ), 'X-WR-TIMEZONE:America/Sao_Paulo',
            'REFRESH-INTERVAL;VALUE=DURATION:PT12H', 'X-PUBLISHED-TTL:PT12H',
            'BEGIN:VTIMEZONE', 'TZID:America/Sao_Paulo', 'BEGIN:STANDARD',
            'DTSTART:19700101T000000', 'TZOFFSETFROM:-0300', 'TZOFFSETTO:-0300', 'TZNAME:-03',
            'END:STANDARD', 'END:VTIMEZONE',
        ];
        foreach ( $agenda as $it ) {
            if ( ! is_array( $it ) || ( $it['type'] ?? '' ) === 'off' ) {
                continue;
            }
            $d     = max( 1, min( 7, (int) ( $it['d'] ?? 1 ) ) );
            $h     = (int) ( $it['h'] ?? 19 );
            $m     = (int) ( $it['m'] ?? 30 );
            $start = $monday->modify( '+' . ( $d - 1 ) . ' days' )->setTime( $h, $m );
            $tipo  = ( $it['type'] ?? '' ) === 'oficial' ? 'Live oficial' : 'Live extra';
            $L[]   = 'BEGIN:VEVENT';
            $L[]   = 'UID:cds-live-' . $d . '-' . sprintf( '%02d%02d', $h, $m ) . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
            $L[]   = 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' );
            $L[]   = 'DTSTART;TZID=America/Sao_Paulo:' . $start->format( 'Ymd\THis' );
            $L[]   = 'DURATION:PT3H';
            $L[]   = 'RRULE:FREQ=WEEKLY;BYDAY=' . $days[ $d ];
            $L[]   = 'SUMMARY:' . $esc( "AO VIVO $name: " . ( $it['t'] ?? 'Live' ) );
            $L[]   = 'DESCRIPTION:' . $esc( trim( $tipo . '. ' . ( $it['g'] ?? '' ) ) . " Assista em https://twitch.tv/$user" );
            $L[]   = 'LOCATION:' . $esc( "https://twitch.tv/$user" );
            $L[]   = 'URL:https://twitch.tv/' . $user;
            $L[]   = 'BEGIN:VALARM';
            $L[]   = 'TRIGGER:-PT15M';
            $L[]   = 'ACTION:DISPLAY';
            $L[]   = 'DESCRIPTION:' . $esc( "A live de $name começa em 15 minutos" );
            $L[]   = 'END:VALARM';
            $L[]   = 'END:VEVENT';
        }
        $L[] = 'END:VCALENDAR';

        nocache_headers();
        header( 'Content-Type: text/calendar; charset=utf-8' );
        header( 'Content-Disposition: inline; filename="lives-' . $user . '.ics"' );
        header( 'X-LiteSpeed-Cache-Control: no-cache' );
        $out = '';
        foreach ( $L as $line ) {
            while ( strlen( $line ) > 74 ) {
                $cut = 74;
                while ( $cut > 1 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
                    $cut--;
                }
                $out .= substr( $line, 0, $cut ) . "\r\n ";
                $line = substr( $line, $cut );
            }
            $out .= $line . "\r\n";
        }
        echo $out; // phpcs:ignore
        exit;
    }

    /** Semana padrão do canal (ISO: 2=Ter, 3=Qua, 4=Qui, 6=Sáb, 7=Dom). */
    public static function default_agenda(): array {
        return [
            [ 'd' => 2, 'type' => 'oficial', 'h' => 19, 'm' => 30, 't' => 'The Sims 4', 'g' => 'Construção & Gameplay' ],
            [ 'd' => 3, 'type' => 'extra', 'h' => 19, 'm' => 30, 't' => 'Variedades', 'g' => 'Just Chatting' ],
            [ 'd' => 4, 'type' => 'oficial', 'h' => 19, 'm' => 30, 't' => 'The Sims 4', 'g' => 'Gameplay Oficial' ],
            [ 'd' => 6, 'type' => 'extra', 'h' => 19, 'm' => 30, 't' => 'Especial FDS', 'g' => 'Community Games' ],
            [ 'd' => 7, 'type' => 'extra', 'h' => 19, 'm' => 30, 't' => 'Domingo Relax', 'g' => 'The Sims 4' ],
        ];
    }

    /**
     * Renderiza o HTML inicial (SSR sem pulo de layout) da Agenda Global 2026 v2:
     * faixa interativa de 7 dias + linhas compactas com capa limpa do jogo + próxima live.
     */
    private static function render_ssr_list( array $agenda, array $settings, string $user, string $boxart, array $ctx, int $limit = 0, bool $show_past = true ): array {
        $now    = $ctx['now'];
        $monday = $ctx['monday'];
        $mode   = self::vacation_mode( $settings, $now );

        $today_ymd    = $now->format( 'Y-m-d' );
        $tomorrow_ymd = $now->modify( '+1 day' )->format( 'Y-m-d' );
        $today_iso    = (int) $now->format( 'N' );

        if ( $mode === 'vacation' || $mode === 'off' ) {
            $msg   = sanitize_text_field( (string) ( $settings['agenda_off']['message'] ?? 'Voltaremos logo!' ) );
            $title = $mode === 'vacation' ? 'Modo Férias' : 'Pausa na Programação';
            return [
                'list_html' => '<div class="cds-agenda-off-badge"><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $msg ) . '</p></div>',
                'next_html' => '',
                'days_html' => '',
            ];
        }

        $active = array_values( array_filter( $agenda, static fn( $i ) => is_array( $i ) && ( $i['type'] ?? '' ) !== 'off' ) );

        $day_meta = [];
        foreach ( $active as $it ) {
            $d = max( 1, min( 7, (int) $it['d'] ) );
            $t_str = sprintf( '%02d:%02d', (int) $it['h'], (int) $it['m'] );
            if ( ! isset( $day_meta[ $d ] ) ) {
                $day_meta[ $d ] = [ 'count' => 0, 'oficial' => false, 'first_time' => $t_str ];
            }
            $day_meta[ $d ]['count']++;
            if ( strcmp( $t_str, $day_meta[ $d ]['first_time'] ) < 0 ) {
                $day_meta[ $d ]['first_time'] = $t_str;
            }
            if ( ( $it['type'] ?? '' ) === 'oficial' ) {
                $day_meta[ $d ]['oficial'] = true;
            }
        }

        $days_html = '';
        for ( $d = 1; $d <= 7; $d++ ) {
            $dt      = $monday->modify( '+' . ( $d - 1 ) . ' days' );
            $is_tod  = ( $dt->format( 'Y-m-d' ) === $today_ymd );
            $is_past = ( $d < $today_iso );
            $has     = isset( $day_meta[ $d ] );
            $cls     = 'cds-tw2-day'
                     . ( $is_tod ? ' is-today' : '' )
                     . ( $is_past ? ' is-past' : '' )
                     . ( $has ? ' has-live ' . ( $day_meta[ $d ]['oficial'] ? 'has-oficial' : 'has-extra' ) : ' is-empty' );
            $aria    = $ctx['dias_full'][ $d ] . ', ' . $dt->format( 'd/m' )
                     . ( $has ? ' (' . $day_meta[ $d ]['count'] . ' live às ' . $day_meta[ $d ]['first_time'] . ')' : ' (sem live)' );
            $today_tag = $is_tod ? '<span class="cds-tw2-day-todaytag" aria-hidden="true">Hoje</span>' : '';
            if ( $has ) {
                $meta_txt  = $day_meta[ $d ]['count'] > 1
                    ? $day_meta[ $d ]['count'] . ' lives'
                    : $day_meta[ $d ]['first_time'];
                $meta_html = '<span class="cds-tw2-day-meta"><span class="cds-tw2-day-dot" aria-hidden="true"></span><span class="cds-tw2-day-time">' . esc_html( $meta_txt ) . '</span></span>';
            } else {
                $meta_html = '<span class="cds-tw2-day-meta is-none" aria-hidden="true">—</span>';
            }
            $days_html .= sprintf(
                '<button type="button" class="%s" data-tw-day="%d" aria-pressed="false" aria-label="%s" title="%s">'
                . '%s'
                . '<span class="cds-tw2-day-wd">%s</span>'
                . '<strong class="cds-tw2-day-num">%s</strong>'
                . '%s'
                . '</button>',
                esc_attr( $cls ),
                $d,
                esc_attr( $aria ),
                esc_attr( $aria ),
                $today_tag,
                esc_html( $ctx['dias_short'][ $d ] ),
                esc_html( $dt->format( 'd' ) ),
                $meta_html
            );
        }

        if ( empty( $active ) ) {
            return [
                'list_html' => '<p class="cds-agenda-empty">Sem lives agendadas no momento. <a href="https://twitch.tv/' . esc_attr( $user ) . '" target="_blank" rel="noopener">Siga o canal</a> para ser avisado.</p>',
                'next_html' => '',
                'days_html' => $days_html,
            ];
        }

        $upcoming_rows = [];
        $past_rows     = [];
        $best_next     = null;

        foreach ( $active as $item ) {
            $d   = max( 1, min( 7, (int) $item['d'] ) );
            $h   = (int) $item['h'];
            $m   = (int) $item['m'];
            $ev  = $monday->modify( '+' . ( $d - 1 ) . ' days' )->setTime( $h, $m, 0 );
            $end = $ev->modify( '+4 hours' );

            $is_today = ( $ev->format( 'Y-m-d' ) === $today_ymd );
            $is_past  = ( $now > $end );

            $time = sprintf( '%02d:%02d', $h, $m );
            $type = $item['type'] === 'oficial'
                ? '<span class="cds-tw2-type is-oficial">Oficial</span>'
                : ( $item['type'] === 'extra' ? '<span class="cds-tw2-type is-extra">Extra</span>' : '' );
            $pill = $is_past
                ? '<span class="cds-tw2-pill is-done">Finalizada</span>'
                : ( $is_today ? '<span class="cds-tw2-pill is-today-pill">Hoje</span>' : '<span class="cds-tw2-pill">Agendada</span>' );

            $d_short   = $ctx['dias_short'][ $d ];
            $d_full    = $ctx['dias_full'][ $d ];
            $m_short   = $ctx['meses_short'][ (int) $ev->format( 'n' ) ];
            $full_date = $d_full . ', ' . $ev->format( 'd/m/Y' );
            $link      = $is_past ? 'https://twitch.tv/' . $user . '/videos' : 'https://twitch.tv/' . $user;
            $row_img   = ! empty( $item['img'] ) ? (string) $item['img'] : $boxart;
            $clock_svg = '<svg class="cds-tw2-clock" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';

            $row_html = sprintf(
                '<a href="%s" target="_blank" rel="noopener" class="cds-tw2-row%s%s" data-day="%d" title="%s">'
                . '<span class="cds-tw2-datebadge" aria-hidden="true">'
                . '<span class="cds-tw2-db-wd">%s</span>'
                . '<strong class="cds-tw2-db-num">%s</strong>'
                . '<span class="cds-tw2-db-mo">%s</span>'
                . '</span>'
                . '<span class="cds-tw2-poster"><img src="%s" alt="" width="285" height="380" loading="lazy" decoding="async" onerror="this.style.visibility=\'hidden\'"></span>'
                . '<span class="cds-tw2-body">'
                . '<span class="cds-tw2-line1"><span class="cds-tw2-title" title="%s">%s</span><span class="cds-tw2-time">%s<span>%s</span></span></span>'
                . '<span class="cds-tw2-line2">'
                . '<span class="cds-tw2-datechip">%s · %s %s</span>'
                . '<span class="cds-tw2-game">%s</span>'
                . '%s%s'
                . '</span>'
                . '</span>'
                . '</a>',
                esc_url( $link ),
                $is_past ? ' is-past' : '',
                $is_today ? ' is-today' : '',
                $d,
                esc_attr( $full_date ),
                esc_html( $d_short ),
                esc_html( $ev->format( 'd' ) ),
                esc_html( $m_short ),
                esc_url( $row_img ),
                esc_attr( $item['t'] ),
                esc_html( $item['t'] ),
                $clock_svg,
                esc_html( $time ),
                esc_html( $d_full ),
                esc_html( $ev->format( 'd' ) ),
                esc_html( $m_short ),
                esc_html( $item['g'] ?: 'Twitch' ),
                $type,
                $pill
            );

            if ( $is_past ) {
                $past_rows[] = $row_html;
            } else {
                $upcoming_rows[] = $row_html;
            }
        }

        if ( $limit > 0 && count( $upcoming_rows ) > $limit ) {
            $upcoming_rows = array_slice( $upcoming_rows, 0, $limit );
        }

        for ( $w = 0; $w < 2 && $best_next === null; $w++ ) {
            foreach ( $active as $it ) {
                $ev  = $monday->modify( '+' . ( (int) $it['d'] - 1 + $w * 7 ) . ' days' )->setTime( (int) $it['h'], (int) $it['m'], 0 );
                $end = $ev->modify( '+4 hours' );
                if ( $end > $now && ( $best_next === null || $ev < $best_next['ev'] ) ) {
                    $best_next = [ 'ev' => $ev, 'it' => $it ];
                }
            }
        }

        $next_html = '';
        if ( $best_next !== null ) {
            $ev_next  = $best_next['ev'];
            $it_next  = $best_next['it'];
            $ev_ymd   = $ev_next->format( 'Y-m-d' );
            $when     = $ev_ymd === $today_ymd
                ? 'Hoje'
                : ( $ev_ymd === $tomorrow_ymd ? 'Amanhã' : $ctx['dias_short'][ (int) $ev_next->format( 'N' ) ] . ' ' . $ev_next->format( 'd/m' ) );
            $hh       = sprintf( '%02d:%02d', (int) $it_next['h'], (int) $it_next['m'] );
            $diff_sec = $ev_next->getTimestamp() - $now->getTimestamp();

            if ( $diff_sec <= 0 ) {
                $next_html = '<span class="cds-tw2-next-dot is-live"></span><span class="cds-tw2-next-txt"><b>Começando agora:</b> ' . esc_html( $it_next['t'] ) . '</span>';
            } elseif ( $diff_sec < 86400 ) {
                $hours = intdiv( $diff_sec, 3600 );
                $mins  = max( 1, (int) round( ( $diff_sec % 3600 ) / 60 ) );
                $cd    = ( $hours ? $hours . 'h ' : '' ) . $mins . 'min';
                $next_html = sprintf(
                    '<span class="cds-tw2-next-dot"></span><span class="cds-tw2-next-txt"><b>%s, %s</b> &middot; %s</span><span class="cds-tw2-cd">em %s</span>',
                    esc_html( $when ),
                    esc_html( $hh ),
                    esc_html( $it_next['t'] ),
                    esc_html( $cd )
                );
            } else {
                $next_html = sprintf(
                    '<span class="cds-tw2-next-dot"></span><span class="cds-tw2-next-txt"><b>Próxima:</b> %s, %s &middot; %s</span>',
                    esc_html( $when ),
                    esc_html( $hh ),
                    esc_html( $it_next['t'] )
                );
            }
        }

        $list_html = implode( '', $upcoming_rows );
        if ( $show_past && ! empty( $past_rows ) ) {
            $past_count = count( $past_rows );
            $past_label = $past_count === 1 ? 'Ver 1 live anterior' : "Ver {$past_count} lives anteriores";
            $list_html .= '<details class="cds-tw2-past"><summary class="cds-tw2-past-toggle">'
                . self::icon( 'chevron_right', 14, 'cds-tw2-past-ico' )
                . '<span>' . esc_html( $past_label ) . '</span></summary>'
                . '<div class="cds-tw2-past-list">' . implode( '', $past_rows ) . '</div></details>';
        }

        return [
            'list_html' => $list_html,
            'next_html' => $next_html,
            'days_html' => $days_html,
        ];
    }

    /**
     * [cds_agenda] — Agenda Profissional v2026 (v5.4.2): limpa (sem links externos de X/Instagram/Discord),
     * 100% personalizável para qualquer posição do site (auto | card | wide | strip).
     */
    public function render_agenda_shortcode( $atts = [] ) {
        wp_enqueue_style( 'cds-core-front-css' );
        wp_enqueue_script( 'cds-core-front-js' );

        self::$agenda_instances++;
        $idx  = self::$agenda_instances;
        $s    = get_option( self::OPTION_NAME, [] );
        $ui   = self::get_agenda_ui( is_array( $s ) ? $s : [] );
        $user = strtolower( trim( (string) ( $s['social']['twitch_user'] ?? '' ) ) ) ?: 'elvisplaylive';

        $cz_layout   = (string) get_theme_mod( 'cds_agenda_layout_style', 'showcase' );
        $def_layout  = ( 'panel' !== $cz_layout && '' !== $cz_layout ) ? $cz_layout : (string) ( $ui['layout'] ?? 'showcase' );

        $a = shortcode_atts( [
            'user'        => $user,
            'name'        => $user === 'elvisplaylive' ? 'ElvisPlayLive' : $user,
            'badge'       => 'Agenda 2026',
            'banner'      => 'https://static-cdn.jtvnw.net/jtv_user_pictures/d0511dc7-4050-4b0a-80ab-267a62065482-profile_banner-480.png',
            'avatar'      => 'https://static-cdn.jtvnw.net/jtv_user_pictures/ced0e2ed-5ea2-4b65-995c-fbf1d35d923e-profile_image-70x70.png',
            'boxart'      => 'https://static-cdn.jtvnw.net/ttv-boxart/The%20Sims%204-285x380.jpg',
            'note'        => (string) ( $ui['note'] ?? '' ),
            'accent'      => (string) ( $ui['accent'] ?? '#9146FF' ),
            'bg'          => (string) ( $ui['bg'] ?? '' ),
            'layout'      => $def_layout,
            'surface'     => (string) ( $ui['surface'] ?? 'glass' ),
            'density'     => (string) ( $ui['density'] ?? 'compact' ),
            'radius'      => (string) ( $ui['radius'] ?? '16' ),
            'limit'       => (string) ( (int) ( $ui['limit'] ?? 0 ) ),
            'show_header' => ! empty( $ui['show_header'] ) ? '1' : '0',
            'show_next'   => ! empty( $ui['show_next'] ) ? '1' : '0',
            'cta'         => ! empty( $ui['cta'] ) ? '1' : '0',
            'daystrip'    => ! empty( $ui['daystrip'] ) ? '1' : '0',
            'show_past'   => ! empty( $ui['show_past'] ) ? '1' : '0',
            'show_note'   => ! empty( $ui['show_note'] ) ? '1' : '0',
            'player'      => ! empty( $ui['player'] ) ? '1' : '0',
            'effects'     => ! empty( $ui['effects'] ) ? '1' : '0',
        ], (array) $atts, 'cds_agenda' );

        $clean_note = trim( preg_replace( '/^\x{26A0}\x{FE0F}?\s*/u', '', (string) $a['note'] ) );
        $on         = static fn( $v ) => ! in_array( strtolower( (string) $v ), [ '0', 'no', 'nao', 'não', 'false', 'off', '' ], true );
        $accent     = sanitize_hex_color( $a['accent'] ) ?: '#9146FF';
        $bg_custom  = sanitize_hex_color( $a['bg'] ) ?: '';
        $layout     = in_array( $a['layout'], [ 'showcase', 'spotlight', 'timeline', 'auto', 'card', 'wide', 'strip' ], true ) ? $a['layout'] : 'showcase';
        $surface    = in_array( $a['surface'], [ 'glass', 'solid', 'minimal', 'creator' ], true ) ? $a['surface'] : 'glass';
        $density    = in_array( $a['density'], [ 'compact', 'comfort' ], true ) ? $a['density'] : 'compact';
        $radius     = in_array( (string) $a['radius'], [ '0', '10', '16', '22' ], true ) ? (string) $a['radius'] : '16';
        $limit      = min( 14, absint( $a['limit'] ) );
        $show_past  = $on( $a['show_past'] );
        $show_hdr   = $on( $a['show_header'] );
        $show_next  = $on( $a['show_next'] );
        $show_cta   = $on( $a['cta'] );
        $show_days  = $on( $a['daystrip'] );
        $show_note  = $on( $a['show_note'] ) && $clean_note !== '';

        $ics    = self::ics_url();
        $webcal = preg_replace( '#^https?://#', 'webcal://', $ics );
        $gcal   = 'https://calendar.google.com/calendar/render?cid=' . rawurlencode( $webcal );
        $u      = preg_replace( '/[^a-z0-9_]/', '', strtolower( $a['user'] ) ) ?: 'elvisplaylive';

        $ctx    = self::week_context();
        $agenda = ! empty( $s['agenda'] ) && is_array( $s['agenda'] )
            ? self::normalize_agenda( $s['agenda'] )
            : self::default_agenda();
        $ssr    = self::render_ssr_list( $agenda, is_array( $s ) ? $s : [], $u, $a['boxart'], $ctx, $limit, $show_past );

        $id_root   = $idx === 1 ? 'cds-twitch-widget' : 'cds-twitch-widget-' . $idx;
        $id_status = $idx === 1 ? 'cds-twitch-status' : 'cds-twitch-status-' . $idx;
        $id_player = $idx === 1 ? 'cds-twitch-player' : 'cds-twitch-player-' . $idx;
        $id_list   = $idx === 1 ? 'cds-agenda-front-list' : 'cds-agenda-front-list-' . $idx;

        $style_vars = '--tw-accent:' . esc_attr( $accent ) . ';--tw-radius:' . esc_attr( $radius ) . 'px';
        if ( $bg_custom !== '' ) {
            $style_vars .= ';--tw-bg:' . esc_attr( $bg_custom );
        }

        $root_cls = 'cds-twitch-widget cds-tw2 is-v2026'
            . ' is-layout-' . $layout
            . ' is-surface-' . $surface
            . ' is-' . $density
            . ( $on( $a['effects'] ) ? ' has-fx' : '' );

        ob_start();
        ?>
        <div id="<?php echo esc_attr( $id_root ); ?>" class="<?php echo esc_attr( $root_cls ); ?>" style="<?php echo esc_attr( $style_vars ); ?>" data-user="<?php echo esc_attr( $u ); ?>" data-boxart="<?php echo esc_url( $a['boxart'] ); ?>" data-player="<?php echo $on( $a['player'] ) ? '1' : '0'; ?>" data-limit="<?php echo (int) $limit; ?>" data-show-past="<?php echo $show_past ? '1' : '0'; ?>">
            <div class="cds-tw2-onair" aria-hidden="true"><span>AO VIVO AGORA &middot; <?php echo esc_html( strtoupper( $a['name'] ) ); ?></span></div>

            <?php if ( $show_hdr ) : ?>
            <div class="cds-tw2-header"<?php echo $a['banner'] ? ' style="background-image:url(\'' . esc_url( $a['banner'] ) . '\')"' : ''; ?>>
                <div class="cds-tw2-profile">
                    <span class="cds-tw2-avatar"<?php echo $a['avatar'] ? ' style="background-image:url(\'' . esc_url( $a['avatar'] ) . '\')"' : ''; ?>></span>
                    <span class="cds-tw2-id">
                        <strong class="cds-tw2-name"><?php echo esc_html( $a['name'] ); ?></strong>
                        <span class="cds-tw2-tags">
                            <span class="cds-tw2-badge"><?php echo esc_html( $a['badge'] ); ?></span>
                            <span id="<?php echo esc_attr( $id_status ); ?>" class="cds-twitch-status" data-tw="status">Offline</span>
                        </span>
                    </span>
                </div>
                <a href="https://www.twitch.tv/<?php echo esc_attr( $u ); ?>" target="_blank" rel="noopener" class="cds-tw2-chbtn" aria-label="Abrir canal na Twitch">
                    <span>Canal</span><?php echo self::icon( 'external', 13 ); ?>
                </a>
            </div>
            <?php else : ?>
            <span id="<?php echo esc_attr( $id_status ); ?>" class="cds-twitch-status" data-tw="status" hidden>Offline</span>
            <?php endif; ?>

            <div id="<?php echo esc_attr( $id_player ); ?>" class="cds-twitch-player" data-tw="player"></div>

            <?php if ( $show_next || $show_cta ) : ?>
            <div class="cds-tw2-actionbar">
                <?php if ( $show_next ) : ?>
                <div class="cds-tw2-next" data-tw="next"<?php echo $ssr['next_html'] === '' ? ' hidden' : ''; ?>><?php echo $ssr['next_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                <?php endif; ?>
                <?php if ( $show_cta ) : ?>
                <div class="cds-tw2-quick">
                    <button type="button" class="cds-tw2-qbtn is-main" data-tw="notify" title="Receber aviso quando a live começar">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22zm7-6V11a7 7 0 0 0-5.5-6.84V3.5a1.5 1.5 0 0 0-3 0v.66A7 7 0 0 0 5 11v5l-2 2v1h18v-1z"/></svg>
                        <span>Avisar</span>
                    </button>
                    <details class="cds-tw2-cal">
                        <summary class="cds-tw2-qbtn">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 4h-1V2h-2v2H8V2H6v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 16H5V10h14zm-7-8h5v5h-5z"/></svg>
                            <span>Calendário</span>
                        </summary>
                        <div class="cds-tw2-cal-menu">
                            <a href="<?php echo esc_url( $gcal ); ?>" target="_blank" rel="noopener">Google Agenda</a>
                            <a href="<?php echo esc_attr( $webcal ); ?>">iPhone, Mac e Outlook</a>
                            <a href="<?php echo esc_url( $ics ); ?>" download="lives-<?php echo esc_attr( $u ); ?>.ics">Baixar arquivo (.ics)</a>
                            <small>Atualiza sozinho e avisa 15 min antes.</small>
                        </div>
                    </details>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="cds-tw2-weekbox">
                <div class="cds-tw2-bar">
                    <div class="cds-tw2-dates">
                        <span class="cds-tw2-week-wrap">
                            <?php echo self::icon( 'calendar', 14, 'cds-tw2-week-ico' ); ?>
                            <span class="cds-tw2-week" data-tw="week"><?php echo esc_html( $ctx['week_label'] ); ?></span>
                        </span>
                        <span class="cds-tw2-today" data-tw="today"><span>Hoje: <?php echo esc_html( $ctx['today_label'] ); ?></span></span>
                    </div>
                    <button type="button" class="cds-tw2-reset" data-tw="reset" hidden>Ver semana toda</button>
                </div>
                <?php if ( $show_days && $ssr['days_html'] !== '' ) : ?>
                <div class="cds-tw2-days" data-tw="days" role="group" aria-label="Filtrar por dia da semana"><?php echo $ssr['days_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
                <?php endif; ?>
            </div>

            <div class="cds-agenda-front-list cds-tw2-list" id="<?php echo esc_attr( $id_list ); ?>" data-tw="list"><?php echo $ssr['list_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>

            <?php if ( $show_note ) : ?>
            <div class="cds-tw2-foot">
                <p class="cds-tw2-note"><?php echo self::icon( 'alert', 13, 'cds-tw2-note-ico' ); ?><span><?php echo esc_html( $clean_note ); ?></span></p>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

new CDS_Theme_Core_Features();
