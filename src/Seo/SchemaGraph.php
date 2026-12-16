<?php
/**
 * Montagem do grafo Schema.org (JSON-LD) da página atual.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Constrói um @graph conectado por @id a partir de dados já coletados.
 *
 * Diferença central para a versão anterior do tema, que emitia um NewsArticle
 * solto só em posts: aqui cada nó (Organization, WebSite, WebPage, Article,
 * Person, BreadcrumbList, ImageObject) referencia os outros por @id, formando
 * o grafo de entidades que o Google e os crawlers de IA (ChatGPT, Claude,
 * Perplexity) percorrem para entender autoria, publicação e contexto.
 *
 * A classe é pura: recebe SiteIdentity + PageContext e devolve um array. Não
 * chama nenhuma função do WordPress, o que a torna testável em isolamento.
 */
final readonly class SchemaGraph
{
    public function __construct(
        private SiteIdentity $site,
        private PageContext $page,
    ) {}

    /**
     * O documento JSON-LD completo, pronto para wp_json_encode().
     *
     * @return array{'@context':string,'@graph':list<array<string,mixed>>}
     */
    public function toArray(): array
    {
        $graph = [
            $this->organizationNode(),
            $this->websiteNode(),
            ...$this->primaryNodes(),
        ];

        if ($this->page->primaryImage instanceof ImageRef) {
            $graph[] = $this->imageNode($this->page->primaryImage);
        }

        if ($this->page->breadcrumbs !== []) {
            $graph[] = $this->breadcrumbNode();
        }

        if ($this->page->type->isArticle() && $this->page->authorName !== null) {
            $graph[] = $this->authorNode();
        }

        return [
            '@context' => 'https://schema.org',
            '@graph'   => array_values($graph),
        ];
    }

    /** @return array<string,mixed> */
    private function organizationNode(): array
    {
        $node = [
            '@type' => 'Organization',
            '@id'   => $this->site->organizationId(),
            'name'  => $this->site->name,
            'url'   => $this->site->homeUrl,
        ];

        if ($this->site->description !== '') {
            $node['description'] = $this->site->description;
        }

        if ($this->site->logo instanceof ImageRef) {
            $logo = $this->imageNode($this->site->logo, $this->site->homeUrl . '#/schema/logo');
            $node['logo']  = ['@id' => $logo['@id']];
            // O Google lê a imagem da Organization por 'image', não por 'logo'.
            $node['image'] = ['@id' => $logo['@id']];
        }

        if ($this->site->sameAs !== []) {
            $node['sameAs'] = array_values($this->site->sameAs);
        }

        return $node;
    }

    /** @return array<string,mixed> */
    private function websiteNode(): array
    {
        $node = [
            '@type'     => 'WebSite',
            '@id'       => $this->site->websiteId(),
            'url'       => $this->site->homeUrl,
            'name'      => $this->site->name,
            'publisher' => ['@id' => $this->site->organizationId()],
        ];

        if ($this->site->description !== '') {
            $node['description'] = $this->site->description;
        }

        // SearchAction habilita a sitelinks searchbox nos resultados do Google.
        if ($this->site->searchUrlTemplate !== null) {
            $node['potentialAction'] = [[
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => $this->site->searchUrlTemplate,
                ],
                'query-input' => 'required name=search_term_string',
            ]];
        }

        return $node;
    }

    /**
     * Os nós que descrevem a página em si.
     *
     * Emite sempre um WebPage (portador de breadcrumb e imagem principal) e,
     * quando há conteúdo autoral, um Article adicional que o referencia por
     * mainEntityOfPage. Emitir os dois — e não só um — é o que mantém o grafo
     * íntegro: sem o nó WebPage, o mainEntityOfPage do Article apontaria para
     * um @id inexistente.
     *
     * @return list<array<string,mixed>>
     */
    private function primaryNodes(): array
    {
        $webpageId = $this->page->url . '#/schema/webpage';
        $isArticle = $this->page->type->isArticle();

        // Artigo usa 'WebPage'; demais contextos usam sua própria variação.
        $webpage = [
            '@type'    => $isArticle ? 'WebPage' : $this->page->type->schemaType(),
            '@id'      => $webpageId,
            'url'      => $this->page->url,
            'name'     => $this->page->title,
            'isPartOf' => ['@id' => $this->site->websiteId()],
        ];

        if ($this->page->description !== '') {
            $webpage['description'] = $this->page->description;
        }
        if ($this->page->primaryImage instanceof ImageRef) {
            $webpage['primaryImageOfPage'] = ['@id' => $this->page->url . '#/schema/primaryimage'];
        }
        if ($this->page->breadcrumbs !== []) {
            $webpage['breadcrumb'] = ['@id' => $this->page->url . '#/schema/breadcrumb'];
        }

        if (!$isArticle) {
            return [$webpage];
        }

        $article = [
            '@type'            => $this->page->type->schemaType(),
            '@id'              => $this->page->url . '#/schema/article',
            'isPartOf'         => ['@id' => $webpageId],
            'mainEntityOfPage' => ['@id' => $webpageId],
            'headline'         => $this->page->title,
            'url'              => $this->page->url,
            'publisher'        => ['@id' => $this->site->organizationId()],
        ];

        if ($this->page->description !== '') {
            $article['description'] = $this->page->description;
        }
        if ($this->page->datePublished !== null) {
            $article['datePublished'] = $this->page->datePublished;
        }
        // Sem dateModified explícito, o Google assume = datePublished.
        $article['dateModified'] = $this->page->dateModified ?? $this->page->datePublished;

        if ($this->page->authorName !== null) {
            $article['author'] = ['@id' => $this->page->url . '#/schema/author'];
        }
        if ($this->page->primaryImage instanceof ImageRef) {
            $article['image'] = ['@id' => $this->page->url . '#/schema/primaryimage'];
        }
        if ($this->page->section !== null && $this->page->section !== '') {
            $article['articleSection'] = $this->page->section;
        }
        if ($this->page->wordCount !== null && $this->page->wordCount > 0) {
            $article['wordCount'] = $this->page->wordCount;
        }

        return [$webpage, $article];
    }

    /** @return array<string,mixed> */
    private function authorNode(): array
    {
        $node = [
            '@type' => 'Person',
            '@id'   => $this->page->url . '#/schema/author',
            'name'  => (string) $this->page->authorName,
        ];

        // A página de arquivos do autor liga a Person à sua produção no site.
        if ($this->page->authorUrl !== null && $this->page->authorUrl !== '') {
            $node['url'] = $this->page->authorUrl;
        }

        return $node;
    }

    /** @return array<string,mixed> */
    private function breadcrumbNode(): array
    {
        $items = [];
        foreach ($this->page->breadcrumbs as $position => $crumb) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $position + 1,
                'name'     => $crumb['name'],
                'item'     => $crumb['url'],
            ];
        }

        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => $this->page->url . '#/schema/breadcrumb',
            'itemListElement' => $items,
        ];
    }

    /**
     * @param ImageRef    $image
     * @param string|null $id     @id fixo (logo) ou, por padrão, o da imagem da página.
     * @return array<string,mixed>
     */
    private function imageNode(ImageRef $image, ?string $id = null): array
    {
        $node = [
            '@type' => 'ImageObject',
            '@id'   => $id ?? $this->page->url . '#/schema/primaryimage',
            'url'   => $image->url,
        ];

        if ($image->width !== null) {
            $node['width'] = $image->width;
        }
        if ($image->height !== null) {
            $node['height'] = $image->height;
        }

        return $node;
    }
}
