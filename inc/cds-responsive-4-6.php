<?php
/** Responsive controls for the existing classic theme. */
defined('ABSPATH') || exit;
add_action('customize_register', static function($wp_customize) {
    $groups = [
        'cds46_header_sizes' => ['Tamanho do logo por dispositivo', 'cds41_header'],
        'cds46_banner_spacing' => ['Espaçamento e altura do banner', 'cds41_slider'],
    ];
    foreach ($groups as $id => $data) {
        $args = ['title' => $data[0], 'priority' => 85];
        if ($wp_customize->get_panel($data[1])) $args['panel'] = $data[1];
        $wp_customize->add_section($id, $args);
    }
    $fields = [
        'cds46_logo_desktop' => ['Logo no computador (px)', 'cds46_header_sizes', 225, 100, 400],
        'cds46_logo_tablet' => ['Logo no tablet (px)', 'cds46_header_sizes', 190, 90, 300],
        'cds46_logo_mobile' => ['Logo no celular (px)', 'cds46_header_sizes', 155, 80, 250],
        'cds46_banner_top_desktop' => ['Espaço acima no computador (px)', 'cds46_banner_spacing', 20, 0, 120],
        'cds46_banner_bottom_desktop' => ['Espaço abaixo no computador (px)', 'cds46_banner_spacing', 26, 0, 120],
        'cds46_banner_top_tablet' => ['Espaço acima no tablet (px)', 'cds46_banner_spacing', 16, 0, 100],
        'cds46_banner_bottom_tablet' => ['Espaço abaixo no tablet (px)', 'cds46_banner_spacing', 22, 0, 100],
        'cds46_banner_top_mobile' => ['Espaço acima no celular (px)', 'cds46_banner_spacing', 12, 0, 80],
        'cds46_banner_bottom_mobile' => ['Espaço abaixo no celular (px)', 'cds46_banner_spacing', 20, 0, 80],
        'cds46_banner_height_mobile' => ['Altura mínima do banner no celular (px)', 'cds46_banner_spacing', 0, 0, 650],
    ];
    foreach ($fields as $id => $field) {
        [$label,$section,$default,$min,$max] = $field;
        $wp_customize->add_setting($id, ['default'=>$default, 'transport'=>'refresh', 'sanitize_callback'=> static function($value) use ($min,$max,$default) {return is_numeric($value) ? max($min,min($max,(int)$value)) : $default;}]);
        $wp_customize->add_control($id, ['type'=>'number', 'section'=>$section, 'label'=>$label, 'input_attrs'=>['min'=>$min,'max'=>$max,'step'=>1]]);
    }
}, 150);
add_action('wp_enqueue_scripts', static function() {
    $css_file = get_template_directory().'/assets/css/responsive-4-6.css';
    wp_enqueue_style('cds46-responsive', get_template_directory_uri().'/assets/css/responsive-4-6.css', ['cds-responsive-45'], (string)filemtime($css_file));
    $defaults=['cds46_logo_desktop'=>225,'cds46_logo_tablet'=>190,'cds46_logo_mobile'=>155,'cds46_banner_top_desktop'=>20,'cds46_banner_bottom_desktop'=>26,'cds46_banner_top_tablet'=>16,'cds46_banner_bottom_tablet'=>22,'cds46_banner_top_mobile'=>12,'cds46_banner_bottom_mobile'=>20,'cds46_banner_height_mobile'=>0];
    $styles=[];
    foreach($defaults as $id=>$default){
        $value=(int)get_theme_mod($id,$default);
        $value=max(0,min(650,$value));
        $styles[]='--'.str_replace('_','-',$id).':'.$value.'px';
    }
    wp_add_inline_style('cds46-responsive', ':root{'.implode(';',$styles).'}');
}, 10001);
