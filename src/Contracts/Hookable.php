<?php
/**
 * Contrato comum a todo módulo que registra hooks no WordPress.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Contracts;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Um Hookable encapsula uma capacidade do tema (setup, assets, SEO…) e
 * concentra em register() todas as chamadas add_action/add_filter dela.
 *
 * A ordem de registro passa a ser explícita e visível no bootstrap, em vez
 * de espalhada pelo tempo de parse de um functions.php de milhares de linhas.
 */
interface Hookable
{
    /**
     * Registra os hooks deste módulo.
     *
     * Chamado uma única vez, no boot do tema. Deve apenas ligar callbacks —
     * nunca executar trabalho pesado de imediato.
     */
    public function register(): void;
}
