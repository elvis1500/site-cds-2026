<?php
/**
 * Configuração base do tema: supports, tamanhos de imagem e menus.
 */

declare(strict_types=1);

namespace CidadeDoSims\Theme\Setup;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use CidadeDoSims\Theme\Contracts\Hookable;

/**
 * Primeiro domínio extraído do functions.php monolítico.
 *
 * Reúne tudo que antes vivia no callback anônimo de `after_setup_theme`:
 * text domain, theme supports, image sizes e nav menus. O comportamento é
 * idêntico ao legado — a mudança é só estrutural (testável, tipado, isolado).
 */
final class ThemeSetup implements Hookable
{
    /**
     * Tamanhos de imagem do tema (crop rígido).
     *
     * @var array<string, array{int, int}>
     */
    private const IMAGE_SIZES = [
        'cds-card'    => [800, 450],
        'cds-hero'    => [1240, 520],
        'cds-mini'    => [144, 108],
        'cds-related' => [480, 270],
    ];

    public function register(): void
    {
        add_action('after_setup_theme', $this->setup(...));
    }

    private function setup(): void
    {
        load_theme_textdomain('cidadedosims', get_template_directory() . '/languages');

        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('customize-selective-refresh-widgets');
        add_theme_support('responsive-embeds');
        add_theme_support('align-wide');
        add_theme_support('editor-styles');
        add_theme_support('html5', [
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
            'style',
            'script',
        ]);
        add_theme_support('custom-logo', [
            'height'      => 96,
            'width'       => 300,
            'flex-height' => true,
            'flex-width'  => true,
        ]);

        add_editor_style('css/editor.css');

        foreach (self::IMAGE_SIZES as $name => [$width, $height]) {
            add_image_size($name, $width, $height, true);
        }

        register_nav_menus([
            'primary' => __('Menu Principal (Header)', 'cidadedosims'),
            'footer'  => __('Menu Rodapé', 'cidadedosims'),
        ]);
    }
}
