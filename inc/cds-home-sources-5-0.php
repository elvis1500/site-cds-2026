<?php
/**
 * Cidade dos Sims 5.0.1 — escolha do que aparece na home.
 *
 * Personalizador → Página inicial e notícias → "Fontes da home":
 *   • Últimas Notícias: categorias e/ou tags (vazio = todos os posts)
 *   • Título e ordem cronológica da seção
 *   • Esconder da grade os posts que já estão no banner
 * Personalizador → Banner rotativo:
 *   • Categorias (já existia) + Tags (novo)
 *
 * Regra de combinação: post entra se estiver em QUALQUER categoria marcada
 * OU tiver QUALQUER tag marcada. A mesma regra vale para a página 1, para o
 * "Carregar mais" e para a exclusão do banner, então nada se repete.
 *
 * Também corrige: a exclusão do banner dependia de um transient gravado
 * DEPOIS da query da grade (no header). Na primeira visita após expirar,
 * os posts do banner apareciam repetidos na grade. Agora os IDs são
 * calculados na hora, com o mesmo critério do banner.
 */
defined( 'ABSPATH' ) || exit;

/** IDs inteiros a partir de "1,2,3". */
function cds50_ids( string $mod ): array {
    $raw = (string) get_theme_mod( $mod, '' );
    return array_values( array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
}

/** tax_query "categoria OU tag"; vazio quando nada foi escolhido. */
function cds50_tax_query( array $cats, array $tags ): array {
    $clauses = [];
    if ( $cats ) {
        $clauses[] = [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => $cats, 'include_children' => true ];
    }
    if ( $tags ) {
        $clauses[] = [ 'taxonomy' => 'post_tag', 'field' => 'term_id', 'terms' => $tags ];
    }
    if ( ! $clauses ) {
        return [];
    }
    return count( $clauses ) > 1 ? array_merge( [ 'relation' => 'OR' ], $clauses ) : $clauses;
}

/** Argumentos do banner (usados pelo header e pela exclusão na grade). */
function cds50_banner_query_args( int $limit ): array {
    $args = [
        'post_type'           => 'post',
        'posts_per_page'      => max( 1, $limit ),
        'post_status'         => 'publish',
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
        'orderby'             => 'date',
        'order'               => 'DESC',
    ];
    $tax = cds50_tax_query( cds50_ids( 'cds_banner_categories' ), cds50_ids( 'cds_banner_tags' ) );
    if ( $tax ) {
        $args['tax_query'] = $tax;
    }
    return $args;
}

/** IDs que o banner mostra agora (1 query leve por requisição). */
function cds50_banner_post_ids(): array {
    static $ids = null;
    if ( $ids !== null ) {
        return $ids;
    }
    $ids = [];
    if ( ! get_theme_mod( 'cds_banner_enabled', true ) ) {
        return $ids;
    }
    $args           = cds50_banner_query_args( absint( get_theme_mod( 'cds_banner_num_posts', 8 ) ) );
    $args['fields'] = 'ids';
    $ids            = array_map( 'absint', ( new WP_Query( $args ) )->posts );
    return $ids;
}

/** Ordem cronológica escolhida no Personalizador (padrão: mais recentes primeiro). */
function cds50_home_news_order(): string {
    $order = strtoupper( (string) get_theme_mod( 'cds_home_news_order', 'DESC' ) );
    return in_array( $order, [ 'ASC', 'DESC' ], true ) ? $order : 'DESC';
}

/** Argumentos extras da grade "Últimas Notícias" (página 1 e Carregar mais). */
function cds50_home_news_args(): array {
    // A query principal e o AJAX compartilham a mesma ordenação por data.
    // Posts fixos não podem furar a sequência cronológica da grade.
    $args = [
        'orderby'             => 'date',
        'order'               => cds50_home_news_order(),
        'ignore_sticky_posts' => true,
    ];
    $tax  = cds50_tax_query( cds50_ids( 'cds_home_news_cats' ), cds50_ids( 'cds_home_news_tags' ) );
    if ( $tax ) {
        $args['tax_query'] = $tax;
    }
    if ( get_theme_mod( 'cds_home_news_hide_banner', true ) ) {
        $exclude = cds50_banner_post_ids();
        if ( $exclude ) {
            $args['post__not_in'] = $exclude;
        }
    }
    return $args;
}

/** Título da seção na home. */
function cds50_home_news_title(): string {
    $t = trim( (string) get_theme_mod( 'cds_home_news_title', '' ) );
    return $t !== '' ? $t : __( 'Últimas Notícias', 'cidadedosims' );
}

add_action( 'customize_register', static function ( WP_Customize_Manager $wp ): void {
    if ( ! class_exists( 'CDS_Category_Picker' ) ) {
        return;
    }

    // ── Banner: tags (categorias já existem em cds_hero_banner) ──
    if ( $wp->get_section( 'cds_hero_banner' ) ) {
        $wp->add_setting( 'cds_banner_tags', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
        $c = new CDS_Category_Picker( $wp, 'cds_banner_tags', [
            'label'       => __( 'Tags do Banner', 'cidadedosims' ),
            'description' => __( 'Somam com as categorias acima: entra o post que estiver em qualquer categoria OU tag marcada. Tudo vazio = posts mais recentes.', 'cidadedosims' ),
            'section'     => 'cds_hero_banner',
            'priority'    => 11,
        ] );
        $c->taxonomy = 'post_tag';
        $wp->add_control( $c );
        $cat = $wp->get_control( 'cds_banner_categories' );
        if ( $cat ) {
            $cat->priority    = 10;
            $cat->description = __( 'Marque uma ou mais. Vazio = todas.', 'cidadedosims' );
        }
    }

    // ── Últimas Notícias ──
    $wp->add_section( 'cds50_home_sources', [
        'title'       => __( 'Fontes da home (Últimas Notícias)', 'cidadedosims' ),
        'description' => __( 'Escolha as categorias e/ou tags, o título e a ordem cronológica dos posts da página inicial. Nada marcado = todos os posts.', 'cidadedosims' ),
        'priority'    => 5,
    ] );
    $wp->add_setting( 'cds_home_news_title', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp->add_control( 'cds_home_news_title', [
        'label'       => __( 'Título da seção', 'cidadedosims' ),
        'section'     => 'cds50_home_sources',
        'type'        => 'text',
        'input_attrs' => [ 'placeholder' => __( 'Últimas Notícias', 'cidadedosims' ) ],
    ] );
    $wp->add_setting( 'cds_home_news_order', [
        'default'           => 'DESC',
        'sanitize_callback' => static function ( $value ): string {
            $value = strtoupper( (string) $value );
            return in_array( $value, [ 'ASC', 'DESC' ], true ) ? $value : 'DESC';
        },
    ] );
    $wp->add_control( 'cds_home_news_order', [
        'label'       => __( 'Ordem das publicações', 'cidadedosims' ),
        'description' => __( 'A ordem escolhida também será mantida ao carregar mais notícias.', 'cidadedosims' ),
        'section'     => 'cds50_home_sources',
        'type'        => 'select',
        'choices'     => [
            'DESC' => __( 'Mais recentes primeiro', 'cidadedosims' ),
            'ASC'  => __( 'Mais antigas primeiro', 'cidadedosims' ),
        ],
    ] );
    $wp->add_setting( 'cds_home_news_cats', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $wp->add_control( new CDS_Category_Picker( $wp, 'cds_home_news_cats', [
        'label'   => __( 'Categorias', 'cidadedosims' ),
        'section' => 'cds50_home_sources',
    ] ) );
    $wp->add_setting( 'cds_home_news_tags', [ 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ] );
    $t = new CDS_Category_Picker( $wp, 'cds_home_news_tags', [
        'label'       => __( 'Tags', 'cidadedosims' ),
        'description' => __( 'Entra o post que estiver em qualquer categoria OU tag marcada.', 'cidadedosims' ),
        'section'     => 'cds50_home_sources',
    ] );
    $t->taxonomy = 'post_tag';
    $wp->add_control( $t );
    $wp->add_setting( 'cds_home_news_hide_banner', [ 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ] );
    $wp->add_control( 'cds_home_news_hide_banner', [
        'label'   => __( 'Não repetir na grade os posts que já estão no banner', 'cidadedosims' ),
        'section' => 'cds50_home_sources',
        'type'    => 'checkbox',
    ] );
}, 20 );

// Encaixa a seção no painel "Página inicial e notícias" (criado em PHP_INT_MAX pelo cds-admin-4-0).
add_action( 'customize_register', static function ( WP_Customize_Manager $wp ): void {
    $s = $wp->get_section( 'cds50_home_sources' );
    if ( $s && $wp->get_panel( 'cds41_home' ) ) {
        $s->panel    = 'cds41_home';
        $s->priority = 1;
    }
}, PHP_INT_MAX );
