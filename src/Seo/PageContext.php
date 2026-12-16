<?php
/**
 * Instantâneo imutável do que a requisição atual representa.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Todos os dados que o grafo precisa, já coletados do WordPress.
 *
 * Separar a coleta (feita pelo Provider, que fala com o WP) da montagem do
 * grafo (SchemaGraph, que só transforma este DTO) torna a lógica de schema
 * testável sem subir o WordPress: basta instanciar um PageContext.
 *
 * @param list<array{name:string,url:string}> $breadcrumbs Trilha do início até a página atual.
 */
final readonly class PageContext
{
    public function __construct(
        public SchemaType $type,
        public string $url,
        public string $title,
        public string $description = '',
        public array $breadcrumbs = [],
        public ?ImageRef $primaryImage = null,
        // Campos de artigo — preenchidos apenas quando type é Article.
        public ?string $datePublished = null,
        public ?string $dateModified = null,
        public ?string $authorName = null,
        public ?string $authorUrl = null,
        public ?string $section = null,
        public ?int $wordCount = null,
    ) {}
}
