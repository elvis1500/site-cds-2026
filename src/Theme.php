<?php
/**
 * Ponto de entrada da camada orientada a objetos do tema.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use CidadeDoSims\Theme\Contracts\Hookable;
use CidadeDoSims\Theme\Seo\SchemaGraphProvider;
use CidadeDoSims\Theme\Setup\ThemeSetup;

/**
 * Bootstrap e registro central dos módulos do tema.
 *
 * Substitui o padrão antigo de registrar hooks soltos em tempo de parse do
 * functions.php. Cada capacidade é um Hookable listado em modules(), e a
 * ordem de registro fica explícita e auditável em um só lugar.
 *
 * A migração é incremental: enquanto houver lógica no functions.php legado,
 * os dois convivem. Cada módulo movido para cá sai de lá.
 */
final class Theme
{
    private static ?self $instance = null;

    /** @var list<Hookable> */
    private array $modules = [];

    private function __construct(
        public readonly string $version,
        public readonly string $dir,
        public readonly string $uri,
    ) {}

    /**
     * Inicializa o tema uma única vez e registra todos os módulos.
     *
     * Idempotente: chamadas repetidas retornam a mesma instância sem
     * registrar hooks de novo.
     */
    public static function boot(string $version, string $dir, string $uri): self
    {
        if (self::$instance instanceof self) {
            return self::$instance;
        }

        $theme = new self($version, rtrim($dir, '/\\'), rtrim($uri, '/\\'));
        self::$instance = $theme;

        foreach ($theme->modules() as $module) {
            $theme->modules[] = $module;
            $module->register();
        }

        return $theme;
    }

    /** Acesso à instância única após o boot. */
    public static function instance(): self
    {
        if (!self::$instance instanceof self) {
            throw new \RuntimeException('Theme::boot() precisa ser chamado antes de instance().');
        }

        return self::$instance;
    }

    /**
     * Lista, na ordem de registro, os módulos que compõem o tema.
     *
     * Novos domínios extraídos do functions.php entram aqui. A ordem importa
     * quando um módulo depende de outro já estar hooked.
     *
     * @return iterable<Hookable>
     */
    private function modules(): iterable
    {
        yield new ThemeSetup();
        yield new SchemaGraphProvider();
    }
}
