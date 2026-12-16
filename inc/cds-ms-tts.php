<?php
/**
 * CDS Microsoft TTS — vozes neurais da Microsoft (Francisca, Antonio, Thalita)
 * em TODOS os navegadores, pela API OFICIAL do Azure AI Speech.
 *
 * Plano F0 (grátis, permanente): 500 mil caracteres por mês. Como cada post é
 * sintetizado UMA vez e guardado em uploads/cds-tts/{post}/, a cota rende
 * centenas de artigos por mês; leitores repetidos não gastam nada.
 *
 * - Post dividido em partes (a 1ª curta: o play começa em ~2s).
 * - Ao publicar/atualizar, WP-Cron pré-gera todas as partes.
 * - Endpoint: GET /wp-json/cds/v1/ms-tts?post=ID&part=N → { url, part, total, chars }.
 *   Só sintetiza texto de posts publicados (nunca texto livre): ninguém usa sua
 *   cota pelo seu site.
 * - Docs: https://learn.microsoft.com/azure/ai-services/speech-service/rest-text-to-speech
 *
 * @package CidadeDosims
 * @since   5.1.9
 */

defined( 'ABSPATH' ) || exit;

final class CDS_MS_TTS {

    private const FIRST = 600;   // 1ª parte curta: áudio começa rápido
    private const PART  = 1800;  // demais partes (~2 min de áudio cada)

    public const VOICES = [
        'FranciscaNeural'           => 'Francisca (feminina)',
        'AntonioNeural'             => 'Antonio (masculina)',
        'ThalitaMultilingualNeural' => 'Thalita (feminina, multilíngue)',
    ];

    public static function boot(): void {
        if ( defined( 'CDSOV_VERSION' ) ) {
            // v5.4.1: CDSOV v2 assume o sistema de voz completo; evita WP-Cron legado disparando HTTP 401.
            return;
        }
        add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
        add_action( 'rest_api_init', [ __CLASS__, 'test_route' ] );
        add_action( 'transition_post_status', [ __CLASS__, 'schedule_warm' ], 10, 3 );
        add_action( 'post_updated', [ __CLASS__, 'schedule_warm_on_update' ], 10, 1 );
        add_action( 'cds_ms_tts_warm', [ __CLASS__, 'warm' ] );
        add_action( 'before_delete_post', [ __CLASS__, 'purge' ] );
    }

    public static function enabled(): bool {
        return get_theme_mod( 'cds_tts_engine', 'microsoft' ) === 'microsoft' && get_theme_mod( 'cds_tts_enabled', true )
            && self::key() !== '' && ! cds_tts_uses_atlasvoice();
    }

    public static function voice(): string {
        $v = get_theme_mod( 'cds_tts_edge_voice', 'FranciscaNeural' ); // chave antiga mantida: não perde a escolha salva
        return isset( self::VOICES[ $v ] ) ? $v : 'FranciscaNeural';
    }

    /* ─── Texto e partes ─────────────────────────────────────── */

    private static function post_text( WP_Post $post ): string {
        $text  = self::clean_html( apply_filters( 'the_content', $post->post_content ) );
        $intro = function_exists( 'cds_ouvir_intro' ) ? cds_ouvir_intro( $post ) : wp_strip_all_tags( get_the_title( $post ) );
        return trim( $intro . ( preg_match( '/[.!?…]$/u', $intro ) ? ' ' : '. ' ) . $text );
    }

