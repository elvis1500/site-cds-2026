<?php
/**
 * Twitch Helix API Integration & Cache (v5.3.3)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CDS_Theme_Twitch_API {

    private const TRANSIENT_TOKEN = 'cds_twitch_token';
    private const TRANSIENT_LIVE  = 'cds_twitch_live_status';
    private const TRANSIENT_VOD   = 'cds_twitch_latest_vod';

    public function __construct() {
        add_action( 'rest_api_init', [ $this, 'register_endpoints' ] );
    }

    public function register_endpoints() {
        register_rest_route( 'cds/v1', '/twitch-status', [
            'methods'             => 'GET',
            'callback'            => [ $this, 'get_status' ],
            'permission_callback' => '__return_true',
        ] );

        /* Proxy GQL server-side para o widget v2. Cache de 60s. */
        register_rest_route( 'cds/v1', '/twitch-gql', [
            'methods'             => 'GET',
            'callback'            => [ $this, 'proxy_gql' ],
            'permission_callback' => '__return_true',
            'args'                => [
                'user' => [
                    'required'          => true,
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => static function ( $v ) {
                        return (bool) preg_match( '/^[a-zA-Z0-9_]{1,25}$/', (string) $v );
                    },
                ],
            ],
        ] );

        /* v5.4.0: Importa a agenda oficial configurada na Twitch (/helix/schedule) para o painel. */
        register_rest_route( 'cds/v1', '/twitch-schedule', [
            'methods'             => 'GET',
            'callback'            => [ $this, 'fetch_twitch_schedule' ],
            'permission_callback' => static function () {
                return current_user_can( 'manage_options' );
            },
        ] );

        /* v5.3.3: Busca de jogos e categorias oficiais da Twitch (Helix) com capa para o painel da agenda. */
        register_rest_route( 'cds/v1', '/twitch-games', [
            'methods'             => 'GET',
            'callback'            => [ $this, 'search_games' ],
            'permission_callback' => static function () {
                return current_user_can( 'manage_options' );
            },
            'args'                => [
                'q' => [
                    'required'          => false,
                    'default'           => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
            ],
        ] );
    }

    /**
     * Normaliza a URL da capa (box_art_url) da Twitch para tamanho nítido.
     * Trata tanto {width}x{height} (/helix/games/top) quanto -52x72.jpg (/helix/search/categories).
     */
    public static function format_boxart( string $url, int $w = 285, int $h = 380 ): string {
        $url = trim( $url );
        if ( $url === '' ) {
            return '';
        }
        $url = str_replace(
            [ '{width}', '{height}', '%{width}', '%{height}' ],
            [ (string) $w, (string) $h, (string) $w, (string) $h ],
            $url
        );
        $url = (string) preg_replace( '/-\d+x\d+\.(jpg|jpeg|png|webp)(\?.*)?$/i', "-{$w}x{$h}.$1$2", $url );

        return esc_url_raw( $url );
    }

    /**
     * Resolve e armazena em cache (7 dias) a capa oficial de um jogo/categoria na Twitch pelo nome.
     */
    public static function lookup_game_image( string $game_name ): string {
        $name = trim( sanitize_text_field( $game_name ) );
        if ( $name === '' ) {
            return '';
        }

        $cache_key = 'cds_tw_gimg_' . md5( strtolower( $name ) );
        $cached    = get_transient( $cache_key );
        if ( is_string( $cached ) ) {
            return $cached;
        }

        $api   = new self();
        $creds = $api->get_credentials();
        $token = $api->get_app_token();
        if ( ! $token || empty( $creds['client_id'] ) ) {
            return '';
        }

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Client-Id'     => $creds['client_id'],
        ];

        $img = '';

        // 1) Busca exata por nome em /helix/games
        $res = wp_remote_get( 'https://api.twitch.tv/helix/games?name=' . rawurlencode( $name ), [
            'headers' => $headers,
            'timeout' => 8,
        ] );
        if ( ! is_wp_error( $res ) ) {
            $body = json_decode( wp_remote_retrieve_body( $res ), true );
            if ( ! empty( $body['data'][0]['box_art_url'] ) ) {
                $img = self::format_boxart( (string) $body['data'][0]['box_art_url'], 285, 380 );
            }
        }

        // 2) Fallback: busca aproximada em /helix/search/categories
        if ( $img === '' ) {
            $res2 = wp_remote_get( 'https://api.twitch.tv/helix/search/categories?query=' . rawurlencode( $name ) . '&first=1', [
                'headers' => $headers,
                'timeout' => 8,
            ] );
            if ( ! is_wp_error( $res2 ) ) {
                $body2 = json_decode( wp_remote_retrieve_body( $res2 ), true );
                if ( ! empty( $body2['data'][0]['box_art_url'] ) ) {
                    $img = self::format_boxart( (string) $body2['data'][0]['box_art_url'], 285, 380 );
                }
            }
        }

        set_transient( $cache_key, $img, $img !== '' ? WEEK_IN_SECONDS : 10 * MINUTE_IN_SECONDS );

        return $img;
    }

    /**
     * Endpoint /cds/v1/twitch-schedule — importa a programação da semana direto da API Helix da Twitch.
     */
    public function fetch_twitch_schedule() {
        $creds = $this->get_credentials();
        $token = $this->get_app_token();
        if ( ! $token || empty( $creds['client_id'] ) || empty( $creds['username'] ) ) {
            return rest_ensure_response( [
                'ok'      => false,
                'message' => 'Configure Usuário Twitch, Client ID e Client Secret na aba Comunidade.',
                'items'   => [],
            ] );
        }

        $uid = $this->get_user_id( $creds['username'], $token, $creds['client_id'] );
        if ( ! $uid ) {
            return rest_ensure_response( [
                'ok'      => false,
                'message' => 'Não foi possível localizar o canal na Twitch.',
                'items'   => [],
            ] );
        }

        $res = wp_remote_get( 'https://api.twitch.tv/helix/schedule?broadcaster_id=' . rawurlencode( (string) $uid ) . '&first=20', [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Client-Id'     => $creds['client_id'],
            ],
            'timeout' => 10,
        ] );

        if ( is_wp_error( $res ) ) {
            return rest_ensure_response( [
                'ok'      => false,
                'message' => 'Erro de conexão com a Twitch.',
                'items'   => [],
            ] );
        }

        $code = (int) wp_remote_retrieve_response_code( $res );
        if ( $code === 404 ) {
            return rest_ensure_response( [
                'ok'      => false,
                'message' => 'Nenhuma transmissão cadastrada na Agenda da Twitch para este canal.',
                'items'   => [],
            ] );
        }
        if ( $code !== 200 ) {
            return rest_ensure_response( [
                'ok'      => false,
                'message' => 'A Twitch respondeu HTTP ' . $code . '.',
                'items'   => [],
            ] );
        }

        $body     = json_decode( (string) wp_remote_retrieve_body( $res ), true );
        $segments = is_array( $body['data']['segments'] ?? null ) ? $body['data']['segments'] : [];
        $tz       = new DateTimeZone( 'America/Sao_Paulo' );
        $items    = [];
        $seen     = [];

        foreach ( $segments as $seg ) {
            if ( ! is_array( $seg ) || ! empty( $seg['canceled_until'] ) || empty( $seg['start_time'] ) ) {
                continue;
            }
            try {
                $dt = ( new DateTimeImmutable( (string) $seg['start_time'] ) )->setTimezone( $tz );
            } catch ( \Throwable $e ) {
                continue;
            }
            $d    = (int) $dt->format( 'N' ); // 1..7 ISO
            $h    = (int) $dt->format( 'G' );
            $m    = (int) $dt->format( 'i' );
            $t    = sanitize_text_field( (string) ( $seg['title'] ?? '' ) );
            $g    = sanitize_text_field( (string) ( $seg['category']['name'] ?? '' ) );
            $type = ! empty( $seg['is_recurring'] ) ? 'oficial' : 'extra';
            if ( $t === '' ) {
                $t = $g !== '' ? $g : 'Live na Twitch';
            }
            $key = sprintf( '%d-%02d:%02d-%s', $d, $h, $m, strtolower( $t ) );
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $seen[ $key ] = true;

            $img = $g !== '' ? self::lookup_game_image( $g ) : '';
            $items[] = [
                'd'    => $d,
                'type' => $type,
                'h'    => $h,
                'm'    => $m,
                't'    => $t,
                'g'    => $g,
                'img'  => $img,
            ];
            if ( count( $items ) >= 14 ) {
                break;
            }
        }

        usort( $items, static fn( $a, $b ) => ( $a['d'] <=> $b['d'] ) ?: ( $a['h'] <=> $b['h'] ) ?: ( $a['m'] <=> $b['m'] ) );

        $vac = null;
        if ( ! empty( $body['data']['vacation']['start_time'] ) && ! empty( $body['data']['vacation']['end_time'] ) ) {
            try {
                $vs  = ( new DateTimeImmutable( (string) $body['data']['vacation']['start_time'] ) )->setTimezone( $tz )->format( 'Y-m-d' );
                $ve  = ( new DateTimeImmutable( (string) $body['data']['vacation']['end_time'] ) )->setTimezone( $tz )->format( 'Y-m-d' );
                $vac = [ 'start' => $vs, 'end' => $ve ];
            } catch ( \Throwable $e ) {}
        }

        return rest_ensure_response( [
            'ok'       => true,
            'items'    => $items,
            'vacation' => $vac,
            'message'  => count( $items ) ? count( $items ) . ' transmissão(ões) importada(s) da Twitch.' : 'Nenhuma live futura encontrada na agenda da Twitch.',
        ] );
    }

    /**
     * Endpoint /cds/v1/twitch-games?q=... — lista top categorias ou busca jogos/categorias na Helix API.
     */
    public function search_games( WP_REST_Request $request ) {
        $q     = trim( (string) $request->get_param( 'q' ) );
        $creds = $this->get_credentials();
        $token = $this->get_app_token();

        if ( ! $token || empty( $creds['client_id'] ) ) {
            return rest_ensure_response( [
                'ok'     => false,
                'reason' => 'missing_credentials',
                'items'  => [],
            ] );
        }

        $is_top    = ( $q === '' );
        $cache_key = $is_top ? 'cds_tw_games_top_20' : 'cds_tw_games_q_' . md5( strtolower( $q ) );
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) ) {
            return rest_ensure_response( [
                'ok'    => true,
                'items' => $cached,
            ] );
        }

        $url = $is_top
            ? 'https://api.twitch.tv/helix/games/top?first=20'
            : 'https://api.twitch.tv/helix/search/categories?query=' . rawurlencode( $q ) . '&first=15';

        $response = wp_remote_get( $url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Client-Id'     => $creds['client_id'],
            ],
            'timeout' => 8,
        ] );

        if ( is_wp_error( $response ) ) {
            return rest_ensure_response( [
                'ok'     => false,
                'reason' => 'request_failed',
                'items'  => [],
            ] );
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( $code === 401 ) {
            delete_transient( self::TRANSIENT_TOKEN );
            return rest_ensure_response( [
                'ok'     => false,
                'reason' => 'unauthorized',
                'items'  => [],
            ] );
        }

        $body  = json_decode( wp_remote_retrieve_body( $response ), true );
        $rows  = is_array( $body['data'] ?? null ) ? $body['data'] : [];
        $items = [];

        foreach ( $rows as $row ) {
            if ( ! is_array( $row ) || empty( $row['name'] ) ) {
                continue;
            }
            $raw_art = (string) ( $row['box_art_url'] ?? '' );
            $items[] = [
                'id'    => sanitize_text_field( (string) ( $row['id'] ?? '' ) ),
                'name'  => sanitize_text_field( (string) $row['name'] ),
                'img'   => self::format_boxart( $raw_art, 285, 380 ),
                'thumb' => self::format_boxart( $raw_art, 72, 96 ),
            ];
        }

        set_transient( $cache_key, $items, $is_top ? 30 * MINUTE_IN_SECONDS : 15 * MINUTE_IN_SECONDS );

        return rest_ensure_response( [
            'ok'    => true,
            'items' => $items,
        ] );
    }

    /**
     * Proxy GQL da Twitch — usado pelo widget-twitch.js v2.
     * Resultado cacheado em transient por 60s.
     */
    public function proxy_gql( WP_REST_Request $request ) {
        $user      = strtolower( (string) $request->get_param( 'user' ) );
        $cache_key = 'cds_tw_gql_' . md5( $user );

        $cached = get_transient( $cache_key );
        if ( false !== $cached ) {
            return rest_ensure_response( $cached );
        }

        if ( class_exists( '\\CidadeDoSims\\Theme\\Security\\Hardening' ) && ! \CidadeDoSims\Theme\Security\Hardening::rate_limit( 'twitch_gql', 15, 60 ) ) {
            return new WP_Error( 'cds_rate_limited', __( 'Muitas requisições. Tente novamente em instantes.', 'cidadedosims' ), [ 'status' => 429 ] );
        }

        $creds = $this->get_credentials();
        $cid   = $creds['client_id'] ?: 'kimne78kx3ncx6brgo4mv6wki5h1ko';

        $query = sprintf(
            'query { user(login: "%s") { stream { title game { name } } videos(first: 5, type: ARCHIVE) { edges { node { publishedAt title url previewThumbnailURL game { name } } } } } }',
            preg_replace( '/[^a-z0-9_]/', '', $user )
        );

        $response = wp_safe_remote_post( 'https://gql.twitch.tv/gql', [
            'headers' => [
                'Client-Id'    => $cid,
                'Content-Type' => 'application/json',
            ],
            'body'    => wp_json_encode( [ 'query' => $query ] ),
            'timeout' => 10,
        ] );

        if ( is_wp_error( $response ) ) {
            return rest_ensure_response( [ 'stream' => null, 'videos' => [] ] );
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        $u    = $body['data']['user'] ?? null;

        $result = [
            'stream' => $u['stream'] ?? null,
            'videos' => array_map(
                static fn( $e ) => $e['node'],
                $u['videos']['edges'] ?? []
            ),
        ];

        set_transient( $cache_key, $result, 60 );

        return rest_ensure_response( $result );
    }

    private function get_credentials() {
        $settings = get_option( 'cds_theme_settings', [] );
        return [
            'client_id'     => $settings['social']['twitch_client_id'] ?? '',
            'client_secret' => $settings['social']['twitch_client_secret'] ?? '',
            'username'      => strtolower( trim( $settings['social']['twitch_user'] ?? 'elvisplaylive' ) ),
        ];
    }

    private function get_app_token() {
        $creds = $this->get_credentials();
        if ( empty( $creds['client_id'] ) || empty( $creds['client_secret'] ) ) {
            return false;
        }

        $token = get_transient( self::TRANSIENT_TOKEN );
        if ( $token ) {
            return $token;
        }

        $response = wp_remote_post( 'https://id.twitch.tv/oauth2/token', [
            'body'    => [
                'client_id'     => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
                'grant_type'    => 'client_credentials',
            ],
            'timeout' => 10,
        ] );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! empty( $body['access_token'] ) ) {
            $expires = max( 300, (int) $body['expires_in'] - 300 );
            set_transient( self::TRANSIENT_TOKEN, $body['access_token'], $expires );
            return $body['access_token'];
        }

        return false;
    }

    private function get_user_id( $username, $token, $client_id ) {
        $cache_key = 'cds_twitch_uid_' . md5( $username );
        $uid       = get_transient( $cache_key );
        if ( $uid ) {
            return $uid;
        }

        $response = wp_remote_get( 'https://api.twitch.tv/helix/users?login=' . urlencode( $username ), [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Client-Id'     => $client_id,
            ],
        ] );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! empty( $body['data'][0]['id'] ) ) {
            $uid = $body['data'][0]['id'];
            set_transient( $cache_key, $uid, WEEK_IN_SECONDS );
            return $uid;
        }

        return false;
    }

    public function fetch_live_status() {
        $creds = $this->get_credentials();
        if ( empty( $creds['username'] ) ) {
            return null;
        }

        $cached = get_transient( self::TRANSIENT_LIVE );
        if ( $cached !== false ) {
            return $cached;
        }

        $token = $this->get_app_token();
        if ( ! $token ) {
            return null;
        }

        $response = wp_remote_get( 'https://api.twitch.tv/helix/streams?user_login=' . urlencode( $creds['username'] ), [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Client-Id'     => $creds['client_id'],
            ],
        ] );

        if ( is_wp_error( $response ) ) {
            return null;
        }

        $body    = json_decode( wp_remote_retrieve_body( $response ), true );
        $is_live = ! empty( $body['data'] );
        $game    = $is_live ? (string) ( $body['data'][0]['game_name'] ?? '' ) : '';

        $data = [
            'is_live'  => $is_live,
            'title'    => $is_live ? (string) ( $body['data'][0]['title'] ?? '' ) : '',
            'game'     => $game,
            'game_img' => ( $is_live && $game !== '' ) ? self::lookup_game_image( $game ) : '',
            'viewers'  => $is_live ? (int) ( $body['data'][0]['viewer_count'] ?? 0 ) : 0,
        ];

        set_transient( self::TRANSIENT_LIVE, $data, 2 * MINUTE_IN_SECONDS );

        return $data;
    }

    public function fetch_latest_vod() {
        $creds = $this->get_credentials();
        if ( empty( $creds['username'] ) ) {
            return null;
        }

        $cached = get_transient( self::TRANSIENT_VOD );
        if ( $cached !== false ) {
            return $cached;
        }

        $token = $this->get_app_token();
        if ( ! $token ) {
            return null;
        }

        $user_id = $this->get_user_id( $creds['username'], $token, $creds['client_id'] );
        if ( ! $user_id ) {
            return null;
        }

        $response = wp_remote_get( "https://api.twitch.tv/helix/videos?user_id={$user_id}&type=archive&first=1", [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Client-Id'     => $creds['client_id'],
            ],
        ] );

        if ( is_wp_error( $response ) ) {
            return null;
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( empty( $body['data'] ) ) {
            return null;
        }

        $vod   = $body['data'][0];
        $thumb = str_replace( [ '%{width}', '%{height}' ], [ '640', '360' ], (string) $vod['thumbnail_url'] );

        $data = [
            'title' => $vod['title'],
            'url'   => $vod['url'],
            'thumb' => $thumb,
            'date'  => date_i18n( get_option( 'date_format' ), strtotime( $vod['created_at'] ) ),
        ];

        set_transient( self::TRANSIENT_VOD, $data, HOUR_IN_SECONDS );

        return $data;
    }

    public function get_status( WP_REST_Request $request ) {
        $settings = get_option( 'cds_theme_settings', [] );
        $vacation = $settings['agenda_off'] ?? [];

        $is_vacation = ! empty( $vacation['active'] );
        $off_start   = ! empty( $vacation['start'] ) ? strtotime( $vacation['start'] ) : 0;
        $off_end     = ! empty( $vacation['end'] ) ? strtotime( $vacation['end'] ) : 0;
        $now         = time();

        $mode = 'normal';

        if ( $is_vacation ) {
            $mode = 'vacation';
            if ( ( $off_end && $now > $off_end + DAY_IN_SECONDS ) || ( $off_start && $now < $off_start ) ) {
                $mode = 'normal';
            }
        } elseif ( $off_start && $off_end && $now >= $off_start && $now <= $off_end ) {
            $mode = 'off';
        }

        $live_status = $this->fetch_live_status();
        $is_live     = ! empty( $live_status['is_live'] );

        $response = [
            'live'     => $live_status,
            'mode'     => $mode,
            'message'  => $vacation['message'] ?? 'Voltaremos logo!',
            'username' => $settings['social']['twitch_user'] ?? 'elvisplaylive',
        ];

        if ( ! $is_live && $mode === 'normal' ) {
            $response['vod'] = $this->fetch_latest_vod();
        }

        return rest_ensure_response( $response );
    }
}

