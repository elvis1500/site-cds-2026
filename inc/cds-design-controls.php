<?php
/** Cidade dos Sims: design controls and Elementor-ready templates. */
defined('ABSPATH') || exit;
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('cds-finish', CDS_THEME_URI . '/css/cds-finish.css', ['cds-editorial'], '3.1.0');
    $radius = (int) get_theme_mod('cds_finish_radius', 14);
    $radius = max(0,min(28,$radius));
    $width = (int) get_theme_mod('cds_finish_width', 1320);
    $width = max(960,min(1600,$width));
    $css = ':root{--cds-finish-radius:' . $radius . 'px;--cds-content-max:' . $width . 'px;}';
    wp_add_inline_style('cds-finish',$css);
}, 99);
add_filter('body_class', function ($classes) {
    $card = get_theme_mod('cds_finish_cards','clean');
    $spacing = get_theme_mod('cds_finish_spacing','comfortable');
    $classes[] = 'cds-finish-' . (in_array($card,['clean','elevated'],true)?$card:'clean');
    $classes[] = 'cds-finish-' . (in_array($spacing,['compact','comfortable'],true)?$spacing:'comfortable');
    if (!get_theme_mod('cds_finish_hover',true)) $classes[]='cds-finish-no-hover';
    return $classes;
});
add_action('customize_register',function($wp_customize) {
    $wp_customize->add_section('cds_finish',[
        'title'=>__('Acabamento visual 3.1','cidadedosims'),
        'description'=>__('Complementa as configurações atuais sem apagar seus ajustes de layout.','cidadedosims'),
        'priority'=>35,
    ]);
    $wp_customize->add_setting('cds_finish_width',['default'=>1320,'sanitize_callback'=>function($v){return max(960,min(1600,absint($v)));},'transport'=>'refresh']);
    $wp_customize->add_control('cds_finish_width',['label'=>__('Largura máxima do site (px)','cidadedosims'),'section'=>'cds_finish','type'=>'number','input_attrs'=>['min'=>960,'max'=>1600,'step'=>20]]);
    $wp_customize->add_setting('cds_finish_radius',['default'=>14,'sanitize_callback'=>function($v){return max(0,min(28,absint($v)));},'transport'=>'refresh']);
    $wp_customize->add_control('cds_finish_radius',['label'=>__('Arredondamento de cards (px)','cidadedosims'),'section'=>'cds_finish','type'=>'number','input_attrs'=>['min'=>0,'max'=>28,'step'=>1]]);
    $wp_customize->add_setting('cds_finish_cards',['default'=>'clean','sanitize_callback'=>function($v){return in_array($v,['clean','elevated'],true)?$v:'clean';}]);
    $wp_customize->add_control('cds_finish_cards',['label'=>__('Acabamento dos cards','cidadedosims'),'section'=>'cds_finish','type'=>'select','choices'=>['clean'=>__('Editorial discreto','cidadedosims'),'elevated'=>__('Profundidade suave','cidadedosims')]]);
    $wp_customize->add_setting('cds_finish_spacing',['default'=>'comfortable','sanitize_callback'=>function($v){return in_array($v,['compact','comfortable'],true)?$v:'comfortable';}]);
    $wp_customize->add_control('cds_finish_spacing',['label'=>__('Espaçamento entre colunas','cidadedosims'),'section'=>'cds_finish','type'=>'select','choices'=>['compact'=>__('Compacto','cidadedosims'),'comfortable'=>__('Confortável','cidadedosims')]]);
    $wp_customize->add_setting('cds_finish_hover',['default'=>true,'sanitize_callback'=>'rest_sanitize_boolean']);
    $wp_customize->add_control('cds_finish_hover',['label'=>__('Animação sutil nos cards','cidadedosims'),'section'=>'cds_finish','type'=>'checkbox']);
});
add_action('after_setup_theme',function(){add_theme_support('align-wide'); add_theme_support('responsive-embeds');});
add_action('elementor/theme/register_locations',function($manager){
    // Registrar locais apenas: não tomar o header/footer do tema automaticamente.
    if (method_exists($manager,'register_all_core_location')) $manager->register_all_core_location();
});
