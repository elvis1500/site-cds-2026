<?php
/**
 * Cidade dos Sims — Camada Modular de Segurança & Hardening (v5.6.4)
 *
 * Padrões: WordPress VIP, OWASP Top 10 e PHP 8.1+.
 * - Remove exposição de versão do core, RSD, WLWManifest e shortlinks.
 * - Desativa XML-RPC e bloqueia enumeração de autores (?author=N) e /wp/v2/users.
 * - Envia cabeçalhos HTTP de segurança compatíveis com Customizer, AdSense, Twitch e YouTube.
 * - Valida MIME real e bloqueia extensões duplas/executáveis em uploads.
 * - Fornece rate limiter leve (sem armazenar IP em texto puro) para proxies REST públicos.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Hardening {

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		// 1. Remoção de metadados e fingerprinting do WordPress
		add_action( 'init', [ __CLASS__, 'cleanup_head_metadata' ], 1 );
		add_filter( 'the_generator', '__return_empty_string' );
		add_filter( 'style_loader_src', [ __CLASS__, 'strip_wp_core_version' ], 9999 );
		add_filter( 'script_loader_src', [ __CLASS__, 'strip_wp_core_version' ], 9999 );

		// 2. Desativação de XML-RPC e pingbacks
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', [ __CLASS__, 'disable_xmlrpc_methods' ] );
		add_filter( 'wp_headers', [ __CLASS__, 'filter_wp_headers' ] );

		// 3. Bloqueio de enumeração de autores (/?author=1) e mensagens genéricas de login
		add_action( 'template_redirect', [ __CLASS__, 'block_author_enumeration' ], 1 );
		add_filter( 'login_errors', [ __CLASS__, 'mask_login_errors' ] );

		// 4. Cabeçalhos HTTP de segurança
		add_action( 'send_headers', [ __CLASS__, 'send_security_headers' ], 1 );

		// 5. Restrição seletiva de rotas sensíveis da REST API (/wp/v2/users)
		add_filter( 'rest_pre_dispatch', [ __CLASS__, 'protect_sensitive_rest_routes' ], 10, 3 );

		// 6. Validação real de MIME type e proteção contra extensões duplas em uploads
		add_filter( 'wp_check_filetype_and_ext', [ __CLASS__, 'validate_real_upload_mime' ], 10, 5 );
	}

	/**
	 * Remove tags desnecessárias no <head> que vazam versão e vetores legados.
	 */
	public static function cleanup_head_metadata(): void {
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
		remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	}

	/**
	 * Remove apenas a versão exata do core WordPress (?ver=6.x.y) de scripts e estilos,
	 * preservando o cache-busting do tema (CDS_VERSION / filemtime).
	 */
	public static function strip_wp_core_version( string $src ): string {
		if ( $src === '' || is_admin() ) {
			return $src;
		}
		global $wp_version;
		if ( ! is_string( $wp_version ) || $wp_version === '' ) {
			return $src;
		}
		$parsed_query = (string) wp_parse_url( $src, PHP_URL_QUERY );
		if ( $parsed_query === '' ) {
			return $src;
		}
		parse_str( $parsed_query, $params );
		if ( isset( $params['ver'] ) && (string) $params['ver'] === $wp_version ) {
			return remove_query_arg( 'ver', $src );
		}
		return $src;
	}

	/**
	 * Remove métodos perigosos de amplificação e brute force do XML-RPC.
	 *
	 * @param array<string, mixed> $methods
	 * @return array<string, mixed>
	 */
	public static function disable_xmlrpc_methods( array $methods ): array {
		unset(
			$methods['pingback.ping'],
			$methods['pingback.extensions.getPingbacks'],
			$methods['system.multicall'],
			$methods['system.listMethods'],
			$methods['system.getCapabilities']
		);
		return $methods;
	}

	/**
	 * Remove o cabeçalho X-Pingback da resposta do WordPress.
	 *
	 * @param array<string, string> $headers
	 * @return array<string, string>
	 */
	public static function filter_wp_headers( array $headers ): array {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Bloqueia enumeração de usuários via /?author=1 sem afetar visitantes autenticados
	 * nem links canônicos de arquivo de autor já conhecidos.
	 */
	public static function block_author_enumeration(): void {
		if ( is_admin() || is_user_logged_in() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Detecção passiva de probe de enumeração.
		if ( isset( $_GET['author'] ) && is_scalar( $_GET['author'] ) && preg_match( '/^\d+$/', trim( (string) $_GET['author'] ) ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/**
	 * Impede vazamento de quais nomes de usuário existem na tela de login.
	 */
	public static function mask_login_errors(): string {
		return __( 'Credenciais inválidas. Verifique seu usuário e senha.', 'cidadedosims' );
	}

	/**
	 * Envia cabeçalhos HTTP de segurança no front-end, respeitando o iframe do Personalizador.
	 */
	public static function send_security_headers(): void {
		if ( is_admin() || headers_sent() ) {
			return;
		}

		if ( function_exists( 'header_remove' ) ) {
			@header_remove( 'X-Powered-By' );
		}

		$in_customizer = function_exists( 'is_customize_preview' ) && is_customize_preview();

		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()' );
		header( 'Cross-Origin-Opener-Policy: same-origin-allow-popups' );

		if ( ! $in_customizer ) {
			header( 'X-Frame-Options: SAMEORIGIN' );
		}

		// Base segura de CSP (compatível com AdSense, Twitch, YouTube e Analytics; extensível via filtro).
		$csp_directives = [
			"frame-ancestors 'self'",
		];
		if ( is_ssl() ) {
			$csp_directives[] = 'upgrade-insecure-requests';
		}

		/**
		 * Permite adicionar diretivas CSP específicas do ambiente (ex.: default-src, script-src)
		 * via child theme ou mu-plugin sem editar o tema pai.
		 *
		 * @param string[] $csp_directives
		 */
		$csp_directives = (array) apply_filters( 'cds_security_csp_directives', $csp_directives );
		$csp_directives = array_values( array_filter( array_map( 'trim', $csp_directives ) ) );

		if ( ! $in_customizer && ! empty( $csp_directives ) ) {
			header( 'Content-Security-Policy: ' . implode( '; ', $csp_directives ) );
		}
	}

	/**
	 * Restringe rotas sensíveis da REST API (/wp/v2/users) para visitantes não autenticados,
	 * preservando rotas públicas legítimas do tema (/cds/v1/*, /cdsov/v1/*) e plugins.
	 *
	 * @param mixed            $result
	 * @param \WP_REST_Server  $server
	 * @param \WP_REST_Request $request
	 * @return mixed
	 */
	public static function protect_sensitive_rest_routes( $result, $server, $request ) {
		if ( is_user_logged_in() || current_user_can( 'list_users' ) ) {
			return $result;
		}

		$route = (string) $request->get_route();
		if ( preg_match( '#^/wp/v2/users(?:/.*)?$#i', $route ) ) {
			return new \WP_Error(
				'cds_rest_users_forbidden',
				__( 'Acesso negado à listagem de usuários.', 'cidadedosims' ),
				[ 'status' => 401 ]
			);
		}

		return $result;
	}

	/**
	 * Valida o tipo MIME real (finfo) e rejeita extensões duplas executáveis em uploads.
	 *
	 * @param array<string, mixed>      $data
	 * @param string                    $file
	 * @param string                    $filename
	 * @param array<string, string>|null $mimes
	 * @param string|false              $real_mime
	 * @return array<string, mixed>
	 */
	public static function validate_real_upload_mime( array $data, string $file, string $filename, $mimes, $real_mime = false ): array {
		// Bloqueia extensões duplas perigosas como shell.php.jpg ou payload.phtml.png
		if ( preg_match( '/\.(php[0-9]?|phtml|phar|pl|py|jsp|asp|aspx|sh|cgi|exe|htaccess)\./i', $filename ) ) {
			$data['ext']  = false;
			$data['type'] = false;
			return $data;
		}

		// Verificação real de MIME via finfo (quando o arquivo temporário existe no disco)
		$detected = is_string( $real_mime ) && $real_mime !== '' ? $real_mime : '';
		if ( $detected === '' && is_readable( $file ) && function_exists( 'finfo_open' ) ) {
			$finfo = @finfo_open( FILEINFO_MIME_TYPE );
			if ( $finfo ) {
				$probe = @finfo_file( $finfo, $file );
				@finfo_close( $finfo );
				if ( is_string( $probe ) ) {
					$detected = $probe;
				}
			}
		}

		$blocked_mimes = [
			'text/x-php',
			'application/x-php',
			'application/x-httpd-php',
			'application/x-sh',
			'application/x-executable',
			'application/x-dosexec',
			'text/html',
		];

		if ( $detected !== '' && in_array( strtolower( $detected ), $blocked_mimes, true ) ) {
			$data['ext']  = false;
			$data['type'] = false;
		}

		return $data;
	}

	/**
	 * Rate limiter leve por IP (armazenado apenas como hash com salt do WP — zero PII).
	 * Retorna true se permitido, false se excedeu o limite.
	 */
	public static function rate_limit( string $bucket, int $max_hits = 25, int $window = 60 ): bool {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : 'cli';
		$key    = 'cds_rl_' . substr( md5( $bucket . '|' . wp_hash( $remote ) ), 0, 20 );
		$hits   = (int) get_transient( $key );
		if ( $hits >= $max_hits ) {
			return false;
		}
		set_transient( $key, $hits + 1, max( 10, $window ) );
		return true;
	}

	/**
	 * Validação estrita para IDs do Google Analytics / Tag Manager (previne XSS em <script>).
	 */
	public static function sanitize_ga_id( string $raw ): string {
		$id = strtoupper( trim( sanitize_text_field( $raw ) ) );
		return preg_match( '/^(G-[A-Z0-9]{4,20}|UA-\d{4,12}-\d{1,4}|GTM-[A-Z0-9]{4,12})$/', $id ) ? $id : '';
	}
}

Hardening::boot();
