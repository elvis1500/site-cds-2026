<?php
/**
 * Classificação do conteúdo da requisição para fins de dados estruturados.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Tipo de nó principal do grafo Schema.org na página atual.
 *
 * Traduz o contexto do WordPress para o vocabulário do schema.org, isolando
 * essa decisão num único ponto tipado em vez de espalhá-la em condicionais.
 */
enum SchemaType: string
{
    case Article    = 'Article';
    case WebPage    = 'WebPage';
    case ProfilePage = 'ProfilePage';
    case SearchResultsPage = 'SearchResultsPage';
    case CollectionPage = 'CollectionPage';

    /**
     * O @type do schema.org correspondente.
     *
     * Article vira NewsArticle no site (conteúdo jornalístico), mantendo a
     * semântica que o tema já sinalizava, porém agora dentro do grafo.
     */
    public function schemaType(): string
    {
        return match ($this) {
            self::Article => 'NewsArticle',
            default       => $this->value,
        };
    }

    /** Este tipo representa uma peça de conteúdo autoral (com autor/datas)? */
    public function isArticle(): bool
    {
        return $this === self::Article;
    }
}
