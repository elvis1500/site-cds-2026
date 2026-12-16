<?php
/** Cidade dos Sims — central organizada de atalhos por assunto (v5.4.8). */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function() {
    add_submenu_page( 'cds-core-options', 'Organizar o site', 'Organizar o site', 'manage_options', 'cds-organizar-site', 'cds35_render_hub' );
}, 99 );

function cds35_render_hub() {
    if ( ! current_user_can( 'manage_options' ) ) { return; }
    $customize = admin_url( 'customize.php' );
    $ico = static function ( string $name ): string {
        return class_exists( '\\CidadeDoSims\\Theme\\Assets\\Icons' )
            ? \CidadeDoSims\Theme\Assets\Icons::ui( $name, 18, 'cds35-ico' )
            : '';
    };
    $groups = [
        'Estrutura e layout do site' => [
            'icon'  => 'layout',
            'topic' => 'layout',
            'cards' => [
                [ 'home', 'layout', 'Página inicial e Seções Compactas', 'Grade de posts, barra lateral ou seções grandes embaixo do conteúdo (com wireframes).', $customize . '?autofocus[panel]=cds41_home' ],
                [ 'newspaper', 'layout', '3 Seções Editoriais por Categoria', 'Divida a Home em até 3 blocos coloridos por categoria (Revista, Grade ou Capas).', $customize . '?autofocus[section]=cds_editorial_sections' ],
                [ 'file_text', 'single', 'Post único e leitura', 'Imagem destacada, leitura em voz, sumário e compartilhamento.', $customize . '?autofocus[panel]=cds41_single' ],
                [ 'layout', 'header', 'Cabeçalho, logos e busca mobile', 'Logos no PC/celular, barra superior, menu e pesquisa.', $customize . '?autofocus[panel]=cds41_header' ],
                [ 'panel_bottom', 'community', 'Rodapé e comunidade', 'Textos, cores, links e redes sociais no fim da página.', $customize . '?autofocus[panel]=cds41_footer' ],
                [ 'image', 'layout', 'Slide de Notícias em Destaque', 'Banner rotativo editorial com contador, barra de progresso e animações.', $customize . '?autofocus[panel]=cds41_slider' ],
            ],
        ],
        'Identidade visual e responsividade' => [
            'icon'  => 'palette',
            'topic' => 'visual',
            'cards' => [
                [ 'palette', 'visual', 'Visual do tema e logotipo', 'Troque entre Creator e Clássico e personalize os logos.', $customize . '?autofocus[section]=cds_skin_section' ],
                [ 'layers', 'visual', '10 Categorias Principais (Cores e Ícones)', 'Cor e ícone SVG próprios para The Sims 4, Projeto Rene, Projeto X, InZOI, Paralives e mais.', $customize . '?autofocus[section]=cds_cat_colors' ],
                [ 'sliders', 'visual', 'Cores, fontes e design', 'Paleta, fontes, detalhes e estilos editoriais.', $customize . '?autofocus[panel]=cds41_visual' ],
                [ 'smartphone', 'mobile', 'Mobile e responsividade', 'Margens, densidade, colunas e apresentação em telas menores.', $customize . '?autofocus[panel]=cds41_mobile' ],
                [ 'plug', 'community', 'Integrações e recursos', 'Discord, botão flutuante e opções extras.', $customize . '?autofocus[panel]=cds41_extra' ],
                [ 'layers', 'shop', 'Achadinhos · Lojas e vitrines', 'Carrossel, lojas e aparência das vitrines nativas.', $customize . '?autofocus[panel]=cds_achad_panel' ],
            ],
        ],
        'Gestão, conteúdo e monetização' => [
            'icon'  => 'zap',
            'topic' => 'media',
            'cards' => [
                [ 'calendar_month', 'community', 'Agenda de lives', 'Horários, sincronização Twitch e posições automáticas no tema.', admin_url( 'admin.php?page=cds-core-options#tab-agenda' ) ],
                [ 'users', 'community', 'Comunidade e Discord', 'Redes sociais, Twitch e servidor Discord.', admin_url( 'admin.php?page=cds-core-options#tab-social' ) ],
                [ 'volume', 'media', 'SEO e Ouvir Notícia', 'Voz neural automática, cache MP3 e metadados.', admin_url( 'admin.php?page=cds-core-options#tab-seo' ) ],
                [ 'megaphone', 'ads', 'AdSense e monetização', 'Publisher ID e blocos de anúncios.', admin_url( 'admin.php?page=cds-core-options#tab-ads' ) ],
                [ 'layers', 'layout', 'Widgets e Seções do site', 'Cards de posts, nuvem de tags, busca e Discord.', admin_url( 'widgets.php' ) ],
                [ 'menu', 'header', 'Menus', 'Edite itens e links dos menus do site.', admin_url( 'nav-menus.php' ) ],
                [ 'newspaper', 'single', 'Publicações', 'Gerencie notícias, categorias e tags.', admin_url( 'edit.php' ) ],
            ],
        ],
    ];
    $ver = defined( 'CDS_VERSION' ) ? CDS_VERSION : '5.6.0';
    echo '<div class="wrap cds35-admin"><h1><span class="cds35-h1-ico">' . $ico( 'layers' ) . '</span><span>Cidade dos Sims</span> <span class="cds35-version">v' . esc_html( $ver ) . '</span></h1>';
    echo '<p class="cds35-intro">Tudo organizado hierarquicamente por assunto com cores leves. Clique em qualquer card para ir direto ao controle correspondente.</p>';
    foreach ( $groups as $group_title => $group_data ) {
        echo '<h2 class="cds35-group-title" data-topic="' . esc_attr( $group_data['topic'] ) . '"><span class="cds35-grp-ico">' . $ico( $group_data['icon'] ) . '</span><span>' . esc_html( $group_title ) . '</span></h2><div class="cds35-grid">';
        foreach ( $group_data['cards'] as $card ) {
            echo '<a class="cds35-card" data-topic="' . esc_attr( $card[1] ) . '" href="' . esc_url( $card[4] ) . '">'
               . '<span class="cds35-card-ico">' . $ico( $card[0] ) . '</span>'
               . '<strong>' . esc_html( $card[2] ) . '</strong>'
               . '<span>' . esc_html( $card[3] ) . '</span>'
               . '<em>Configurar ' . $ico( 'chevron_right' ) . '</em></a>';
        }
        echo '</div>';
    }
    echo '</div>';
}

add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( $hook !== 'cidade-dos-sims_page_cds-organizar-site' ) { return; }
    wp_enqueue_style( 'cds35-hub', get_template_directory_uri() . '/assets/css/admin-3-5.css', [], CDS_VERSION );
} );
add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_style( 'cds35-reading', get_template_directory_uri() . '/assets/css/layout-3-5.css', [ 'cds34-layout' ], CDS_VERSION );
}, 1100 );