    /**
     * HTML → texto falável: tira anúncios, loja Reserva Ink, embeds, código,
     * sumário e share; parágrafos/títulos/itens viram pausa. Público: também
     * limpa o texto entregue a plugins de TTS (AtlasVoice).
     */
    public static function clean_html( string $content ): string {
        $content = preg_replace( '#<(script|style|figcaption|iframe|noscript|pre|code)[^>]*>.*?</\1>#is', ' ', $content );
        // Mesmo filtro do tts-reader.js: anúncios, loja Reserva Ink e embeds não são lidos.
        if ( class_exists( 'DOMDocument' ) && $content !== '' ) {
            $dom = new DOMDocument();
            $prev = libxml_use_internal_errors( true );
            $dom->loadHTML( '<?xml encoding="utf-8"?><div id="cds-root">' . $content . '</div>' );
            libxml_clear_errors();
            libxml_use_internal_errors( $prev );
            $xp = new DOMXPath( $dom );
            $q  = [];
            foreach ( [ 'cds-ad-slot', 'cds-ink-shop', 'cds-ouvir', 'wp-block-embed', 'cds-tts-trigger', 'cds-toc-wrap', 'cds-share' ] as $cls ) {
                $q[] = "//*[contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')]";
            }
            foreach ( iterator_to_array( $xp->query( implode( ' | ', $q ) ) ) as $n ) {
                $n->parentNode->removeChild( $n );
            }
            $root = $dom->getElementById( 'cds-root' );
            if ( $root ) {
                $content = '';
                foreach ( $root->childNodes as $child ) $content .= $dom->saveHTML( $child ) . ' ';
            }
        }
        // Blocos viram pausa: evita "fim do parágrafoInício do outro".
        $content = preg_replace( '#</(p|h[1-6]|li|div|blockquote)>#i', '. ', $content );
        $text    = wp_strip_all_tags( strip_shortcodes( $content ) );
        $text    = preg_replace( '/([.!?…:;])(\s*\.)+/u', '$1', $text );
        $text    = preg_replace( '/^(\s*\.)+/u', '', $text );
        $text    = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        return preg_replace( '/\s+/u', ' ', trim( $text ) );
    }

    /** Partes por frase; a 1ª é curta. Resultado cacheado por versão do post. */
    public static function parts( WP_Post $post ): array {
        $key    = 'cds_ms_parts_' . $post->ID;
        $cached = get_transient( $key );
        if ( is_array( $cached ) && ( $cached['mod'] ?? '' ) === $post->post_modified_gmt . '|t2' ) { // t2 = 5.1.21: título + linha fina
            return $cached['parts'];
        }
        $sentences = preg_split( '/(?<=[.!?…:;])\s+/u', self::post_text( $post ), -1, PREG_SPLIT_NO_EMPTY );
        $parts = [];
        $buf   = '';
        foreach ( $sentences as $s ) {
            // Frase gigante (lista sem pontuação): corta por vírgula/espaço.
            while ( mb_strlen( $s ) > self::PART ) {
                $cut = mb_strrpos( mb_substr( $s, 0, self::PART ), ' ' ) ?: self::PART;
                $chunk = mb_substr( $s, 0, $cut );
                $s     = ltrim( mb_substr( $s, $cut ) );
                if ( $buf !== '' ) { $parts[] = $buf; $buf = ''; }
                $parts[] = $chunk;
            }
            $limit = empty( $parts ) ? self::FIRST : self::PART;
            if ( $buf !== '' && mb_strlen( $buf ) + 1 + mb_strlen( $s ) > $limit ) {
                $parts[] = $buf;
                $buf = '';
            }
            $buf = $buf === '' ? $s : $buf . ' ' . $s;
        }
        if ( $buf !== '' ) $parts[] = $buf;
        set_transient( $key, [ 'mod' => $post->post_modified_gmt . '|t2', 'parts' => $parts ], DAY_IN_SECONDS );
        return $parts;
    }

    private static function signature( WP_Post $post, array $parts ): string {
        return substr( md5( 'azure|' . self::voice() . '|' . md5( implode( "\n", $parts ) ) ), 0, 12 );
    }

    private static function dir( int $post_id ): array {
        $up = wp_upload_dir();
        return [
            'path' => trailingslashit( $up['basedir'] ) . 'cds-tts/' . $post_id . '/',
            'url'  => trailingslashit( $up['baseurl'] ) . 'cds-tts/' . $post_id . '/',
        ];
    }

