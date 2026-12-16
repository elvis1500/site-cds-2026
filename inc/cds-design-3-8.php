<?php
/** Cidade dos Sims 3.8 — finishing controls, opt-in progressive enhancements. */
if (!defined('ABSPATH')) exit;
add_action('customize_register', static function($wp_customize) {
  $wp_customize->add_panel('cds38_design_panel', [
    'title' => 'Design editorial 3.8', 'description' => 'Ajustes visuais progressivos. As escolhas mobile mantêm o padrão equilibrado.', 'priority' => 35,
  ]);
  $sections=[
    'cds38_identity' => ['01 · Aparência', ['cds38_surface'=>['Acabamento dos cards','subtle',['subtle'=>'Borda delicada','flat'=>'Sem caixa','raised'=>'Sombra discreta']], 'cds38_radius'=>['Cantos dos cards','medium',['small'=>'Discretos','medium'=>'Suaves','large'=>'Arredondados']]]],
    'cds38_head' => ['02 · Cabeçalho', ['cds38_header_height'=>['Altura do cabeçalho','normal',['compact'=>'Compacto','normal'=>'Equilibrado','relaxed'=>'Amplo']], 'cds38_nav_style'=>['Estilo do menu','glass',['glass'=>'Pílulas de vidro','pills'=>'Pílulas suaves','simple'=>'Texto limpo','underline'=>'Linha inferior']]]],
    'cds38_feed' => ['03 · Grade de notícias', ['cds38_card_excerpt'=>['Resumos dos cards','show',['show'=>'Exibir','hide'=>'Ocultar']], 'cds38_card_image'=>['Enquadramento das miniaturas','wide',['wide'=>'16:9','classic'=>'4:3','square'=>'Quadrado']]]],
    'cds38_reading' => ['04 · Artigos', ['cds38_reading_width'=>['Largura da coluna de leitura','comfortable',['narrow'=>'Focada','comfortable'=>'Confortável','wide'=>'Ampla']], 'cds38_paragraph_gap'=>['Espaçamento dos parágrafos','normal',['tight'=>'Compacto','normal'=>'Equilibrado','relaxed'=>'Arejado']]]],
    'cds38_mobile' => ['05 · Celular', ['cds38_mobile_meta'=>['Detalhes dos cards','show',['show'=>'Exibir','hide'=>'Ocultar']], 'cds38_mobile_header'=>['Densidade do cabeçalho','balanced',['compact'=>'Compacto','balanced'=>'Equilibrado']]]],
  ];
  foreach($sections as $section=>$definition){
    $wp_customize->add_section($section,['title'=>$definition[0],'panel'=>'cds38_design_panel']);
    foreach($definition[1] as $id=>$data){
      [$label,$default,$choices]=$data;
      $wp_customize->add_setting($id,['default'=>$default,'transport'=>'refresh', 'sanitize_callback'=> static function($value) use($choices,$default) {return is_string($value) && array_key_exists($value,$choices)?$value:$default;}]);
      $wp_customize->add_control($id,['section'=>$section,'label'=>$label,'type'=>'select','choices'=>$choices]);
    }
  }
});
add_filter('body_class',static function($classes){
  $keys=['cds38_surface','cds38_radius','cds38_header_height','cds38_nav_style','cds38_card_excerpt','cds38_card_image','cds38_reading_width','cds38_paragraph_gap','cds38_mobile_meta','cds38_mobile_header'];
  $defaults=['subtle','medium','normal','glass','show','wide','comfortable','normal','show','balanced'];
  foreach($keys as $i=>$key){$classes[]=$key.'-'.sanitize_html_class((string)get_theme_mod($key,$defaults[$i]));}
  return $classes;
});
add_action('wp_enqueue_scripts',static function(){
  wp_enqueue_style('cds38-design',get_template_directory_uri().'/assets/css/design-3-8.css',['cds37-mobile'],filemtime(get_template_directory().'/assets/css/design-3-8.css'));
},1200);
