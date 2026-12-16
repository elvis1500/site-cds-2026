<?php
/**
 * Cidade dos Sims — Motor de Performance & Core Web Vitals (v5.6.4)
 *
 * Ataca diretamente os gargalos reais medidos no PageSpeed Insights / CrUX:
 * - Desktop LCP: preload <link rel="preload" as="image" fetchpriority="high"> da imagem LCP
 *   (1º slide da Home ou capa do Post), Google Fonts não bloqueantes e limpeza de assets WP.
 * - Mobile CLS: fallback métrico de fontes (@font-face size-adjust) sem FOUT reflow e
 *   resolução cacheada de dimensões width/height para imagens customizadas.
 * - Payload & INP: entrega automática de JS pré-minificado (assets/dist/*.min.js) com
 *   estratégia defer nativa (WP 6.3+) e remoção de wp-emoji / dashicons para visitantes.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Performance;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CoreWebVitals {

	private static bool $booted = false;

	/** Handles de fontes externas que carregam de forma assíncrona (não bloqueiam LCP). */
	private const ASYNC_FONT_HANDLES = [ 'cds-gfonts', 'cds-creator-fonts' ];

	/** Handles de scripts do tema seguros para carregar com `defer` no front-end. */
	private const DEFER_SCRIPT_HANDLES = [
		'cds-main',
		'cds-toc',
		'cds-core-front-js',
		'cds-reserva-ink',
		'cds-achad-native',
		'cds-prisma',
	];

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		// 1. Preload da imagem LCP no topo do <head> (Desktop & Mobile LCP)
		add_action( 'wp_head', [ __CLASS__, 'preload_lcp_image' ], 2 );

		// 2. Fallback métrico de fontes (zera FOUT layout shift / CLS ao carregar Google Fonts)
		add_action( 'wp_head', [ __CLASS__, 'output_font_fallback_metrics' ], 3 );

		// 3. Google Fonts não bloqueantes (media="print" onload="this.media='all'")
		add_filter( 'style_loader_tag', [ __CLASS__, 'make_google_fonts_non_blocking' ], 15, 4 );

		// 4. Limpeza de peso morto do WordPress Core no front-end (wp-emoji, dashicons, wp-embed)
		add_action( 'init', [ __CLASS__, 'disable_wp_emojis' ], 5 );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'dequeue_unused_wp_assets' ], 100 );

		// 5. Estratégia `defer` nos scripts do tema (compatível com WP 6.0+ e mod_pagespeed)
		add_filter( 'script_loader_tag', [ __CLASS__, 'add_defer_to_theme_scripts' ], 15, 2 );
	}

	/**
	 * Retorna URL + versão do arquivo minificado em assets/dist/ (com fallback automático
	 * para a fonte original se SCRIPT_DEBUG estiver ativo ou o arquivo dist não existir).
	 *
	 * @return array{url:string, ver:string}
	 */
	public static function dist_asset( string $min_rel, string $src_rel ): array {
		$dir = get_template_directory();
		$uri = get_template_directory_uri();
		$dbg = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG;

		$min_rel = ltrim( $min_rel, '/' );
		$src_rel = ltrim( $src_rel, '/' );

		if ( ! $dbg && is_readable( $dir . '/' . $min_rel ) ) {
			return [
				'url' => $uri . '/' . $min_rel,
				'ver' => CDS_VERSION . '-' . (string) filemtime( $dir . '/' . $min_rel ),
			];
		}

		$src_path = $dir . '/' . $src_rel;
		return [
			'url' => $uri . '/' . $src_rel,
			'ver' => is_readable( $src_path ) ? CDS_VERSION . '-' . (string) filemtime( $src_path ) : CDS_VERSION,
		];
	}

	/**
	 * Resolve e armazena em cache (transient 7 dias) as dimensões reais (width/height)
	 * de uma URL de imagem hospedada no WordPress para zerar CLS.
	 *
	 * @return array{0:int, 1:int}
	 */
	public static function resolve_image_dims( string $url ): array {
		$url = trim( $url );
		if ( $url === '' ) {
			return [ 0, 0 ];
		}
		static $memo = [];
		if ( isset( $memo[ $url ] ) ) {
			return $memo[ $url ];
		}

		$cache_key = 'cds_imgdim_' . substr( md5( $url ), 0, 18 );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) && count( $cached ) === 2 ) {
			$memo[ $url ] = [ (int) $cached[0], (int) $cached[1] ];
			return $memo[ $url ];
		}

		$dims = [ 0, 0 ];
		if ( function_exists( 'attachment_url_to_postid' ) ) {
			$att_id = attachment_url_to_postid( $url );
			if ( $att_id > 0 ) {
				$src = wp_get_attachment_image_src( $att_id, 'full' );
				if ( is_array( $src ) && ! empty( $src[1] ) && ! empty( $src[2] ) ) {
					$dims = [ (int) $src[1], (int) $src[2] ];
				}
			}
		}

		set_transient( $cache_key, $dims, $dims[0] > 0 ? 7 * DAY_IN_SECONDS : HOUR_IN_SECONDS );
		$memo[ $url ] = $dims;
		return $dims;
	}

	/**
	 * Preload de altíssima prioridade da imagem LCP da página atual (Home ou Post único).
	 * Permite que o navegador comece a baixar o hero em paralelo com o CSS já no t=0ms.
	 */
	public static function preload_lcp_image(): void {
		if ( is_admin() || is_feed() ) {
			return;
		}

		$att_id = 0;
		$size   = 'cds-hero';
		$sizes  = '(max-width: 767px) 100vw, 1240px';

		if ( is_singular( 'post' ) ) {
			$post_id = (int) get_queried_object_id();
			if ( $post_id > 0 && has_post_thumbnail( $post_id ) ) {
				$layout = (string) get_post_meta( $post_id, '_cds34_featured_layout', true );
				if ( $layout === '' ) {
					$layout = (string) get_theme_mod( 'cds34_featured_layout', 'overlay' );
				}
				if ( $layout !== 'hidden' ) {
					$att_id = (int) get_post_thumbnail_id( $post_id );
				}
			}
		} elseif ( is_home() && ! is_paged() ) {
			if ( get_theme_mod( 'cds_banner_enabled', true ) && function_exists( 'cds_get_banner_posts' ) ) {
				$num = absint( get_theme_mod( 'cds_banner_num_posts', 8 ) );
				$q   = cds_get_banner_posts( $num );
				if ( $q instanceof \WP_Query && ! empty( $q->posts[0] ) && has_post_thumbnail( $q->posts[0]->ID ) ) {
					$att_id = (int) get_post_thumbnail_id( $q->posts[0]->ID );
				}
			} else {
				global $wp_query;
				if ( $wp_query instanceof \WP_Query && ! empty( $wp_query->posts[0] ) && has_post_thumbnail( $wp_query->posts[0]->ID ) ) {
					$att_id = (int) get_post_thumbnail_id( $wp_query->posts[0]->ID );
					$size   = 'cds-card';
					$sizes  = '(max-width: 767px) 100vw, 800px';
				}
			}
		}

		if ( $att_id <= 0 ) {
			return;
		}

		$src = wp_get_attachment_image_src( $att_id, $size );
		if ( ! is_array( $src ) || empty( $src[0] ) ) {
			return;
		}

		$srcset = (string) wp_get_attachment_image_srcset( $att_id, $size );
		$tag    = '<link rel="preload" as="image" href="' . esc_url( $src[0] ) . '"';
		if ( $srcset !== '' ) {
			$tag .= ' imagesrcset="' . esc_attr( $srcset ) . '" imagesizes="' . esc_attr( $sizes ) . '"';
		}
		$tag .= ' fetchpriority="high">' . "\n";
		echo $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Todos os atributos escapados acima.
	}

	/**
	 * Métricas ajustadas de fonte local para evitar salto de linha (FOUT CLS)
	 * enquanto Outfit / DM Sans / Rubik terminam o download assíncrono.
	 */
	public static function output_font_fallback_metrics(): void {
		if ( is_admin() ) {
			return;
		}
		echo "<style id=\"cds-font-metrics\">"
			. "@font-face{font-family:'Outfit Fallback';src:local('Segoe UI'),local('Roboto'),local('Helvetica Neue'),local('Arial');size-adjust:101%;ascent-override:96%;descent-override:24%;line-gap-override:0%;font-display:swap}"
			. "@font-face{font-family:'Rubik Fallback';src:local('Segoe UI'),local('Roboto'),local('Arial');size-adjust:103%;ascent-override:92%;descent-override:24%;line-gap-override:0%;font-display:swap}"
			. "</style>\n";
	}

	/**
	 * Carrega Google Fonts sem bloquear o primeiro render (reduz Desktop LCP em 300–700ms).
	 */
	public static function make_google_fonts_non_blocking( string $html, string $handle, string $href, string $media ): string {
		if ( is_admin() || ! in_array( $handle, self::ASYNC_FONT_HANDLES, true ) ) {
			return $html;
		}
		if ( strpos( $html, 'onload=' ) !== false ) {
			return $html;
		}
		$async = sprintf(
			'<link rel="stylesheet" id="%1$s-css" href="%2$s" media="print" onload="this.media=\'all\'" />' . "\n"
			. '<noscript><link rel="stylesheet" href="%2$s" media="%3$s" /></noscript>' . "\n",
			esc_attr( $handle ),
			esc_url( $href ),
			esc_attr( $media ?: 'all' )
		);
		return $async;
	}

	/**
	 * Remove scripts e estilos legados de emojis do WordPress Core (~20 KB economizados).
	 */
	public static function disable_wp_emojis(): void {
		if ( is_admin() ) {
			return;
		}
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}

	/**
	 * Remove folhas e scripts do WP Core não utilizados por visitantes anônimos.
	 */
	public static function dequeue_unused_wp_assets(): void {
		if ( is_admin() ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			wp_deregister_style( 'dashicons' );
		}
		if ( ! is_singular() ) {
			wp_deregister_script( 'wp-embed' );
		}
	}

	/**
	 * Garante atributo `defer` nos scripts do tema no front-end sem quebrar scripts inline.
	 */
	public static function add_defer_to_theme_scripts( string $tag, string $handle ): string {
		if ( is_admin() || ! in_array( $handle, self::DEFER_SCRIPT_HANDLES, true ) ) {
			return $tag;
		}
		if ( strpos( $tag, ' defer' ) !== false || strpos( $tag, ' async' ) !== false ) {
			return $tag;
		}
		return str_replace( '<script ', '<script defer ', $tag );
	}
}

CoreWebVitals::boot();