    /**
     * Garante o MP3 da parte N. Retorna URL, 'pending' (outra requisição
     * gerando) ou WP_Error.
     */
    public static function ensure_part( WP_Post $post, int $n ) {
        $parts = self::parts( $post );
        if ( ! isset( $parts[ $n ] ) ) {
            return new WP_Error( 'cds_ms_part', 'Parte inexistente.', [ 'status' => 404 ] );
        }
        $sig  = self::signature( $post, $parts );
        $d    = self::dir( $post->ID );
        $file = "{$sig}-{$n}.mp3";
        if ( is_readable( $d['path'] . $file ) && filesize( $d['path'] . $file ) > 0 ) {
            return $d['url'] . $file;
        }

        $lock = "cds_ms_lock_{$post->ID}_{$n}";
        if ( get_transient( $lock ) ) {
            return 'pending';
        }
        set_transient( $lock, 1, 90 );

        if ( function_exists( 'set_time_limit' ) ) @set_time_limit( 90 );
        $audio = self::synthesize( $parts[ $n ], self::voice() );
        delete_transient( $lock );
        if ( is_wp_error( $audio ) ) {
            return $audio;
        }

        if ( ! wp_mkdir_p( $d['path'] ) ) {
            return new WP_Error( 'cds_ms_fs', 'Pasta de uploads sem permissão de escrita.', [ 'status' => 500 ] );
        }
        // Versão antiga do post (outra assinatura) sai do disco.
        foreach ( (array) glob( $d['path'] . '*.mp3' ) as $old ) {
            if ( strpos( basename( $old ), $sig . '-' ) !== 0 ) @unlink( $old );
        }
        $tmp = $d['path'] . $file . '.' . wp_generate_password( 6, false ) . '.tmp';
        if ( false === file_put_contents( $tmp, $audio ) || ! @rename( $tmp, $d['path'] . $file ) ) {
            @unlink( $tmp );
            return new WP_Error( 'cds_ms_fs', 'Falha ao gravar o áudio.', [ 'status' => 500 ] );
        }
        return $d['url'] . $file;
    }

    /* ─── REST ───────────────────────────────────────────────── */

    public static function routes(): void {
        register_rest_route( 'cds/v1', '/ms-tts', [
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => [ __CLASS__, 'rest' ],
            'args'                => [
                'post' => [ 'required' => true, 'sanitize_callback' => 'absint' ],
                'part' => [ 'default' => 0, 'sanitize_callback' => 'absint' ],
            ],
        ] );
    }

    public static function rest( WP_REST_Request $req ) {
        $post = get_post( (int) $req['post'] );
        if ( ! $post || $post->post_status !== 'publish' || ! empty( $post->post_password ) ) {
            return new WP_Error( 'cds_ms_post', 'Post indisponível.', [ 'status' => 404 ] );
        }
        $n     = (int) $req['part'];
        $total = count( self::parts( $post ) );
        if ( ! $total ) {
            return new WP_Error( 'cds_ms_empty', 'Post sem texto.', [ 'status' => 404 ] );
        }
        $r = self::ensure_part( $post, $n );
        if ( is_wp_error( $r ) ) return $r;
        $res = rest_ensure_response( [
            'part'    => $n,
            'total'   => $total,
            'pending' => $r === 'pending',
            'url'     => $r === 'pending' ? null : $r,
            'voice'   => self::voice(),
            'chars'   => array_map( 'mb_strlen', self::parts( $post ) ),
        ] );
        $res->header( 'Cache-Control', $r === 'pending' ? 'no-store' : 'public, max-age=300' );
        return $res;
    }

    /* ─── Pré-geração (WP-Cron) ──────────────────────────────── */

    public static function schedule_warm( $new, $old, $post ): void {
        if ( $new === 'publish' && $post instanceof WP_Post && $post->post_type === 'post' ) {
            self::queue( $post->ID );
        }
    }

    public static function schedule_warm_on_update( $post_id ): void {
        $post = get_post( $post_id );
        if ( $post && $post->post_status === 'publish' && $post->post_type === 'post' ) {
            self::queue( (int) $post_id );
        }
    }

    private static function queue( int $post_id ): void {
        if ( ! self::enabled() || wp_next_scheduled( 'cds_ms_tts_warm', [ $post_id ] ) ) return;
        wp_schedule_single_event( time() + 20, 'cds_ms_tts_warm', [ $post_id ] );
    }

    public static function warm( $post_id ): void {
        $post = get_post( (int) $post_id );
        if ( ! $post || $post->post_status !== 'publish' ) return;
        delete_transient( 'cds_ms_parts_' . $post->ID );
        $total = count( self::parts( $post ) );
        for ( $i = 0; $i < $total; $i++ ) {
            $r = self::ensure_part( $post, $i );
            if ( is_wp_error( $r ) ) {
                error_log( 'CDS MS TTS warm #' . $post->ID . ': ' . $r->get_error_message() );
                return;
            }
        }
    }

    public static function purge( $post_id ): void {
        $d = self::dir( (int) $post_id );
        foreach ( (array) glob( $d['path'] . '*' ) as $f ) @unlink( $f );
        @rmdir( $d['path'] );
    }

    /* ─── Azure AI Speech (REST oficial) ─────────────────────── */

    private static ?array $override = null;   // usado pelo botão de teste do Personalizador

