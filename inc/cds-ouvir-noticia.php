<?php
/**
 * Plugin Name:       Ouvir Notícia (Cidade dos Sims)
 * Plugin URI:        https://www.cidadedossims.com.br/
 * Description:       Sistema de voz editorial v2.1.0 com funcionamento 100% automático, auto-reparo de chaves antigas, pré-geração via WP-Cron, circuit breaker por credencial, failover automático entre vozes do navegador, player unificado com linha do tempo, normalização jornalística PT-BR e suporte a Azure Speech F0, Google Cloud Chirp 3 HD, OpenAI/Kokoro/Piper e voz do aparelho (zero chave).
 * Version:           2.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Elvis Couto Laurenço
 * License:           GPL-2.0-or-later
 * Text Domain:       cds-ouvir
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'CDSOV_VERSION' ) ) {
	return;
}

define( 'CDSOV_VERSION', '2.1.0' );

final class CDSOV {

	const OPT   = 'cdsov_settings';
	const FIRST = 480;   // 1ª parte curta: TTFB rápido (~1s)
	const PART  = 1550;  // demais partes (~1,4 min cada)

	const PROVIDERS = [
		'auto'   => 'Automático (melhor voz funcionando agora)',
		'azure'  => 'Microsoft Azure Speech — Plano F0 (500k chars/mês grátis)',
		'google' => 'Google Cloud TTS — Chirp 3 HD / Neural2 (1M chars/mês grátis)',
		'custom' => 'OpenAI / Self-Hosted (Kokoro-82M / Piper / API compatível)',
		'device' => 'Voz do aparelho (100% grátis, sem chave, início imediato)',
	];

	const GOOGLE_VOICES = [
		'pt-BR-Chirp3-HD-Aoede'  => 'Aoede — Chirp 3 HD (feminina, natural)',
		'pt-BR-Chirp3-HD-Kore'   => 'Kore — Chirp 3 HD (feminina, jornalística)',
		'pt-BR-Chirp3-HD-Leda'   => 'Leda — Chirp 3 HD (feminina, leve)',
		'pt-BR-Chirp3-HD-Zephyr' => 'Zephyr — Chirp 3 HD (feminina, expressiva)',
		'pt-BR-Chirp3-HD-Charon' => 'Charon — Chirp 3 HD (masculina, natural)',
		'pt-BR-Chirp3-HD-Puck'   => 'Puck — Chirp 3 HD (masculina, dinâmica)',
		'pt-BR-Chirp3-HD-Orus'   => 'Orus — Chirp 3 HD (masculina, firme)',
		'pt-BR-Chirp3-HD-Fenrir' => 'Fenrir — Chirp 3 HD (masculina, grave)',
		'pt-BR-Neural2-A'        => 'Neural2 A (feminina, clássica)',
		'pt-BR-Neural2-B'        => 'Neural2 B (masculina, clássica)',
		'pt-BR-Neural2-C'        => 'Neural2 C (feminina, clara)',
	];

	const VOICES = [
		'FranciscaNeural'              => 'Francisca (feminina, natural)',
		'AntonioNeural'                => 'Antonio (masculina, natural)',
		'ThalitaMultilingualNeural'    => 'Thalita Multilíngue (feminina, ótima p/ games)',
		'MacerioMultilingualNeural'    => 'Macerio Multilíngue (masculina, ótima p/ games)',
		'Thalita:DragonHDLatestNeural' => 'Thalita DragonHD (feminina, HD)',
		'Macerio:DragonHDLatestNeural' => 'Macerio DragonHD (masculina, HD)',
		'GiovannaNeural'               => 'Giovanna (feminina, jovem)',
		'FabioNeural'                  => 'Fabio (masculina, editorial)',
		'BrendaNeural'                 => 'Brenda (feminina, suave)',
		'DonatoNeural'                 => 'Donato (masculina, clara)',
		'HumbertoNeural'               => 'Humberto (masculina, grave)',
		'LeticiaNeural'                => 'Leticia (feminina, leve)',
		'LeilaNeural'                  => 'Leila (feminina, firme)',
		'ManuelaNeural'                => 'Manuela (feminina, expressiva)',
		'NicolauNeural'                => 'Nicolau (masculina, neutra)',
		'JulioNeural'                  => 'Julio (masculina, dinâmica)',
		'ValerioNeural'                => 'Valerio (masculina, calma)',
		'YaraNeural'                   => 'Yara (feminina, jornalística)',
	];

	const QUALITIES = [
		'96k' => [ 'audio-24khz-96kbitrate-mono-mp3', 'Alta fidelidade (96 kbps, recomendada)', 12000 ],
		'48k' => [ 'audio-24khz-48kbitrate-mono-mp3', 'Econômica (48 kbps, arquivos menores)', 6000 ],
	];

	const SKIP_CLASSES = [ 'cdsov', 'cds-ad-slot', 'cds-ink-shop', 'cds-ouvir', 'wp-block-embed', 'cds-tts-trigger', 'cds-toc-wrap', 'cds-share', 'cds-share-bar', 'cds-cat-nav', 'cds-achadinhos-native', 'cds-tw2', 'cds-discord-card', 'cds-discord-widget', 'cds-agenda-slot', 'cds-author-box', 'cds-article-tags', 'sharedaddy', 'jp-relatedposts', 'yarpp-related', 'adsbygoogle' ];
	const BLOCK_TAGS = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'li', 'blockquote', 'td', 'th', 'dt', 'dd' ];
	const SKIP_TAGS  = [ 'nav', 'aside', 'footer', 'form', 'figure', 'figcaption', 'script', 'style', 'button', 'time', 'noscript', 'svg', 'iframe', 'select', 'textarea', 'pre', 'code' ];
	const CONTENT_CLASSES = [ 'cds-single-content', 'entry-content', 'post-content', 'single-content', 'td-post-content', 'elementor-widget-theme-post-content' ];
	const LEAD_RX = '/subtitle|subtitulo|excerpt|lead|linha-fina|standfirst|deck|resumo/i';
	const META_RX = '/(^|[\s_-])(meta|byline|author|avatar|date|share|sharing|social|breadcrumbs?|tags?|categor(y|ies)|views|reading|comments?|related|newsletter|ads?|advert|sponsor|toc)([\s_-]|$)/i';

	private static $done           = false;
	private static $building       = false;
	private static $override       = null;
	private static $theme_tts_memo = null;

	public static function boot(): void {
		add_filter( 'the_content', [ __CLASS__, 'filter_content' ], 20 );
		add_action( 'wp_head', [ __CLASS__, 'head' ], 99 );
		add_action( 'wp_footer', [ __CLASS__, 'footer' ], 5 );
		add_action( 'rest_api_init', [ __CLASS__, 'routes' ] );
		add_action( 'save_post', [ __CLASS__, 'flush_post' ] );
		add_action( 'transition_post_status', [ __CLASS__, 'schedule_warm_status' ], 10, 3 );
		add_action( 'cdsov_warm_post', [ __CLASS__, 'warm_post' ] );
		add_action( 'before_delete_post', [ __CLASS__, 'purge_post_files' ] );
		add_action( 'template_redirect', [ __CLASS__, 'buffer' ], 0 );
		if ( is_admin() ) {
			add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ] );
			add_action( 'admin_init', [ __CLASS__, 'admin_init' ] );
			add_action( 'admin_notices', [ __CLASS__, 'admin_notice' ] );
			add_action( 'wp_ajax_cdsov_test', [ __CLASS__, 'ajax_test' ] );
			add_action( 'wp_ajax_cdsov_purge', [ __CLASS__, 'ajax_purge' ] );
			add_action( 'wp_ajax_cdsov_clear_legacy', [ __CLASS__, 'ajax_clear_legacy' ] );
			add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [ __CLASS__, 'action_links' ] );
		}
	}

	/* ─── Circuit Breaker & Auto-Reparo (evita loop de HTTP 401/403/429) ── */

	public static function cb_key( string $eng ): string {
		return 'cdsov_cb_' . preg_replace( '/[^a-z]/', '', strtolower( $eng ) );
	}

	private static function cred_sig( string $eng ): string {
		if ( $eng === 'azure' )  return substr( md5( self::key() . '|' . self::region() ), 0, 12 );
		if ( $eng === 'google' ) return substr( md5( self::google_key() ), 0, 12 );
		if ( $eng === 'custom' ) return substr( md5( self::custom_url() . '|' . self::custom_key() ), 0, 12 );
		return '';
	}

	/** Limpa cache de página (LiteSpeed/WP) com proteção anti-tempestade para atualizar data-ms no HTML. */
	public static function purge_page_cache( bool $force = false ): void {
		if ( ! $force && get_transient( 'cdsov_cache_purged' ) ) {
			return;
		}
		set_transient( 'cdsov_cache_purged', 1, 600 );
		do_action( 'litespeed_purge_all' );
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
	}

	public static function cb_trip( string $eng, string $reason, int $ttl = 900 ): void {
		set_transient( self::cb_key( $eng ), [
			'reason' => sanitize_text_field( $reason ),
			'until'  => time() + $ttl,
			'sig'    => self::cred_sig( $eng ),
		], $ttl );
		self::purge_page_cache( false );
	}

	public static function cb_status( string $eng ): ?array {
		if ( self::$override ) return null;
		$v = get_transient( self::cb_key( $eng ) );
		if ( ! is_array( $v ) ) return null;
		if ( ! empty( $v['sig'] ) && $v['sig'] !== self::cred_sig( $eng ) ) {
			delete_transient( self::cb_key( $eng ) );
			return null;
		}
		return $v;
	}

	public static function cb_clear( string $eng ): void {
		delete_transient( self::cb_key( $eng ) );
	}

	public static function cb_clear_all(): void {
		foreach ( [ 'azure', 'google', 'custom' ] as $eng ) {
			delete_transient( self::cb_key( $eng ) );
		}
	}

	public static function reset_legacy_cache(): void {
		self::$theme_tts_memo = null;
		delete_transient( 'cdsov_theme_tts' );
	}

	/**
	 * Auto-reparo definitivo de chave Azure legada inválida:
	 * desativa herança legada, opcionalmente limpa theme_mods_* e atualiza o cache do site.
	 */
	public static function quarantine_legacy_key( bool $wipe_theme_mods = false ): int {
		$cleared = 0;
		if ( $wipe_theme_mods ) {
			global $wpdb;
			if ( is_object( $wpdb ) ) {
				$rows = $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'theme_mods_' ) . '%' ) );
				foreach ( (array) $rows as $row ) {
					$m = maybe_unserialize( $row->option_value );
					if ( is_array( $m ) && isset( $m['cds_tts_azure_key'] ) && $m['cds_tts_azure_key'] !== '' ) {
						$m['cds_tts_azure_key'] = '';
						update_option( $row->option_name, $m );
						$cleared++;
					}
				}
			}
		}
		$o = get_option( self::OPT, [] );
		$o = is_array( $o ) ? $o : [];
		if ( ! isset( $o['enabled'] ) ) $o['enabled'] = '1';
		if ( ! isset( $o['provider'] ) ) $o['provider'] = 'auto';
		$o['ignore_legacy'] = '1';
		update_option( self::OPT, $o );
		self::reset_legacy_cache();
		self::cb_clear( 'azure' );
		self::purge_page_cache( true );
		return $cleared;
	}

	/**
	 * Executado automaticamente na atualização/ativação do tema (sem nenhum clique manual):
	 * garante o player ativo e testa uma única vez chaves legadas herdadas de temas antigos.
	 * Se a chave antiga retornar HTTP 401/403/404, ela é removida automaticamente.
	 */
	public static function auto_heal_on_upgrade(): void {
		self::reset_legacy_cache();
		$o = get_option( self::OPT, null );
		if ( ! is_array( $o ) ) {
			update_option( self::OPT, [
				'enabled'  => '1',
				'provider' => 'auto',
			] );
		}
		[ $ak, $asrc ] = self::azure_key_info();
		if ( $ak !== '' && strpos( $asrc, 'legacy:' ) === 0 ) {
			$res = wp_remote_post( 'https://' . self::region() . '.tts.speech.microsoft.com/cognitiveservices/v1', [
				'timeout' => 8,
				'headers' => [
					'Ocp-Apim-Subscription-Key' => $ak,
					'Content-Type'              => 'application/ssml+xml',
					'X-Microsoft-OutputFormat'  => 'audio-24khz-48kbitrate-mono-mp3',
					'User-Agent'                => 'CDS-Ouvir-Noticia',
				],
				'body'    => self::build_ssml( 'Oi.', 'FranciscaNeural' ),
			] );
			if ( ! is_wp_error( $res ) ) {
				$code = (int) wp_remote_retrieve_response_code( $res );
				if ( in_array( $code, [ 401, 403, 404 ], true ) ) {
					self::quarantine_legacy_key( true );
					set_transient( 'cdsov_auto_healed', "Chave Azure antiga inválida (HTTP {$code}) removida automaticamente. O sistema de voz já está funcionando sem erros.", DAY_IN_SECONDS );
				}
			}
		}
	}

	/* ─── Configurações & Descoberta Segura de Credenciais ─────────── */

	public static function opt( string $k, string $d = '' ): string {
		$o = get_option( self::OPT, [] );
		return ( is_array( $o ) && isset( $o[ $k ] ) && $o[ $k ] !== '' ) ? (string) $o[ $k ] : $d;
	}

	public static function ignore_legacy(): bool {
		if ( self::$override && array_key_exists( 'ignore_legacy', self::$override ) ) {
			return ! empty( self::$override['ignore_legacy'] );
		}
		return self::opt( 'ignore_legacy', '0' ) === '1';
	}

	/**
	 * Procura chave/região/voz salvas no Personalizador de temas antigos.
	 */
	public static function theme_tts(): array {
		if ( self::$theme_tts_memo !== null ) return self::$theme_tts_memo;
		$c = get_transient( 'cdsov_theme_tts' );
		if ( is_array( $c ) ) return self::$theme_tts_memo = $c;

		global $wpdb;
		$cands  = [];
		$active = (string) get_option( 'stylesheet' );
		$cur    = get_option( 'theme_mods_' . $active );
		if ( is_array( $cur ) ) $cands[ $active ] = $cur;
		$rows = ! is_object( $wpdb ) ? [] : $wpdb->get_results( $wpdb->prepare( "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'theme_mods_' ) . '%' ) );
		foreach ( (array) $rows as $row ) {
			$slug = substr( $row->option_name, 11 );
			$m    = maybe_unserialize( $row->option_value );
			if ( is_array( $m ) && ! isset( $cands[ $slug ] ) ) $cands[ $slug ] = $m;
		}
		$found = [];
		foreach ( $cands as $slug => $m ) {
			if ( ! empty( $m['cds_tts_azure_key'] ) ) {
				$found = [
					'key'    => trim( (string) $m['cds_tts_azure_key'] ),
					'region' => (string) ( $m['cds_tts_azure_region'] ?? '' ),
					'voice'  => (string) ( $m['cds_tts_edge_voice'] ?? '' ),
					'from'   => (string) $slug,
				];
				break;
			}
		}
		set_transient( 'cdsov_theme_tts', $found, $found ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return self::$theme_tts_memo = $found;
	}

	public static function provider(): string {
		if ( self::$override && ! empty( self::$override['provider'] ) && isset( self::PROVIDERS[ self::$override['provider'] ] ) ) {
			return self::$override['provider'];
		}
		$p = self::opt( 'provider', 'auto' );
		return isset( self::PROVIDERS[ $p ] ) ? $p : 'auto';
	}

	public static function google_key(): string {
		if ( self::$override && array_key_exists( 'google_key', self::$override ) ) {
			return trim( (string) self::$override['google_key'] );
		}
		$k = self::opt( 'google_key' );
		if ( $k !== '' ) return trim( $k );
		if ( defined( 'CDS_GOOGLE_TTS_KEY' ) && is_string( CDS_GOOGLE_TTS_KEY ) && trim( CDS_GOOGLE_TTS_KEY ) !== '' ) {
			return trim( CDS_GOOGLE_TTS_KEY );
		}
		return '';
	}

	public static function google_voice(): string {
		if ( self::$override && ! empty( self::$override['google_voice'] ) && isset( self::GOOGLE_VOICES[ self::$override['google_voice'] ] ) ) {
			return self::$override['google_voice'];
		}
		$v = self::opt( 'google_voice', 'pt-BR-Chirp3-HD-Aoede' );
		return isset( self::GOOGLE_VOICES[ $v ] ) ? $v : 'pt-BR-Chirp3-HD-Aoede';
	}

	public static function custom_url(): string {
		if ( self::$override && array_key_exists( 'custom_url', self::$override ) ) {
			return trim( (string) self::$override['custom_url'] );
		}
		return trim( self::opt( 'custom_url' ) );
	}

	public static function custom_key(): string {
		if ( self::$override && array_key_exists( 'custom_key', self::$override ) ) {
			return trim( (string) self::$override['custom_key'] );
		}
		return trim( self::opt( 'custom_key' ) );
	}

	public static function custom_model(): string {
		if ( self::$override && ! empty( self::$override['custom_model'] ) ) {
			return trim( (string) self::$override['custom_model'] );
		}
		return trim( self::opt( 'custom_model', 'kokoro' ) ) ?: 'kokoro';
	}

	public static function custom_voice(): string {
		if ( self::$override && ! empty( self::$override['custom_voice'] ) ) {
			return trim( (string) self::$override['custom_voice'] );
		}
		return trim( self::opt( 'custom_voice', 'pf_dora' ) ) ?: 'pf_dora';
	}

	/** Retorna [key, source] para transparência total no diagnóstico. */
	public static function azure_key_info(): array {
		if ( self::$override && array_key_exists( 'key', self::$override ) ) {
			$k = trim( (string) self::$override['key'] );
			return [ $k, $k !== '' ? 'test' : 'none' ];
		}
		$k = trim( self::opt( 'key' ) );
		if ( $k !== '' ) return [ $k, 'panel' ];
		if ( defined( 'CDS_AZURE_SPEECH_KEY' ) && is_string( CDS_AZURE_SPEECH_KEY ) && trim( CDS_AZURE_SPEECH_KEY ) !== '' ) {
			return [ trim( CDS_AZURE_SPEECH_KEY ), 'wp-config' ];
		}
		if ( ! self::ignore_legacy() ) {
			$t = self::theme_tts();
			if ( ! empty( $t['key'] ) ) {
				return [ trim( (string) $t['key'] ), 'legacy:' . (string) ( $t['from'] ?? 'tema' ) ];
			}
		}
		return [ '', 'none' ];
	}

	public static function key(): string {
		return self::azure_key_info()[0];
	}

	public static function region(): string {
		if ( self::$override && ! empty( self::$override['region'] ) ) {
			$r = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) self::$override['region'] ) );
			if ( $r !== '' ) return $r;
		}
		// v2.0.0: sempre respeita a região salva no painel antes de olhar tema antigo
		$saved_r = preg_replace( '/[^a-z0-9]/', '', strtolower( self::opt( 'region' ) ) );
		if ( $saved_r !== '' ) return $saved_r;
		if ( defined( 'CDS_AZURE_SPEECH_REGION' ) && is_string( CDS_AZURE_SPEECH_REGION ) && trim( CDS_AZURE_SPEECH_REGION ) !== '' ) {
			$r = preg_replace( '/[^a-z0-9]/', '', strtolower( CDS_AZURE_SPEECH_REGION ) );
			if ( $r !== '' ) return $r;
		}
		if ( ! self::ignore_legacy() ) {
			$t = self::theme_tts();
			$r = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $t['region'] ?? '' ) ) );
			if ( $r !== '' ) return $r;
		}
		return 'brazilsouth';
	}

	public static function voice(): string {
		if ( self::$override && ! empty( self::$override['voice'] ) && isset( self::VOICES[ self::$override['voice'] ] ) ) return self::$override['voice'];
		$v = self::opt( 'voice' );
		if ( isset( self::VOICES[ $v ] ) ) return $v;
		if ( ! self::ignore_legacy() ) {
			$t = self::theme_tts();
			$v = str_replace( 'pt-BR-', '', (string) ( $t['voice'] ?? '' ) );
			if ( isset( self::VOICES[ $v ] ) ) return $v;
		}
		return 'FranciscaNeural';
	}

	public static function quality(): string {
		if ( self::$override && ! empty( self::$override['quality'] ) && isset( self::QUALITIES[ self::$override['quality'] ] ) ) {
			return self::$override['quality'];
		}
		$q = self::opt( 'quality', '96k' );
		return isset( self::QUALITIES[ $q ] ) ? $q : '96k';
	}

	/** Verifica se o motor na nuvem está configurado e saudável (sem circuit breaker aberto). */
	private static function engine_ready( string $eng ): bool {
		if ( self::cb_status( $eng ) !== null ) return false;
		if ( $eng === 'azure' )  return self::key() !== '';
		if ( $eng === 'google' ) return self::google_key() !== '';
		if ( $eng === 'custom' ) return self::custom_url() !== '';
		return false;
	}

	/**
	 * Escolhe automaticamente o melhor motor SAUDÁVEL agora:
	 * Se um provedor estiver em circuit breaker (ex.: HTTP 401), pula ele sozinho
	 * para que o site continue falando imediatamente sem falhar!
	 */
	public static function active_engine(): string {
		$p = self::provider();
		if ( $p === 'device' ) return 'device';

		$order = match ( $p ) {
			'google' => [ 'google', 'azure', 'custom' ],
			'custom' => [ 'custom', 'google', 'azure' ],
			'azure'  => [ 'azure', 'google', 'custom' ],
			default  => [ 'google', 'azure', 'custom' ],
		};
		foreach ( $order as $cand ) {
			if ( self::engine_ready( $cand ) ) {
				return $cand;
			}
		}
		return 'device';
	}

	public static function engine_label( ?string $eng = null ): string {
		$eng = $eng ?? self::active_engine();
		if ( $eng === 'google' ) {
			return strpos( self::google_voice(), 'Chirp3-HD' ) !== false ? 'Google Chirp 3 HD' : 'Google Neural2';
		}
		if ( $eng === 'azure' ) {
			return strpos( self::voice(), 'DragonHD' ) !== false ? 'Azure DragonHD' : 'Microsoft Azure F0';
		}
		if ( $eng === 'custom' ) {
			return 'Voz Neural (' . self::custom_model() . ')';
		}
		return 'Voz do aparelho';
	}

	/** Diagnóstico resumido exibido no painel admin. */
	public static function diagnostics(): array {
		[ $ak, $asrc ] = self::azure_key_info();
		$up            = wp_upload_dir( null, false );
		$cache_dir     = $up['basedir'] . '/cds-ouvir';
		$writable      = is_dir( $cache_dir ) ? is_writable( $cache_dir ) : is_writable( $up['basedir'] );
		$mp3_count     = is_dir( $cache_dir ) ? count( (array) glob( $cache_dir . '/*/*.mp3' ) ) : 0;
		$eng           = self::active_engine();
		$cb_alerts     = [];
		foreach ( [ 'azure' => 'Azure', 'google' => 'Google TTS', 'custom' => 'Endpoint Custom' ] as $ck => $cl ) {
			$st = self::cb_status( $ck );
			if ( $st !== null ) {
				$cb_alerts[ $ck ] = $cl . ' pausado temporariamente: ' . $st['reason'];
			}
		}
		$healed = get_transient( 'cdsov_auto_healed' );
		return [
			'active_engine' => $eng,
			'engine_label'  => self::engine_label( $eng ),
			'azure_source'  => $asrc,
			'has_legacy'    => ! empty( self::theme_tts()['key'] ) && ! self::ignore_legacy() && trim( self::opt( 'key' ) ) === '',
			'writable'      => $writable,
			'mp3_count'     => $mp3_count,
			'cb_alerts'     => $cb_alerts,
			'auto_healed'   => is_string( $healed ) ? $healed : '',
			'cron_warm'     => ( $eng !== 'device' && self::opt( 'enabled', '1' ) === '1' ),
		];
	}

	private static function active_voice_sig( string $eng ): string {
		if ( $eng === 'google' ) return 'google|' . self::google_voice();
		if ( $eng === 'custom' ) return 'custom|' . self::custom_url() . '|' . self::custom_model() . '|' . self::custom_voice();
		return 'azure|' . self::voice() . '|' . self::quality();
	}

	private static function types(): array {
		return (array) apply_filters( 'cdsov_post_types', [ 'post' ] );
	}

	/* ─── Front-end ─────────────────────────────────────────────────── */

	public static function should_render(): bool {
		if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return false;
		if ( ! is_singular( self::types() ) || post_password_required() ) return false;
		return self::opt( 'enabled', '1' ) === '1';
	}

	public static function filter_content( $content ) {
		if ( self::$building || self::$done || ! self::should_render() ) return $content;
		if ( ! in_the_loop() || ! is_main_query() ) return $content;
		if ( (int) get_the_ID() !== (int) get_queried_object_id() ) return $content;
		self::$done = true;
		return self::markup() . $content;
	}

	public static function render_once(): void {
		if ( self::$done || ! self::should_render() ) return;
		self::$done = true;
		echo self::markup(); // phpcs:ignore WordPress.Security.EscapeOutput -- montado com esc_* em markup()
	}

	public static function head(): void {
		if ( ! self::should_render() ) return;
		echo "\n<style id=\"cdsov-css\">" . self::css() . "</style>\n"; // phpcs:ignore
	}

	public static function footer(): void {
		if ( ! self::should_render() ) return;
		if ( ! self::$done ) {
			self::$done = true;
			echo '<div id="cdsov-late" hidden>' . self::markup() . '</div>'; // phpcs:ignore
		}
		echo '<script id="cdsov-js" data-pagespeed-no-defer data-no-optimize="1" data-no-defer="1" data-cfasync="false">' . self::js() . '</script>' . "\n"; // phpcs:ignore
	}

	private static function estimate_seconds( WP_Post $post ): int {
		$raw = self::plain( $post->post_title . ' ' . $post->post_excerpt . ' ' . strip_shortcodes( (string) $post->post_content ) );
		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $raw ) : strlen( $raw );
		return max( 15, (int) round( $len / 15.5 ) );
	}

	private static function format_est_badge( int $sec ): string {
		if ( $sec < 60 ) return '~' . $sec . 's';
		return '~' . max( 1, (int) round( $sec / 60 ) ) . ' min';
	}

	public static function markup(): string {
		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) ) $post = get_post();
		if ( ! $post ) return '';
		$label  = self::opt( 'label', 'Ouvir notícia' );
		$sub    = self::opt( 'sub', 'Ouça esta notícia em voz alta' );
		$eng    = self::active_engine();
		$eng_lb = self::engine_label( $eng );
		$ms     = $eng !== 'device' ? ' data-ms="' . esc_attr( wp_make_link_relative( rest_url( 'cdsov/v1/audio' ) ) ) . '"' : '';
		$est    = self::estimate_seconds( $post );
		$est_b  = self::format_est_badge( $est );

		$on = "var w=window;if(!w.cdsOuvir){var s=document.getElementById('cdsov-js');if(s)try{(new Function(s.text||s.textContent))()}catch(e){}}if(w.cdsOuvir)w.cdsOuvir(this);else this.querySelector('.cdsov-sub').textContent='Recarregue a página e toque de novo'";
		$svg = static function ( string $cls, string $body ): string {
			return '<svg class="' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $body . '</svg>';
		};
		$icons = $svg( 'i-head', '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>' )
		       . $svg( 'i-pause', '<rect x="6" y="5" width="4" height="14" rx="1" fill="currentColor"/><rect x="14" y="5" width="4" height="14" rx="1" fill="currentColor"/>' )
		       . $svg( 'i-play', '<path d="M7 4.5v15l13-7.5z" fill="currentColor"/>' )
		       . $svg( 'i-load', '<path d="M21 12a9 9 0 1 1-6.2-8.56"/>' );

		$ico_back = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>';
		$ico_fwd  = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>';
		$ico_x    = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

		return '<div class="cdsov is-idle" role="region" aria-label="Player de áudio da notícia"'
			. ' data-post="' . (int) $post->ID . '" data-est="' . (int) $est . '" data-engine-label="' . esc_attr( $eng_lb ) . '"'
			. ' data-intro="' . esc_attr( self::intro( $post ) ) . '"'
			. ' data-label="' . esc_attr( $label ) . '" data-sub="' . esc_attr( $sub ) . '" data-site="' . esc_attr( get_bloginfo( 'name' ) ) . '"' . $ms . '>'
			. '<div class="cdsov-card">'
			. '<div class="cdsov-top">'
			. '<button type="button" class="cdsov-btn" aria-pressed="false" onclick="' . esc_attr( $on ) . '">'
			. '<span class="cdsov-ico" aria-hidden="true">' . $icons . '</span>'
			. '<span class="cdsov-txt">'
			. '<span class="cdsov-lbl-row"><span class="cdsov-lbl">' . esc_html( $label ) . '</span>'
			. '<span class="cdsov-eq" aria-hidden="true"><i></i><i></i><i></i></span></span>'
			. '<span class="cdsov-sub" aria-live="polite">' . esc_html( $sub ) . '</span>'
			. '</span>'
			. '<span class="cdsov-est" aria-hidden="true">' . esc_html( $est_b ) . '</span>'
			. '<span class="cdsov-fill" aria-hidden="true"></span>'
			. '</button>'
			. '<button type="button" class="cdsov-close" aria-label="Parar leitura" title="Parar leitura" onclick="window.cdsOuvirStop&&cdsOuvirStop()">' . $ico_x . '</button>'
			. '</div>'
			. '<div class="cdsov-panel">'
			. '<div class="cdsov-tl">'
			. '<span class="cdsov-time cdsov-cur">0:00</span>'
			. '<input type="range" class="cdsov-seek" min="0" max="1000" value="0" step="1" aria-label="Linha do tempo do áudio" oninput="window.cdsOuvirScrub&&cdsOuvirScrub(this)" onchange="window.cdsOuvirSeek&&cdsOuvirSeek(this)">'
			. '<span class="cdsov-time cdsov-dur">--:--</span>'
			. '</div>'
			. '<div class="cdsov-tools">'
			. '<div class="cdsov-nav">'
			. '<button type="button" class="cdsov-chip cdsov-skip" aria-label="Voltar 15 segundos" onclick="window.cdsOuvirSkip&&cdsOuvirSkip(-15)">' . $ico_back . '<span>15s</span></button>'
			. '<button type="button" class="cdsov-chip cdsov-skip" aria-label="Avançar 15 segundos" onclick="window.cdsOuvirSkip&&cdsOuvirSkip(15)"><span>15s</span>' . $ico_fwd . '</button>'
			. '</div>'
			. '<div class="cdsov-meta-ctrls">'
			. '<span class="cdsov-badge">' . esc_html( $eng_lb ) . '</span>'
			. '<button type="button" class="cdsov-chip cdsov-rate" aria-label="Velocidade da leitura" onclick="window.cdsOuvirRate&&cdsOuvirRate(this)">1x</button>'
			. '</div>'
			. '</div>'
			. '</div>'
			. '</div></div>';
	}

	/* ─── Captura da página (do H1 ao fim do texto) ────────────────── */

	public static function buffer(): void {
		if ( ! self::should_render() || is_preview() ) return;
		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) ) return;
		$c = get_transient( 'cdsov_dom_' . $post->ID );
		if ( is_array( $c ) && ( $c['sig'] ?? '' ) === self::sig( $post ) ) return;
		ob_start( [ __CLASS__, 'capture' ] );
	}

	private static function sig( WP_Post $post ): string {
		return $post->post_modified_gmt . '|' . CDSOV_VERSION;
	}

	public static function capture( $html ) {
		try {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && is_string( $html ) && stripos( $html, '<h1' ) !== false ) {
				$text = self::page_text( $html );
				if ( mb_strlen( $text ) > 80 ) {
					set_transient( 'cdsov_dom_' . $post->ID, [ 'sig' => self::sig( $post ), 'text' => $text ], 7 * DAY_IN_SECONDS );
				}
			}
		} catch ( \Throwable $e ) {}
		return $html;
	}

	private static function norm( string $t ): string {
		$t = html_entity_decode( $t, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$t = preg_replace( '#https?://\S+#u', ' ', $t );
		$t = preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', ' ', $t );
		return trim( preg_replace( '/\s+/u', ' ', $t ) );
	}

	private static function is_byline( string $t ): bool {
		return mb_strlen( $t ) < 90 && preg_match( '#\d{1,2}/\d{1,2}/\d{2,4}#', $t ) && preg_match( '/[·|•]/u', $t );
	}

	public static function page_text( string $html ): string {
		if ( ! class_exists( 'DOMDocument' ) ) return '';
		$dom  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$xp = new DOMXPath( $dom );

		$cont = null;
		foreach ( self::CONTENT_CLASSES as $cls ) {
			foreach ( $xp->query( "//*[contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')]" ) as $n ) {
				if ( $xp->query( './/p', $n )->length ) { $cont = $n; break 2; }
			}
		}
		if ( ! $cont ) $cont = $xp->query( '//article' )->item( 0 );
		if ( ! $cont ) return '';

		$all = [];
		$pos = [];
		foreach ( $xp->query( '//body//*' ) as $i => $n ) { $all[ $i ] = $n; $pos[ $n->getNodePath() ] = $i; }
		$cIdx = $pos[ $cont->getNodePath() ] ?? 0;
		$end  = $cIdx;
		foreach ( $xp->query( './/*', $cont ) as $d ) $end = max( $end, $pos[ $d->getNodePath() ] ?? 0 );

		$h1 = null;
		foreach ( $all as $i => $n ) { if ( $i >= $cIdx ) break; if ( $n->nodeName === 'h1' ) $h1 = $n; }
		if ( ! $h1 ) $h1 = $xp->query( './/h1', $cont )->item( 0 );
		$start = $h1 ? $pos[ $h1->getNodePath() ] : $cIdx;

		$contAnc = [];
		for ( $a = $cont; $a instanceof DOMElement; $a = $a->parentNode ) $contAnc[ $a->getNodePath() ] = true;

		$out = [];
		foreach ( $all as $i => $n ) {
			if ( $i < $start || $i > $end ) continue;
			$tag   = $n->nodeName;
			$cls   = (string) $n->getAttribute( 'class' );
			$block = in_array( $tag, self::BLOCK_TAGS, true )
				|| ( preg_match( self::LEAD_RX, $cls ) && in_array( $tag, [ 'div', 'span' ], true ) && ! $xp->query( './/p|.//h2|.//h3|.//li', $n )->length );
			if ( ! $block ) continue;
			$skip = false;
			for ( $el = $n; $el instanceof DOMElement && $el->nodeName !== 'body'; $el = $el->parentNode ) {
				if ( $el !== $n && in_array( $el->nodeName, self::BLOCK_TAGS, true ) ) { $skip = true; break; }
				if ( isset( $contAnc[ $el->getNodePath() ] ) && $el !== $cont ) break;
				$c = $el->getAttribute( 'class' ) . ' ' . $el->getAttribute( 'id' );
				if ( in_array( $el->nodeName, self::SKIP_TAGS, true ) || preg_match( self::META_RX, $c ) ) { $skip = true; break; }
				foreach ( self::SKIP_CLASSES as $sk ) { if ( preg_match( '/(^|\s)' . preg_quote( $sk, '/' ) . '(\s|$)/', $c ) ) { $skip = true; break 2; } }
			}
			if ( $skip ) continue;
			$t = self::norm( $n->textContent );
			if ( $t === '' || self::is_byline( $t ) ) continue;
			$out[] = preg_match( '/[.!?…:;]$/u', $t ) ? $t : $t . '.';
		}
		return implode( ' ', $out );
	}

	public static function source_text( WP_Post $post ): string {
		$c = get_transient( 'cdsov_dom_' . $post->ID );
		if ( is_array( $c ) && ( $c['sig'] ?? '' ) === self::sig( $post ) && ! empty( $c['text'] ) ) {
			return self::with_lead( (string) $c['text'], self::intro( $post ) );
		}
		return self::text( $post );
	}

	public static function with_lead( string $text, string $intro ): string {
		$title = self::plain( $intro );
		$tl    = mb_strpos( $text, '. ' );
		if ( $tl === false ) return $text;
		$head = mb_substr( $text, 0, $tl + 1 );
		if ( mb_stripos( $title, rtrim( $head, '.' ) ) !== 0 ) return $text;
		$lead = trim( mb_substr( $title, mb_strlen( rtrim( $head, '.' ) ) ), " .\t" );
		if ( $lead === '' || mb_stripos( $text, mb_substr( $lead, 0, 60 ) ) !== false ) return $text;
		return $head . ' ' . $lead . ( preg_match( '/[.!?…]$/u', $lead ) ? '' : '.' ) . mb_substr( $text, $tl + 1 );
	}

	/* ─── Texto falado & Normalização Jornalística PT-BR ────────────── */

	private static function plain( $t ): string {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
	}

	public static function intro( WP_Post $post ): string {
		$intro = self::plain( get_the_title( $post ) );
		$lead  = '';
		foreach ( [ 'subtitle', 'subtitulo', '_subtitle', 'wps_subtitle', 'cds_subtitle', 'cds_subtitulo' ] as $mk ) {
			$v = get_post_meta( $post->ID, $mk, true );
			if ( is_string( $v ) && trim( $v ) !== '' ) { $lead = self::plain( $v ); break; }
		}
		if ( $lead === '' && has_excerpt( $post ) ) $lead = self::plain( $post->post_excerpt );
		if ( $lead !== '' ) {
			$head = mb_substr( self::plain( $post->post_content ), 0, 800 );
			if ( mb_stripos( $head, mb_substr( $lead, 0, 60 ) ) === false ) {
				$intro .= ( preg_match( '/[.!?…]$/u', $intro ) ? ' ' : '. ' ) . $lead;
			}
		}
		return (string) apply_filters( 'cdsov_intro', $intro, $post );
	}

	public static function clean( string $html ): string {
		$html = preg_replace( '#<(script|style|figcaption|iframe|noscript|pre|code|svg|form|button)[^>]*>.*?</\1>#is', ' ', $html );
		if ( class_exists( 'DOMDocument' ) && trim( $html ) !== '' ) {
			$dom  = new DOMDocument();
			$prev = libxml_use_internal_errors( true );
			$dom->loadHTML( '<?xml encoding="utf-8"?><div id="cdsov-root">' . $html . '</div>' );
			libxml_clear_errors();
			libxml_use_internal_errors( $prev );
			$xp = new DOMXPath( $dom );
			$q  = [];
			foreach ( self::SKIP_CLASSES as $cls ) {
				$q[] = "//*[contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')]";
			}
			$q[] = '//figure | //nav | //aside';
			foreach ( iterator_to_array( $xp->query( implode( ' | ', $q ) ) ) as $n ) {
				if ( $n->parentNode ) $n->parentNode->removeChild( $n );
			}
			$root = $dom->getElementById( 'cdsov-root' );
			if ( $root ) {
				$html = '';
				foreach ( $root->childNodes as $child ) $html .= $dom->saveHTML( $child ) . ' ';
			}
		}
		$html = preg_replace( '#</(p|h[1-6]|li|div|blockquote|td|tr)>#i', '. ', $html );
		$text = wp_strip_all_tags( strip_shortcodes( $html ) );
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = preg_replace( '#https?://\S+#u', ' ', $text );
		$text = preg_replace( '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', ' ', $text );
		$text = preg_replace( '/\s+/u', ' ', $text );
		$text = preg_replace( '/([.!?…:;])(\s*\.)+/u', '$1', $text );
		$text = preg_replace( '/^(\s*\.)+/u', '', $text );
		return trim( $text );
	}

	public static function text( WP_Post $post ): string {
		$prev = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = $post;
		setup_postdata( $post );
		self::$building = true;
		$html = apply_filters( 'the_content', $post->post_content );
		self::$building = false;
		$GLOBALS['post'] = $prev;
		if ( $prev ) setup_postdata( $prev );

		$body  = self::clean( (string) $html );
		$intro = self::intro( $post );
		if ( $intro !== '' && mb_stripos( mb_substr( $body, 0, 80 ), mb_substr( $intro, 0, 60 ) ) === 0 ) $intro = '';
		$sep = $intro === '' ? '' : ( preg_match( '/[.!?…:]$/u', $intro ) ? ' ' : '. ' );
		return trim( $intro . $sep . $body );
	}

	public static function parts( WP_Post $post ): array {
		$key  = 'cdsov_parts_' . $post->ID;
		$text = self::source_text( $post );
		$sig  = self::sig( $post ) . '|' . md5( $text );
		$c    = get_transient( $key );
		if ( is_array( $c ) && ( $c['sig'] ?? '' ) === $sig && ! empty( $c['parts'] ) ) return $c['parts'];

		$sents = preg_split( '/(?<=[.!?…:;])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$parts = [];
		$cur   = '';
		foreach ( (array) $sents as $s ) {
			$s = trim( $s );
			while ( mb_strlen( $s ) > self::PART ) {
				$cut = mb_strrpos( mb_substr( $s, 0, self::PART ), ' ' );
				if ( ! $cut ) $cut = self::PART;
				if ( $cur !== '' ) { $parts[] = $cur; $cur = ''; }
				$parts[] = trim( mb_substr( $s, 0, $cut ) );
				$s       = trim( mb_substr( $s, $cut ) );
			}
			if ( $s === '' ) continue;
			$lim = empty( $parts ) ? self::FIRST : self::PART;
			if ( $cur !== '' && mb_strlen( $cur ) + 1 + mb_strlen( $s ) > $lim ) { $parts[] = $cur; $cur = $s; }
			else { $cur = $cur === '' ? $s : $cur . ' ' . $s; }
		}
		if ( $cur !== '' ) $parts[] = $cur;
		if ( ! $parts ) $parts = [ self::plain( get_the_title( $post ) ) ];
		set_transient( $key, [ 'sig' => $sig, 'parts' => $parts ], DAY_IN_SECONDS );
		return $parts;
	}

	public static function flush_post( $post_id ): void {
		$id = (int) $post_id;
		if ( $id <= 0 ) return;
		if ( ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $id ) ) || ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $id ) ) ) {
			return;
		}
		delete_transient( 'cdsov_parts_' . $id );
		delete_transient( 'cdsov_dom_' . $id );
		$post = get_post( $id );
		if ( $post instanceof WP_Post && $post->post_status === 'publish' && $post->post_password === '' && in_array( $post->post_type, self::types(), true ) ) {
			self::schedule_warm( $id );
		}
	}

	/* ─── Pré-geração automática via WP-Cron (quando há motor na nuvem saudável) ─── */

	public static function schedule_warm_status( $new, $old, $post ): void {
		if ( $new === 'publish' && $post instanceof WP_Post && $post->post_password === '' && in_array( $post->post_type, self::types(), true ) ) {
			self::schedule_warm( (int) $post->ID );
		}
	}

	private static function schedule_warm( int $post_id ): void {
		if ( $post_id <= 0 || self::opt( 'enabled', '1' ) !== '1' || self::active_engine() === 'device' ) return;
		if ( ! function_exists( 'wp_schedule_single_event' ) || ! function_exists( 'wp_next_scheduled' ) ) return;
		if ( wp_next_scheduled( 'cdsov_warm_post', [ $post_id ] ) ) return;
		wp_schedule_single_event( time() + 15, 'cdsov_warm_post', [ $post_id ] );
	}

	public static function warm_post( $post_id ): void {
		$post = get_post( (int) $post_id );
		if ( ! $post || $post->post_status !== 'publish' || $post->post_password !== '' || ! in_array( $post->post_type, self::types(), true ) ) {
			return;
		}
		if ( self::opt( 'enabled', '1' ) !== '1' || self::active_engine() === 'device' ) {
			return;
		}
		if ( function_exists( 'set_time_limit' ) ) @set_time_limit( 90 );
		$parts = self::parts( $post );
		foreach ( $parts as $n => $txt ) {
			$eng = self::active_engine();
			if ( $eng === 'device' ) return;
			$f = self::file( $post->ID, $n, $txt, $eng );
			if ( is_file( $f['path'] ) && filesize( $f['path'] ) >= 256 ) continue;
			$mp3 = self::synthesize( $txt, $eng );
			if ( is_wp_error( $mp3 ) && self::provider() === 'auto' ) {
				foreach ( [ 'google', 'azure', 'custom' ] as $alt ) {
					if ( $alt === $eng || ! self::engine_ready( $alt ) ) continue;
					$try_mp3 = self::synthesize( $txt, $alt );
					if ( ! is_wp_error( $try_mp3 ) ) {
						$eng = $alt;
						$f   = self::file( $post->ID, $n, $txt, $eng );
						$mp3 = $try_mp3;
						break;
					}
				}
			}
			if ( is_wp_error( $mp3 ) ) {
				return; // Para imediatamente em erro (circuit breaker já registrou)
			}
			self::write_mp3( $f['path'], $n, $mp3 );
		}
	}

	public static function purge_post_files( $post_id ): void {
		$id = (int) $post_id;
		if ( $id <= 0 ) return;
		$up  = wp_upload_dir( null, false );
		$dir = $up['basedir'] . '/cds-ouvir/' . $id;
		if ( is_dir( $dir ) ) {
			foreach ( (array) glob( $dir . '/*.mp3' ) as $f ) {
				if ( is_file( $f ) ) @unlink( $f );
			}
			@rmdir( $dir );
		}
		delete_transient( 'cdsov_parts_' . $id );
		delete_transient( 'cdsov_dom_' . $id );
	}

	private static function write_mp3( string $path, int $part_idx, string $bin ): bool {
		$dir = dirname( $path );
		wp_mkdir_p( $dir );
		foreach ( (array) glob( $dir . '/' . $part_idx . '-*.mp3' ) as $old ) {
			if ( $old && $old !== $path ) @unlink( $old );
		}
		$tmp = $path . '.' . substr( md5( uniqid( '', true ) ), 0, 6 ) . '.tmp';
		if ( false === file_put_contents( $tmp, $bin ) ) {
			@unlink( $tmp );
			return false;
		}
		if ( ! @rename( $tmp, $path ) ) {
			@unlink( $tmp );
			return false !== file_put_contents( $path, $bin );
		}
		return true;
	}

	/** Expande moedas, horários, percentuais e símbolos para leitura jornalística natural em PT-BR. */
	public static function prepare_spoken_text( string $text ): string {
		$t = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', ' ', $text );
		$t = preg_replace( '/R\$\s*(\d{1,3}(?:\.\d{3})*|\d+),(\d{2})\b/u', '$1 reais e $2 centavos', (string) $t );
		$t = preg_replace( '/R\$\s*(\d{1,3}(?:\.\d{3})*|\d+)\b/u', '$1 reais', (string) $t );
		$t = preg_replace( '/US\$\s*(\d+),(\d{2})\b/u', '$1 dólares e $2 centavos', (string) $t );
		$t = preg_replace( '/US\$\s*(\d+)\b/u', '$1 dólares', (string) $t );
		$t = preg_replace( '/\b(\d{1,2})h(\d{2})\b/u', '$1 horas e $2', (string) $t );
		$t = preg_replace( '/\b(\d{1,2})h\b/u', '$1 horas', (string) $t );
		$t = preg_replace( '/(\d+)\s*%/u', '$1 por cento', (string) $t );
		$t = preg_replace( '/\bPS5\b/u', 'PlayStation 5', (string) $t );
		$t = preg_replace( '/\bPS4\b/u', 'PlayStation 4', (string) $t );
		$t = preg_replace( '/\s*\|\s*/u', ', ', (string) $t );
		$t = preg_replace( '/\s+/u', ' ', trim( (string) $t ) );
		return (string) $t;
	}

	/* ─── Áudio (REST) ──────────────────────────────────────────────── */

	public static function routes(): void {
		register_rest_route( 'cdsov/v1', '/audio', [
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => [ __CLASS__, 'rest_audio' ],
			'args'                => [
				'post' => [ 'required' => true, 'sanitize_callback' => 'absint' ],
				'part' => [ 'default' => 0, 'sanitize_callback' => 'absint' ],
			],
		] );
	}

	private static function out( array $d, int $code = 200 ) {
		$r = new WP_REST_Response( $d, $code );
		$r->header( 'Cache-Control', 'no-store, max-age=0' );
		$r->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
		return $r;
	}

	private static function file( int $id, int $n, string $text, ?string $eng = null ): array {
		$eng  = $eng ?? self::active_engine();
		$up   = wp_upload_dir( null, false );
		$rel  = '/cds-ouvir/' . $id . '/' . $n . '-' . substr( md5( self::active_voice_sig( $eng ) . '|' . $text ), 0, 12 ) . '.mp3';
		$url  = $up['baseurl'] . $rel;
		$same = wp_parse_url( $url, PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
		return [ 'path' => $up['basedir'] . $rel, 'url' => $same ? wp_make_link_relative( $url ) : set_url_scheme( $url, 'https' ) ];
	}

	public static function rest_audio( $req ) {
		$post = get_post( (int) $req['post'] );
		if ( ! $post || $post->post_status !== 'publish' || $post->post_password !== '' || ! in_array( $post->post_type, self::types(), true ) ) {
			return self::out( [ 'error' => 'not_found', 'message' => 'Notícia não encontrada.' ], 404 );
		}

		$eng = self::active_engine();
		if ( $eng === 'device' ) {
			return self::out( [
				'error'         => 'no_key',
				'disable_cloud' => true,
				'fallback'      => 'device',
				'message'       => 'Usando voz do aparelho (nenhum motor na nuvem saudável no momento).',
			], 503 );
		}

		$parts = self::parts( $post );
		$total = count( $parts );
		$n     = (int) $req['part'];
		if ( $n >= $total ) return self::out( [ 'error' => 'range', 'total' => $total ], 416 );

		$used_eng = $eng;
		$f        = self::file( $post->ID, $n, $parts[ $n ], $used_eng );

		if ( ! is_file( $f['path'] ) || filesize( $f['path'] ) < 256 ) {
			$lock = 'cdsov_lock_' . md5( $f['path'] );
			if ( get_transient( $lock ) ) return self::out( [ 'pending' => true, 'part' => $n, 'total' => $total ] );
			set_transient( $lock, 1, 60 );

			$mp3 = self::synthesize( $parts[ $n ], $used_eng );

			// Fallback automático em cadeia entre motores na nuvem disponíveis
			if ( is_wp_error( $mp3 ) && self::provider() === 'auto' ) {
				foreach ( [ 'google', 'azure', 'custom' ] as $alt ) {
					if ( $alt === $used_eng || ! self::engine_ready( $alt ) ) continue;
					$try_mp3 = self::synthesize( $parts[ $n ], $alt );
					if ( ! is_wp_error( $try_mp3 ) ) {
						$used_eng = $alt;
						$f        = self::file( $post->ID, $n, $parts[ $n ], $used_eng );
						$mp3      = $try_mp3;
						break;
					}
				}
			}

			delete_transient( $lock );
			if ( is_wp_error( $mp3 ) ) {
				return self::out( [
					'error'         => $mp3->get_error_code(),
					'disable_cloud' => ( self::active_engine() === 'device' ),
					'fallback'      => 'device',
					'message'       => $mp3->get_error_message(),
				], 502 );
			}
			if ( ! self::write_mp3( $f['path'], $n, $mp3 ) ) {
				return self::out( [ 'error' => 'write', 'message' => 'Sem permissão para gravar em uploads.' ], 500 );
			}
		}

		$weights = [];
		foreach ( $parts as $p_txt ) {
			$weights[] = max( 1, function_exists( 'mb_strlen' ) ? mb_strlen( (string) $p_txt ) : strlen( (string) $p_txt ) );
		}

		return self::out( [
			'part'         => $n,
			'total'        => $total,
			'url'          => $f['url'],
			'voice'        => $used_eng === 'google' ? self::google_voice() : ( $used_eng === 'custom' ? self::custom_voice() : self::voice() ),
			'engine'       => $used_eng,
			'engine_label' => self::engine_label( $used_eng ),
			'weights'      => $weights,
		] );
	}

	private static function build_ssml( string $text, ?string $voice_override = null ): string {
		$voice = $voice_override ?: self::voice();
		$clean = self::prepare_spoken_text( $text );

		if ( strpos( $voice, 'DragonHD' ) !== false ) {
			$body = htmlspecialchars( $clean, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
		} else {
			$sents = preg_split( '/(?<=[.!?…])\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY );
			if ( ! is_array( $sents ) || count( $sents ) <= 2 ) {
				$body = htmlspecialchars( $clean, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
			} else {
				$chunks = [];
				foreach ( $sents as $idx => $s ) {
					$esc = htmlspecialchars( $s, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
					if ( $idx === 0 ) {
						$chunks[] = $esc;
					} elseif ( $idx === 1 ) {
						$chunks[] = '<break time="320ms"/>' . $esc;
					} else {
						$chunks[] = '<break time="220ms"/>' . $esc;
					}
				}
				$body = implode( '', $chunks );
			}
		}

		return '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="pt-BR">'
			. '<voice name="pt-BR-' . $voice . '">' . $body . '</voice></speak>';
	}

	public static function synthesize_google( string $text ) {
		$key = self::google_key();
		if ( $key === '' ) return new WP_Error( 'cdsov_gkey', 'Chave da API Google Cloud TTS não configurada.' );

		$clean   = self::prepare_spoken_text( $text );
		$voice   = self::google_voice();
		$payload = [
			'input'       => [ 'text' => $clean ],
			'voice'       => [ 'languageCode' => 'pt-BR', 'name' => $voice ],
			'audioConfig' => [ 'audioEncoding' => 'MP3' ],
		];

		$res = wp_remote_post( 'https://texttospeech.googleapis.com/v1/text:synthesize?key=' . rawurlencode( $key ), [
			'timeout' => 35,
			'headers' => [
				'Content-Type' => 'application/json; charset=utf-8',
				'User-Agent'   => 'CDS-Ouvir-Noticia',
			],
			'body'    => wp_json_encode( $payload ),
		] );
		if ( is_wp_error( $res ) ) return new WP_Error( 'cdsov_gconn', 'Sem conexão com o Google TTS: ' . $res->get_error_message() );

		$code = (int) wp_remote_retrieve_response_code( $res );
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );

		if ( $code === 200 && ! empty( $data['audioContent'] ) ) {
			$bin = base64_decode( (string) $data['audioContent'], true );
			if ( is_string( $bin ) && strlen( $bin ) > 100 ) return $bin;
		}

		$err_msg = (string) ( $data['error']['message'] ?? '' );
		$why     = [
			400 => 'voz ou requisição inválida (' . ( $err_msg ?: 'verifique a voz selecionada' ) . ').',
			401 => 'chave de API inválida no Google Cloud.',
			403 => 'API Cloud Text-to-Speech não ativada ou chave restrita (' . ( $err_msg ?: 'ative Text-to-Speech API no Google Cloud' ) . ').',
			429 => 'limite de requisições ou cota gratuita atingida.',
		][ $code ] ?? ( $err_msg ?: 'erro do Google Cloud TTS.' );

		if ( ! self::$override && in_array( $code, [ 401, 403, 429 ], true ) ) {
			self::cb_trip( 'google', "HTTP {$code}: {$why}", $code === 429 ? 300 : 21600 );
		}
		return new WP_Error( 'cdsov_ghttp', "Google TTS HTTP {$code}: {$why}" );
	}

	public static function synthesize_azure( string $text, ?string $voice_override = null ) {
		$key = self::key();
		if ( $key === '' ) return new WP_Error( 'cdsov_key', 'Chave do Azure Speech não configurada.' );

		$voice  = $voice_override ?: self::voice();
		$q_key  = self::quality();
		$format = self::QUALITIES[ $q_key ][0] ?? 'audio-24khz-96kbitrate-mono-mp3';
		$ssml   = self::build_ssml( $text, $voice );

		$res = wp_remote_post( 'https://' . self::region() . '.tts.speech.microsoft.com/cognitiveservices/v1', [
			'timeout' => 35,
			'headers' => [
				'Ocp-Apim-Subscription-Key' => $key,
				'Content-Type'              => 'application/ssml+xml',
				'X-Microsoft-OutputFormat'  => $format,
				'User-Agent'                => 'CDS-Ouvir-Noticia',
			],
			'body'    => $ssml,
		] );
		if ( is_wp_error( $res ) ) return new WP_Error( 'cdsov_conn', 'Sem conexão com o Azure: ' . $res->get_error_message() );
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = (string) wp_remote_retrieve_body( $res );
		if ( $code === 200 && strlen( $body ) > 100 ) return $body;

		if ( $code === 400 && $voice_override === null && strpos( $voice, 'DragonHD' ) !== false ) {
			$fallback_v = strpos( $voice, 'Macerio' ) === 0 ? 'MacerioMultilingualNeural' : 'ThalitaMultilingualNeural';
			return self::synthesize_azure( $text, $fallback_v );
		}

		$why = [
			400 => 'voz indisponível nessa região (em brazilsouth use FranciscaNeural, AntonioNeural ou ThalitaMultilingualNeural).',
			401 => 'chave inválida ou de outra região (confira a KEY 1 e a Região do recurso Speech no portal do Azure).',
			403 => 'acesso negado pelo Azure (chave ou região).',
			404 => 'região errada (confira a região do recurso no portal do Azure).',
			429 => 'limite do plano gratuito atingido (cota do mês ou muitos pedidos seguidos).',
		][ $code ] ?? 'erro do Azure.';

		if ( ! self::$override && in_array( $code, [ 401, 403, 404, 429 ], true ) ) {
			[ , $src ] = self::azure_key_info();
			if ( in_array( $code, [ 401, 403, 404 ], true ) && strpos( $src, 'legacy:' ) === 0 ) {
				// Auto-reparo definitivo: desativa chave legada inválida imediatamente para o site não repetir HTTP 401.
				self::quarantine_legacy_key( false );
			} else {
				self::cb_trip( 'azure', "HTTP {$code}: {$why}", $code === 429 ? 300 : 21600 );
			}
		}
		return new WP_Error( 'cdsov_http', "Azure HTTP {$code}: {$why}" );
	}

	/** Endpoint compatível com OpenAI /audio/speech (Kokoro-FastAPI, Piper-OpenAI, OpenAI TTS). */
	public static function synthesize_custom( string $text ) {
		$url    = self::custom_url();
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		if ( $url === '' || $scheme !== 'https' || ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'cdsov_curl', 'URL do endpoint OpenAI / Kokoro / Piper inválida (exige HTTPS público válido).' );
		}
		$headers = [
			'Content-Type' => 'application/json; charset=utf-8',
			'User-Agent'   => 'CDS-Ouvir-Noticia',
		];
		$ckey = self::custom_key();
		if ( $ckey !== '' ) {
			$headers['Authorization'] = 'Bearer ' . $ckey;
		}
		$res = wp_safe_remote_post( $url, [
			'timeout'             => 40,
			'reject_unsafe_urls'  => true,
			'headers'             => $headers,
			'body'                => wp_json_encode( [
				'model'           => self::custom_model(),
				'voice'           => self::custom_voice(),
				'input'           => self::prepare_spoken_text( $text ),
				'response_format' => 'mp3',
			] ),
		] );
		if ( is_wp_error( $res ) ) return new WP_Error( 'cdsov_cconn', 'Sem conexão com o endpoint TTS: ' . $res->get_error_message() );
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = (string) wp_remote_retrieve_body( $res );
		if ( $code === 200 && strlen( $body ) > 100 ) return $body;
		if ( ! self::$override && in_array( $code, [ 401, 403, 429 ], true ) ) {
			self::cb_trip( 'custom', "HTTP {$code}", $code === 429 ? 300 : 21600 );
		}
		return new WP_Error( 'cdsov_chttp', "Endpoint TTS HTTP {$code}." );
	}

	public static function synthesize( string $text, ?string $eng = null ) {
		$eng = $eng ?? self::active_engine();
		if ( $eng === 'google' ) return self::synthesize_google( $text );
		if ( $eng === 'azure' )  return self::synthesize_azure( $text );
		if ( $eng === 'custom' ) return self::synthesize_custom( $text );
		return new WP_Error( 'cdsov_key', 'Nenhum motor na nuvem configurado.' );
	}

	/* ─── Admin & AJAX ─────────────────────────────────────────────── */

	public static function admin_menu(): void {
		add_options_page( 'Ouvir Notícia', 'Ouvir Notícia', 'manage_options', 'cdsov', [ __CLASS__, 'admin_page' ] );
	}

	public static function admin_init(): void {
		register_setting( 'cdsov_group', self::OPT, [ 'sanitize_callback' => [ __CLASS__, 'sanitize' ] ] );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cds-core-options#tab-seo' ) ) . '">Configurar</a>' );
		return $links;
	}

	public static function sanitize( $in ): array {
		$cur      = get_option( self::OPT, [] );
		$cur      = is_array( $cur ) ? $cur : [];
		$in       = is_array( $in ) ? $in : [];
		$prov     = (string) ( $in['provider'] ?? 'auto' );
		$voice    = (string) ( $in['voice'] ?? '' );
		$g_voice  = (string) ( $in['google_voice'] ?? 'pt-BR-Chirp3-HD-Aoede' );
		$qual     = (string) ( $in['quality'] ?? '96k' );
		$reg      = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) ( $in['region'] ?? 'brazilsouth' ) ) );
		$out      = [
			'enabled'       => empty( $in['enabled'] ) ? '0' : '1',
			'provider'      => isset( self::PROVIDERS[ $prov ] ) ? $prov : 'auto',
			'ignore_legacy' => ! empty( $in['ignore_legacy'] ) ? '1' : '0',
			'google_key'    => trim( sanitize_text_field( (string) ( $in['google_key'] ?? '' ) ) ),
			'google_voice'  => isset( self::GOOGLE_VOICES[ $g_voice ] ) ? $g_voice : 'pt-BR-Chirp3-HD-Aoede',
			'key'           => trim( sanitize_text_field( (string) ( $in['key'] ?? '' ) ) ),
			'region'        => $reg !== '' ? $reg : 'brazilsouth',
			'voice'         => isset( self::VOICES[ $voice ] ) ? $voice : 'FranciscaNeural',
			'quality'       => isset( self::QUALITIES[ $qual ] ) ? $qual : '96k',
			'custom_url'    => esc_url_raw( trim( (string) ( $in['custom_url'] ?? '' ) ) ),
			'custom_key'    => trim( sanitize_text_field( (string) ( $in['custom_key'] ?? '' ) ) ),
			'custom_model'  => sanitize_text_field( (string) ( $in['custom_model'] ?? 'kokoro' ) ) ?: 'kokoro',
			'custom_voice'  => sanitize_text_field( (string) ( $in['custom_voice'] ?? 'pf_dora' ) ) ?: 'pf_dora',
			'label'         => sanitize_text_field( (string) ( $in['label'] ?? 'Ouvir notícia' ) ) ?: 'Ouvir notícia',
			'sub'           => sanitize_text_field( (string) ( $in['sub'] ?? 'Ouça esta notícia em voz alta' ) ),
		];
		self::reset_legacy_cache();
		$prov_changed = ( (string) ( $cur['provider'] ?? 'auto' ) ) !== $out['provider'];
		if ( $prov_changed || (string) ( $cur['key'] ?? '' ) !== $out['key'] || (string) ( $cur['region'] ?? 'brazilsouth' ) !== $out['region'] || (string) ( $cur['ignore_legacy'] ?? '0' ) !== $out['ignore_legacy'] ) {
			self::cb_clear( 'azure' );
		}
		if ( $prov_changed || (string) ( $cur['google_key'] ?? '' ) !== $out['google_key'] ) {
			self::cb_clear( 'google' );
		}
		if ( $prov_changed || (string) ( $cur['custom_url'] ?? '' ) !== $out['custom_url'] || (string) ( $cur['custom_key'] ?? '' ) !== $out['custom_key'] ) {
			self::cb_clear( 'custom' );
		}
		if ( $prov_changed || (string) ( $cur['enabled'] ?? '1' ) !== $out['enabled'] || (string) ( $cur['key'] ?? '' ) !== $out['key'] || (string) ( $cur['google_key'] ?? '' ) !== $out['google_key'] || (string) ( $cur['custom_url'] ?? '' ) !== $out['custom_url'] ) {
			self::purge_page_cache( true );
		}
		return $out;
	}

	public static function admin_notice(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $s || ! in_array( $s->id, [ 'plugins', 'dashboard' ], true ) ) return;
		$healed = get_transient( 'cdsov_auto_healed' );
		if ( is_string( $healed ) && $healed !== '' ) {
			delete_transient( 'cdsov_auto_healed' );
			echo '<div class="notice notice-success is-dismissible"><p><strong>Ouvir Notícia (auto-reparo):</strong> ' . esc_html( $healed ) . '</p></div>';
		}
		$diag = self::diagnostics();
		if ( ! empty( $diag['cb_alerts'] ) ) {
			echo '<div class="notice notice-warning"><p><strong>Ouvir Notícia:</strong> ' . esc_html( implode( ' | ', $diag['cb_alerts'] ) ) . ' — o site segue funcionando automaticamente com a voz do aparelho. <a href="' . esc_url( admin_url( 'admin.php?page=cds-core-options#tab-seo' ) ) . '">Revisar em SEO e áudio</a>.</p></div>';
		}
	}

	public static function ajax_test(): void {
		check_ajax_referer( 'cdsov_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Sem permissão.' );
		self::cb_clear_all();
		$k  = trim( sanitize_text_field( (string) wp_unslash( $_POST['key'] ?? '' ) ) );
		$gk = trim( sanitize_text_field( (string) wp_unslash( $_POST['google_key'] ?? '' ) ) );
		$cu = esc_url_raw( trim( (string) wp_unslash( $_POST['custom_url'] ?? '' ) ), [ 'https' ] );
		$ck = trim( sanitize_text_field( (string) wp_unslash( $_POST['custom_key'] ?? '' ) ) );
		self::$override = [
			'provider'      => (string) wp_unslash( $_POST['provider'] ?? self::provider() ),
			'ignore_legacy' => ! empty( $_POST['ignore_legacy'] ) ? '1' : '0',
			'google_key'    => $gk !== '' ? $gk : self::google_key(),
			'google_voice'  => (string) wp_unslash( $_POST['google_voice'] ?? self::google_voice() ),
			'key'           => $k !== '' ? $k : ( ! empty( $_POST['ignore_legacy'] ) ? '' : self::key() ),
			'region'        => preg_replace( '/[^a-z0-9]/', '', strtolower( (string) wp_unslash( $_POST['region'] ?? '' ) ) ),
			'voice'         => (string) wp_unslash( $_POST['voice'] ?? '' ),
			'quality'       => (string) wp_unslash( $_POST['quality'] ?? '' ),
			'custom_url'    => $cu !== '' ? $cu : self::custom_url(),
			'custom_key'    => $ck !== '' ? $ck : self::custom_key(),
			'custom_model'  => (string) wp_unslash( $_POST['custom_model'] ?? self::custom_model() ),
			'custom_voice'  => (string) wp_unslash( $_POST['custom_voice'] ?? self::custom_voice() ),
		];
		$eng = self::active_engine();
		if ( $eng === 'device' ) {
			self::$override = null;
			wp_send_json_error( 'Nenhuma chave de voz na nuvem ativa. Use "Testar voz do aparelho" ou cole uma chave válida do Azure F0 / Google Cloud TTS.' );
		}
		$voice_lbl = $eng === 'google'
			? strtok( self::GOOGLE_VOICES[ self::google_voice() ], ' ' )
			: ( $eng === 'custom' ? self::custom_voice() : strtok( self::VOICES[ self::voice() ], ' ' ) );
		$eng_lbl = self::engine_label( $eng );
		$t0      = microtime( true );
		$mp3     = self::synthesize( 'Olá! A voz ' . $voice_lbl . ' do Cidade dos Sims está funcionando perfeitamente para ler as notícias.', $eng );
		$ms      = (int) round( ( microtime( true ) - $t0 ) * 1000 );
		$reg     = $eng === 'azure' ? self::region() : 'global';
		$qual    = $eng === 'azure' ? self::quality() : 'MP3 HD';
		self::$override = null;
		if ( is_wp_error( $mp3 ) ) wp_send_json_error( $mp3->get_error_message() );
		wp_send_json_success( [
			'audio'   => base64_encode( $mp3 ),
			'ms'      => $ms,
			'region'  => $reg,
			'voice'   => $voice_lbl,
			'engine'  => $eng_lbl,
			'quality' => $qual,
		] );
	}

	/** Remove chaves Azure antigas/inválidas presas em theme_mods_* de temas antigos. */
	public static function ajax_clear_legacy(): void {
		check_ajax_referer( 'cdsov_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Sem permissão.' );
		$cleared = self::quarantine_legacy_key( true );
		self::cb_clear_all();
		wp_send_json_success( [ 'cleared' => $cleared ] );
	}

	public static function ajax_purge(): void {
		check_ajax_referer( 'cdsov_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Sem permissão.' );
		$up    = wp_upload_dir( null, false );
		$dir   = $up['basedir'] . '/cds-ouvir';
		$count = 0;
		if ( is_dir( $dir ) ) {
			foreach ( (array) glob( $dir . '/*/*.mp3' ) as $f ) {
				if ( is_file( $f ) && @unlink( $f ) ) $count++;
			}
		}
		self::cb_clear_all();
		wp_send_json_success( [ 'removed' => $count ] );
	}

	public static function admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) return;
		$theme_p = admin_url( 'admin.php?page=cds-core-options#tab-seo' );
		echo '<div class="wrap" style="max-width:720px"><h1>Ouvir Notícia <small style="font-weight:400;opacity:.6">v' . esc_html( CDSOV_VERSION ) . '</small></h1>';
		echo '<p>Todo o painel do <strong>Ouvir Notícia</strong> (diagnóstico, vozes gratuitas, chaves e testes) agora fica integrado no painel do tema.</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( $theme_p ) . '">Abrir configurações em Cidade dos Sims &rarr; SEO e áudio</a></p></div>';
	}

	/* ─── CSS e JS do player unificado (v2.0.0) ─────────────────────── */

	private static function css(): string {
		return <<<'CSS'
.cdsov{margin:0 0 20px!important;clear:both;width:100%;max-width:100%;box-sizing:border-box;font-size:16px;line-height:1.25}
.cdsov *,.cdsov *::before,.cdsov *::after{box-sizing:border-box}
.cdsov .cdsov-card{position:relative;overflow:hidden;border-radius:16px;background:linear-gradient(135deg,#181f4d 0%,#261854 100%);border:1px solid rgba(139,108,240,.42);color:#f8f9ff;box-shadow:0 10px 28px -10px rgba(10,14,58,.65);transition:border-color .2s ease,box-shadow .2s ease}
.cdsov.is-play .cdsov-card{border-color:rgba(99,132,255,.78);box-shadow:0 14px 34px -12px rgba(61,90,254,.45)}
.cdsov .cdsov-top{display:flex;align-items:stretch;width:100%;position:relative}
.cdsov .cdsov-btn{-webkit-appearance:none;appearance:none;position:relative;overflow:hidden;display:flex!important;align-items:center;gap:12px;flex:1 1 auto;min-width:0;min-height:60px;margin:0!important;padding:11px 14px 11px 12px!important;border:0!important;border-radius:0!important;background:transparent!important;color:inherit!important;font:inherit;font-size:15px;text-align:left;text-transform:none;letter-spacing:0;cursor:pointer;box-shadow:none!important;-webkit-tap-highlight-color:transparent;touch-action:manipulation;transition:background .15s ease}
.cdsov .cdsov-btn:hover{background:rgba(255,255,255,.04)!important}
.cdsov .cdsov-btn:focus-visible{outline:2px solid #ffd54a;outline-offset:-3px;border-radius:14px}
.cdsov .cdsov-ico{flex:0 0 42px;width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#3d5afe,#7c3aed);display:flex!important;align-items:center;justify-content:center;color:#fff;box-shadow:0 4px 14px rgba(61,90,254,.42);transition:transform .16s ease}
.cdsov .cdsov-btn:active .cdsov-ico{transform:scale(.94)}
.cdsov .cdsov-ico svg{width:20px!important;height:20px!important;display:none!important;flex:0 0 auto;stroke:currentColor}
.cdsov.is-idle .cdsov-ico .i-head,.cdsov.is-end .cdsov-ico .i-head,.cdsov.is-play .cdsov-ico .i-pause,.cdsov.is-pause .cdsov-ico .i-play,.cdsov.is-load .cdsov-ico .i-load{display:block!important}
.cdsov.is-load .cdsov-ico .i-load{animation:cdsov-spin .9s linear infinite}
@keyframes cdsov-spin{to{transform:rotate(360deg)}}
.cdsov .cdsov-txt{display:flex;flex-direction:column;gap:3px;min-width:0;flex:1 1 auto}
.cdsov .cdsov-lbl-row{display:flex;align-items:center;gap:8px;min-width:0}
.cdsov .cdsov-lbl{font-weight:700;font-size:15px;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cdsov .cdsov-sub{font-size:12.5px;color:rgba(240,242,255,.82);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cdsov .cdsov-eq{display:none;align-items:flex-end;gap:2px;height:13px;flex:0 0 auto}
.cdsov.is-play .cdsov-eq{display:inline-flex}
.cdsov .cdsov-eq i{display:block;width:2.5px;height:100%;border-radius:2px;background:#7dd3fc;transform-origin:bottom;animation:cdsov-eq .85s ease-in-out infinite}
.cdsov .cdsov-eq i:nth-child(2){animation-delay:.18s}
.cdsov .cdsov-eq i:nth-child(3){animation-delay:.36s}
@keyframes cdsov-eq{0%,100%{transform:scaleY(.28)}50%{transform:scaleY(1)}}
.cdsov .cdsov-est{flex:0 0 auto;padding:5px 10px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.14);color:#fff;font-size:11.5px;font-weight:700;white-space:nowrap}
.cdsov:not(.is-idle) .cdsov-est{display:none}
.cdsov .cdsov-close{-webkit-appearance:none;appearance:none;display:none;align-items:center;justify-content:center;align-self:center;flex:0 0 34px;width:34px;height:34px;margin:0 10px 0 0!important;padding:0!important;border:1px solid rgba(255,255,255,.16)!important;border-radius:50%!important;background:rgba(255,255,255,.07)!important;color:inherit!important;cursor:pointer;transition:background .15s ease,transform .12s ease}
.cdsov .cdsov-close:hover{background:rgba(255,255,255,.16)!important}
.cdsov .cdsov-close:active{transform:scale(.94)}
.cdsov .cdsov-close:focus-visible{outline:2px solid #ffd54a;outline-offset:2px}
.cdsov.is-load .cdsov-close,.cdsov.is-play .cdsov-close,.cdsov.is-pause .cdsov-close,.cdsov.is-end .cdsov-close{display:inline-flex}
.cdsov .cdsov-fill{position:absolute;left:0;bottom:0;height:2px;width:0;background:rgba(125,211,252,.9);transition:width .25s linear;pointer-events:none}
.cdsov:not(.is-idle) .cdsov-fill{opacity:0}
.cdsov .cdsov-panel{display:none;flex-direction:column;gap:8px;padding:10px 14px 12px;border-top:1px solid rgba(255,255,255,.1);background:rgba(0,0,0,.16)}
.cdsov.is-load .cdsov-panel,.cdsov.is-play .cdsov-panel,.cdsov.is-pause .cdsov-panel,.cdsov.is-end .cdsov-panel{display:flex;animation:cdsov-in .2s ease}
@keyframes cdsov-in{from{opacity:0;transform:translateY(-3px)}to{opacity:1;transform:translateY(0)}}
.cdsov .cdsov-tl{display:flex;align-items:center;gap:10px;width:100%}
.cdsov .cdsov-time{font-size:12px;font-weight:700;font-variant-numeric:tabular-nums;min-width:36px;color:inherit;opacity:.86;user-select:none}
.cdsov .cdsov-dur{text-align:right}
.cdsov .cdsov-seek{-webkit-appearance:none;appearance:none;flex:1 1 auto;width:100%;height:30px;margin:0;padding:0;background:transparent;cursor:pointer;touch-action:none}
.cdsov .cdsov-seek:focus-visible{outline:2px solid #ffd54a;outline-offset:2px;border-radius:6px}
.cdsov .cdsov-seek::-webkit-slider-runnable-track{height:6px;border-radius:999px;background:linear-gradient(90deg,var(--cdsov-bar,#6384ff) var(--p,0%),rgba(255,255,255,.22) var(--p,0%))}
.cdsov .cdsov-seek::-webkit-slider-thumb{-webkit-appearance:none;appearance:none;width:16px;height:16px;margin-top:-5px;border-radius:50%;background:#fff;border:2px solid var(--cdsov-bar,#6384ff);box-shadow:0 2px 6px rgba(0,0,0,.38);transition:transform .12s ease}
.cdsov .cdsov-seek:hover::-webkit-slider-thumb,.cdsov .cdsov-seek:active::-webkit-slider-thumb{transform:scale(1.18)}
.cdsov .cdsov-seek::-moz-range-track{height:6px;border-radius:999px;background:rgba(255,255,255,.22)}
.cdsov .cdsov-seek::-moz-range-progress{height:6px;border-radius:999px;background:var(--cdsov-bar,#6384ff)}
.cdsov .cdsov-seek::-moz-range-thumb{width:16px;height:16px;border-radius:50%;background:#fff;border:2px solid var(--cdsov-bar,#6384ff);box-shadow:0 2px 6px rgba(0,0,0,.38)}
.cdsov .cdsov-tools{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.cdsov .cdsov-nav,.cdsov .cdsov-meta-ctrls{display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap}
.cdsov .cdsov-chip{-webkit-appearance:none;appearance:none;display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:34px;margin:0;padding:5px 11px!important;border:1px solid rgba(255,255,255,.16)!important;border-radius:999px!important;background:rgba(255,255,255,.08)!important;color:inherit!important;font:inherit;font-size:12.5px;font-weight:700;line-height:1;cursor:pointer;transition:background .15s ease,transform .12s ease}
.cdsov .cdsov-chip:hover{background:rgba(255,255,255,.16)!important}
.cdsov .cdsov-chip:active{transform:scale(.96)}
.cdsov .cdsov-chip:focus-visible{outline:2px solid #ffd54a;outline-offset:2px}
.cdsov .cdsov-rate{min-width:52px}
.cdsov .cdsov-badge{display:inline-flex;align-items:center;padding:4px 9px;border-radius:999px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);font-size:11px;font-weight:600;color:inherit;opacity:.85;white-space:nowrap}
.cds-tts-trigger,.cds-tts-mobile-banner,.cds-tts-player,.cds-ouvir{display:none!important}
@media (max-width:480px){
  .cdsov .cdsov-card{border-radius:14px}
  .cdsov .cdsov-btn{min-height:56px;padding:9px 10px!important;gap:10px}
  .cdsov .cdsov-ico{flex-basis:38px;width:38px;height:38px}
  .cdsov .cdsov-lbl{font-size:14.5px}
  .cdsov .cdsov-sub{font-size:12px}
  .cdsov .cdsov-panel{padding:9px 11px 11px}
  .cdsov .cdsov-badge{display:none}
  .cdsov .cdsov-chip{min-height:34px;padding:5px 10px!important;font-size:12px}
}
@media (prefers-reduced-motion:reduce){.cdsov.is-load .cdsov-ico .i-load,.cdsov .cdsov-eq i,.cdsov .cdsov-panel{animation:none}.cdsov .cdsov-fill,.cdsov .cdsov-seek::-webkit-slider-thumb{transition:none}}
CSS;
	}

	private static function js(): string {
		return <<<'JS'
(function () {
  'use strict';
  if (window.cdsOuvir) return;
  var S = window.speechSynthesis || null;
  var RATES = [1, 1.25, 1.5, 1.75, 0.85], RATE = 1, TOK = 0, st = null;
  var CPS = 15.5;
  var SKIP = '.cdsov,.cds-ad-slot,.cds-ink-shop,.cds-share,.cds-share-bar,.cds-toc-wrap,.cds-ouvir,.cds-tts-player,.cds-cat-nav,.cds-achadinhos-native,.cds-tw2,.cds-discord-card,.cds-discord-widget,.cds-agenda-slot,figure,figcaption,nav,aside,pre,code,script,style,noscript,form,button,.sharedaddy,.jp-relatedposts,.yarpp-related,.wp-block-embed,.adsbygoogle,.cds-author-box,.cds-article-tags';
  var CONTENT = ['.cds-single-content', '.entry-content', '.post-content', '.single-content', '.td-post-content', '.elementor-widget-theme-post-content', 'article', 'main'];
  var LBL = { load: 'Preparando…', play: 'Pausar leitura', pause: 'Continuar ouvindo', end: 'Ouvir de novo' };
  var VOICES_CACHE = [];

  // Pré-aquece a lista de vozes do navegador (Chrome/Android devolve [] na 1ª chamada)
  function warmVoices() {
    try {
      if (S && S.getVoices) {
        var list = S.getVoices() || [];
        if (list.length) VOICES_CACHE = list;
      }
    } catch (e) {}
  }
  warmVoices();
  try {
    var savedRate = parseFloat(window.localStorage && localStorage.getItem('cdsov_rate'));
    if (savedRate && RATES.indexOf(savedRate) >= 0) RATE = savedRate;
  } catch (e) {}

  function cloudDeadKey(root) {
    return 'cdsov_cd_' + (root.getAttribute('data-ms') || '') + '|' + (root.getAttribute('data-engine-label') || '');
  }
  function isCloudDead(root) {
    if (root._cloudDead) return true;
    try {
      if (!window.sessionStorage) return false;
      var ts = parseInt(sessionStorage.getItem(cloudDeadKey(root)) || '0', 10);
      if (ts && (Date.now() - ts) < 600000) return true;
      if (ts) sessionStorage.removeItem(cloudDeadKey(root));
    } catch (e) {}
    return false;
  }
  function markCloudDead(root) {
    root._cloudDead = true;
    try {
      if (window.sessionStorage) sessionStorage.setItem(cloudDeadKey(root), String(Date.now()));
    } catch (e) {}
  }

  function u32(v) { return String.fromCharCode(v & 255, (v >> 8) & 255, (v >> 16) & 255, (v >> 24) & 255); }
  function u16(v) { return String.fromCharCode(v & 255, (v >> 8) & 255); }
  var SILENT = (function () {
    try {
      var n = 800, d = '';
      for (var i = 0; i < n; i++) d += '\x80';
      return 'data:audio/wav;base64,' + btoa('RIFF' + u32(36 + n) + 'WAVEfmt ' + u32(16) + u16(1) + u16(1) + u32(8000) + u32(8000) + u16(1) + u16(8) + 'data' + u32(n) + d);
    } catch (e) { return ''; }
  })();

  function q(el, s) { return el ? el.querySelector(s) : null; }
  function alive(t) { return !!st && st.tok === t; }
  function rateTxt() { return String(RATE).replace('.', ',') + 'x'; }
  function engName() {
    if (!st) return 'voz do aparelho';
    if (st.engine === 'ms') return st.engineLabel || (st.root && st.root.getAttribute('data-engine-label')) || 'voz na nuvem';
    return 'voz do aparelho';
  }
  function playing() { return 'Ouvindo · ' + engName() + ' · ' + rateTxt(); }
  function setText(s, v) { var n = q(st.root, s); if (n) n.textContent = v; }
  function fmt(sec) {
    if (!isFinite(sec) || sec < 0) return '0:00';
    var s = Math.floor(sec), m = Math.floor(s / 60), r = s % 60;
    return m + ':' + (r < 10 ? '0' : '') + r;
  }
  function paintRateChips() {
    var chips = document.querySelectorAll('.cdsov-rate');
    for (var i = 0; i < chips.length; i++) chips[i].textContent = rateTxt();
  }
  function pctSet(p, curSec, totSec) {
    var cl = Math.max(0, Math.min(1, p || 0));
    var f = q(st.root, '.cdsov-fill');
    if (f) f.style.width = (cl * 100).toFixed(1) + '%';
    if (!st.scrubbing) {
      var sk = q(st.root, '.cdsov-seek');
      if (sk) {
        sk.value = String(Math.round(cl * 1000));
        sk.style.setProperty('--p', (cl * 100).toFixed(1) + '%');
      }
      if (curSec != null) setText('.cdsov-cur', fmt(curSec));
      if (totSec != null && totSec > 0) setText('.cdsov-dur', fmt(totSec));
    }
    try {
      if (navigator.mediaSession && navigator.mediaSession.setPositionState && totSec > 0 && curSec != null && curSec <= totSec) {
        navigator.mediaSession.setPositionState({ duration: totSec, playbackRate: RATE, position: Math.max(0, curSec) });
      }
    } catch (e) {}
  }

  function msCps() {
    var sumW = 0, sumD = 0;
    if (st.weights && st.durs) {
      for (var k = 0; k < st.total; k++) {
        if (st.durs[k] > 0 && st.weights[k] > 0) { sumW += st.weights[k]; sumD += st.durs[k]; }
      }
    }
    return sumD > 1 ? (sumW / sumD) : CPS;
  }
  function msPartDur(k) {
    if (st.durs && st.durs[k] > 0) return st.durs[k];
    var w = (st.weights && st.weights[k]) ? st.weights[k] : (k === 0 ? 480 : 1400);
    return Math.max(2, w / msCps());
  }
  function msTotalDur() {
    if (!st.total) return parseFloat(st.root.getAttribute('data-est')) || 0;
    var sum = 0;
    for (var k = 0; k < st.total; k++) sum += msPartDur(k);
    return sum;
  }
  function msBefore(partIdx) {
    var sum = 0;
    for (var k = 0; k < partIdx; k++) sum += msPartDur(k);
    return sum;
  }
  function msSyncTimeline() {
    if (!st || st.engine !== 'ms' || !st.total) return;
    var a = st.audio;
    if (a && a.duration && isFinite(a.duration) && a.duration > 0) st.durs[st.part] = a.duration;
    var tot = msTotalDur();
    var cur = msBefore(st.part) + (a ? (a.currentTime || 0) : 0);
    if (cur > tot) cur = tot;
    pctSet(tot > 0 ? cur / tot : 0, cur, tot);
  }

  function speechTotalDur() {
    if (!st || !st.cTotal) return parseFloat(st.root.getAttribute('data-est')) || 0;
    return Math.max(3, st.cTotal / CPS);
  }
  function speechCharsBefore(idx) {
    var sum = 0;
    for (var k = 0; k < idx && k < st.cLens.length; k++) sum += st.cLens[k];
    return sum;
  }
  function speechCurSec() {
    if (!st || !st.cTotal) return 0;
    var base = speechCharsBefore(st.i) / CPS;
    var extra = 0;
    if (st.mode === 'play' && st.chunkStart && st.i < st.cLens.length) {
      var maxChunk = (st.cLens[st.i] / CPS) * 0.92;
      extra = Math.min(maxChunk, ((Date.now() - st.chunkStart) / 1000) * RATE);
    }
    return Math.min(speechTotalDur(), base + extra);
  }
  function speechSyncTimeline() {
    if (!st || st.engine !== 'speech') return;
    var tot = speechTotalDur(), cur = speechCurSec();
    pctSet(tot > 0 ? cur / tot : 0, cur, tot);
  }
  function startTick() {
    stopTick();
    st.tick = setInterval(function () {
      if (!st || st.mode !== 'play') { stopTick(); return; }
      if (st.engine === 'speech') {
        try { if (S && S.paused) S.resume(); } catch (e) {}
        speechSyncTimeline();
      }
    }, 250);
  }
  function stopTick() {
    if (st && st.tick) { clearInterval(st.tick); st.tick = null; }
  }
  function clearWatchdog() {
    if (st && st.wdStart) { clearTimeout(st.wdStart); st.wdStart = null; }
    if (st && st.wdStall) { clearTimeout(st.wdStall); st.wdStall = null; }
  }

  function ui(mode, sub, pct) {
    var r = st.root;
    st.mode = mode;
    r.className = r.className.replace(/\bis-(idle|load|play|pause|end)\b/g, ' ').replace(/\s+/g, ' ').replace(/^\s|\s$/g, '') + ' is-' + mode;
    setText('.cdsov-lbl', LBL[mode] || r.getAttribute('data-label') || 'Ouvir notícia');
    setText('.cdsov-sub', sub != null ? sub : (r.getAttribute('data-sub') || ''));
    setText('.cdsov-badge', engName());
    if (pct != null) {
      var est = st.engine === 'ms' ? msTotalDur() : (st.engine === 'speech' ? speechTotalDur() : (parseFloat(r.getAttribute('data-est')) || 0));
      pctSet(pct, est * pct, est);
    }
    var b = q(r, '.cdsov-btn');
    if (b) b.setAttribute('aria-pressed', mode === 'play' ? 'true' : 'false');
    try { if (navigator.mediaSession) navigator.mediaSession.playbackState = mode === 'play' ? 'playing' : (mode === 'pause' ? 'paused' : 'none'); } catch (e) {}
  }

  function clean(s) {
    return String(s || '').replace(/https?:\/\/\S+/g, ' ')
      .replace(/[\u2600-\u27BF\uFE0F\u200D]|\uD83C[\uDC00-\uDFFF]|\uD83D[\uDC00-\uDFFF]|\uD83E[\uDC00-\uDFFF]/g, ' ')
      .replace(/\s+/g, ' ').replace(/^\s+|\s+$/g, '');
  }
  function speakText(s) {
    return String(s || '')
      .replace(/R\$\s*(\d{1,3}(?:\.\d{3})*|\d+),(\d{2})\b/g, '$1 reais e $2 centavos')
      .replace(/R\$\s*(\d{1,3}(?:\.\d{3})*|\d+)\b/g, '$1 reais')
      .replace(/US\$\s*(\d+),(\d{2})\b/g, '$1 dólares e $2 centavos')
      .replace(/US\$\s*(\d+)\b/g, '$1 dólares')
      .replace(/\b(\d{1,2})h(\d{2})\b/g, '$1 horas e $2')
      .replace(/\b(\d{1,2})h\b/g, '$1 horas')
      .replace(/(\d+)\s*%/g, '$1 por cento')
      .replace(/\bPS5\b/g, 'PlayStation 5')
      .replace(/\bPS4\b/g, 'PlayStation 4')
      .replace(/\s*\|\s*/g, ', ');
  }
  function container(root) {
    var p = root.parentNode;
    if (p && p.querySelectorAll && p.querySelectorAll('p').length >= 2) return p;
    for (var i = 0; i < CONTENT.length; i++) {
      var el = document.querySelector(CONTENT[i]);
      if (el && el.querySelectorAll('p').length) return el;
    }
    return document.body;
  }
  var BLOCK = /^(H[1-6]|P|LI|BLOCKQUOTE|TD|TH|DT|DD)$/;
  var SKIPTAG = /^(NAV|ASIDE|FOOTER|FORM|FIGURE|FIGCAPTION|SCRIPT|STYLE|BUTTON|TIME|NOSCRIPT|SVG|IFRAME|SELECT|TEXTAREA|PRE|CODE)$/;
  var LEAD = /subtitle|subtitulo|excerpt|lead|linha-fina|standfirst|deck|resumo/i;
  var META = /(^|[\s_-])(meta|byline|author|avatar|date|share|sharing|social|breadcrumbs?|tags?|categor(y|ies)|views|reading|comments?|related|newsletter|ads?|advert|sponsor|toc)([\s_-]|$)/i;
  var SKIPCLS = /(^|\s)(cdsov|cds-ad-slot|cds-ink-shop|cds-ouvir|cds-cat-nav|cds-achadinhos-native|cds-tw2|cds-discord-card|cds-discord-widget|cds-agenda-slot|cds-author-box|cds-article-tags|wp-block-embed|cds-tts-trigger|sharedaddy|jp-relatedposts|yarpp-related|adsbygoogle)(\s|$)/;
  function cls(el) { return (typeof el.className === 'string' ? el.className : '') + ' ' + (el.id || ''); }
  function contentEl(root) {
    for (var i = 0; i < CONTENT.length - 2; i++) {
      var list = document.querySelectorAll(CONTENT[i]);
      for (var j = 0; j < list.length; j++) if (list[j].querySelector('p')) return list[j];
    }
    return document.querySelector('article') || (root && root.parentNode);
  }
  function byline(t) { return t.length < 90 && /\d{1,2}\/\d{1,2}\/\d{2,4}/.test(t) && /[·|•]/.test(t); }
  function pageText(root) {
    var c = contentEl(root);
    if (!c || !document.body) return '';
    var hs = document.getElementsByTagName('h1'), h1 = null;
    for (var k = 0; k < hs.length; k++) if (!c.contains(hs[k]) && (c.compareDocumentPosition(hs[k]) & 2)) h1 = hs[k];
    if (!h1) h1 = c.querySelector('h1');
    var all = document.body.getElementsByTagName('*'), out = [], on = !h1;
    for (var i = 0; i < all.length; i++) {
      var n = all[i];
      if (!on) { if (n === h1) on = true; else continue; }
      if (n !== c && !c.contains(n) && (c.compareDocumentPosition(n) & 4)) break;
      var isBlock = BLOCK.test(n.tagName) || (LEAD.test(cls(n)) && /^(DIV|SPAN)$/.test(n.tagName) && !n.querySelector('p,h2,h3,li'));
      if (!isBlock) continue;
      var skip = false;
      for (var el = n; el && el !== document.body; el = el.parentNode) {
        if (el !== n && BLOCK.test(el.tagName)) { skip = true; break; }
        if (el !== c && el.contains(c)) break;
        if (SKIPTAG.test(el.tagName) || META.test(cls(el)) || SKIPCLS.test(cls(el))) { skip = true; break; }
      }
      if (skip) continue;
      var t = clean(n.innerText || n.textContent);
      if (!t || byline(t)) continue;
      out.push(/[.!?…:;]$/.test(t) ? t : t + '.');
    }
    return out.join(' ');
  }
  function collect(root) {
    var fromPage = pageText(root);
    if (fromPage.length > 80) {
      var intro0 = clean(root.getAttribute('data-intro')), dot = fromPage.indexOf('. ');
      if (intro0 && dot > 0) {
        var head = fromPage.slice(0, dot);
        if (intro0.indexOf(head) === 0) {
          var lead = intro0.slice(head.length).replace(/^[\s.]+/, '');
          if (lead && fromPage.indexOf(lead.slice(0, 60)) < 0) fromPage = head + '. ' + lead + (/[.!?…]$/.test(lead) ? '' : '.') + fromPage.slice(dot + 1);
        }
      }
      return fromPage;
    }
    var c = container(root), out = [], list = c.querySelectorAll('h2,h3,h4,h5,h6,p,li,blockquote');
    for (var i = 0; i < list.length; i++) {
      var n = list[i];
      if (n.closest && n.closest(SKIP)) continue;
      var up = n.parentNode && n.parentNode.closest ? n.parentNode.closest('p,li,blockquote') : null;
      if (up && c.contains(up)) continue;
      var t = clean(n.innerText || n.textContent);
      if (t) out.push(/[.!?…:;]$/.test(t) ? t : t + '.');
    }
    var body = out.join(' ') || clean(c.innerText || c.textContent);
    var intro = clean(root.getAttribute('data-intro'));
    if (intro && body.indexOf(intro.slice(0, 60)) !== 0) body = intro + (/[.!?…]$/.test(intro) ? ' ' : '. ') + body;
    return body;
  }
  function split(text) {
    var MAX = 130, raw = [], out = [], m = text.match(/[\s\S]*?[.!?…;:]+(?=\s|$)|[\s\S]+$/g) || [text];
    for (var i = 0; i < m.length; i++) {
      var s = m[i].replace(/^\s+|\s+$/g, '');
      while (s.length > MAX) {
        var cut = s.lastIndexOf(',', MAX);
        if (cut < 50) cut = s.lastIndexOf(' ', MAX);
        if (cut < 1) cut = MAX;
        raw.push(s.slice(0, cut + 1).replace(/\s+$/, ''));
        s = s.slice(cut + 1).replace(/^\s+/, '');
      }
      if (s) raw.push(s);
    }
    for (var j = 0; j < raw.length; j++) {
      var L = out.length - 1;
      if (L >= 0 && out[L].length + raw[j].length < 110) out[L] += ' ' + raw[j]; else out.push(raw[j]);
    }
    return out;
  }
  function voiceId(v) { return v ? ((v.voiceURI || v.name || '') + '|' + (v.lang || '')) : '__default__'; }
  function buildVoices() {
    warmVoices();
    var vs = VOICES_CACHE;
    try {
      var live = S && S.getVoices ? (S.getVoices() || []) : [];
      if (live.length) { vs = live; VOICES_CACHE = live; }
    } catch (e) {}
    var pt = [], any = [], online = navigator.onLine !== false;
    for (var i = 0; i < vs.length; i++) {
      if (/^pt[-_]?BR/i.test(vs[i].lang)) pt.push(vs[i]); else if (/^pt/i.test(vs[i].lang)) any.push(vs[i]);
    }
    if (!pt.length) pt = any;
    var score = function (v) {
      var n = v.name || '', loc = v.localService !== false, s = 1;
      if (/^pt[-_]?BR/i.test(v.lang)) s += 1;
      if (/Francisca|Antonio|Thalita|Macerio/i.test(n) && /Online|Natural/i.test(n)) s = online ? 6 : 2;
      else if (/Online.*Natural|Natural.*Online/i.test(n)) s = online ? 5 : 2;
      else if (/Neural|Natural|Enhanced|Premium/i.test(n)) s = 4;
      else if (/Google/i.test(n)) s = online ? 4 : 1;
      else if (/Microsoft|Luciana|Felipe|Joana/i.test(n)) s = 3;
      if (loc) s += 0.25;
      return s;
    };
    pt.sort(function (a, b) { return score(b) - score(a); });
    pt.push(null); // Fallback final: voz padrão do sistema operacional
    return pt;
  }
  function pickVoice() {
    if (!st) return;
    st.voiceList = buildVoices();
    st.badVoices = st.badVoices || {};
    st.voice = null;
    st.voiceIdx = st.voiceList.length - 1;
    for (var i = 0; i < st.voiceList.length; i++) {
      var id = voiceId(st.voiceList[i]);
      if (!st.badVoices[id]) {
        st.voice = st.voiceList[i];
        st.voiceIdx = i;
        return;
      }
    }
  }
  function nextVoice() {
    if (!st || !st.voiceList || !st.voiceList.length) return false;
    st.badVoices = st.badVoices || {};
    st.badVoices[voiceId(st.voice)] = true;
    for (var i = 0; i < st.voiceList.length; i++) {
      var id = voiceId(st.voiceList[i]);
      if (!st.badVoices[id]) {
        st.voice = st.voiceList[i];
        st.voiceIdx = i;
        return true;
      }
    }
    return false;
  }

  function halt() {
    if (!st) return;
    stopTick();
    clearWatchdog();
    st.tok = -1;
    st.utt = null;
    if (st.audio) { try { st.audio.onended = st.audio.ontimeupdate = st.audio.onloadedmetadata = st.audio.ondurationchange = st.audio.onerror = null; st.audio.pause(); } catch (e) {} }
    if (S) { try { if (S.speaking || S.pending) S.cancel(); } catch (e) {} }
  }
  function stop() { if (!st) return; halt(); ui('idle', null, 0); st = null; }
  function finish() { halt(); ui('end', 'Leitura concluída. Toque para ouvir de novo', 1); }

  function start(root) {
    if (st) halt();
    paintRateChips();
    st = { root: root, tok: ++TOK, mode: 'idle', req: {}, retry: {}, vErr: {}, badVoices: {}, voiceList: [], voiceIdx: 0, hasSpoken: false, durs: {}, weights: null, engineLabel: root.getAttribute('data-engine-label') || '', part: 0, total: 0, i: 0, seq: 0, scrubbing: false, pendingSeek: null, tick: null, wdStart: null, wdStall: null, utt: null, cLens: [], cTotal: 0 };
    media(root);
    var ms = root.getAttribute('data-ms');
    // Se a nuvem já falhou nesta sessão/página, vai direto síncrono para voz do aparelho (preserva o gesto do clique!)
    if (ms && !isCloudDead(root) && window.fetch && window.Audio && window.Promise) msStart(ms);
    else speechStart(0);
  }
  function pause() {
    stopTick();
    clearWatchdog();
    if (st.engine === 'ms') { try { st.audio.pause(); } catch (e) {} }
    else { st.seq++; st.utt = null; try { S.cancel(); } catch (e) {} }
    ui('pause', 'Pausado · toque para continuar');
  }
  function resume() {
    ui('play', playing());
    if (st.engine === 'ms') {
      if (!st.playingUrl) { msPlay(st.part); return; }
      var t = st.tok, p;
      try { p = st.audio.play(); } catch (e) {}
      if (p && p['catch']) p['catch'](function () { if (alive(t)) ui('pause', 'Toque para continuar'); });
    } else speakNext();
  }

  function seekToFrac(frac) {
    if (!st) return;
    var f = Math.max(0, Math.min(0.999, frac || 0));
    if (st.mode === 'end') st.mode = 'play';
    if (st.engine === 'ms') {
      if (!st.total) return;
      seekMsSeconds(f * msTotalDur());
    } else if (st.engine === 'speech' && st.chunks && st.chunks.length) {
      var targetChar = f * st.cTotal, acc = 0, idx = 0;
      for (var k = 0; k < st.cLens.length; k++) {
        if (acc + st.cLens[k] >= targetChar) { idx = k; break; }
        acc += st.cLens[k];
        idx = k;
      }
      st.i = idx;
      st.chunkStart = Date.now();
      speechSyncTimeline();
      if (st.mode === 'play') {
        st.seq++;
        clearWatchdog();
        try { S.cancel(); } catch (e) {}
        var t = st.tok;
        setTimeout(function () { if (alive(t) && st.mode === 'play') speakNext(); }, 120);
      }
    }
  }
  function seekMsSeconds(sec) {
    if (!st || st.engine !== 'ms' || !st.total) return;
    var tot = msTotalDur();
    var target = Math.max(0, Math.min(Math.max(0, tot - 0.2), sec));
    var acc = 0, targetPart = st.total - 1, offset = 0;
    for (var k = 0; k < st.total; k++) {
      var pd = msPartDur(k);
      if (acc + pd > target || k === st.total - 1) {
        targetPart = k;
        offset = Math.max(0, target - acc);
        break;
      }
      acc += pd;
    }
    var a = st.audio;
    if (targetPart === st.part && st.playingUrl && a) {
      var maxT = (a.duration && isFinite(a.duration)) ? Math.max(0, a.duration - 0.15) : offset;
      try { a.currentTime = Math.min(offset, maxT); } catch (e) {}
      msSyncTimeline();
      if (st.mode === 'play' && a.paused) resume();
    } else {
      st.pendingSeek = offset;
      pctSet(tot > 0 ? target / tot : 0, target, tot);
      msPlay(targetPart);
    }
  }
  function skipSeconds(delta) {
    if (!st) return;
    if (st.engine === 'ms' && st.total) {
      var cur = msBefore(st.part) + (st.audio ? (st.audio.currentTime || 0) : 0);
      seekMsSeconds(cur + delta);
    } else if (st.engine === 'speech' && st.cTotal) {
      var tot = speechTotalDur();
      var target = Math.max(0, Math.min(tot, speechCurSec() + delta));
      seekToFrac(tot > 0 ? target / tot : 0);
    }
  }

  function applyPendingSeek(a) {
    if (!st || st.pendingSeek == null || !a) return;
    var target = st.pendingSeek;
    st.pendingSeek = null;
    if (a.duration && isFinite(a.duration) && a.duration > 0) {
      st.durs[st.part] = a.duration;
      target = Math.min(target, Math.max(0, a.duration - 0.15));
    }
    try { a.currentTime = Math.max(0, target); } catch (e) {}
  }
  function msStart(url) {
    var t = st.tok, a;
    st.engine = 'ms'; st.url = url; st.playingUrl = null;
    try { a = st.audio = new Audio(); } catch (e) { speechStart(0); return; }
    a.preload = 'auto';
    if (SILENT) { try { a.src = SILENT; var p = a.play(); if (p && p['catch']) p['catch'](function () {}); } catch (e) {} }
    ui('load', 'Preparando a voz…', 0);
    a.onloadedmetadata = function () {
      if (!alive(t) || !st.playingUrl) return;
      if (a.duration && isFinite(a.duration) && a.duration > 0) st.durs[st.part] = a.duration;
      try { a.playbackRate = RATE; } catch (e) {}
      applyPendingSeek(a);
      msSyncTimeline();
    };
    a.ondurationchange = function () {
      if (!alive(t) || !st.playingUrl) return;
      if (a.duration && isFinite(a.duration) && a.duration > 0) { st.durs[st.part] = a.duration; msSyncTimeline(); }
    };
    a.onended = function () { if (!alive(t) || !st.playingUrl) return; if (st.part + 1 < st.total) msPlay(st.part + 1); else finish(); };
    a.ontimeupdate = function () { if (!alive(t) || !st.playingUrl || !st.total) return; msSyncTimeline(); };
    a.onerror = function () { if (alive(t) && st.playingUrl && String(a.src).indexOf('data:') !== 0) fallback(); };
    msPlay(0);
  }
  function getPart(n) {
    if (st.req[n]) return st.req[n];
    var t = st.tok, url = st.url, post = st.root.getAttribute('data-post'), tries = 0, req = st.req;
    var p = new Promise(function (ok, bad) {
      function go() {
        if (!alive(t)) { bad(new Error('cancelado')); return; }
        fetch(url + (url.indexOf('?') < 0 ? '?' : '&') + 'post=' + encodeURIComponent(post) + '&part=' + n + '&_=' + Date.now(), { credentials: 'same-origin', cache: 'no-store' })
          .then(function (r) { return r.json().then(function (d) { if (!r.ok) throw new Error((d && d.message) || ('HTTP ' + r.status)); return d; }); })
          .then(function (d) {
            if (d && d.pending && tries++ < 30) { setTimeout(go, 1000); return; }
            if (!d || !d.url) throw new Error('sem áudio');
            ok(d);
          })['catch'](bad);
      }
      go();
    });
    req[n] = p;
    p['catch'](function () { if (req[n] === p) delete req[n]; });
    return p;
  }
  function msPlay(n) {
    var t = st.tok;
    getPart(n).then(function (d) {
      if (!alive(t)) return;
      var a = st.audio;
      st.total = d.total || 1; st.part = n; st.playingUrl = d.url;
      if (d.engine_label) st.engineLabel = d.engine_label;
      if (Array.isArray(d.weights) && d.weights.length === st.total) st.weights = d.weights;
      a.src = d.url;
      try { a.defaultPlaybackRate = RATE; a.playbackRate = RATE; } catch (e) {}
      if (n + 1 < st.total) getPart(n + 1);
      if (st.mode === 'pause') { msSyncTimeline(); return; }
      var p;
      try { p = a.play(); } catch (e) { fallback(); return; }
      if (p && p.then) {
        p.then(function () {
          if (!alive(t)) return;
          try { a.playbackRate = RATE; } catch (e) {}
          applyPendingSeek(a);
          ui('play', playing());
          msSyncTimeline();
        }, function (e) {
          if (!alive(t)) return;
          var nm = e && e.name;
          if (nm === 'NotAllowedError') ui('pause', 'Toque para começar a ouvir');
          else if (nm !== 'AbortError') fallback();
        });
      } else {
        applyPendingSeek(a);
        ui('play', playing());
        msSyncTimeline();
      }
    }, function () { if (alive(t)) fallback(); });
  }
  function fallback() {
    if (!st || st.engine !== 'ms') return;
    markCloudDead(st.root);
    var frac = st.total ? st.part / st.total : 0, a = st.audio;
    st.playingUrl = null;
    if (a) { try { a.onended = a.ontimeupdate = a.onloadedmetadata = a.ondurationchange = a.onerror = null; a.pause(); } catch (e) {} }
    speechStart(frac, true);
  }

  function speechStart(frac, fromAsyncFallback) {
    st.engine = 'speech';
    st.engineLabel = 'Voz do aparelho';
    if (!S || !window.SpeechSynthesisUtterance) { ui('idle', 'Este navegador não tem voz. Abra a notícia no Chrome ou no Safari.', 0); return; }
    st.chunks = split(collect(st.root));
    if (!st.chunks.length) { ui('idle', 'Não encontrei o texto desta notícia.', 0); return; }
    st.cLens = []; st.cTotal = 0;
    for (var k = 0; k < st.chunks.length; k++) {
      var len = Math.max(1, st.chunks[k].length);
      st.cLens.push(len); st.cTotal += len;
    }
    st.i = Math.min(st.chunks.length - 1, Math.max(0, Math.floor((frac || 0) * st.chunks.length)));
    st.retry = {};
    st.vErr = {};
    st.hasSpoken = false;
    pickVoice();
    ui('play', playing(), st.cTotal ? speechCharsBefore(st.i) / st.cTotal : 0);
    var busy = false;
    try { busy = S.speaking || S.pending; } catch (e) {}
    if (busy) {
      try { S.cancel(); } catch (e) {}
      var t = st.tok;
      setTimeout(function () { if (alive(t)) speakNext(fromAsyncFallback); }, 150);
    } else speakNext(fromAsyncFallback);
  }
  function speakNext(fromAsyncFallback) {
    if (!st || st.engine !== 'speech' || st.mode !== 'play') return;
    if (st.i >= st.chunks.length) { finish(); return; }
    clearWatchdog();
    var my = ++st.seq, i = st.i, txt = speakText(st.chunks[i]), t0 = Date.now(), t = st.tok, u, started = false;
    st.chunkStart = 0;
    try { u = new SpeechSynthesisUtterance(txt); } catch (e) { ui('idle', 'Não consegui usar a voz deste navegador.', 0); return; }
    // Mantém referência forte para evitar Garbage Collection do Chrome no meio da frase!
    st.utt = u;
    u.lang = 'pt-BR'; u.rate = RATE;
    if (st.voice) u.voice = st.voice;
    u.onstart = function () {
      if (!alive(t) || my !== st.seq) return;
      started = true;
      st.hasSpoken = true;
      st.chunkStart = Date.now();
      if (st.wdStart) { clearTimeout(st.wdStart); st.wdStart = null; }
    };
    u.onend = function () {
      if (!alive(t) || my !== st.seq || st.mode !== 'play') return;
      clearWatchdog();
      if (Date.now() - t0 < 250 && txt.length > 15 && (st.retry[i] || 0) < 2) {
        st.retry[i] = (st.retry[i] || 0) + 1;
        if (st.retry[i] >= 2) nextVoice();
        setTimeout(function () { if (alive(t) && my === st.seq) speakNext(); }, 150);
        return;
      }
      st.hasSpoken = true;
      st.i = i + 1;
      st.chunkStart = 0;
      speechSyncTimeline();
      speakNext();
    };
    u.onerror = function (e) {
      if (!alive(t) || my !== st.seq) return;
      clearWatchdog();
      var er = e && e.error;
      if (er === 'interrupted' || er === 'canceled') return;
      if (er === 'not-allowed') { stopTick(); ui('pause', 'Toque para começar a ouvir'); return; }
      if ((st.vErr[i] || 0) < 3 && nextVoice()) {
        st.vErr[i] = (st.vErr[i] || 0) + 1;
        try { S.cancel(); } catch (x) {}
        setTimeout(function () { if (alive(t) && my === st.seq && st.mode === 'play') speakNext(); }, 120);
        return;
      }
      st.i = i + 1;
      speakNext();
    };
    speechSyncTimeline();
    startTick();
    try {
      if (S.paused) { try { S.resume(); } catch (e) {} }
      S.speak(u);
    } catch (e) {
      stopTick();
      ui('idle', 'Não consegui usar a voz deste navegador.', 0);
      return;
    }
    // Detector universal de início: se a voz não iniciar (bloqueio de gesto ou voz remota travada), reage sozinho
    var startWait = (fromAsyncFallback && !st.hasSpoken) ? 1800 : 2600;
    st.wdStart = setTimeout(function () {
      if (!alive(t) || my !== st.seq || st.mode !== 'play' || started) return;
      try { if (S.speaking) return; } catch (e) {}
      if (fromAsyncFallback && !st.hasSpoken) {
        stopTick();
        ui('pause', 'Toque mais uma vez para ouvir (voz do aparelho)');
        return;
      }
      if (nextVoice()) {
        try { S.cancel(); } catch (e) {}
        setTimeout(function () { if (alive(t) && my === st.seq && st.mode === 'play') speakNext(); }, 120);
        return;
      }
      if (!st.hasSpoken) {
        stopTick();
        ui('idle', 'Nenhuma voz ativa neste navegador. Abra a notícia no Chrome, Edge ou Safari.', 0);
        return;
      }
      st.i = i + 1;
      speechSyncTimeline();
      speakNext();
    }, startWait);
    // Watchdog anti-travamento do Chrome (evita ficar travado para sempre se onend não disparar)
    var maxMs = Math.max(12000, Math.round((txt.length / Math.max(6, CPS * 0.45 * RATE)) * 1000) + 6000);
    st.wdStall = setTimeout(function () {
      if (!alive(t) || my !== st.seq || st.mode !== 'play') return;
      try { if (S.speaking) { S.cancel(); } } catch (e) {}
      st.i = i + 1;
      speechSyncTimeline();
      speakNext();
    }, maxMs);
  }

  function media(root) {
    if (!navigator.mediaSession || !window.MediaMetadata) return;
    try {
      navigator.mediaSession.metadata = new MediaMetadata({ title: clean(root.getAttribute('data-intro')).split('. ')[0] || document.title, artist: root.getAttribute('data-site') || '', album: 'Ouvir notícia' });
      navigator.mediaSession.setActionHandler('play', function () { if (st && st.mode === 'pause') resume(); });
      navigator.mediaSession.setActionHandler('pause', function () { if (st && st.mode === 'play') pause(); });
      navigator.mediaSession.setActionHandler('stop', function () { stop(); });
      navigator.mediaSession.setActionHandler('seekbackward', function (d) { skipSeconds(-((d && d.seekOffset) || 15)); });
      navigator.mediaSession.setActionHandler('seekforward', function (d) { skipSeconds((d && d.seekOffset) || 15); });
      navigator.mediaSession.setActionHandler('seekto', function (d) {
        if (!st || !d || d.seekTime == null) return;
        if (st.engine === 'ms') seekMsSeconds(d.seekTime);
        else if (st.engine === 'speech') { var tot = speechTotalDur(); seekToFrac(tot > 0 ? d.seekTime / tot : 0); }
      });
    } catch (e) {}
  }

  window.cdsOuvir = function (btn) {
    var root = btn;
    while (root && !(root.classList && root.classList.contains('cdsov'))) root = root.parentNode;
    if (!root) return;
    if (st && st.root === root) {
      if (st.mode === 'play') { pause(); return; }
      if (st.mode === 'pause') { resume(); return; }
      if (st.mode === 'load') { stop(); return; }
    }
    start(root);
  };
  window.cdsOuvirScrub = function (input) {
    if (!st || !input) return;
    st.scrubbing = true;
    var f = Math.max(0, Math.min(1, parseFloat(input.value) / 1000));
    input.style.setProperty('--p', (f * 100).toFixed(1) + '%');
    var tot = st.engine === 'ms' ? msTotalDur() : speechTotalDur();
    setText('.cdsov-cur', fmt(f * tot));
  };
  window.cdsOuvirSeek = function (input) {
    if (!st || !input) return;
    st.scrubbing = false;
    var f = Math.max(0, Math.min(1, parseFloat(input.value) / 1000));
    seekToFrac(f);
  };
  window.cdsOuvirSkip = function (delta) { skipSeconds(Number(delta) || 0); };
  window.cdsOuvirRate = function () {
    RATE = RATES[(RATES.indexOf(RATE) + 1) % RATES.length];
    try { if (window.localStorage) localStorage.setItem('cdsov_rate', String(RATE)); } catch (e) {}
    paintRateChips();
    if (!st) return;
    if (st.engine === 'ms' && st.audio) { try { st.audio.defaultPlaybackRate = RATE; st.audio.playbackRate = RATE; } catch (e) {} }
    else if (st.engine === 'speech' && st.mode === 'play') {
      st.seq++;
      clearWatchdog();
      try { S.cancel(); } catch (e) {}
      var t = st.tok;
      setTimeout(function () { if (alive(t) && st.mode === 'play') speakNext(); }, 150);
    }
    if (st.mode === 'play') ui('play', playing());
  };
  window.cdsOuvirStop = function () { stop(); };

  document.addEventListener('keydown', function (e) {
    if (!st || !st.root || !e.target || !st.root.contains(e.target)) return;
    if (e.target.tagName === 'INPUT') return;
    if (e.key === 'ArrowLeft') { e.preventDefault(); skipSeconds(-15); }
    else if (e.key === 'ArrowRight') { e.preventDefault(); skipSeconds(15); }
  });

  if (S && S.addEventListener) S.addEventListener('voiceschanged', function () { warmVoices(); if (st && st.engine === 'speech' && !st.voice) pickVoice(); });
  window.addEventListener('pagehide', function () { stopTick(); clearWatchdog(); if (S) { try { S.cancel(); } catch (e) {} } });

  function late() {
    paintRateChips();
    var w = document.getElementById('cdsov-late');
    if (!w) return;
    var blk = w.querySelector('.cdsov');
    if (!blk) return;
    var c = null;
    for (var i = 0; i < CONTENT.length - 2 && !c; i++) c = document.querySelector(CONTENT[i]);
    if (c) c.insertBefore(blk, c.firstChild);
    else {
      var h = document.querySelector('h1');
      if (h && h.parentNode) h.parentNode.insertBefore(blk, h.nextSibling);
      else { w.removeAttribute('hidden'); return; }
    }
    if (w.parentNode) w.parentNode.removeChild(w);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', late); else late();
})();
JS;
	}
}

function cdsov_render(): void {
	CDSOV::render_once();
}

CDSOV::boot();

register_activation_hook( __FILE__, static function () {
	delete_transient( 'cdsov_theme_tts' );
	CDSOV::cb_clear_all();
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'wp_cache_flush' ) ) wp_cache_flush();
} );