new CDS_Theme_Twitch_API();


/**
 * Extrai apenas o código de convite do Discord mesmo se o usuário colou a URL completa.
 */
function cds_discord_clean_invite_code( string $raw ): string {
    $raw = trim( $raw );
    if ( $raw === '' ) {
        return '';
    }
    if ( preg_match( '#(?:discord\.gg|discord(?:app)?\.com/invite)/([a-zA-Z0-9_-]+)#i', $raw, $m ) ) {
        return $m[1];
    }
    $raw = (string) preg_replace( '/[?#].*$/', '', $raw );
    $raw = trim( $raw, "/ \t\n\r\0\x0B" );
    return preg_match( '/^[a-zA-Z0-9_-]{2,32}$/', $raw ) ? $raw : '';
}

/**
 * Busca dados públicos do convite Discord (v10) com total de membros e online.
 * Mantém cache de 10 min e cópia reserva de 24h caso o Discord limite o IP do servidor.
 *
 * @return array<string, mixed>|null
 */
function cds_discord_fetch_invite( string $raw_code ): ?array {
    $code = cds_discord_clean_invite_code( $raw_code );
    if ( $code === '' ) {
        return null;
    }

    $cache_key  = 'cds_discord_inv_v2_' . md5( $code );
    $backup_key = 'cds_discord_inv_bak_' . md5( $code );

    $cached = get_transient( $cache_key );
    if ( is_array( $cached ) && ! empty( $cached['approximate_member_count'] ) ) {
        return $cached;
    }

    $url      = 'https://discord.com/api/v10/invites/' . rawurlencode( $code ) . '?with_counts=true&with_expiration=true';
    $response = wp_safe_remote_get( $url, [
        'timeout' => 8,
        'headers' => [
            'Accept'     => 'application/json',
            'User-Agent' => 'CidadeDosSims/' . ( defined( 'CDS_VERSION' ) ? CDS_VERSION : '5.6.4' ) . ' (+https://www.cidadedossims.com.br)',
        ],
    ] );

    if ( ! is_wp_error( $response ) && (int) wp_remote_retrieve_response_code( $response ) === 200 ) {
        $body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        if ( is_array( $body ) && empty( $body['code'] ) && ( isset( $body['approximate_member_count'] ) || isset( $body['guild'] ) ) ) {
            set_transient( $cache_key, $body, 10 * MINUTE_IN_SECONDS );
            set_transient( $backup_key, $body, DAY_IN_SECONDS );
            return $body;
        }
    }

    $backup = get_transient( $backup_key );
    return is_array( $backup ) ? $backup : null;
}