    private static function key(): string {
        if ( self::$override ) return self::$override['key'];
        return trim( (string) get_theme_mod( 'cds_tts_azure_key', '' ) );
    }

    private static function region(): string {
        $raw = self::$override ? self::$override['region'] : (string) get_theme_mod( 'cds_tts_azure_region', 'brazilsouth' );
        $r   = strtolower( preg_replace( '/[^a-z0-9]/i', '', $raw ) );
        return $r !== '' ? $r : 'brazilsouth';
    }

    /* ─── Botão "Testar voz agora" (Personalizador) ──────────── */

    public static function test_route(): void {
        register_rest_route( 'cds/v1', '/ms-tts-test', [
            'methods'             => 'POST',
            'permission_callback' => static fn() => current_user_can( 'edit_theme_options' ),
            'callback'            => [ __CLASS__, 'test' ],
        ] );
    }

    /** Sintetiza uma frase curta com os valores da tela (mesmo sem publicar). */
    public static function test( WP_REST_Request $req ) {
        $voice = (string) $req->get_param( 'voice' );
        if ( ! isset( self::VOICES[ $voice ] ) ) $voice = 'FranciscaNeural';
        self::$override = [
            'key'    => trim( sanitize_text_field( (string) $req->get_param( 'key' ) ) ),
            'region' => sanitize_text_field( (string) $req->get_param( 'region' ) ),
        ];
        $name  = strtok( self::VOICES[ $voice ], ' ' );
        $text  = "Olá, Simmers! Aqui é a voz {$name}, da Microsoft, lendo as notícias do Cidade dos Sims. Se você está me ouvindo, está tudo funcionando.";
        $t0    = microtime( true );
        $audio = self::synthesize( $text, $voice );
        $ms    = (int) round( ( microtime( true ) - $t0 ) * 1000 );
        $region = self::region();
        self::$override = null;
        if ( is_wp_error( $audio ) ) {
            return new WP_Error( $audio->get_error_code(), $audio->get_error_message(), [ 'status' => 400 ] );
        }
        return rest_ensure_response( [
            'ok'     => true,
            'audio'  => base64_encode( $audio ),
            'ms'     => $ms,
            'region' => $region,
            'voice'  => $voice,
            'kb'     => round( strlen( $audio ) / 1024, 1 ),
        ] );
    }

    /** Texto → MP3 (binário) ou WP_Error com a causa legível. */
    public static function synthesize( string $text, string $voice ) {
        if ( self::key() === '' ) {
            return new WP_Error( 'cds_ms_key', 'Chave do Azure Speech não configurada (Personalizar → Conteúdo do post).', [ 'status' => 503 ] );
        }
        $clean = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $text );
        $ssml  = '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="pt-BR">'
               . '<voice name="pt-BR-' . $voice . '">'
               . htmlspecialchars( $clean, ENT_XML1 | ENT_QUOTES, 'UTF-8' )
               . '</voice></speak>';

        $res = wp_remote_post( 'https://' . self::region() . '.tts.speech.microsoft.com/cognitiveservices/v1', [
            'timeout' => 45,
            'headers' => [
                'Ocp-Apim-Subscription-Key' => self::key(),
                'Content-Type'              => 'application/ssml+xml',
                'X-Microsoft-OutputFormat'  => 'audio-24khz-48kbitrate-mono-mp3',
                'User-Agent'                => 'CidadeDosSims-TTS',
            ],
            'body'    => $ssml,
        ] );
        if ( is_wp_error( $res ) ) {
            return new WP_Error( 'cds_ms_conn', 'Sem conexão com o Azure: ' . $res->get_error_message(), [ 'status' => 502 ] );
        }
        $code = (int) wp_remote_retrieve_response_code( $res );
        $body = (string) wp_remote_retrieve_body( $res );
        if ( $code === 200 && $body !== '' ) {
            return $body;
        }
        $why = [
            400 => 'SSML inválido ou voz inexistente nessa região.',
            401 => 'Chave inválida ou de outra região (confira a região do recurso no portal do Azure).',
            403 => 'Acesso negado pelo Azure (chave/região).',
            429 => 'Limite do plano gratuito atingido (cota mensal ou muitas requisições seguidas).',
        ][ $code ] ?? 'Erro do Azure.';
        return new WP_Error( 'cds_ms_http', "Azure HTTP {$code}: {$why}", [ 'status' => 502 ] );
    }
}

CDS_MS_TTS::boot();
