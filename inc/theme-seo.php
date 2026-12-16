<?php
/**
 * Tema Core - SEO & Analytics
 * Substitui o antigo plugin cidadedosims-seo.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CDS_Theme_Core_SEO {

    /**
     * URLs por arquivo de sitemap.
     *
     * O protocolo permite 50.000, mas arquivos menores são rastreados e
     * reprocessados mais rápido, e mantêm o uso de memória previsível.
     */
    private const URLS_PER_SITEMAP = 1000;

    /** Incrementar quando as regras de rewrite mudarem — dispara flush único. */
    private const REWRITE_VERSION = '2';

    public function __construct() {
        // Metaboxes nos Posts/Pages
        add_action( 'add_meta_boxes', [ $this, 'add_seo_meta_box' ] );
        add_action( 'save_post', [ $this, 'save_seo_meta_box' ], 10, 2 );

        // Title tag — via filtro do core, preservando add_theme_support('title-tag').
        add_filter( 'pre_get_document_title', [ $this, 'filter_document_title' ], 20 );

        // Head Tags & Analytics
        add_action( 'wp_head', [ $this, 'output_seo_tags' ], 1 );
        add_action( 'wp_head', [ $this, 'output_analytics' ], 2 );
        add_action( 'wp_head', [ $this, 'output_verifications' ], 3 );

        // Sitemap XML
        add_action( 'init', [ $this, 'sitemap_rewrites' ] );
        add_filter( 'query_vars', [ $this, 'sitemap_query_vars' ] );
        add_action( 'template_redirect', [ $this, 'sitemap_render' ] );
        add_filter( 'robots_txt', [ $this, 'sitemap_robots' ] );

        // O sitemap nativo do core competiria com o nosso pela mesma função.
        add_filter( 'wp_sitemaps_enabled', '__return_false' );
    }

    /* ============================================================
       1. META BOX (POSTS E PÁGINAS)
       ============================================================ */
    public function add_seo_meta_box() {
        $types = apply_filters( 'cds_seo_post_types', [ 'post', 'page' ] );
        foreach ( $types as $type ) {
            add_meta_box(
                'cds_seo_box',
                __( 'SEO - Cidade dos Sims', 'cidadedosims' ),
                [ $this, 'render_seo_meta_box' ],
                $type,
                'normal',
                'high'
            );
        }
    }

    public function render_seo_meta_box( WP_Post $post ) {
        wp_nonce_field( 'cds_seo_save', 'cds_seo_nonce' );

        $title       = get_post_meta( $post->ID, '_cds_seo_title',       true );
        $desc        = get_post_meta( $post->ID, '_cds_seo_desc',        true );
        $kw          = get_post_meta( $post->ID, '_cds_seo_keywords',    true );
        $og_title    = get_post_meta( $post->ID, '_cds_og_title',        true );
        $og_desc     = get_post_meta( $post->ID, '_cds_og_desc',         true );
        $og_image    = get_post_meta( $post->ID, '_cds_og_image',        true );
        $no_index    = get_post_meta( $post->ID, '_cds_no_index',        true );
        $canonical   = get_post_meta( $post->ID, '_cds_canonical',       true );
        $focus_kw    = get_post_meta( $post->ID, '_cds_focus_keyword',   true );

        $title_len = function_exists( 'mb_strlen' ) ? mb_strlen( $title ) : strlen( $title );
        $desc_len  = function_exists( 'mb_strlen' ) ? mb_strlen( $desc ) : strlen( $desc );
        ?>
        <style>
        .cds-seo-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .cds-seo-grid .full{grid-column:1/-1}
        .cds-seo-label{font-weight:700;font-size:.85rem;display:block;margin-bottom:4px}
        .cds-seo-count{font-size:.75rem;color:#666;margin-top:3px}
        .cds-seo-count .ok{color:green} .cds-seo-count .warn{color:orange} .cds-seo-count .bad{color:red}
        .cds-seo-preview{background:#f9f9f9;border:1px solid #ddd;border-radius:6px;padding:14px;margin-top:10px}
        .cds-seo-preview .prev-title{color:#1a0dab;font-size:1.05rem;font-weight:600;text-decoration:underline}
        .cds-seo-preview .prev-url{color:#006621;font-size:.8rem;margin:3px 0}
        .cds-seo-preview .prev-desc{color:#545454;font-size:.85rem}
        .cds-seo-tabs-nav{display:flex;gap:0;border-bottom:2px solid #ddd;margin-bottom:16px}
        .cds-seo-tabs-nav button{background:none;border:none;border-bottom:2px solid transparent;padding:8px 16px;cursor:pointer;font-weight:600;font-size:.85rem;margin-bottom:-2px}
        .cds-seo-tabs-nav button.active{border-bottom-color:#3a5bff;color:#3a5bff}
        .cds-seo-tab-pane{display:none}.cds-seo-tab-pane.active{display:block}
        </style>

        <div class="cds-seo-tabs-nav" id="cds-seo-post-tabs">
            <button type="button" class="active" data-target="seo-basic"><?php esc_html_e( 'SEO Básico', 'cidadedosims' ); ?></button>
            <button type="button" data-target="seo-og"><?php esc_html_e( 'Open Graph / Social', 'cidadedosims' ); ?></button>
            <button type="button" data-target="seo-adv"><?php esc_html_e( 'Avançado', 'cidadedosims' ); ?></button>
            <button type="button" data-target="seo-analysis"><?php esc_html_e( 'Análise', 'cidadedosims' ); ?></button>
        </div>

        <div class="cds-seo-tab-pane active" id="seo-basic">
            <div class="cds-seo-grid">
                <div class="full">
                    <label class="cds-seo-label" for="cds_seo_focus_keyword" style="display:inline-flex;align-items:center;gap:6px"><?php echo class_exists( '\\CidadeDoSims\\Theme\\Assets\\Icons' ) ? \CidadeDoSims\Theme\Assets\Icons::ui( 'target', 15 ) : ''; ?><?php esc_html_e( 'Palavra-chave foco', 'cidadedosims' ); ?></label>
                    <input type="text" id="cds_seo_focus_keyword" name="cds_seo_focus_keyword" value="<?php echo esc_attr( $focus_kw ); ?>" class="widefat" placeholder="Ex: The Sims 4 atualização">
                </div>
                <div class="full">
                    <label class="cds-seo-label" for="cds_seo_title"><?php esc_html_e( 'Meta Title', 'cidadedosims' ); ?></label>
                    <input type="text" id="cds_seo_title" name="cds_seo_title" value="<?php echo esc_attr( $title ); ?>" class="widefat" placeholder="Deixe em branco para usar o título do post" maxlength="70">
                    <div class="cds-seo-count">
                        <span class="<?php echo $title_len <= 60 ? 'ok' : 'bad'; ?>"><?php echo $title_len; ?>/60</span>
                    </div>
                </div>
                <div class="full">
                    <label class="cds-seo-label" for="cds_seo_desc"><?php esc_html_e( 'Meta Description', 'cidadedosims' ); ?></label>
                    <textarea id="cds_seo_desc" name="cds_seo_desc" class="widefat" rows="3" maxlength="170"><?php echo esc_textarea( $desc ); ?></textarea>
                    <div class="cds-seo-count">
                        <span class="<?php echo ($desc_len >= 120 && $desc_len <= 160) ? 'ok' : 'bad'; ?>"><?php echo $desc_len; ?>/160</span>
                    </div>
                </div>
                <div class="full">
                    <label class="cds-seo-label" for="cds_seo_keywords"><?php esc_html_e( 'Palavras-chave', 'cidadedosims' ); ?></label>
                    <input type="text" id="cds_seo_keywords" name="cds_seo_keywords" value="<?php echo esc_attr( $kw ); ?>" class="widefat">
                </div>
            </div>
            <div class="cds-seo-preview">
                <strong>Prévia no Google:</strong><br>
                <div class="prev-title" id="cds-prev-title"><?php echo esc_html( $title ?: get_the_title( $post ) ); ?> — <?php bloginfo( 'name' ); ?></div>
                <div class="prev-url"><?php echo esc_html( get_permalink( $post->ID ) ?: get_bloginfo('url') . '/' . $post->post_name . '/' ); ?></div>
                <div class="prev-desc" id="cds-prev-desc"><?php echo esc_html( $desc ?: wp_trim_words( $post->post_content, 20, '…' ) ); ?></div>
            </div>
        </div>

        <div class="cds-seo-tab-pane" id="seo-og">
            <div class="cds-seo-grid">
                <div>
                    <label class="cds-seo-label" for="cds_og_title">Título OG</label>
                    <input type="text" id="cds_og_title" name="cds_og_title" value="<?php echo esc_attr( $og_title ); ?>" class="widefat">
                </div>
                <div>
                    <label class="cds-seo-label">Imagem OG URL</label>
                    <input type="text" id="cds_og_image" name="cds_og_image" value="<?php echo esc_attr( $og_image ); ?>" class="widefat">
                </div>
                <div class="full">
                    <label class="cds-seo-label" for="cds_og_desc">Descrição OG</label>
                    <textarea id="cds_og_desc" name="cds_og_desc" class="widefat" rows="2"><?php echo esc_textarea( $og_desc ); ?></textarea>
                </div>
            </div>
        </div>

        <div class="cds-seo-tab-pane" id="seo-adv">
            <div class="cds-seo-grid">
                <div class="full">
                    <label class="cds-seo-label" for="cds_canonical">URL Canônica</label>
                    <input type="url" id="cds_canonical" name="cds_canonical" value="<?php echo esc_attr( $canonical ); ?>" class="widefat">
                </div>
                <div class="full">
                    <label><input type="checkbox" name="cds_no_index" value="1" <?php checked( $no_index, '1' ); ?>> Não indexar (noindex)</label>
                </div>
            </div>
        </div>

        <div class="cds-seo-tab-pane" id="seo-analysis">
            <p>Salve o rascunho para atualizar a análise.</p>
        </div>

        <script>
        (function(){
            var tabs = document.querySelectorAll('#cds-seo-post-tabs button');
            var panes = document.querySelectorAll('.cds-seo-tab-pane');
            tabs.forEach(function(btn){
                btn.addEventListener('click', function(e){
                    e.preventDefault();
                    tabs.forEach(function(b){ b.classList.remove('active'); });
                    panes.forEach(function(p){ p.classList.remove('active'); });
                    btn.classList.add('active');
                    document.getElementById(btn.dataset.target).classList.add('active');
                });
            });
            var tIn = document.getElementById('cds_seo_title'), dIn = document.getElementById('cds_seo_desc');
            var pT = document.getElementById('cds-prev-title'), pD = document.getElementById('cds-prev-desc');
            if(tIn && pT) tIn.addEventListener('input', function(){ pT.textContent = (this.value || '<?php echo esc_js(get_the_title($post)); ?>') + ' — <?php echo esc_js(get_bloginfo("name")); ?>'; });
            if(dIn && pD) dIn.addEventListener('input', function(){ pD.textContent = this.value; });
        })();
        </script>
        <?php
    }

    public function save_seo_meta_box( int $post_id, ?WP_Post $post = null ) {
        if ( ! isset( $_POST['cds_seo_nonce'] ) ) return;
        if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cds_seo_nonce'] ) ), 'cds_seo_save' ) ) return;
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
        // Revisões e autosaves têm ID próprio: gravar neles corrompe o meta do post real.
        if ( wp_is_post_revision( $post_id ) ) return;
        if ( ! current_user_can( 'edit_post', $post_id ) ) return;

        /*
         * Cada campo declara seu sanitizador. Descrições precisam de
         * sanitize_textarea_field (preserva quebras de linha) e URLs de
         * esc_url_raw — sanitize_text_field destruiria ambos.
         */
        $fields = [
            'cds_seo_focus_keyword' => [ '_cds_focus_keyword', 'sanitize_text_field' ],
            'cds_seo_title'         => [ '_cds_seo_title',     'sanitize_text_field' ],
            'cds_seo_desc'          => [ '_cds_seo_desc',      'sanitize_textarea_field' ],
            'cds_seo_keywords'      => [ '_cds_seo_keywords',  'sanitize_text_field' ],
            'cds_og_title'          => [ '_cds_og_title',      'sanitize_text_field' ],
            'cds_og_desc'           => [ '_cds_og_desc',       'sanitize_textarea_field' ],
            'cds_og_image'          => [ '_cds_og_image',      'esc_url_raw' ],
            'cds_canonical'         => [ '_cds_canonical',     'esc_url_raw' ],
        ];

        foreach ( $fields as $post_key => [ $meta_key, $sanitizer ] ) {
            if ( ! isset( $_POST[ $post_key ] ) ) {
                continue;
            }
            $value = $sanitizer( wp_unslash( $_POST[ $post_key ] ) );
            if ( $value === '' ) {
                delete_post_meta( $post_id, $meta_key );
            } else {
                update_post_meta( $post_id, $meta_key, $value );
            }
        }

        update_post_meta( $post_id, '_cds_no_index', isset( $_POST['cds_no_index'] ) ? '1' : '0' );
    }

    /* ============================================================
       2. HEAD TAGS
       ============================================================ */
    /** Memoiza build_meta(): é consultado pelo <title> e pelas meta tags. */
    private ?array $meta_cache = null;

    private function get_settings(): array {
        return (array) get_option( 'cds_theme_settings', [] );
    }

    /** Separador entre o título da página e o nome do site. */
    private function title_separator(): string {
        $settings = $this->get_settings();
        return (string) ( $settings['seo']['title_sep'] ?? '—' );
    }

    /** Normaliza texto livre para uso como meta description. */
    private function clean_description( string $text, int $words = 30 ): string {
        $text = wp_strip_all_tags( strip_shortcodes( $text ), true );
        $text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );

        return $text === '' ? '' : wp_trim_words( $text, $words, '…' );
    }

    /**
     * Monta os metadados SEO da requisição atual — ponto único de verdade.
     *
     * <title>, description, canonical, robots e Open Graph derivam todos daqui,
     * o que torna impossível divergirem entre si. A versão anterior cobria
     * apenas posts e a home: categorias, tags, autor, data e busca saíam com
     * <title> e nada mais.
     *
     * @return array{title:string,desc:string,canonical:string,noindex:bool,og_type:string,og_image:string,keywords:string}
     */
    private function build_meta(): array {
        if ( $this->meta_cache !== null ) {
            return $this->meta_cache;
        }

        $sep  = $this->title_separator();
        $site = get_bloginfo( 'name' );

        // Baseline = home. Cada contexto abaixo sobrescreve apenas o que lhe cabe.
        $meta = [
            'title'     => $site,
            'desc'      => $this->clean_description( (string) get_bloginfo( 'description' ) ),
            'canonical' => home_url( '/' ),
            'noindex'   => false,
            'og_type'   => 'website',
            'og_image'  => '',
            'keywords'  => '',
        ];

        if ( is_404() ) {
            $meta['title']     = __( 'Página não encontrada', 'cidadedosims' ) . " {$sep} {$site}";
            $meta['desc']      = '';
            $meta['canonical'] = '';
            $meta['noindex']   = true;

            return $this->meta_cache = $meta;
        }

        if ( is_search() ) {
            /* translators: %s: termo pesquisado */
            $meta['title']     = sprintf( __( 'Busca por “%s”', 'cidadedosims' ), get_search_query() ) . " {$sep} {$site}";
            $meta['desc']      = '';
            $meta['canonical'] = '';
            // Resultado de busca é conteúdo duplicado: nunca indexar.
            $meta['noindex']   = true;

            return $this->meta_cache = $meta;
        }

        if ( is_singular() ) {
            return $this->meta_cache = $this->apply_pagination( $this->build_singular_meta( $meta, $sep, $site ), $sep );
        }

        if ( is_category() || is_tag() || is_tax() ) {
            $term = get_queried_object();
            if ( $term instanceof WP_Term ) {
                $meta['title']     = single_term_title( '', false ) . " {$sep} {$site}";
                $meta['canonical'] = (string) get_term_link( $term );
                $meta['desc']      = $this->clean_description( (string) term_description() )
                    /* translators: 1: nome do termo, 2: nome do site */
                    ?: sprintf( __( 'Notícias, guias e novidades sobre %1$s no %2$s.', 'cidadedosims' ), $term->name, $site );
            }

            return $this->meta_cache = $this->apply_pagination( $meta, $sep );
        }

        if ( is_author() ) {
            $author = get_queried_object();
            if ( $author instanceof WP_User ) {
                $meta['title']     = $author->display_name . " {$sep} {$site}";
                $meta['canonical'] = get_author_posts_url( $author->ID );
                $meta['og_type']   = 'profile';
                $meta['desc']      = $this->clean_description( (string) $author->description )
                    /* translators: 1: nome do autor, 2: nome do site */
                    ?: sprintf( __( 'Artigos publicados por %1$s no %2$s.', 'cidadedosims' ), $author->display_name, $site );
            }

            return $this->meta_cache = $this->apply_pagination( $meta, $sep );
        }

        if ( is_post_type_archive() ) {
            $post_type = get_queried_object();
            if ( $post_type instanceof WP_Post_Type ) {
                $meta['title']     = post_type_archive_title( '', false ) . " {$sep} {$site}";
                $meta['canonical'] = (string) get_post_type_archive_link( $post_type->name );
                $meta['desc']      = $this->clean_description( (string) $post_type->description );
            }

            return $this->meta_cache = $this->apply_pagination( $meta, $sep );
        }

        if ( is_date() ) {
            $meta['title']     = get_the_archive_title() . " {$sep} {$site}";
            $meta['desc']      = '';
            $meta['canonical'] = '';
            // Arquivo por data raramente merece índice; os links seguem sendo rastreados.
            $meta['noindex']   = true;

            return $this->meta_cache = $meta;
        }

        // Home: se a listagem de posts está em uma página dedicada, usa o título dela.
        $page_for_posts = (int) get_option( 'page_for_posts' );
        if ( is_home() && ! is_front_page() && $page_for_posts ) {
            $meta['title']     = get_the_title( $page_for_posts ) . " {$sep} {$site}";
            $meta['canonical'] = (string) get_permalink( $page_for_posts );
        }

        return $this->meta_cache = $this->apply_pagination( $meta, $sep );
    }

    /** Metadados de post/página/CPT, respeitando os overrides do metabox. */
    private function build_singular_meta( array $meta, string $sep, string $site ): array {
        $post = get_queried_object();
        if ( ! $post instanceof WP_Post ) {
            return $meta;
        }

        $pid        = $post->ID;
        $cust_title = (string) get_post_meta( $pid, '_cds_seo_title', true );
        $cust_desc  = (string) get_post_meta( $pid, '_cds_seo_desc', true );

        $meta['title']     = ( $cust_title ?: get_the_title( $pid ) ) . " {$sep} {$site}";
        $meta['desc']      = $cust_desc ?: $this->clean_description( $post->post_content );
        $meta['keywords']  = (string) get_post_meta( $pid, '_cds_seo_keywords', true );
        $meta['canonical'] = (string) ( get_post_meta( $pid, '_cds_canonical', true ) ?: get_permalink( $pid ) );
        $meta['noindex']   = get_post_meta( $pid, '_cds_no_index', true ) === '1';
        $meta['og_type']   = is_singular( 'post' ) ? 'article' : 'website';

        $og_image = (string) get_post_meta( $pid, '_cds_og_image', true );
        if ( ! $og_image && has_post_thumbnail( $pid ) ) {
            $img      = wp_get_attachment_image_src( get_post_thumbnail_id( $pid ), 'full' );
            $og_image = $img ? $img[0] : '';
        }
        $meta['og_image'] = $og_image;

        return $meta;
    }

    /**
     * Ajusta título e canonical nas páginas 2..N de uma listagem.
     *
     * Sem isso toda a paginação declara o mesmo canonical, e o Google trata as
     * páginas internas como duplicatas da primeira — perdendo-as do índice.
     */
    private function apply_pagination( array $meta, string $sep ): array {
        /*
         * Apenas 'paged' (paginação de listagens). 'page' — usado por posts
         * quebrados com <!--nextpage--> — tem outro formato de URL, e
         * get_pagenum_link() devolveria um canonical inválido para ele.
         */
        $page = (int) get_query_var( 'paged' );
        if ( $page < 2 ) {
            return $meta;
        }

        /* translators: %d: número da página */
        $meta['title'] = sprintf( __( 'Página %d', 'cidadedosims' ), $page ) . " {$sep} " . $meta['title'];

        if ( $meta['canonical'] !== '' ) {
            $meta['canonical'] = get_pagenum_link( $page );
        }
        // Descrição só descreve a primeira página da série.
        $meta['desc'] = '';

        return $meta;
    }

    /**
     * Alimenta o <title> do core em vez de removê-lo e imprimir na mão.
     *
     * Mantém add_theme_support('title-tag') funcionando e preserva a
     * compatibilidade com plugins que também filtram o título.
     */
    public function filter_document_title( $title ) {
        $meta = $this->build_meta();

        return $meta['title'] !== '' ? $meta['title'] : $title;
    }

    public function output_seo_tags() {
        $meta     = $this->build_meta();
        $settings = $this->get_settings();
        $seo_opts = $settings['seo'] ?? [];
        $site     = get_bloginfo( 'name' );

        /*
         * "noindex, follow" e não "nofollow": mesmo em páginas que não devem
         * entrar no índice, os links precisam continuar sendo rastreados para
         * o Google chegar ao conteúdo que deve.
         */
        echo $meta['noindex']
            ? '<meta name="robots" content="noindex, follow">' . "\n"
            : '<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">' . "\n";

        if ( $meta['desc'] !== '' ) {
            echo '<meta name="description" content="' . esc_attr( $meta['desc'] ) . '">' . "\n";
        }
        if ( $meta['keywords'] !== '' ) {
            echo '<meta name="keywords" content="' . esc_attr( $meta['keywords'] ) . '">' . "\n";
        }
        if ( $meta['canonical'] !== '' ) {
            echo '<link rel="canonical" href="' . esc_url( $meta['canonical'] ) . '">' . "\n";
        }

        /* ── Open Graph ── */
        $og_title = $meta['title'];
        $og_desc  = $meta['desc'];

        if ( is_singular() ) {
            $pid      = get_queried_object_id();
            $og_title = (string) get_post_meta( $pid, '_cds_og_title', true ) ?: $og_title;
            $og_desc  = (string) get_post_meta( $pid, '_cds_og_desc', true ) ?: $og_desc;
        }

        echo '<meta property="og:type" content="' . esc_attr( $meta['og_type'] ) . '">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $og_title ) . '">' . "\n";
        if ( $og_desc !== '' ) {
            echo '<meta property="og:description" content="' . esc_attr( $og_desc ) . '">' . "\n";
        }
        if ( $meta['canonical'] !== '' ) {
            echo '<meta property="og:url" content="' . esc_url( $meta['canonical'] ) . '">' . "\n";
        }
        echo '<meta property="og:site_name" content="' . esc_attr( $site ) . '">' . "\n";
        echo '<meta property="og:locale" content="' . esc_attr( get_locale() ) . '">' . "\n";
        if ( $meta['og_image'] !== '' ) {
            echo '<meta property="og:image" content="' . esc_url( $meta['og_image'] ) . '">' . "\n";
        }

        // article:* datam o conteúdo para o Google e para os crawlers de IA.
        if ( $meta['og_type'] === 'article' && is_singular() ) {
            $pid = get_queried_object_id();
            echo '<meta property="article:published_time" content="' . esc_attr( (string) get_the_date( 'c', $pid ) ) . '">' . "\n";
            echo '<meta property="article:modified_time" content="' . esc_attr( (string) get_the_modified_date( 'c', $pid ) ) . '">' . "\n";
        }

        /* ── Twitter / X ── */
        echo '<meta name="twitter:card" content="' . ( $meta['og_image'] !== '' ? 'summary_large_image' : 'summary' ) . '">' . "\n";

        $twitter_user = $seo_opts['twitter'] ?? '';
        if ( $twitter_user ) {
            echo '<meta name="twitter:site" content="@' . esc_attr( ltrim( (string) $twitter_user, '@' ) ) . '">' . "\n";
        }
    }

    public function output_analytics() {
        $settings = $this->get_settings();
        $raw_id   = (string) ( $settings['seo']['ga_id'] ?? '' );
        $ga_id    = class_exists( '\\CidadeDoSims\\Theme\\Security\\Hardening' )
            ? \CidadeDoSims\Theme\Security\Hardening::sanitize_ga_id( $raw_id )
            : ( preg_match( '/^(G-[A-Z0-9]{4,20}|UA-\d{4,12}-\d{1,4}|GTM-[A-Z0-9]{4,12})$/i', trim( $raw_id ) ) ? strtoupper( trim( $raw_id ) ) : '' );
        if ( $ga_id === '' ) return;
        ?>
        <script async src="<?php echo esc_url( 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $ga_id ) ); ?>"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',<?php echo wp_json_encode( $ga_id ); ?>);</script>
        <?php
    }

    public function output_verifications() {
        $settings = $this->get_settings();
        $google = $settings['seo']['google_verify'] ?? '';
        $bing   = $settings['seo']['bing_verify'] ?? '';
        if ( $google ) echo '<meta name="google-site-verification" content="' . esc_attr( $google ) . '">' . "\n";
        if ( $bing   ) echo '<meta name="msvalidate.01" content="' . esc_attr( $bing ) . '">' . "\n";
    }

    /* ============================================================
       3. SITEMAP XML
       ============================================================ */
    public function sitemap_rewrites() {
        add_rewrite_rule( '^sitemap\.xml$', 'index.php?cds_sitemap=index', 'top' );
        add_rewrite_rule(
            '^sitemap-([a-z]+)-([0-9]+)\.xml$',
            'index.php?cds_sitemap=$matches[1]&cds_sitemap_page=$matches[2]',
            'top'
        );

        // Regra nova só passa a valer após um flush — um por versão, não por request.
        if ( get_option( 'cds_sitemap_rewrite_version' ) !== self::REWRITE_VERSION ) {
            flush_rewrite_rules( false );
            update_option( 'cds_sitemap_rewrite_version', self::REWRITE_VERSION, false );
        }
    }

    public function sitemap_query_vars( $vars ) {
        $vars[] = 'cds_sitemap';
        $vars[] = 'cds_sitemap_page';

        return $vars;
    }

    public function sitemap_render() {
        $type = get_query_var( 'cds_sitemap' );
        if ( ! $type ) {
            return;
        }

        $page = max( 1, (int) get_query_var( 'cds_sitemap_page' ) );

        header( 'Content-Type: application/xml; charset=UTF-8' );
        header( 'X-Robots-Tag: noindex, follow' );

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

        match ( (string) $type ) {
            'posts'      => $this->render_post_type_sitemap( 'post', $page, 'weekly', '0.8' ),
            'pages'      => $this->render_post_type_sitemap( 'page', $page, 'monthly', '0.6' ),
            'categories' => $this->render_term_sitemap( 'category', $page ),
            'tags'       => $this->render_term_sitemap( 'post_tag', $page ),
            default      => $this->sitemap_index(),
        };

        exit;
    }

    /**
     * Índice de sitemaps, com uma entrada por fatia de URLS_PER_SITEMAP.
     *
     * A versão anterior listava dois arquivos fixos e truncava em 500 posts —
     * tudo além disso jamais era submetido aos buscadores.
     */
    private function sitemap_index() {
        $sections = [
            'posts'      => $this->count_indexable_posts( 'post' ),
            'pages'      => $this->count_indexable_posts( 'page' ),
            'categories' => (int) wp_count_terms( [ 'taxonomy' => 'category', 'hide_empty' => true ] ),
            'tags'       => (int) wp_count_terms( [ 'taxonomy' => 'post_tag', 'hide_empty' => true ] ),
        ];

        $lastmod = $this->latest_modified_gmt();

        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ( $sections as $slug => $total ) {
            // 'pages' existe sempre: a home é publicada por ele.
            $files = max( $slug === 'pages' ? 1 : 0, (int) ceil( $total / self::URLS_PER_SITEMAP ) );

            for ( $i = 1; $i <= $files; $i++ ) {
                echo '<sitemap>';
                echo '<loc>' . esc_url( home_url( "/sitemap-{$slug}-{$i}.xml" ) ) . '</loc>';
                if ( $lastmod !== '' ) {
                    echo '<lastmod>' . esc_html( $lastmod ) . '</lastmod>';
                }
                echo '</sitemap>' . "\n";
            }
        }

        echo '</sitemapindex>';
    }

    private function render_post_type_sitemap( string $post_type, int $page, string $changefreq, string $priority ) {
        $query = new WP_Query( [
            'post_type'           => $post_type,
            'post_status'         => 'publish',
            'posts_per_page'      => self::URLS_PER_SITEMAP,
            'paged'               => $page,
            'orderby'             => 'modified',
            'order'               => 'DESC',
            'fields'              => 'ids',
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
            'meta_query'          => $this->indexable_meta_query(),
        ] );

        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        // A home entra uma única vez, no primeiro arquivo de páginas.
        if ( $post_type === 'page' && $page === 1 ) {
            $this->url_entry( home_url( '/' ), $this->latest_modified_gmt(), 'daily', '1.0' );
        }

        foreach ( $query->posts as $id ) {
            $this->url_entry(
                (string) get_permalink( $id ),
                (string) get_post_modified_time( 'c', true, $id ),
                $changefreq,
                $priority
            );
        }

        echo '</urlset>';
    }

    private function render_term_sitemap( string $taxonomy, int $page ) {
        $terms = get_terms( [
            'taxonomy'   => $taxonomy,
            'hide_empty' => true,
            'number'     => self::URLS_PER_SITEMAP,
            'offset'     => ( $page - 1 ) * self::URLS_PER_SITEMAP,
            'orderby'    => 'term_id',
        ] );

        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        if ( ! is_wp_error( $terms ) ) {
            foreach ( $terms as $term ) {
                $link = get_term_link( $term );
                if ( is_wp_error( $link ) ) {
                    continue;
                }
                $this->url_entry( $link, '', 'weekly', '0.5' );
            }
        }

        echo '</urlset>';
    }

    private function url_entry( string $loc, string $lastmod, string $changefreq, string $priority ): void {
        if ( $loc === '' ) {
            return;
        }

        echo '<url>';
        echo '<loc>' . esc_url( $loc ) . '</loc>';
        if ( $lastmod !== '' ) {
            echo '<lastmod>' . esc_html( $lastmod ) . '</lastmod>';
        }
        echo '<changefreq>' . esc_html( $changefreq ) . '</changefreq>';
        echo '<priority>' . esc_html( $priority ) . '</priority>';
        echo '</url>' . "\n";
    }

    /**
     * Exclui do sitemap o que foi marcado como noindex.
     *
     * O filtro vive no SQL, e não em um `continue` dentro do loop: só assim a
     * contagem para a paginação bate com o que é de fato publicado.
     */
    private function indexable_meta_query(): array {
        return [
            'relation' => 'OR',
            [ 'key' => '_cds_no_index', 'compare' => 'NOT EXISTS' ],
            [ 'key' => '_cds_no_index', 'value' => '1', 'compare' => '!=' ],
        ];
    }

    private function count_indexable_posts( string $post_type ): int {
        $query = new WP_Query( [
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => $this->indexable_meta_query(),
        ] );

        return (int) $query->found_posts;
    }

    /** Última modificação de conteúdo publicado, em ISO-8601 GMT. */
    private function latest_modified_gmt(): string {
        $latest = get_posts( [
            'post_type'      => [ 'post', 'page' ],
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'orderby'        => 'modified',
            'order'          => 'DESC',
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ] );

        return $latest ? (string) get_post_modified_time( 'c', true, $latest[0] ) : '';
    }

    public function sitemap_robots( $output ) {
        return $output . "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
    }
}

new CDS_Theme_Core_SEO();