/**
 * Proxy server-side para a API de invite do Discord (v10, cache 10 min + reserva 24h).
 */
add_action( 'rest_api_init', static function () {
    register_rest_route( 'cds/v1', '/discord-invite', [
        'methods'             => 'GET',
        'callback'            => static function ( WP_REST_Request $req ) {
            $code = cds_discord_clean_invite_code( (string) $req->get_param( 'code' ) );
            if ( $code === '' ) {
                return rest_ensure_response( [ 'error' => true ] );
            }
            $cache_key = 'cds_discord_inv_v2_' . md5( $code );
            if ( false === get_transient( $cache_key ) && class_exists( '\\CidadeDoSims\\Theme\\Security\\Hardening' ) && ! \CidadeDoSims\Theme\Security\Hardening::rate_limit( 'discord_invite', 15, 60 ) ) {
                return new WP_Error( 'cds_rate_limited', __( 'Muitas requisições.', 'cidadedosims' ), [ 'status' => 429 ] );
            }
            $data = cds_discord_fetch_invite( $code );
            return rest_ensure_response( is_array( $data ) ? $data : [ 'error' => true ] );
        },
        'permission_callback' => '__return_true',
        'args'                => [
            'code' => [
                'required'          => true,
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => static function ( $v ) {
                    return cds_discord_clean_invite_code( (string) $v ) !== '';
                },
            ],
        ],
    ] );
} );
