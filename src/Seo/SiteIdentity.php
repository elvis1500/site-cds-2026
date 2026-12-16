<?php
/**
 * Identidade estável do site — a mesma em todas as páginas.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * A entidade que publica o site (Organization) e o próprio WebSite.
 *
 * Estes nós são idênticos em qualquer URL, então recebem @id fixos ancorados
 * na home. Todo Article/WebPage referencia estes @id em vez de repetir os
 * dados — é isso que transforma nós soltos em um grafo conectado.
 *
 * @param list<string> $sameAs Perfis oficiais (redes sociais) que confirmam a identidade.
 */
final readonly class SiteIdentity
{
    public function __construct(
        public string $name,
        public string $homeUrl,
        public string $description = '',
        public ?ImageRef $logo = null,
        public array $sameAs = [],
        public ?string $searchUrlTemplate = null,
    ) {}

    /** @id estável da Organization publicadora. */
    public function organizationId(): string
    {
        return $this->homeUrl . '#/schema/organization';
    }

    /** @id estável do WebSite. */
    public function websiteId(): string
    {
        return $this->homeUrl . '#/schema/website';
    }
}
