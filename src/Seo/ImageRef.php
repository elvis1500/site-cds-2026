<?php
/**
 * Referência a uma imagem com dimensões, para virar um nó ImageObject.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Seo;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Dados mínimos de uma imagem no grafo.
 *
 * Largura e altura são opcionais: o Google os aproveita quando existem, mas
 * a URL sozinha já constitui um ImageObject válido.
 */
final readonly class ImageRef
{
    public function __construct(
        public string $url,
        public ?int $width = null,
        public ?int $height = null,
    ) {}
}
