<?php
/**
 * Cidade dos Sims 4.8.3 - Achadinhos nativos do tema.
 * Mantém os produtos do plugin antigo (CPT cds_achadinho e metadados _cdsa_*).
 * Sem requisições a lojas, sem preços inventados e sem plugins obrigatórios.
 */
defined( 'ABSPATH' ) || exit;

final class CDS_Theme_Achadinhos {
    private const TYPE = 'cds_achadinho';
    private const TAX = 'cds_achadinho_category';
    private static $rendered = false;

    public static function boot() : void {
        add_action( 'init', [ __CLASS__, 'register_products' ], 12 );
        add_action( 'add_meta_boxes', [ __CLASS__, 'register_metaboxes' ], 20 );
        add_action( 'add_meta_boxes', [ __CLASS__, 'remove_old_metabox' ], 99 );
        add_action( 'save_post_' . self::TYPE, [ __CLASS__, 'save_product' ], 10, 2 );
        add_action( 'save_post', [ __CLASS__, 'save_placement' ], 10, 2 );
        add_action( 'customize_register', [ __CLASS__, 'customizer' ], 40 );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ], 100 );
        // Se o plugin anterior permanecer ativado por engano, não permitir duplicações.
        add_action( 'wp', [ __CLASS__, 'disable_old_injection' ], 1 );
        add_action( 'init', [ __CLASS__, 'disable_legacy_shortcode' ], 999 );
        add_filter( 'pre_do_shortcode_tag', [ __CLASS__, 'ignore_legacy_shortcode' ], 10, 4 );
        add_filter( 'render_block', [ __CLASS__, 'ignore_legacy_block' ], 99, 2 );
    }

    private static function stores() : array {
        return [
            'amazon' => 'Amazon', 'shopee' => 'Shopee', 'mercadolivre' => 'Mercado Livre',
            'aliexpress' => 'AliExpress', 'shein' => 'SHEIN', 'tiktok' => 'TikTok Shop',
        ];
    }

    private static function defaults() : array {
        return [
            'enabled' => true, 'home' => true, 'posts' => true, 'pages' => false,
            'home_position' => 'after_news', 'posts_position' => 'after_content', 'pages_position' => 'after_content',
            'title' => 'Achadinhos da Cidade', 'subtitle' => 'Seleção de produtos para quem ama games e criatividade.',
            'disclosure' => 'Publicidade: alguns links são de afiliados e podem gerar comissão, sem custo adicional para você.',
            'store' => 'all', 'category' => '', 'sort' => 'priority', 'limit' => 8,
            'layout' => 'carousel', 'autoplay' => true, 'interval' => 5, 'arrows' => true, 'peek' => true,
            'button_label' => 'Ver oferta', 'show_price' => true, 'show_old_price' => true,
            'show_store' => true, 'show_badge' => true, 'show_description' => true,
            'desktop_cols' => 4, 'tablet_cols' => 2, 'mobile_cols' => 1,
            'gap_desktop' => 18, 'gap_tablet' => 16, 'gap_mobile' => 12,
            'pad_desktop' => 0, 'pad_tablet' => 0, 'pad_mobile' => 0,
            'top_desktop' => 40, 'top_tablet' => 30, 'top_mobile' => 24,
            'bottom_desktop' => 40, 'bottom_tablet' => 30, 'bottom_mobile' => 24,
            'radius' => 18, 'background' => '#ffffff', 'text' => '#15171a',
            'border' => '#e9ebee', 'button_bg' => '#15171a', 'button_text' => '#ffffff',
        ];
    }

    private static function setting( string $name ) {
        $defaults = self::defaults();
        return get_theme_mod( 'cds_achad_' . $name, $defaults[$name] ?? '' );
    }

    public static function register_products() : void {
        if ( ! post_type_exists( self::TYPE ) ) {
            register_post_type( self::TYPE, [
                'labels' => [ 'name' => 'Achadinhos', 'singular_name' => 'Achadinho', 'add_new_item' => 'Adicionar produto',
                    'edit_item' => 'Editar produto', 'menu_name' => 'Achadinhos' ],
                'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'show_in_rest' => true,
                'supports' => [ 'title', 'thumbnail', 'revisions' ], 'menu_icon' => 'dashicons-cart',
                'capability_type' => 'post',
            ] );
        }
        if ( ! taxonomy_exists( self::TAX ) ) {
            register_taxonomy( self::TAX, self::TYPE, [
                'labels' => [ 'name' => 'Categorias de Achadinhos', 'singular_name' => 'Categoria' ],
                'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'hierarchical' => true,
            ] );
        }
    }

    public static function register_metaboxes() : void {
        add_meta_box( 'cds-theme-achad-product', 'Detalhes do produto · Achadinhos', [ __CLASS__, 'product_metabox' ], self::TYPE, 'normal', 'high' );
        foreach ( [ 'post', 'page' ] as $type ) {
            add_meta_box( 'cds-theme-achad-placement', 'Achadinhos nesta publicação', [ __CLASS__, 'placement_metabox' ], $type, 'side', 'default' );
        }
    }

    public static function remove_old_metabox() : void {
        if ( class_exists( 'CDS_Achadinhos' ) ) {
            remove_meta_box( 'cdsa_details', self::TYPE, 'normal' );
        }
    }

    public static function product_metabox( $post ) : void {
        wp_nonce_field( 'cds_achad_save_product', 'cds_achad_product_nonce' );
        $store = get_post_meta( $post->ID, '_cdsa_store', true ) ?: 'amazon';
        echo '<p>Cadastre o link de afiliado autorizado. Use a <strong>Imagem destacada</strong> para a foto do produto. Os preços são opcionais e devem ser mantidos atualizados manualmente.</p>';
        echo '<p><label for="cds_achad_store"><strong>Loja</strong></label><br><select name="cds_achad_store" id="cds_achad_store">';
        foreach ( self::stores() as $slug => $label ) {
            echo '<option value="' . esc_attr( $slug ) . '" ' . selected( $store, $slug, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select></p>';
        $fields = [
            'url' => [ 'Link de afiliado (https://)', 'url' ],
            'subtitle' => [ 'Descrição curta', 'text' ],
            'badge' => [ 'Selo / promoção (opcional)', 'text' ],
            'price' => [ 'Preço atual (ex.: R$ 89,90)', 'text' ],
            'old_price' => [ 'Preço anterior (opcional)', 'text' ],
            'coupon' => [ 'Cupom (opcional)', 'text' ],
            'expires' => [ 'Data limite de exibição', 'date' ],
            'priority' => [ 'Prioridade (0–100)', 'number' ],
        ];
        foreach ( $fields as $key => $f ) {
            $val = get_post_meta( $post->ID, '_cdsa_' . $key, true );
            echo '<p><label for="cds_achad_' . esc_attr( $key ) . '"><strong>' . esc_html( $f[0] ) . '</strong></label><br>';
            echo '<input type="' . esc_attr( $f[1] ) . '" style="width:100%;max-width:630px" id="cds_achad_' . esc_attr( $key ) . '" name="cds_achad_' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '"' . ( 'priority' === $key ? ' min="0" max="100"' : '' ) . '></p>';
        }
    }

    public static function save_product( int $id, $post ) : void {
        if ( ! isset( $_POST['cds_achad_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cds_achad_product_nonce'] ) ), 'cds_achad_save_product' ) ) return;
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) return;
        $stores = self::stores();
        if ( isset( $_POST['cds_achad_store'] ) ) {
            $store = sanitize_key( wp_unslash( $_POST['cds_achad_store'] ) );
            update_post_meta( $id, '_cdsa_store', isset( $stores[$store] ) ? $store : 'amazon' );
        }
        foreach ( [ 'url', 'subtitle', 'badge', 'price', 'old_price', 'coupon', 'expires', 'priority' ] as $key ) {
            if ( ! isset( $_POST['cds_achad_' . $key] ) ) continue;
            $raw = $_POST['cds_achad_' . $key];
            if ( ! is_scalar( $raw ) ) continue;
            $v = sanitize_text_field( wp_unslash( (string) $raw ) );
            if ( 'url' === $key ) {
                $v = esc_url_raw( $v, [ 'https' ] );
                if ( 'https' !== strtolower( (string) wp_parse_url( $v, PHP_URL_SCHEME ) ) || ! wp_parse_url( $v, PHP_URL_HOST ) ) $v = '';
            }
            if ( 'expires' === $key && '' !== $v && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) $v = '';
            if ( 'priority' === $key ) $v = (string) min( 100, max( 0, (int) $v ) );
            update_post_meta( $id, '_cdsa_' . $key, $v );
        }
    }

    public static function placement_metabox( $post ) : void {
        wp_nonce_field( 'cds_achad_placement', 'cds_achad_placement_nonce' );
        $mode = get_post_meta( $post->ID, '_cds_achad_position', true ) ?: 'inherit';
        $store = get_post_meta( $post->ID, '_cds_achad_store', true ) ?: 'inherit';
        $cat = get_post_meta( $post->ID, '_cds_achad_category', true );
        echo '<p><label for="cds_achad_position"><strong>Exibição neste conteúdo</strong></label><br><select id="cds_achad_position" name="cds_achad_position" style="width:100%">';
        foreach ( [ 'inherit' => 'Padrão do tema', 'hide' => 'Ocultar aqui', 'before_content' => 'Antes do conteúdo', 'after_content' => 'Depois do conteúdo' ] as $v => $t ) {
            echo '<option value="' . esc_attr( $v ) . '" ' . selected( $mode, $v, false ) . '>' . esc_html( $t ) . '</option>';
        }
        echo '</select></p><p><label for="cds_achad_post_store">Loja desta publicação</label><br><select id="cds_achad_post_store" name="cds_achad_post_store" style="width:100%">';
        echo '<option value="inherit">Padrão do tema</option>';
        echo '<option value="all" ' . selected( $store, 'all', false ) . '>Todas as lojas</option>';
        foreach ( self::stores() as $v => $t ) echo '<option value="' . esc_attr( $v ) . '" ' . selected( $store, $v, false ) . '>' . esc_html( $t ) . '</option>';
        echo '</select></p><p><label for="cds_achad_post_category">Categoria de produtos (slug, opcional)</label><br>';
        echo '<input type="text" id="cds_achad_post_category" name="cds_achad_post_category" value="' . esc_attr( $cat ) . '" style="width:100%"></p>';
        echo '<p class="description">Se não escolher nada, usa o Personalizador. Não precisa de shortcode.</p>';
    }

    public static function save_placement( int $id, $post ) : void {
        if ( ! in_array( $post->post_type ?? '', [ 'post', 'page' ], true ) ) return;
        if ( ! isset( $_POST['cds_achad_placement_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cds_achad_placement_nonce'] ) ), 'cds_achad_placement' ) ) return;
        if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) ) return;
        $mode = sanitize_key( wp_unslash( $_POST['cds_achad_position'] ?? 'inherit' ) );
        $store = sanitize_key( wp_unslash( $_POST['cds_achad_post_store'] ?? 'inherit' ) );
        update_post_meta( $id, '_cds_achad_position', in_array( $mode, [ 'inherit','hide','before_content','after_content' ], true ) ? $mode : 'inherit' );
        update_post_meta( $id, '_cds_achad_store', in_array( $store, array_merge( [ 'inherit','all' ], array_keys( self::stores() ) ), true ) ? $store : 'inherit' );
        update_post_meta( $id, '_cds_achad_category', sanitize_title( wp_unslash( $_POST['cds_achad_post_category'] ?? '' ) ) );
    }

    public static function customizer( $c ) : void {
        $c->add_panel( 'cds_achad_panel', [ 'title' => 'Achadinhos · Lojas e vitrines', 'description' => 'Vitrines nativas sem plugin separado. Cadastre os produtos em Achadinhos no painel.', 'priority' => 46 ] );
        $sections = [
            'general' => 'Conteúdo e lojas', 'placement' => 'Home, posts e páginas',
            'slider' => 'Carrossel', 'responsive' => 'Responsividade e espaçamento', 'design' => 'Aparência e cores',
        ];
        foreach ( $sections as $key => $title ) $c->add_section( 'cds_achad_' . $key, [ 'title' => $title, 'panel' => 'cds_achad_panel' ] );
        $d = self::defaults();
        $add = static function ( $key, $section, $label, $type = 'text', $choices = [], $min = 0, $max = 1000, $description = '' ) use ( $c, $d ) {
            $name = 'cds_achad_' . $key;
            $sanitize = 'sanitize_text_field';
            if ( 'checkbox' === $type ) $sanitize = 'wp_validate_boolean';
            if ( 'number' === $type ) $sanitize = static function ( $v ) use ( $min, $max ) { return min( $max, max( $min, absint( $v ) ) ); };
            if ( 'color' === $type ) $sanitize = 'sanitize_hex_color';
            if ( 'select' === $type ) $sanitize = static function ( $v ) use ( $choices, $d, $key ) { return isset( $choices[$v] ) ? $v : $d[$key]; };
            $c->add_setting( $name, [ 'default' => $d[$key], 'sanitize_callback' => $sanitize, 'transport' => 'refresh' ] );
            $args = [ 'label' => $label, 'section' => 'cds_achad_' . $section, 'settings' => $name, 'type' => $type, 'description' => $description ];
            if ( $choices ) $args['choices'] = $choices;
            if ( 'number' === $type ) $args['input_attrs'] = [ 'min' => $min, 'max' => $max, 'step' => 1 ];
            $c->add_control( new WP_Customize_Control( $c, $name, $args ) );
        };
        $yesno = 'checkbox';
        $add( 'enabled', 'general', 'Ativar módulo de Achadinhos', $yesno );
        $add( 'title', 'general', 'Título da seção' );
        $add( 'subtitle', 'general', 'Subtítulo' );
        $add( 'disclosure', 'general', 'Aviso sobre afiliados', 'textarea' );
        $add( 'button_label', 'general', 'Texto do botão' );
        $add( 'store', 'general', 'Lojas exibidas', 'select', array_merge( [ 'all' => 'Todas' ], self::stores() ) );
        $add( 'category', 'general', 'Categoria de produtos (slug; opcional)' );
        $add( 'sort', 'general', 'Ordenação', 'select', [ 'priority' => 'Prioridade e novidades', 'latest' => 'Mais recentes', 'rotation' => 'Rotação diária' ] );
        $add( 'limit', 'general', 'Máximo de produtos', 'number', [], 1, 24 );
        foreach ( [ 'show_price' => 'Mostrar preço atual', 'show_old_price' => 'Mostrar preço anterior', 'show_store' => 'Mostrar loja', 'show_badge' => 'Mostrar selo', 'show_description' => 'Mostrar descrição curta' ] as $key => $label ) $add( $key, 'general', $label, $yesno );
        foreach ( [ 'home' => 'Exibir na página inicial', 'posts' => 'Exibir nos posts', 'pages' => 'Exibir nas páginas' ] as $key => $label ) $add( $key, 'placement', $label, $yesno );
        $add( 'home_position', 'placement', 'Posição na Home', 'select', [ 'before_news' => 'Antes das notícias', 'after_news' => 'Depois das notícias', 'before_community' => 'Antes da comunidade', 'hidden' => 'Ocultar' ] );
        foreach ( [ 'posts_position' => 'Posição nos posts', 'pages_position' => 'Posição nas páginas' ] as $key => $label ) {
            $add( $key, 'placement', $label, 'select', [ 'before_content' => 'Antes do conteúdo', 'after_content' => 'Depois do conteúdo' ] );
        }
        $add( 'layout', 'slider', 'Formato', 'select', [ 'carousel' => 'Carrossel em uma linha', 'grid' => 'Grade responsiva' ] );
        $add( 'autoplay', 'slider', 'Autoplay', $yesno );
        $add( 'interval', 'slider', 'Segundos entre slides', 'number', [], 2, 20 );
        $add( 'arrows', 'slider', 'Exibir setas flutuantes', $yesno );
        $add( 'peek', 'slider', 'Mostrar parte do próximo card no mobile', $yesno );
        foreach ( [ 'desktop_cols' => 'Cards visíveis · Desktop', 'tablet_cols' => 'Cards visíveis · Tablet', 'mobile_cols' => 'Cards visíveis · Mobile' ] as $key => $label ) $add( $key, 'responsive', $label, 'number', [], 1, 6 );
        foreach ( [ 'gap' => 'Espaço entre cards', 'pad' => 'Padding lateral', 'top' => 'Margem superior', 'bottom' => 'Margem inferior' ] as $prefix => $label ) {
            foreach ( [ 'desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Mobile' ] as $device => $device_label ) {
                $add( $prefix . '_' . $device, 'responsive', $label . ' · ' . $device_label . ' (px)', 'number', [], 0, 160 );
            }
        }
        $add( 'radius', 'design', 'Arredondamento dos cards (px)', 'number', [], 0, 40 );
        foreach ( [ 'background' => 'Fundo dos cards', 'text' => 'Cor do texto', 'border' => 'Cor da borda', 'button_bg' => 'Fundo do botão', 'button_text' => 'Texto do botão' ] as $key => $label ) {
            $name = 'cds_achad_' . $key;
            $c->add_setting( $name, [ 'default' => $d[$key], 'sanitize_callback' => 'sanitize_hex_color', 'transport' => 'refresh' ] );
            $c->add_control( new WP_Customize_Color_Control( $c, $name, [ 'label' => $label, 'section' => 'cds_achad_design' ] ) );
        }
    }

    public static function disable_old_injection() : void {
        if ( class_exists( 'CDS_Achadinhos' ) && method_exists( 'CDS_Achadinhos', 'instance' ) ) {
            remove_filter( 'the_content', [ CDS_Achadinhos::instance(), 'inject' ], 30 );
        }
    }

    public static function disable_legacy_shortcode() : void {
        // Links salvos de versões anteriores não geram uma segunda vitrine.
        add_shortcode( 'cds_achadinhos', '__return_empty_string' );
    }

    public static function ignore_legacy_shortcode( $output, $tag, $attrs, $m ) {
        return 'cds_achadinhos' === $tag ? '' : $output;
    }

    public static function ignore_legacy_block( $content, $block ) {
        if ( isset( $block['blockName'] ) && 'cidade-dos-sims/achadinhos' === $block['blockName'] ) {
            return '';
        }
        return $content;
    }

    public static function enqueue_assets() : void {
        if ( ! ( is_home() || is_singular( [ 'post', 'page' ] ) || is_front_page() ) ) return;
        if ( ! self::setting( 'enabled' ) ) return;

        // v5.6.4: só enfileira CSS/JS dos Achadinhos nas páginas onde há produtos e exibição ativa.
        if ( ! is_customize_preview() ) {
            $counts = wp_count_posts( self::TYPE );
            if ( ! $counts || empty( $counts->publish ) ) {
                return;
            }
            $show_here = false;
            if ( ( is_home() || is_front_page() ) && ! is_paged() && self::setting( 'home' ) ) {
                $show_here = true;
            } elseif ( is_singular( 'post' ) ) {
                $pid = (int) get_queried_object_id();
                $ov  = (string) get_post_meta( $pid, '_cds_achad_position', true );
                $show_here = ( 'hide' !== $ov ) && ( (bool) self::setting( 'posts' ) || in_array( $ov, [ 'before_content', 'after_content' ], true ) );
            } elseif ( is_singular( 'page' ) ) {
                $pid = (int) get_queried_object_id();
                $ov  = (string) get_post_meta( $pid, '_cds_achad_position', true );
                $show_here = ( 'hide' !== $ov ) && ( (bool) self::setting( 'pages' ) || in_array( $ov, [ 'before_content', 'after_content' ], true ) );
            }
            if ( ! $show_here ) {
                return;
            }
        }

        $dir = get_template_directory();
        $uri = get_template_directory_uri();
        wp_enqueue_style( 'cds-achad-native', $uri . '/assets/css/achadinhos-native.css', [], (string) filemtime( $dir . '/assets/css/achadinhos-native.css' ) );
        $achad_js = class_exists( '\\CidadeDoSims\\Theme\\Performance\\CoreWebVitals' )
            ? \CidadeDoSims\Theme\Performance\CoreWebVitals::dist_asset( 'assets/dist/achadinhos.min.js', 'assets/js/achadinhos-native.js' )
            : [ 'url' => $uri . '/assets/js/achadinhos-native.js', 'ver' => (string) filemtime( $dir . '/assets/js/achadinhos-native.js' ) ];
        wp_enqueue_script( 'cds-achad-native', $achad_js['url'], [], $achad_js['ver'], true );
    }

    private static function context_position( string $context, int $id ) : string {
        $base = (string) self::setting( $context . '_position' );
        if ( ! $id ) return $base;
        $specific = (string) get_post_meta( $id, '_cds_achad_position', true );
        return in_array( $specific, [ 'hide', 'before_content', 'after_content' ], true ) ? $specific : $base;
    }

    public static function render_home( string $position ) : void {
        if ( self::$rendered || ! self::setting( 'enabled' ) || ! self::setting( 'home' ) || is_paged() ) return;
        if ( $position !== self::setting( 'home_position' ) ) return;
        $html = self::render( 0 );
        if ( $html ) { echo $html; self::$rendered = true; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    public static function render_singular( string $position, int $post_id ) : void {
        $type = get_post_type( $post_id );
        $context = 'post' === $type ? 'posts' : ( 'page' === $type ? 'pages' : '' );
        if ( ! $context || self::$rendered || ! self::setting( 'enabled' ) ) return;
        $location = self::context_position( $context, $post_id );
        if ( 'hide' === $location || $position !== $location ) return;
        // A opção específica do post/página tem prioridade sobre o padrão global.
        if ( ! self::setting( $context ) && ! in_array( get_post_meta( $post_id, '_cds_achad_position', true ), [ 'before_content','after_content' ], true ) ) return;
        $html = self::render( $post_id );
        if ( $html ) { echo $html; self::$rendered = true; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    private static function render( int $post_id ) : string {
        $store = (string) self::setting( 'store' );
        $category = sanitize_title( (string) self::setting( 'category' ) );
        if ( $post_id ) {
            $s = (string) get_post_meta( $post_id, '_cds_achad_store', true );
            if ( 'inherit' !== $s && in_array( $s, array_merge( [ 'all' ], array_keys( self::stores() ) ), true ) ) $store = $s;
            $c = (string) get_post_meta( $post_id, '_cds_achad_category', true );
            if ( $c ) $category = sanitize_title( $c );
        }
        $query_args = [ 'post_type' => self::TYPE, 'post_status' => 'publish', 'posts_per_page' => 120,
            'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true, 'suppress_filters' => false ];
        if ( $category ) $query_args['tax_query'] = [ [ 'taxonomy' => self::TAX, 'field' => 'slug', 'terms' => $category ] ];
        $candidates = get_posts( $query_args );
        $selected = [];
        foreach ( $candidates as $product ) {
            $pid = $product->ID;
            $pstore = (string) get_post_meta( $pid, '_cdsa_store', true );
            $url = (string) get_post_meta( $pid, '_cdsa_url', true );
            $expires = (string) get_post_meta( $pid, '_cdsa_expires', true );
            if ( ! isset( self::stores()[$pstore] ) || ( 'all' !== $store && $store !== $pstore ) ) continue;
            if ( $expires && $expires < current_time( 'Y-m-d' ) ) continue;
            if ( 'https' !== strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) || ! wp_parse_url( $url, PHP_URL_HOST ) ) continue;
            $selected[] = $product;
        }
        if ( ! $selected ) return '';
        $sort = self::setting( 'sort' );
        if ( 'rotation' === $sort ) {
            $today = wp_date( 'Y-m-d' );
            usort( $selected, static function ( $a, $b ) use ( $today ) { return strcmp( hash( 'sha256', $today . '-' . $a->ID ), hash( 'sha256', $today . '-' . $b->ID ) ); } );
        } elseif ( 'priority' === $sort ) {
            usort( $selected, static function ( $a, $b ) {
                $pa = (int) get_post_meta( $a->ID, '_cdsa_priority', true );
                $pb = (int) get_post_meta( $b->ID, '_cdsa_priority', true );
                return ( $pb <=> $pa ) ?: strcmp( $b->post_date, $a->post_date );
            } );
        }
        $selected = array_slice( $selected, 0, max( 1, min( 24, (int) self::setting( 'limit' ) ) ) );
        $is_carousel = 'carousel' === self::setting( 'layout' );
        $uid = wp_unique_id( 'cds-achad-' );
        $css = [
            '--ach-cols-desktop' => (int) self::setting( 'desktop_cols' ), '--ach-cols-tablet' => (int) self::setting( 'tablet_cols' ),
            '--ach-cols-mobile' => (int) self::setting( 'mobile_cols' ), '--ach-radius' => (int) self::setting( 'radius' ) . 'px',
        ];
        foreach ( [ 'gap','pad','top','bottom' ] as $key ) foreach ( [ 'desktop','tablet','mobile' ] as $device ) {
            $css['--ach-' . $key . '-' . $device] = (int) self::setting( $key . '_' . $device ) . 'px';
        }
        foreach ( [ 'background','text','border','button_bg','button_text' ] as $key ) {
            $v = sanitize_hex_color( self::setting( $key ) );
            if ( $v ) $css['--ach-' . str_replace( '_', '-', $key )] = $v;
        }
        $style = '';
        foreach ( $css as $k => $v ) $style .= $k . ':' . $v . ';';
        $title = (string) self::setting( 'title' );
        ob_start();
        ?>
        <section class="cds-achadinhos-native <?php echo $is_carousel ? 'is-carousel' : 'is-grid'; ?><?php echo self::setting( 'peek' ) ? ' has-peek' : ''; ?>" id="<?php echo esc_attr( $uid ); ?>" style="<?php echo esc_attr( $style ); ?>" data-autoplay="<?php echo self::setting( 'autoplay' ) && $is_carousel ? '1' : '0'; ?>" data-interval="<?php echo esc_attr( 1000 * max( 2, (int) self::setting( 'interval' ) ) ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
            <div class="cds-achadinhos-native__header">
                <div><span class="cds-achadinhos-native__eyebrow">SELEÇÃO CIDADE DOS SIMS</span><h2 class="cds-section-title"><?php echo esc_html( $title ); ?></h2>
                    <?php if ( self::setting( 'subtitle' ) ) : ?><p><?php echo esc_html( self::setting( 'subtitle' ) ); ?></p><?php endif; ?>
                </div><span class="cds-achadinhos-native__ad">Publicidade · Afiliados</span>
            </div>
            <div class="cds-achadinhos-native__viewport">
                <div class="cds-achadinhos-native__track" tabindex="<?php echo $is_carousel ? '0' : '-1'; ?>" aria-label="Produtos em vitrine">
                    <?php foreach ( $selected as $product ) :
                        $pid = $product->ID;
                        $pstore = (string) get_post_meta( $pid, '_cdsa_store', true );
                        $url = (string) get_post_meta( $pid, '_cdsa_url', true );
                        $price = (string) get_post_meta( $pid, '_cdsa_price', true );
                        $old = (string) get_post_meta( $pid, '_cdsa_old_price', true );
                        $badge = (string) get_post_meta( $pid, '_cdsa_badge', true );
                        $desc = (string) get_post_meta( $pid, '_cdsa_subtitle', true );
                        $coupon = (string) get_post_meta( $pid, '_cdsa_coupon', true );
                    ?>
                    <article class="cds-achadinhos-native__card">
                        <a class="cds-achadinhos-native__image" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="nofollow sponsored noopener noreferrer" aria-label="<?php echo esc_attr( 'Ver ' . get_the_title( $pid ) . ' na ' . self::stores()[$pstore] ); ?>">
                            <?php if ( has_post_thumbnail( $pid ) ) : echo get_the_post_thumbnail( $pid, 'medium_large', [ 'loading' => 'lazy', 'decoding' => 'async', 'alt' => get_the_title( $pid ) ] ); else : ?><span class="cds-achadinhos-native__placeholder">✦</span><?php endif; ?>
                            <?php if ( self::setting( 'show_badge' ) && $badge ) : ?><span class="cds-achadinhos-native__badge"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
                        </a>
                        <div class="cds-achadinhos-native__body">
                            <?php if ( self::setting( 'show_store' ) ) : ?><span class="cds-achadinhos-native__store"><?php echo esc_html( self::stores()[$pstore] ); ?></span><?php endif; ?>
                            <h3><?php echo esc_html( get_the_title( $pid ) ); ?></h3>
                            <?php if ( self::setting( 'show_description' ) && $desc ) : ?><p class="cds-achadinhos-native__description"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
                            <?php if ( self::setting( 'show_old_price' ) && $old ) : ?><span class="cds-achadinhos-native__old-price"><?php echo esc_html( $old ); ?></span><?php endif; ?>
                            <?php if ( self::setting( 'show_price' ) && $price ) : ?><strong class="cds-achadinhos-native__price"><?php echo esc_html( $price ); ?></strong><?php endif; ?>
                            <?php if ( $coupon ) : ?><span class="cds-achadinhos-native__coupon">Cupom: <?php echo esc_html( $coupon ); ?></span><?php endif; ?>
                            <a class="cds-achadinhos-native__button" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="nofollow sponsored noopener noreferrer"><?php echo esc_html( self::setting( 'button_label' ) ); ?> <span aria-hidden="true">↗</span></a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php if ( $is_carousel && self::setting( 'arrows' ) && count( $selected ) > 1 ) : ?>
                    <button type="button" class="cds-achadinhos-native__nav is-prev" aria-label="Produtos anteriores">‹</button>
                    <button type="button" class="cds-achadinhos-native__nav is-next" aria-label="Próximos produtos">›</button>
                <?php endif; ?>
            </div>
            <?php if ( self::setting( 'disclosure' ) ) : ?><p class="cds-achadinhos-native__disclosure"><?php echo esc_html( self::setting( 'disclosure' ) ); ?></p><?php endif; ?>
        </section>
        <?php
        return (string) ob_get_clean();
    }
}
CDS_Theme_Achadinhos::boot();
