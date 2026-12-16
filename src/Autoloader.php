<?php
/**
 * Autoloader PSR-4 mínimo, independente do Composer.
 *
 * O tema precisa carregar suas classes mesmo em ambientes onde `composer
 * install` nunca rodou (deploy por FTP, servidor sem Composer). Quando o
 * autoloader do Composer existe, o bootstrap o prefere e este nem é usado;
 * este é a rede de segurança que garante que o tema sobe sempre.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Autoloader
{
    /**
     * @param string $prefix   Prefixo de namespace raiz (ex.: "CidadeDoSims\Theme\").
     * @param string $base_dir Diretório que mapeia esse prefixo (ex.: .../src/).
     */
    public function __construct(
        private readonly string $prefix,
        private readonly string $base_dir,
    ) {}

    /** Registra este autoloader na pilha SPL. */
    public function register(): void
    {
        spl_autoload_register($this->loadClass(...));
    }

    /**
     * Resolve um FQCN para um arquivo dentro de base_dir e o inclui.
     *
     * Só assume responsabilidade por classes sob o prefixo configurado —
     * qualquer outra é ignorada, deixando os demais autoloaders agirem.
     */
    private function loadClass(string $class): void
    {
        if (!str_starts_with($class, $this->prefix)) {
            return;
        }

        $relative = substr($class, strlen($this->prefix));
        $path     = $this->base_dir
            . str_replace('\\', DIRECTORY_SEPARATOR, $relative)
            . '.php';

        if (is_file($path)) {
            require $path;
        }
    }
}
