<?php
/**
 * Coleta o contexto do WordPress e emite o grafo JSON-LD no <head>.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use CidadeDoSims\Theme\Contracts\Hookable;
use WP_Post;
use WP_Term;
use WP_User;

/**
 * Camada de integração com o WordPress do subsistema de dados estruturados.
 *
 * É a única classe do subsistema que chama funções do WP: coleta a identidade
 * do site e o contexto da página, delega a montagem ao SchemaGraph (puro) e
 * imprime o resultado. Substitui o NewsArticle solto que o functions.php
 * emitia apenas em posts.
 */
final class SchemaGraphProvider implements Hookable
{
    public function register(): void
    {
        add_action('wp_head', $this->render(...), 5);
    }

    private function render(): void
    {
        // 404 e busca são noindex: dados estruturados ali não têm serventia.
        if (is_404() || is_search()) {
            return;
        }

        $context = $this->buildContext();
        if (!$context instanceof PageContext) {
            return;
        }

        $graph = new SchemaGraph($this->buildSiteIdentity(), $context);

        $json = wp_json_encode(
            $graph->toArray(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($json === false) {
            return;
        }

        // wp_json_encode escapa o necessário; o </script> é neutralizado por segurança.
        echo '<script type="application/ld+json">'
            . str_replace('</', '<\/', $json)
            . '</script>' . "\n";
    }

    private function buildSiteIdentity(): SiteIdentity
    {
        return new SiteIdentity(
            name: (string) get_bloginfo('name'),
            homeUrl: trailingslashit(home_url('/')),
            description: (string) get_bloginfo('description'),
            logo: $this->siteLogo(),
            sameAs: $this->socialProfiles(),
            searchUrlTemplate: home_url('/?s={search_term_string}'),
        );
    }

    /** Logo retangular (custom-logo) de preferência; ícone do site como reserva. */
    private function siteLogo(): ?ImageRef
    {
        $logo_id = (int) get_theme_mod('custom_logo');
        if ($logo_id) {
            $img = wp_get_attachment_image_src($logo_id, 'full');
            if ($img) {
                return new ImageRef($img[0], (int) $img[1], (int) $img[2]);
            }
        }

        $icon = get_site_icon_url(512);

        return $icon ? new ImageRef($icon, 512, 512) : null;
    }

    /**
     * Perfis sociais oficiais → sameAs, o sinal que confirma a identidade da
     * Organization para buscadores e crawlers de IA.
     *
     * @return list<string>
     */
    private function socialProfiles(): array
    {
        $urls = [];

        if (function_exists('cds_get_networks')) {
            foreach (array_keys(cds_get_networks()) as $network) {
                $url = get_theme_mod("cds_social_{$network}", '');
                if (is_string($url) && $url !== '') {
                    $urls[] = esc_url_raw($url);
                }
            }
        }

        /**
         * Permite ajustar a lista de perfis sameAs do grafo.
         *
         * @param list<string> $urls
         */
        $urls = (array) apply_filters('cds_schema_same_as', $urls);

        return array_values(array_unique(array_filter($urls)));
    }

    private function buildContext(): ?PageContext
    {
        if (is_singular()) {
            return $this->singularContext();
        }

        if (is_category() || is_tag() || is_tax()) {
            return $this->termContext();
        }

        if (is_author()) {
            return $this->authorContext();
        }

        if (is_home() || is_front_page()) {
            return new PageContext(
                type: SchemaType::WebPage,
                url: trailingslashit(home_url('/')),
                title: (string) get_bloginfo('name'),
                description: (string) get_bloginfo('description'),
            );
        }

        if (is_post_type_archive()) {
            return new PageContext(
                type: SchemaType::CollectionPage,
                url: (string) get_pagenum_link(),
                title: wp_strip_all_tags(post_type_archive_title('', false)),
            );
        }

        return null;
    }

    private function singularContext(): ?PageContext
    {
        $post = get_queried_object();
        if (!$post instanceof WP_Post) {
            return null;
        }

        $is_article = is_singular('post');
        $url        = (string) get_permalink($post);

        return new PageContext(
            type: $is_article ? SchemaType::Article : SchemaType::WebPage,
            url: $url,
            title: wp_strip_all_tags(get_the_title($post)),
            description: $this->descriptionFor($post),
            breadcrumbs: $this->breadcrumbsForSingular($post),
            primaryImage: $this->featuredImage($post),
            datePublished: $is_article ? (string) get_the_date('c', $post) : null,
            dateModified: $is_article ? (string) get_the_modified_date('c', $post) : null,
            authorName: $is_article ? $this->authorDisplayName($post) : null,
            authorUrl: $is_article ? $this->authorPostsUrl($post) : null,
            section: $is_article ? $this->primaryCategoryName($post) : null,
            wordCount: $is_article ? $this->wordCount($post) : null,
        );
    }

    private function termContext(): ?PageContext
    {
        $term = get_queried_object();
        if (!$term instanceof WP_Term) {
            return null;
        }

        $link = get_term_link($term);
        if (is_wp_error($link)) {
            return null;
        }

        return new PageContext(
            type: SchemaType::CollectionPage,
            url: (string) $link,
            title: wp_strip_all_tags(single_term_title('', false)),
            description: $this->cleanText((string) term_description($term)),
            breadcrumbs: [
                ['name' => __('Início', 'cidadedosims'), 'url' => home_url('/')],
                ['name' => $term->name, 'url' => (string) $link],
            ],
        );
    }

    private function authorContext(): ?PageContext
    {
        $author = get_queried_object();
        if (!$author instanceof WP_User) {
            return null;
        }

        $url = get_author_posts_url($author->ID);

        return new PageContext(
            type: SchemaType::ProfilePage,
            url: $url,
            title: $author->display_name,
            description: $this->cleanText((string) $author->description),
            breadcrumbs: [
                ['name' => __('Início', 'cidadedosims'), 'url' => home_url('/')],
                ['name' => $author->display_name, 'url' => $url],
            ],
        );
    }

    /** @return list<array{name:string,url:string}> */
    private function breadcrumbsForSingular(WP_Post $post): array
    {
        $crumbs = [['name' => __('Início', 'cidadedosims'), 'url' => home_url('/')]];

        if ($post->post_type === 'post') {
            $category = $this->primaryCategory($post);
            if ($category instanceof WP_Term) {
                $link = get_category_link($category);
                $crumbs[] = ['name' => $category->name, 'url' => (string) $link];
            }
        }

        $crumbs[] = ['name' => wp_strip_all_tags(get_the_title($post)), 'url' => (string) get_permalink($post)];

        return $crumbs;
    }

    private function featuredImage(WP_Post $post): ?ImageRef
    {
        if (!has_post_thumbnail($post)) {
            return null;
        }

        $img = wp_get_attachment_image_src(get_post_thumbnail_id($post), 'full');

        return $img ? new ImageRef($img[0], (int) $img[1], (int) $img[2]) : null;
    }

    private function descriptionFor(WP_Post $post): string
    {
        $custom = (string) get_post_meta($post->ID, '_cds_seo_desc', true);
        if ($custom !== '') {
            return $this->cleanText($custom);
        }

        return $this->cleanText((string) get_the_excerpt($post));
    }

    private function authorDisplayName(WP_Post $post): ?string
    {
        $name = (string) get_the_author_meta('display_name', (int) $post->post_author);

        return $name !== '' ? $name : null;
    }

    private function authorPostsUrl(WP_Post $post): ?string
    {
        $author_id = (int) $post->post_author;

        return $author_id ? get_author_posts_url($author_id) : null;
    }

    private function primaryCategory(WP_Post $post): ?WP_Term
    {
        $cats = get_the_category($post->ID);

        return $cats[0] ?? null;
    }

    private function primaryCategoryName(WP_Post $post): ?string
    {
        return $this->primaryCategory($post)?->name;
    }

    private function wordCount(WP_Post $post): int
    {
        $text  = wp_strip_all_tags(strip_shortcodes($post->post_content));
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        return is_array($words) ? count($words) : 0;
    }

    /** Normaliza texto livre para descrição (sem tags, espaços colapsados). */
    private function cleanText(string $text): string
    {
        $text = wp_strip_all_tags(strip_shortcodes($text), true);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
