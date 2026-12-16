<?php
/** Cidade dos Sims 3.6 — camada incremental. Não modifica SEO legado. */
defined('ABSPATH') || exit;

add_action('customize_register', static function($wp) {
    $wp->add_panel('cds36_experience', [
        'title' => 'Experiência visual e UX', 'priority' => 33,
        'description' => 'Ajustes globais de layout e leitura. As opções anteriores permanecem disponíveis.'
    ]);
    $wp->add_section('cds36_structure', ['title'=>'Estrutura e proporções','panel'=>'cds36_experience']);
    $wp->add_section('cds36_style', ['title'=>'Identidade e componentes','panel'=>'cds36_experience']);
    $wp->add_section('cds36_speed', ['title'=>'Imagens e desempenho','panel'=>'cds36_experience']);
    $choices = [
      'cds36_width'=>['Largura máxima do site','wide','cds36_structure',['standard'=>'Padrão · 1140px','wide'=>'Editorial · 1280px','expanded'=>'Amplo · 1440px']],
      'cds36_density'=>['Densidade e espaços','balanced','cds36_structure',['compact'=>'Compacto','balanced'=>'Equilibrado','airy'=>'Arejado']],
      'cds36_headline'=>['Estilo dos títulos','editorial','cds36_style',['editorial'=>'Editorial','modern'=>'Contemporâneo','compact'=>'Conciso']],
      'cds36_card_surface'=>['Acabamento de cards','clean','cds36_style',['clean'=>'Limpo e discreto','outline'=>'Com contorno','flat'=>'Sem caixa']],
      'cds36_nav_style'=>['Aparência do menu','minimal','cds36_style',['minimal'=>'Discreto','pills'=>'Pílulas','underlined'=>'Linha inferior']],
      'cds36_image_ratio'=>['Proporção da capa nos cards','wide','cds36_style',['wide'=>'16:9','classic'=>'4:3','square'=>'1:1']],
    ];
    foreach ($choices as $id=>$spec) {
      $wp->add_setting($id,['default'=>$spec[1], 'sanitize_callback'=>static function($val) use($spec){return isset($spec[3][$val]) ? $val : $spec[1];}, 'transport'=>'refresh']);
      $wp->add_control($id,['label'=>$spec[0], 'section'=>$spec[2], 'type'=>'select', 'choices'=>$spec[3]]);
    }
    $toggles = [
      'cds36_reduced_motion'=>['Movimento discreto (menos animações)',true,'cds36_style'],
      'cds36_lazy_images'=>['Atrasar imagens fora da primeira tela',true,'cds36_speed'],
      'cds36_image_optimization'=>['Gerar tamanhos otimizados ao enviar imagens',true,'cds36_speed'],
    ];
    foreach($toggles as $id=>$spec){
      $wp->add_setting($id,['default'=>$spec[1],'sanitize_callback'=>'rest_sanitize_boolean']);
      $wp->add_control($id,['label'=>$spec[0],'section'=>$spec[2],'type'=>'checkbox']);
    }
});
add_filter('body_class',static function($classes){
    foreach(['cds36_width'=>'width','cds36_density'=>'density','cds36_headline'=>'headline','cds36_card_surface'=>'surface','cds36_nav_style'=>'navigation','cds36_image_ratio'=>'ratio'] as $id=>$prefix){
      $val=get_theme_mod($id);
      if(is_string($val) && $val!=='')$classes[]='cds36-'.$prefix.'-'.sanitize_html_class($val);
    }
    if(get_theme_mod('cds36_reduced_motion',true))$classes[]='cds36-calm-motion';
    return $classes;
});
add_action('wp_enqueue_scripts',static function(){
    wp_enqueue_style('cds36-experience',get_template_directory_uri().'/assets/css/experience-3-6.css',['cds35-reading'],CDS_VERSION);
},1200);

// O WordPress já fornece srcset/sizes e lazy loading. Prioridade apenas à capa principal,
// que pode ser LCP. Não força preload de todas as imagens e não duplica metadados SEO.
add_filter('wp_get_attachment_image_attributes', static function($attr,$attachment,$size){
    if(is_admin())return $attr;
    if(!get_theme_mod('cds36_lazy_images',true))return $attr;
    if(isset($attr['class']) && strpos($attr['class'],'wp-post-image')!==false){
       if(is_singular() && has_post_thumbnail() && (int)get_post_thumbnail_id()===(int)$attachment->ID){
          $attr['loading']='eager'; $attr['fetchpriority']='high'; $attr['decoding']='async';
       } elseif(!isset($attr['loading'])){$attr['loading']='lazy';}
    }
    return $attr;
},20,3);
// Disponibiliza tamanhos para capas horizontais sem reprocessamento automático da biblioteca.
add_action('after_setup_theme',static function(){
    if(get_theme_mod('cds36_image_optimization',true)){
      add_image_size('cds36-card',720,405,true);
      add_image_size('cds36-feature',1280,720,true);
    }
});

// Atalho na central administrativa: nova seção organizada.
add_action('admin_menu',static function(){
   add_submenu_page('cds-core-options','Design e visual','Design e visual','manage_options','cds36-ux',static function(){
      if(!current_user_can('manage_options'))return;
      $ver=defined('CDS_VERSION')?CDS_VERSION:'5.6.0';
      $vis=admin_url('customize.php?autofocus[panel]=cds41_visual');
      $mob=admin_url('customize.php?autofocus[panel]=cds41_mobile');
      $hub=admin_url('admin.php?page=cds-core-options');
      $ico=static fn($n)=>class_exists('\\CidadeDoSims\\Theme\\Assets\\Icons')?\CidadeDoSims\Theme\Assets\Icons::ui($n,18):'';
      echo '<div class="wrap cds35-admin">';
      echo '<h1><span class="cds35-h1-ico">'.$ico('palette').'</span><span>Design e visual</span> <span class="cds35-version">v'.esc_html($ver).'</span></h1>';
      echo '<p class="cds35-intro">Os controles de aparência, fontes, cores, visual Creator e responsividade ficam organizados no Personalizador e na central do tema.</p>';
      echo '<div class="cds35-grid" style="margin-bottom:22px">';
      echo '<a class="cds35-card" data-topic="visual" href="'.esc_url($vis).'"><span class="cds35-card-ico">'.$ico('palette').'</span><strong>Identidade e design</strong><span>Visual Creator ou Clássico, paletas, cores, fontes e logotipos.</span><em>Abrir controles '.$ico('chevron_right').'</em></a>';
      echo '<a class="cds35-card" data-topic="mobile" href="'.esc_url($mob).'"><span class="cds35-card-ico">'.$ico('smartphone').'</span><strong>Mobile e responsividade</strong><span>Margens, densidade, menu mobile e otimização de imagens.</span><em>Abrir controles '.$ico('chevron_right').'</em></a>';
      echo '<a class="cds35-card" data-topic="layout" href="'.esc_url($hub).'"><span class="cds35-card-ico">'.$ico('layout').'</span><strong>Painel central do tema</strong><span>Agenda Global 2026, Comunidade, SEO, Ouvir Notícia e AdSense.</span><em>Voltar ao painel '.$ico('chevron_right').'</em></a>';
      echo '</div></div>';
   });
},110);
add_action('admin_enqueue_scripts',static function($hook){
   if($hook==='cidade-dos-sims_page_cds36-ux'){
      wp_enqueue_style('cds35-hub',get_template_directory_uri().'/assets/css/admin-3-5.css',[],CDS_VERSION);
   }
});
