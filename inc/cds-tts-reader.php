<?php
/**
 * CDS Text-to-Speech Reader
 * Leitura de notícias por voz: Azure AI Speech (MP3, todos os navegadores) + voz do aparelho (reserva)
 *
 * @since 5.1.2
 */

defined( 'ABSPATH' ) || exit;

/* ────────────────────────────────────────────
   Customizer: Painel Conteúdo do Post → Leitura por IA
   ──────────────────────────────────────────── */
add_action( 'customize_register', function ( WP_Customize_Manager $wp ) {

    $legacy_tts_active = static function (): bool {
        return ! defined( 'CDSOV_VERSION' );
    };

    if ( ! class_exists( 'CDS_TTS_Integrated_Notice' ) ) {
        class CDS_TTS_Integrated_Notice extends WP_Customize_Control {
            public $type = 'cds_tts_notice';
            public function render_content(): void {
                $url = esc_url( admin_url( 'admin.php?page=cds-ouvir-noticia' ) );
                echo '<div class="cds-cz-notice">'
                    . '<strong>' . esc_html__( 'Leitura por Voz (Ouvir Notícia v2.1.0 ativa)', 'cidadedosims' ) . '</strong>'
                    . '<p>' . esc_html__( 'As opções de voz neural, cache MP3 e aparência do player agora são gerenciadas no painel integrado Ouvir Notícia.', 'cidadedosims' ) . '</p>'
                    . '<a class="button button-secondary" href="' . $url . '" target="_blank" rel="noopener">' . esc_html__( 'Abrir configurações do Ouvir Notícia', 'cidadedosims' ) . '</a>'
                    . '</div>';
            }
        }
    }
    $wp->add_setting( 'cds_tts_integrated_notice', [ 'sanitize_callback' => '__return_empty_string', 'transport' => 'postMessage' ] );
    $wp->add_control( new CDS_TTS_Integrated_Notice( $wp, 'cds_tts_integrated_notice', [
        'section'         => 'cds_post_content',
        'priority'        => 1,
        'active_callback' => static function (): bool {
            return defined( 'CDSOV_VERSION' );
        },
    ] ) );

    $wp->add_setting( 'cds_tts_enabled', [
        'default'           => true,
        'sanitize_callback' => 'wp_validate_boolean',
    ] );
    $wp->add_control( 'cds_tts_enabled', [
        'label'           => __( 'Ativar leitura por IA (Text-to-Speech)', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'checkbox',
        'active_callback' => $legacy_tts_active,
    ] );

    $wp->add_setting( 'cds_tts_label', [
        'default'           => 'Ouvir notícia',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp->add_control( 'cds_tts_label', [
        'label'           => __( 'Texto do botão TTS', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'text',
        'active_callback' => $legacy_tts_active,
    ] );

    $wp->add_setting( 'cds_tts_btn_position', [
        'default'           => 'meta',
        'sanitize_callback' => function ( $v ) {
            return in_array( $v, [ 'meta', 'below-title', 'above-content', 'floating' ], true ) ? $v : 'meta';
        },
    ] );
    $wp->add_control( 'cds_tts_btn_position', [
        'label'           => __( 'Posição do botão "Ouvir"', 'cidadedosims' ),
        'description'     => __( 'Onde o botão de ouvir aparece na notícia.', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'select',
        'active_callback' => $legacy_tts_active,
        'choices'         => [
            'meta'          => __( 'Na linha de meta (autor/data)', 'cidadedosims' ),
            'below-title'   => __( 'Abaixo do título', 'cidadedosims' ),
            'above-content' => __( 'Banner acima do conteúdo', 'cidadedosims' ),
            'floating'      => __( 'Botão flutuante (lateral)', 'cidadedosims' ),
        ],
    ] );

    $wp->add_setting( 'cds_tts_btn_subtitle', [
        'default'           => 'Ouça esta notícia lida por inteligência artificial',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp->add_control( 'cds_tts_btn_subtitle', [
        'label'           => __( 'Subtítulo do botão banner', 'cidadedosims' ),
        'description'     => __( 'Aparece somente na posição "Banner acima do conteúdo".', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'text',
        'active_callback' => $legacy_tts_active,
    ] );

    $wp->add_setting( 'cds_tts_engine', [
        'default'           => 'microsoft',
        'sanitize_callback' => function ( $v ) {
            if ( $v === 'edge' || $v === 'gemini' ) return 'microsoft'; // aposentados (5.1.9 / 5.1.19)
            return in_array( $v, [ 'microsoft', 'browser' ], true ) ? $v : 'microsoft';
        },
    ] );
    $wp->add_control( 'cds_tts_engine', [
        'label'           => __( 'Engine de voz', 'cidadedosims' ),
        'description'     => __( 'Microsoft = vozes neurais oficiais (Azure F0 grátis: 500 mil caracteres/mês; cada post é gerado 1x e fica em cache). Sem chave, cai na voz do navegador. Navegador = voz do aparelho (grátis, mas não existe em alguns navegadores, como os internos do Instagram/Facebook).', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'select',
        'active_callback' => $legacy_tts_active,
        'choices'         => [
            'browser'   => __( 'Web Speech API (Navegador)', 'cidadedosims' ),
            'microsoft' => __( 'Microsoft Neural - Azure Speech (Grátis F0)', 'cidadedosims' ),
        ],
    ] );

    $wp->add_setting( 'cds_tts_edge_voice', [
        'default'           => 'FranciscaNeural',
        'sanitize_callback' => function ( $v ) {
            return array_key_exists( $v, CDS_MS_TTS::VOICES ) ? $v : 'FranciscaNeural';
        },
    ] );
    $wp->add_control( 'cds_tts_edge_voice', [
        'label'           => __( 'Voz Microsoft', 'cidadedosims' ),
        'description'     => __( 'Voz neural usada pela engine Microsoft (Azure).', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'select',
        'choices'         => CDS_MS_TTS::VOICES,
        'active_callback' => $legacy_tts_active,
    ] );

    $wp->add_setting( 'cds_tts_azure_key', [
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp->add_control( 'cds_tts_azure_key', [
        'label'           => __( 'Microsoft Azure Speech Key', 'cidadedosims' ),
        'description'     => __( 'Obtenha grátis (F0: 500k chars/mês) em portal.azure.com → Speech Service. Necessária apenas para engine Microsoft.', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'text',
        'active_callback' => $legacy_tts_active,
    ] );

    $wp->add_setting( 'cds_tts_azure_region', [
        'default'           => 'brazilsouth',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    $wp->add_control( 'cds_tts_azure_region', [
        'label'           => __( 'Azure Region', 'cidadedosims' ),
        'description'     => __( 'Região do seu recurso Speech no Azure (ex: brazilsouth). Tem que ser a mesma região da chave.', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'text',
        'active_callback' => $legacy_tts_active,
    ] );

    /* Botão de teste: usa chave/região/voz da tela, mesmo sem publicar. */
    if ( ! class_exists( 'CDS_TTS_Test_Control' ) ) {
        class CDS_TTS_Test_Control extends WP_Customize_Control {
            public $type = 'cds_tts_test';
            public function render_content(): void {
                echo '<span class="customize-control-title">' . esc_html__( 'Testar voz Microsoft', 'cidadedosims' ) . '</span>';
                echo '<p class="description">' . esc_html__( 'Gera uma frase com a chave, região e voz preenchidas acima e toca aqui. Não gasta quase nada da cota.', 'cidadedosims' ) . '</p>';
                echo '<button type="button" class="button button-primary" id="cds-tts-test-btn">' . esc_html__( 'Testar voz agora', 'cidadedosims' ) . '</button>';
                echo '<p id="cds-tts-test-out" style="margin:8px 0 0;font-weight:600" aria-live="polite"></p>';
                echo '<audio id="cds-tts-test-audio" controls style="width:100%;margin-top:6px;display:none"></audio>';
            }
        }
    }
    $wp->add_setting( 'cds_tts_test_dummy', [ 'sanitize_callback' => '__return_empty_string', 'transport' => 'postMessage' ] );
    $wp->add_control( new CDS_TTS_Test_Control( $wp, 'cds_tts_test_dummy', [
        'section'         => 'cds_post_content',
        'active_callback' => $legacy_tts_active,
    ] ) );

    $wp->add_setting( 'cds_tts_speed', [
        'default'           => '1',
        'sanitize_callback' => function ( $v ) {
            return in_array( $v, [ '0.75', '1', '1.25', '1.5', '2' ], true ) ? $v : '1';
        },
    ] );
    $wp->add_control( 'cds_tts_speed', [
        'label'           => __( 'Velocidade padrão', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'select',
        'active_callback' => $legacy_tts_active,
        'choices'         => [
            '0.75' => '0.75x',
            '1'    => '1x (normal)',
            '1.25' => '1.25x',
            '1.5'  => '1.5x',
            '2'    => '2x',
        ],
    ] );

} );

/* ────────────────────────────────────────────
   Enqueue do script TTS (apenas em posts)
   ──────────────────────────────────────────── */
add_action( 'wp_enqueue_scripts', function () {
    // 5.1.22: com o plugin "Ouvir Notícia" ativo, ele cuida de tudo (evita dois players).
    if ( defined( 'CDSOV_VERSION' ) || ! is_singular( 'post' ) || ! get_theme_mod( 'cds_tts_enabled', true ) ) {
        return;
    }

    wp_enqueue_script( 'cds-tts', CDS_THEME_URI . '/js/tts-reader.js', [], CDS_VERSION, true );

    $engine = get_theme_mod( 'cds_tts_engine', 'microsoft' );
    if ( $engine === 'edge' || $engine === 'gemini' ) $engine = 'microsoft';

    wp_localize_script( 'cds-tts', 'cdsTTS', [
        'engine'      => $engine,
        'label'       => sanitize_text_field( get_theme_mod( 'cds_tts_label', 'Ouvir notícia' ) ),
        'btnPosition' => get_theme_mod( 'cds_tts_btn_position', 'meta' ),
        'btnSubtitle' => sanitize_text_field( get_theme_mod( 'cds_tts_btn_subtitle', 'Ouça esta notícia lida por inteligência artificial' ) ),
        'speed'       => floatval( get_theme_mod( 'cds_tts_speed', '1' ) ),
        'lang'        => 'pt-BR',
        'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
        'msUrl'       => rest_url( 'cds/v1/ms-tts' ),
        'standby'     => cds_tts_uses_atlasvoice(), // plugin ativo: tema só entra se o player dele não aparecer
        'msReady'     => trim( (string) get_theme_mod( 'cds_tts_azure_key', '' ) ) !== '',
        'nonce'       => wp_create_nonce( 'cds_tts' ),
        'postId'      => get_the_ID(),
        'pauseLabel'  => __( 'Pausar', 'cidadedosims' ),
        'resumeLabel' => __( 'Continuar', 'cidadedosims' ),
        'stopLabel'   => __( 'Parar', 'cidadedosims' ),
    ] );
}, 20 );

/* 5.1.19: Gemini TTS e cds_get_post_text removidos: cortavam a notícia em 4.500
   caracteres. Leitura completa: Azure (MP3 em partes) ou voz do aparelho (frases). */

/* ────────────────────────────────────────────
   Personalizador: JS do botão "Testar voz agora"
   ──────────────────────────────────────────── */
add_action( 'customize_controls_enqueue_scripts', function () {
    $cfg = wp_json_encode( [ 'url' => rest_url( 'cds/v1/ms-tts-test' ), 'nonce' => wp_create_nonce( 'wp_rest' ) ] );
    wp_add_inline_script( 'customize-controls', "(function(){var C={$cfg};" . <<<'JS'
document.addEventListener('click', function (e) {
  var btn = e.target.closest('#cds-tts-test-btn'); if (!btn) return;
  var out = document.getElementById('cds-tts-test-out'), au = document.getElementById('cds-tts-test-audio');
  var val = function (id) { try { return wp.customize(id)() || ''; } catch (x) { return ''; } };
  var key = val('cds_tts_azure_key').trim();
  if (!key) { out.style.color = '#b32d2e'; out.textContent = 'Cole a chave do Azure no campo acima primeiro.'; return; }
  btn.disabled = true; out.style.color = ''; out.textContent = 'Falando com a Microsoft…'; au.style.display = 'none';
  fetch(C.url, { method: 'POST', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': C.nonce },
    body: JSON.stringify({ key: key, region: val('cds_tts_azure_region') || 'brazilsouth', voice: val('cds_tts_edge_voice') || 'FranciscaNeural' })
  }).then(function (r) { return r.json(); }).then(function (d) {
    if (!d || !d.ok) { out.style.color = '#b32d2e'; out.textContent = '✖ ' + ((d && d.message) || 'Falhou sem resposta.'); return; }
    out.style.color = '#008a20';
    out.textContent = '✔ Funcionando! ' + d.voice + ' em ' + d.region + ', ' + d.ms + ' ms, ' + d.kb + ' KB. Agora é só Publicar.';
    au.src = 'data:audio/mpeg;base64,' + d.audio; au.style.display = 'block'; au.play().catch(function () {});
  }).catch(function (err) { out.style.color = '#b32d2e'; out.textContent = '✖ Erro de rede: ' + err.message; })
    .finally(function () { btn.disabled = false; });
});
JS
    . '})();' );
} );

/* ────────────────────────────────────────────
   Integração AtlasVoice — "Text To Speech TTS Accessibility" (Azizul Hasan,
   slug text-to-audio, shortcode [atlasvoice]). 5.1.11
   - Plugin ativo + provedor "auto" ou "atlasvoice": o leitor do tema sai de
     cena (nada de dois botões) e o Azure não é chamado (cota preservada).
   - O plugin grátis só exclui tags HTML; aqui entregamos a ele o texto já
     limpo (sem anúncios, sem loja Reserva Ink, sem embeds/código).
   ──────────────────────────────────────────── */
function cds_tts_uses_atlasvoice(): bool {
    $active = shortcode_exists( 'atlasvoice' ) || defined( 'TTA_VERSION' ) || defined( 'TEXT_TO_AUDIO_VERSION' );
    if ( ! $active ) return false;
    return get_theme_mod( 'cds_tts_provider', 'auto' ) !== 'theme';
}

add_action( 'customize_register', function ( WP_Customize_Manager $wp ) {
    $wp->add_setting( 'cds_tts_provider', [
        'default'           => 'auto',
        'sanitize_callback' => fn( $v ) => in_array( $v, [ 'auto', 'atlasvoice', 'theme' ], true ) ? $v : 'auto',
    ] );
    $wp->add_control( 'cds_tts_provider', [
        'label'           => __( 'Quem lê as notícias', 'cidadedosims' ),
        'description'     => __( 'Auto: se o plugin "Text To Speech TTS Accessibility" (AtlasVoice) estiver ativo, ele assume e o leitor do tema fica desligado. Tema: usa o leitor do tema (voz neural Azure em qualquer navegador) mesmo com o plugin ativo; nesse caso desative o player automático do plugin.', 'cidadedosims' ),
        'section'         => 'cds_post_content',
        'type'            => 'select',
        'choices'         => [
            'auto'       => __( 'Auto (plugin, se ativo)', 'cidadedosims' ),
            'atlasvoice' => __( 'Plugin AtlasVoice', 'cidadedosims' ),
            'theme'      => __( 'Leitor do tema (Azure)', 'cidadedosims' ),
        ],
        'priority'        => 1,
        'active_callback' => static fn() => ! defined( 'CDSOV_VERSION' ),
    ] );
}, 20 );

add_filter( 'tta__content_description', function ( $content ) {
    if ( ! is_string( $content ) || strpos( $content, '<' ) === false || ! class_exists( 'CDS_MS_TTS' ) ) {
        return $content;
    }
    return CDS_MS_TTS::clean_html( $content );
}, 20 );

/* 5.1.15: plugins de cache/otimização (WP Rocket, LiteSpeed, Autoptimize,
   Cloudflare Rocket Loader) costumam ATRASAR o JS no celular até o 1º toque;
   o botão "Ouvir" nem chegava a ser criado. O leitor fica fora disso. */
add_filter( 'script_loader_tag', function ( $tag, $handle ) {
    if ( $handle !== 'cds-tts' || strpos( $tag, 'data-no-defer' ) !== false ) return $tag;
    return str_replace( '<script ', '<script data-no-defer="1" data-no-optimize="1" data-no-minify="1" data-cfasync="false" nowprocket ', $tag );
}, 10, 2 );
add_filter( 'rocket_delay_js_exclusions', function ( $list ) {
    $list[] = 'tts-reader';
    $list[] = 'cdsTTS';
    return $list;
} );
add_filter( 'litespeed_optm_js_defer_exc', function ( $list ) {
    $list[] = 'tts-reader';
    $list[] = 'cdsTTS';
    return $list;
} );

/* ────────────────────────────────────────────────────────────────────────
   5.1.17 — Botão "Ouvir notícia" RENDERIZADO NO SERVIDOR.
   Antes o botão era criado só pelo JS; no Samsung Internet (Galaxy) com
   mod_pagespeed o script não rodava e o botão nunca aparecia.
   Agora ele vem no HTML, com estilos inline (independe do CSS) e um leitor
   mínimo no próprio onclick (independe de QUALQUER arquivo JS). Quando o
   tts-reader.js funciona, ele adota este botão e liga o player completo.
   Sem a palavra "banner"/"ad" nas classes: bloqueadores de anúncio do
   Samsung Internet escondem esses padrões.
   ──────────────────────────────────────────────────────────────────────── */
function cds_ouvir_enabled(): bool {
    if ( defined( 'CDSOV_VERSION' ) ) return false; // 5.1.22: plugin Ouvir Notícia assume
    return (bool) get_theme_mod( 'cds_tts_enabled', true ) && get_theme_mod( 'cds_tts_provider', 'auto' ) !== 'atlasvoice';
}

/**
 * 5.1.21: começo da notícia para a voz = título + linha fina (resumo manual),
 * quando a linha fina não está repetida no início do texto. Usado pelo áudio
 * Microsoft, pelo leitor do navegador e pelo leitor mínimo do botão.
 */
function cds_ouvir_intro( $post = null ): string {
    $post = get_post( $post );
    if ( ! $post ) return '';
    $clean = static fn( $t ) => trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES, 'UTF-8' ) ) );
    $intro = $clean( get_the_title( $post ) );
    if ( has_excerpt( $post ) ) {
        $lead = $clean( $post->post_excerpt );
        $head = mb_substr( $clean( $post->post_content ), 0, 800 );
        if ( $lead !== '' && mb_stripos( $head, mb_substr( $lead, 0, 60 ) ) === false ) {
            $intro .= ( preg_match( '/[.!?…]$/u', $intro ) ? ' ' : '. ' ) . $lead;
        }
    }
    return $intro;
}

/** HTML do bloco "Ouvir notícia" (botão + leitor mínimo inline). */
function cds_ouvir_markup(): string {
    $label = esc_html( get_theme_mod( 'cds_tts_label', 'Ouvir notícia' ) );
    $sub   = esc_html( get_theme_mod( 'cds_tts_btn_subtitle', 'Ouça esta notícia em voz alta' ) );
    $lite  = '(function(b){var s=window.speechSynthesis,L=b.querySelector(\'.cds-ouvir-txt\');if(b.getAttribute(\'data-on\')){b.removeAttribute(\'data-on\');if(b._a)b._a.pause();if(s)s.cancel();L.textContent=\'Ouvir notícia\';return;}var M=b.getAttribute(\'data-ms\');if(M){var A=b._a||(b._a=new Audio()),N=0;b.setAttribute(\'data-on\',\'1\');L.textContent=\'Carregando áudio…\';A.src=\'data:audio/wav;base64,UklGRogAAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YWQAAACAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICAgICA\';A.play().catch(function(){});var G=function(){fetch(M+(M.indexOf(\'?\')<0?\'?\':\'&\')+\'post=\'+b.getAttribute(\'data-post\')+\'&part=\'+N).then(function(r){return r.json();}).then(function(d){if(!b.getAttribute(\'data-on\'))return;if(d.pending){setTimeout(G,1500);return;}if(!d.url)throw 0;A.src=d.url;A.onended=function(){N++;if(N<d.total)G();else{b.removeAttribute(\'data-on\');L.textContent=\'Ouvir notícia\';}};A.play().then(function(){L.textContent=\'Parar leitura (\'+(N+1)+\'/\'+d.total+\')\';}).catch(function(){L.textContent=\'Toque de novo para ouvir\';b.removeAttribute(\'data-on\');});}).catch(function(){b.removeAttribute(\'data-ms\');b.removeAttribute(\'data-on\');b.click();});};G();return;}if(!s||!window.SpeechSynthesisUtterance){L.textContent=\'Este navegador não tem voz. Abra no Chrome ou Safari\';return;}var c=document.querySelector(\'.cds-single-content\')||document.querySelector(\'.entry-content\')||document.querySelector(\'article\')||document.body,a=[];c.querySelectorAll(\'h2,h3,h4,p,li\').forEach(function(x){if(!x.closest(\'.cds-ad-slot,.cds-ink-shop,.cds-share,.cds-ouvir,figure,nav,aside,pre\'))a.push(x.innerText);});var h=b.getAttribute(\'data-intro\')||((document.querySelector(\'h1\')||{}).innerText||\'\'),t=((h?h+\'. \':\'\')+(a.length?a.join(\'. \'):c.innerText)).replace(/\s+/g,\' \').replace(/([.!?])\s*\.+/g,\'$1\').trim(),p=t.match(/[^.!?…]{1,180}[.!?…]*/g)||[t],i=0,r=0,v=s.getVoices().filter(function(x){return /^pt/i.test(x.lang);}).sort(function(x,y){return /Natural|Online|Google/i.test(y.name)-/Natural|Online|Google/i.test(x.name);})[0];if(s.speaking)s.cancel();b.setAttribute(\'data-on\',\'1\');L.textContent=\'Parar leitura\';(function n(){if(!b.getAttribute(\'data-on\'))return;if(i>=p.length){b.removeAttribute(\'data-on\');L.textContent=\'Ouvir notícia\';return;}var q=p[i++].trim(),T=Date.now(),u=new SpeechSynthesisUtterance(q);u.lang=\'pt-BR\';if(v)u.voice=v;u.onend=function(){if(Date.now()-T<250&&q.length>15&&r<2){r++;i--;setTimeout(n,150);}else{r=0;n();}};u.onerror=function(e){if(e.error!==\'interrupted\'&&e.error!==\'canceled\')n();};s.speak(u);})();})(this)';
    // Azure configurado: o próprio botão toca o MP3 (funciona em QUALQUER navegador, até os internos de Instagram/Facebook/WhatsApp).
    $ms_on   = get_theme_mod( 'cds_tts_engine', 'microsoft' ) !== 'browser' && trim( (string) get_theme_mod( 'cds_tts_azure_key', '' ) ) !== '';
    $intro   = ' data-intro="' . esc_attr( cds_ouvir_intro() ) . '"';
    $ms_attr = $ms_on ? ' data-ms="' . esc_url( rest_url( 'cds/v1/ms-tts' ) ) . '" data-post="' . (int) get_the_ID() . '"' : '';
    $icon  = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex:0 0 auto"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 1 2-2H3z"/></svg>';
    $btn = '<div class="cds-ouvir" style="margin:0 0 20px;clear:both">'
         . '<button type="button" class="cds-ouvir-btn" aria-label="' . $label . '" onclick="' . esc_attr( $lite ) . '"' . $intro . $ms_attr
         . ' style="display:flex;align-items:center;gap:12px;width:100%;min-height:56px;padding:12px 16px;border:0;border-radius:14px;'
         . 'background:linear-gradient(135deg,#3d5afe,#7c3aed);color:#fff;font:600 15px/1.25 inherit;text-align:left;cursor:pointer;'
         . 'box-shadow:0 6px 20px rgba(61,90,254,.35);-webkit-tap-highlight-color:transparent">'
         . '<span style="display:grid;place-items:center;width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,.18);flex:0 0 auto">' . $icon . '</span>'
         . '<span style="display:flex;flex-direction:column;gap:2px;min-width:0"><span class="cds-ouvir-txt" style="font-weight:700">' . $label . '</span>'
         . '<small style="font-size:12.5px;font-weight:400;opacity:.85">' . $sub . '</small></span>'
         . '</button></div>';
    return $btn;
}

/** 5.1.18: chamado no single.php logo após o título (1º item do artigo). */
function cds_ouvir_render(): void {
    if ( function_exists( 'cdsov_render' ) ) { cdsov_render(); return; } // 5.1.22: player do plugin logo após o título
    if ( ! empty( $GLOBALS['cds_ouvir_done'] ) || ! is_singular( 'post' ) || ! cds_ouvir_enabled() ) return;
    $GLOBALS['cds_ouvir_done'] = true;
    echo cds_ouvir_markup(); // phpcs:ignore WordPress.Security.EscapeOutput -- montado com esc_* acima
}

/* Reserva: layouts que não usam o single.php do tema (ex.: Elementor) recebem o botão no topo do conteúdo. */
add_filter( 'the_content', function ( $content ) {
    if ( is_admin() || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) return $content;
    if ( ! empty( $GLOBALS['cds_ouvir_done'] ) || ! cds_ouvir_enabled() ) return $content;
    $GLOBALS['cds_ouvir_done'] = true;
    return cds_ouvir_markup() . $content;
}, 1 );
