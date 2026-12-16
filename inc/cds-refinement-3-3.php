<?php
/** Refinamento de escala, ritmo e legibilidade — CDS 3.3. */
defined('ABSPATH') || exit;
add_action('customize_register', function($customizer) {
    $customizer->add_section('cds33_typography', [
        'title'=>__('Tipografia e espaçamentos 3.3','cidadedosims'),
        'description'=>__('Ajuste o ritmo visual sem alterar textos, posts ou templates.','cidadedosims'),
        'priority'=>36,
    ]);
    foreach ([
        'cds33_font_percent'=>['Escala geral do texto (%)',100,90,115,1],
        'cds33_spacing_percent'=>['Espaçamento geral (%)',100,75,140,5],
    ] as $id=>$option) {
        [$label,$default,$min,$max,$step]=$option;
        $customizer->add_setting($id, ['default'=>$default,'sanitize_callback'=>static function($value)use($min,$max){return max($min,min($max,absint($value)));}]);
        $customizer->add_control($id, ['label'=>__($label,'cidadedosims'),'section'=>'cds33_typography','type'=>'number','input_attrs'=>['min'=>$min,'max'=>$max,'step'=>$step]]);
    }
    foreach ([
        'cds33_cards'=>['Acabamento dos cards','lined',['lined'=>'Linha fina','flat'=>'Sem caixa','soft'=>'Sombra suave']],
        'cds33_heading_align'=>['Alinhamento dos titulos de secao','left',['left'=>'Esquerda','center'=>'Centro','right'=>'Direita']],
        'cds33_reading_width'=>['Largura do texto nos artigos','narrow',['narrow'=>'Confortavel (66 caracteres)','wide'=>'Ampla (84 caracteres)']],
    ] as $id=>$option) {
        [$label,$default,$choices]=$option;
        $customizer->add_setting($id,['default'=>$default,'sanitize_callback'=>static function($v)use($choices,$default){return isset($choices[$v])?$v:$default;}]);
        $customizer->add_control($id,['label'=>__($label,'cidadedosims'),'section'=>'cds33_typography','type'=>'select','choices'=>$choices]);
    }
    $customizer->add_setting('cds33_quiet_motion',['default'=>true,'sanitize_callback'=>'rest_sanitize_boolean']);
    $customizer->add_control('cds33_quiet_motion',['label'=>__('Reduzir efeitos de movimento dos cards','cidadedosims'),'section'=>'cds33_typography','type'=>'checkbox']);
});
add_filter('body_class',function($classes){
    foreach (['cds33_cards'=>['card',['lined','flat','soft'],'lined'],'cds33_heading_align'=>['align',['left','center','right'],'left'],'cds33_reading_width'=>['reading',['narrow','wide'],'narrow']] as $key=>$spec) {
        [$prefix,$allowed,$default]=$spec;
        $value=get_theme_mod($key,$default);
        $classes[]='cds33-'.$prefix.'-'.(in_array($value,$allowed,true)?$value:$default);
    }
    if (get_theme_mod('cds33_quiet_motion',true)) $classes[]='cds33-quiet-motion';
    return $classes;
});
add_action('wp_enqueue_scripts',function(){
    wp_enqueue_style('cds33-refinement',get_template_directory_uri().'/assets/css/editorial-refinement-3-3.css',['cds32-composition'],'3.3.0');
    $font=max(90,min(115,(int)get_theme_mod('cds33_font_percent',100)))/100;
    $spacing=max(75,min(140,(int)get_theme_mod('cds33_spacing_percent',100)))/100;
    wp_add_inline_style('cds33-refinement', ':root{--cds33-scale:'.esc_html((string)$font).';--cds33-space:'.esc_html((string)$spacing).';}');
},1000);
