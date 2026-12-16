# Mapa do tema Cidade dos Sims (v5.6.4)

**5.6.4:**
- **Camada Modular de Segurança & Hardening AppSec (`inc/security.php`, `functions.php`, `inc/theme-seo.php`, `inc/theme-core-features.php`, `inc/cds-ouvir-noticia.php`, `inc/theme-twitch-api.php`, +22 arquivos PHP):**
  - Criada classe `CidadeDoSims\Theme\Security\Hardening`: remove `wp_generator`, RSD, WLWManifest, shortlinks e `?ver=` da versão do core WP; desativa XML-RPC e pingbacks; bloqueia enumeração de autores (`/?author=1`) e mascara erros de login; envia cabeçalhos HTTP de segurança (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Content-Security-Policy` compatível com Customizer/AdSense/Twitch/YouTube); restringe `/wp/v2/users` na REST API para visitantes anônimos preservando rotas públicas do tema; valida tipo MIME real via `finfo` e bloqueia extensões duplas em uploads.
  - Correções reais da auditoria AppSec: validação estrita por regex + `wp_json_encode()` no `ga_id` do Google Analytics (previne Stored XSS); `wp_safe_remote_post()` + exigência HTTPS no endpoint TTS customizado (previne SSRF); `wp_nonce_field()` + `wp_verify_nonce()` no salvamento de cor de categoria; escape explícito no metabox de lives; rate limiting com IP hasheado + `wp_safe_remote_*` nos proxies `/cds/v1/twitch-gql` e `/cds/v1/discord-invite`; guarda `defined( 'ABSPATH' ) || exit;` adicionada em 100% dos arquivos PHP do tema.
- **Core Web Vitals — Desktop LCP, Mobile CLS, Redução de CSS/JS Não Usado e Payload (`inc/performance.php`, `inc/cds-assets-5-0.php`, `inc/theme-core-features.php`, `inc/cds-reserva-ink.php`, `inc/cds-achadinhos.php`, `header.php`, `single.php`, `footer.php`, `assets/css/editorial-hub-5-6.css`):**
  - **LCP Desktop:** `<link rel="preload" as="image" imagesrcset="..." imagesizes="..." fetchpriority="high">` automático no `<head>` para o 1º slide da Home ou capa do Post (com memoização de `cds_get_banner_posts()` = zero queries extras), Google Fonts assíncronas não bloqueantes + fallback métrico `@font-face` (`size-adjust`), limpeza de `wp-emoji`, `dashicons` anônimo e `wp-embed`.
  - **CLS Mobile:** reserva de altura `min-height` + `contain: layout style` nos slots AdSense (`.cds-ad-slot`), detecção de headings do Índice (`#cds-toc`) server-side em PHP sem salto pós-pintura, dimensões `width`/`height` cacheadas para logotipos customizados do header e todas as imagens do rodapé/loja/editorial/agenda, alturas estáveis de header/topbar/banner e `content-visibility: auto` fora da primeira dobra.
  - **Payload CSS & JS:** `CDS_Assets_Bundle` agora compila e serve sub-pacotes condicionais (`cds-core-pre`, `cds-core-post`, `cds-single`, `cds-home-banner`, `cds-reserva-ink`, `cds-achadinhos`, `cds-skin-classic` OU `cds-skin-creator` — nunca os dois!), extrai CSS/JS **exclusivamente front-end** da Agenda (`cds-agenda-front.min.css` / `cds-agenda-front.min.js`, removendo todo o código do Painel Admin do front-end), corrige a checagem por página de Agenda e Achadinhos, e entrega todos os scripts do front-end pré-minificados em `assets/dist/*.min.js` com `defer`.

**5.6.3:**
- **Botão "Carregar Mais Notícias" na Home 100% corrigido e resiliente (`index.php`, `functions.php`, `js/main.js`, `assets/css/editorial-hub-5-6.css`):**
  - Corrigida falha silenciosa em páginas em cache (LiteSpeed/CDN) onde o nonce expirado derrubava o `admin-ajax.php` com HTTP 403; adicionado fallback automático via REST pública (`/wp-json/cds/v1/load-more`), atributos `data-ajax-url`/`data-rest-url` no botão, `wp_reset_postdata()` antes da checagem de paginação, preservação do ícone SVG após cada clique, spinner animado e visual refinado em modo escuro, claro e Creator.
- **Personalização da Lista de Notícias e Card de Imagem Destaque (`inc/cds-editorial-hub-5-6.php`, `index.php`, `template-parts/content/post-featured.php`, `js/customizer-preview.js`):**
  - Em **Página inicial → Lista de notícias e card destaque**, agora é possível personalizar o título, subtítulo, ícone SVG destaque, cor de destaque da lista, selo do card destaque (`Destaque`, `Manchete`, etc.) e escolher entre **4 estilos do card de imagem destaque**: `Editorial Split`, `Capa Cinemática (título sobre a foto)`, `Revista Topo` ou `Sem card destaque`.
- **Hub Editorial Profissional — 10 Categorias Principais, 3 Seções por Categoria na Home e Widget Editorial (`inc/cds-editorial-hub-5-6.php`, `assets/css/editorial-hub-5-6.css`, `inc/cds-assets-5-0.php`):**
  - **10 Categorias Principais (`cds_cat_colors`):** cada um dos 10 slots permite vincular uma categoria do WordPress, definir cor própria e ícone SVG (com reconhecimento inteligente automático para *The Sims 4*, *Projeto Rene*, *Projeto X*, *InZOI*, *Paralives*, *Dicas*, *Mods & CC*, *Atualizações*, *Pacotes* e *Comunidade*).
  - **3 Seções Editoriais em Destaque na Home (`cds_editorial_sections`):** 3 blocos independentes por categoria com cor própria, ícone, título personalizado, posição (`before_news` / `after_news`), botão `Ver tudo →` e **3 tipos visuais editoriais** (`magazine` Manchete + Lista Lateral estilo IGN/The Verge, `grid_cards` Grade Editorial Colorida e `hero_strip` Capas Cinemáticas).
  - **Widget `CDS — Seção Editorial por Categoria` + Shortcode `[cds_editorial_section]`:** 4 formatos (`magazine`, `grid_cards`, `hero_strip`, `compact_list`), 100% container-responsive (`@container`).
- **Menu Desktop Profissional e Limpo (`css/editorial.css`, `assets/css/editorial-hub-5-6.css`):**
  - Removida a seta dupla (`::before` legado em `editorial.css` sobreposto a `.cds-nav-arrow`) em itens com submenu e removidas as caixas/bordas pesadas em volta de cada link inativo no menu desktop, deixando a navegação limpa, aérea e profissional com dropdowns em vidro fosco.
- **Slide de Notícias em Destaque Profissional (`header.php`, `js/main.js`, `assets/css/editorial-hub-5-6.css`):**
  - Novo acabamento editorial estilo portal: barra superior translúcida com selo `Em Destaque` pulsante e contador dinâmico `01 / NN`, scrim cinematográfico de 2 eixos (vertical + lateral esquerdo) para nitidez sobre qualquer imagem, pill `Ler notícia →` com micro-animação no hover, indicadores em vidro fosco e barra de progresso automática sincronizada com o timer (pausa ao passar o mouse ou focar por teclado).
- **Personalizador Simplificado com Mini-Wireframes Visuais Clicáveis (`assets/js/customizer-controls.js`, `assets/css/customizer-nav-4-1.css`, `inc/cds-admin-3-5.php`):**
  - 14 controles de layout e modo agora exibem pequenas ilustrações SVG em wireframe clicáveis logo abaixo do seletor (`Barra lateral / Seções`, `Apresentação das notícias`, `Card destaque`, `3 Seções Editoriais`, `Agenda de Lives`, `Proporção Agenda + Discord`, `Preset e Rolagem da Loja Reserva INK`, `Estilo do Menu Desktop`, `Estilo do Drawer Mobile`, `Posição e Largura do Slide de Destaque` e `Imagem Destacada do Artigo`), além de 6 mini-guias visuais no topo das seções mais densas e atalhos atualizados no painel **Cidade dos Sims → Organizar o site**.

**5.6.2:**
- **Responsividade completa do layout e de TODOS os widgets (`assets/css/responsive-5-1-13.css`, `assets/css/mobile-5-1-3.css`, `css/editorial.css`):**
  - Anti-overflow global com `overflow-x: clip` (preserva `position: sticky` do header) e `min-width: 0; max-width: 100%` em todos os grids e wrappers principais; removido `width: 100vw` de `.cds-article-hero` e margens negativas de `.cds-banner-hero` no mobile.
  - Restaurado grid de 2 colunas para a barra lateral no tablet (`600px–1100px`) com span automático em largura total para widgets ricos (Loja Reserva INK e Agenda de Lives), além de padding mobile limitado (`min(var(--cds-widget-pad), 15px)`).
  - Todos os widgets agora usam `container-type: inline-size`: corrigido `.cds-mini-post` para Flex indestrutível (nunca mais quebra o título sob o ranking `#1–#3` no celular nem com `no-thumb`), `CDS_Discord_Widget` adaptado para containers estreitos (`<=300px`), e bloco **Agenda + Discord** (`cds-home-duo`) agora usa `@container (min-width: 760px)` para nunca espremer os cards quando há barra lateral.
  - Melhorada a grade 2 colunas no celular (`cds32-mobile-2`), modo lista em celulares estreitos (`<=460px`), destaque editorial (`<=820px`) e rodapé em 2 colunas no tablet.
- **Loja Reserva INK mais compacta, sem sobreposição e 100% container-responsive (`assets/css/reserva-ink-4-7-5.css`, `inc/cds-reserva-ink.php`):**
  - Corrigidas as setas flutuantes que cobriam títulos de camisetas: padrão alterado para `nav_position = 'header'` (limpo, sem duplicar setas) e setas flutuantes reposicionadas sobre a área da foto (`top: 26%`) quando ativadas.
  - Corrigida a quebra de linha no botão `"Ver produto ↗"` (`white-space: nowrap` + altura enxuta `36px`) e parcelamento em linha única com reticências.
  - Vitrine ~30% mais compacta verticalmente (cabeçalho enxuto, palco `10:11` sem borda branca excessiva, espaçamentos harmonizados e barra de progresso única + contador como padrão) com `container-type: inline-size` garantindo largura mínima legível (`>=195px`) mesmo ao lado da barra lateral.

**5.6.1:**
- **Loja Reserva INK com scroll ultra-fluido, 4 presets de 1 clique e Personalizador simplificado (`assets/js/reserva-ink-4-7-5.js`, `assets/css/reserva-ink-4-7-5.css`, `assets/css/mobile-chrome-4-7-9.css`, `inc/cds-reserva-ink.php`, `inc/cds-admin-4-0.php`, `assets/js/customizer-controls.js`, `js/customizer-preview.js`):**
  - Novo motor de rolagem nativo (`scrollLeft` + `scroll-snap-type`) com inércia/momentum real no arraste com mouse, swipe 120Hz no celular, `Shift + Scroll` e roda horizontal de trackpad, máscaras laterais graduais (edge fade), setas flutuantes em vidro fosco, barra de progresso animada e contador (`1 / N`).
  - 3 modos de exibição (`smooth` carrossel fluido, `marquee` esteira contínua suave que pausa no hover/toque, `grid` grade fixa sem rolagem), 4 presets visuais de 1 clique (`premium`, `minimal`, `neon`, `compact`) e toggle **"Mostrar ajustes avançados"** (`cds_reserva_show_advanced`) que recolhe os 23 campos finos de pixels/cores até você precisar deles, tudo com prévia ao vivo (`postMessage`) e suporte no Widget + `[cds_reserva_ink]`.
- **3 novos formatos premium e ultra-responsivos da Agenda do Canal (`inc/theme-core-features.php`, `inc/cds-home-duo-5-6.php`, `assets/css/theme-features.css`, `assets/js/theme-features.js`, `js/customizer-preview.js`):**
  - **Vitrine Premium (`showcase` — novo padrão):** faixa compacta de pílulas segmentadas dos 7 dias + cartões verticais com capa em destaque do jogo, data e horário flutuantes em vidro fosco.
  - **Carrossel Streaming (`spotlight`):** prateleira horizontal cinematográfica estilo Apple TV / Netflix com arte full-bleed, arraste com mouse e swipe suave.
  - **Linha do Tempo Editorial (`timeline`):** linha vertical brilhante com marcadores pulsantes para `Hoje` / `Ao vivo`, leitura impecável no celular e colunas estreitas.
  - Troca instantânea ao vivo no Personalizador (`cds_agenda_layout_style`) sincronizada com o painel **Cidade dos Sims → Agenda de Lives** e compatível com modo claro, escuro, Creator e bloco lado a lado com Discord.
- **Padronização total de títulos de seções e widgets com `cds-section-title` (`functions.php`, `sidebar.php`, `comments.php`, `inc/cds-achadinhos.php`, `assets/css/modern-polish-5-6.css`, `assets/css/skin-creator-5-2.css`, `assets/css/theme-features.css`):**
  - Todos os widgets clássicos (`register_sidebar` + fallback), widgets de bloco Gutenberg (`widget_block_content`), comentários e Achadinhos agora usam a classe padrão `cds-section-title` (incluindo o losango Plumbob `◆` nos widgets no tema Creator e a barra/sublinhado gradiente nos temas modernos).
  - Corrigido vazamento de CSS admin em `theme-features.css` (`.cds-section-title` agora escopado a `.cds-admin-wrap .cds-section-title`).
- **Menu do Cabeçalho & Menu Mobile (Drawer) muito mais personalizáveis e modernos (`header.php`, `inc/cds-header-customizer-5-1.php`, `assets/css/modern-polish-5-6.css`, `js/main.js`, `inc/cds-admin-4-0.php`, `assets/js/customizer-controls.js`, `js/customizer-preview.js`):**
  - 4 estilos prontos do menu desktop (`pill` Pílula Glass, `floating` Cápsula Flutuante estilo Apple/Linear, `underline` Editorial Minimal e `classic`), dropdowns em vidro fosco e 18+ ajustes com prévia ao vivo instantânea (`postMessage`).
  - Menu mobile (drawer) completamente renovado com cabeçalho de identidade + botão fechar (`X`), busca rápida integrada, botão de destaque (CTA), escolha do lado de abertura (`right` ergonômico para o polegar ou `left`), 3 formatos visuais (`sheet` painel flutuante arredondado, `drawer` lateral clássico, `fullscreen` tela cheia) e gesto swipe-to-close inteligente conforme o lado escolhido.

**5.6.0:**
- **Loja Reserva INK 100% personalizável (Avatar, Capa, Banner Promocional e Posições em todo o site — `inc/cds-reserva-ink.php`, `assets/css/reserva-ink-4-7-5.css`, `index.php`, `single.php`, `footer.php`):**
  - Novos controles no Personalizador, no Widget **CDS — Loja Reserva INK (Camisas)** e no shortcode `[cds_reserva_ink]`: foto de **Avatar** (tamanho e formato redondo/quadrado), **Capa de topo** full-bleed (altura, enquadramento e escurecimento), **Banner promocional clicável** (acima ou abaixo das camisetas) e exibição de bolinhas de cores (`show_swatches`).
  - Novas posições automáticas em todo o site: `before_news`, `after_hero` (largura total abaixo do banner), `after_news`, `before_community`, `after_post` (abaixo do artigo), `home_and_posts`, `before_footer` (site inteiro acima do rodapé) e `hidden` (somente Widget/Shortcode).
- **Personalizações de Widgets muito mais ajustáveis (`inc/widgets.php`, `inc/cds-home-duo-5-6.php`, `assets/js/widget-media-admin.js`, `assets/css/responsive-5-1-13.css`, `js/customizer-preview.js`):**
  - Seletor nativo da Biblioteca de Mídia do WordPress em todos os widgets com imagem (Reserva INK e Discord) em `widgets.php` e `customize.php`.
  - Novos controles globais ao vivo (`postMessage`) no Personalizador: estilo de cartão (`default`/`glass`/`elevated`/`clean`), padding interno, distância entre widgets, arredondamento, tamanho do título, ícones SVG nos títulos, cor de destaque e fundo dos cartões.
  - Widgets de **Posts Recentes** e **Mais Acessadas** agora têm dropdown real de categorias, 3 modos visuais (`lista`, `cartões`, `grade`), controles de miniatura/data/categoria/acessos e selo de ranking `#1–#3`; **Discord** ganha altura de capa e borda ajustáveis com formulário agrupado.
- **Agenda do Canal + Discord lado a lado na Home (`inc/cds-home-duo-5-6.php`, `index.php`, `footer.php`, `inc/theme-core-features.php`):**
  - Nova opção nativa em **Página inicial e notícias → Layout dos posts, sidebar e seções** para exibir a Agenda de Lives e o Discord alinhados lado a lado com mesma altura, 4 proporções (`65/35`, `60/40`, `50/50`, `70/30`), inversão de ordem, 4 posições na Home, título opcional, proteção anti-duplicação e shortcode `[cds_agenda_discord]`.
- **Elevação profunda de layout, leveza visual e correção de cores/UX (`assets/css/modern-polish-5-6.css`, `assets/css/fixes-5-0.css`, `assets/css/skin-creator-5-2.css`):**
  - Corrigido o bug histórico em `fixes-5-0.css` que travava `body.home` em roxo `#0c0035` sobrescrevendo todos os esquemas escuros; harmonizado o rodapé com a paleta ativa (fim do fundo marrom fixo); removida a barra vertical duplicada ao lado dos ícones nos títulos de widget e a moldura dupla no visual Creator.
  - Superfícies mais leves com atmosfera radial suave, bordas finas translúcidas, banner hero cinematográfico com controles em vidro, pílulas de categoria arredondadas, cards táteis com zoom suave, leitura editorial mais confortável e modo claro cristalino.

**5.5.1:**
- **Correção definitiva das imagens, preços e cores da Loja Reserva INK (`inc/cds-reserva-ink.php`, `assets/css/reserva-ink-4-7-5.css`):**
  - Corrigida a causa raiz que deixava as fotos em placeholder e ocultava preços: o JSON-LD `ItemList` da Reserva INK traz apenas `name` e `url` (sem foto nem preço) e estava retornando antes da leitura do DOM. Novo parser v3 lê primeiro os cartões reais (`data-testid="product-card"` / DOM), ignora mini-banners do topo (`/images/banner/`), extrai fotos WebP oficiais (`referrerpolicy="no-referrer"`), `<del>` + preço atual, economia, parcelamento e amostras reais de cores disponíveis (swatches), usando o JSON-LD apenas como complemento. Cache atualizado para `cds_reserva_ink_v3_` com invalidação automática de caches sem imagens.
- **Sistema de pesquisa 100% unificado e alinhado (`header.php`, `searchform.php`, `functions.php`, `js/main.js`, `assets/css/fixes-5-0.css`, `assets/css/mobile-5-1-3.css`, `assets/css/menu-5-1-4.css`, `assets/css/responsive-5-1-13.css`, `assets/css/skin-creator-5-2.css`):**
  - **Correção definitiva do overlay de busca do cabeçalho (Spotlight):** removido o conflito herdado de `position: absolute` no `.cds-search-close` (que fazia o botão `X` flutuar sobre a lupa), centralizado o cartão do modal no desktop (`margin-inline: auto`, `max-width: 680px`), eliminada a sobreposição de bordas/raios quebrados entre `<input>` e botão enviar e corrigido o bug de contraste no **Creator Escuro** (onde `.cds-search-overlay *` pintava texto preto sobre fundo preto).
  - **UX & acessibilidade aprimorados:** atalhos clicáveis de categorias populares + selo `ESC` no modal, clique fora do cartão fecha corretamente (inclusive dentro de `.cds-container`), fechamento automático do drawer mobile ao abrir a busca, `inert` + focus trap no modal e `enterkeyhint="search"` no campo.
  - **Formulários inline, widget nativo do WordPress e página de resultados (`search.php` / `cds_archive_hero()`):** todos os campos `.cds-search-form` e `.wp-block-search` agora compartilham o mesmo container limpo sem bordas duplas nem sombras cortadas no visual Creator, e a página de resultados exibe uma barra de busca integrada no cabeçalho para refinar a pesquisa na hora.
- **Novo Prisma 3D estilo Apple em vidro fosco translúcido na página 404 (`assets/js/cds-prisma.js`, `404.php`, `inc/cds-prisma-5-0.php`, `assets/css/fixes-5-0.css`):**
  - Geometria reconstruída como **bipirâmide hexagonal alongada simétrica de 6 lados** (`12` facetas triangulares limpas, sem torção assimétrica).
  - Renderização física 3D em 5 passes: aura ambiental + sombra cáustica flutuante, faces traseiras translúcidas, **núcleo volumétrico interno verde neon suave** recortado pelo fecho convexo 2D sem emendas, faces frontais em **vidro fosco translúcido** com efeito Fresnel, micro-textura fosca, gradientes suaves de estúdio 3 pontos e chanfros perolados com adaptação automática ao modo escuro e claro.

**5.5.0:**
- **Redesign responsivo completo da Agenda de Lives (`inc/theme-core-features.php`, `assets/js/theme-features.js`, `assets/css/theme-features.css`):**
  - **Datas e dias da semana em destaque real:** cada live agora abre com um bloco vertical de calendário (`.cds-tw2-datebadge`: dia da semana abreviado em caixa alta, número grande `21px/900` e mês), horário em pílula com ícone de relógio e identificação clara do dia da semana.
  - **Faixa semanal de 7 dias muito mais legível e responsiva:** cartões maiores (`min-height: 78px`) com número em destaque (`21px`), selo `Hoje` dedicado, resumo inline do horário da 1ª live (`18:00`) ou contagem (`2 lives`) e contraste corrigido nos dias passados/sem live; no mobile (`<=559px`), a faixa vira trilho horizontal com `scroll-snap` e centralização automática do dia atual sem rolar a página.
  - **Botões e dropdown sem quebras:** botão `Avisos ativos` travado em linha única (`white-space: nowrap`), menu `Calendário` livre de recorte (`overflow: visible` no root da agenda), botão rápido `Ver semana toda` ao filtrar um dia e adaptação completa ao **Modo Claro** (`[data-theme="light"]` / `body.cds-skin-light`) e containers estreitos (`<=410px`) e largos (`>=700px` em 2 colunas).
- **Correções de contraste WCAG 2.1 AA/AAA em toda a paleta do tema (`functions.php`, `assets/css/skin-creator-5-2.css`, `assets/css/reserva-ink-4-7-5.css`):**
  - Ajustados os 7 esquemas de cores que falhavam em contraste AA (`plumbob-dark`, `plumbob-light`, `dark-ocean`, `cyber-green`, `neon-synthwave`, `light-clean` e `sims-pastel`) — todos os 10 esquemas do tema agora passam integralmente em WCAG 2.1 AA (`>= 4.5:1`).
  - Corrigido `--cr-green-dark` na skin **Creator** (`#00a832` -> `#007a24`, de `3.15:1` para `>= 5.3:1`).
  - Corrigido o contraste dos botões CTA, selos de desconto e setas hover da **Loja Reserva INK** (texto escuro `#04241a` sobre esmeralda no modo escuro = `>= 7.5:1` AAA; verde `#047857` com texto branco no modo claro = `5.48:1` AA).
- **Higiene de código e pacote de produção (`header.php`, limpeza do ZIP):**
  - Fallback do botão CTA do cabeçalho (`header.php`) agora consulta `cds_hdr_twitch_url` antes do legado `cds_social_twitch`.
  - Removido arquivo JS órfão não enfileirado (`assets/js/navigation-4-3.js`) e excluídos arquivos de desenvolvimento/teste (`tests/` e `CHANGELOG-5.0.md`) do pacote final `.zip`.

**5.4.9:**
- **Redesign completo de UX, correção do parser e Widget oficial da Loja Reserva INK (`inc/cds-reserva-ink.php`, `assets/css/reserva-ink-4-7-5.css`, `assets/js/reserva-ink-4-7-5.js`, `assets/css/mobile-chrome-4-7-9.css`, `inc/cds-admin-4-0.php`, `assets/js/customizer-controls.js`, `js/customizer-preview.js`):**
  - **Correção definitiva dos nomes dos produtos:** o parser anterior capturava badges de desconto (`"22% OFF"`, `"7% OFF"`) como título das camisetas. Novo parser multicamada (JSON-LD estruturado → DOM/XPath semântico filtrando badges/preços → fallback limpo pelo slug da URL) + cache `cds_reserva_ink_v2_` (invalida automaticamente o cache corrompido) + extração de 2ª foto para hover e cálculo de economia (`-R$ XX`).
  - **UX de vitrine oficial adaptável ao tema:** moldura editorial `.cds-reserva__shell` integrada ao modo escuro, claro e skin Creator (`card_theme: auto|dark|light`), selo oficial (`Loja Oficial · Reserva INK`), palco de estúdio `4:5` com `image_fit: contain` padrão (mostra 100% da estampa sem cortar gola nem arte), setas `<` `>` integradas no cabeçalho (nunca mais cobrem texto nem produto), dots interativos clicáveis, faixa de confiança, hover com crossfade/zoom e suporte real às variáveis de cor personalizadas do Personalizador.
  - **Widget oficial + Shortcode liberado:** novo widget WordPress **CDS — Loja Reserva INK (Camisas)** para Barra Lateral (modo compacto 1 coluna) ou Seções Compactas (carrossel panorâmico) e shortcode `[cds_reserva_ink]`, mantendo `[elvis_reserva_produtos]` bloqueado contra duplicação de plugins legados.
  - **Mobile corrigido (`mobile-chrome-4-7-9.css`):** respeita `columns_mobile` (`1` coluna com espiada lateral `80%` ou `2` colunas limpas).
  - **Personalizador & Admin:** divisores visuais, `active_callback` dinâmicos, `postMessage` ao vivo para 14 controles da loja e prévia visual dos produtos sincronizados em **Aparência → Reserva INK**.

**5.4.8:**
- **Auditoria geral do tema e correção de bugs reais (`functions.php`, `js/customizer-preview.js`, `footer.php`, `inc/widgets.php`, `inc/cds-tts-reader.php`, `inc/cds-responsive-posts-4-8.php`, `inc/cds-admin-3-5.php`):**
  - **Regex corrompida corrigida (`functions.php` — `widget_block_content` / `get_archives_link`):** substituídos bytes de controle literais `\x08` / `\x01` por `\b` e `\1` + espaço de atributo e suporte a espaços/entidades nos contadores de arquivo, restaurando os ícones SVG em títulos de blocos de widget do WordPress.
  - **Live Preview (`postMessage`) restaurado e expandido (`js/customizer-preview.js`, `footer.php`, `functions.php`, `inc/cds-admin-4-0.php`):** substituídos todos os seletores obsoletos `.elv-*` por `.cds-header-cta`, `.cds-footer-tagline`, `[data-footer-col]` e adicionadas ligações instantâneas em tempo real para 58 ajustes (cores globais e do rodapé, tipografia completa, largura da sidebar, banner hero, CTA flutuante, logotipos dual do header/footer, cabeçalho e busca mobile).
  - **Widget & shortcode Discord conectados ao Personalizador (`inc/widgets.php` — `CDS_Discord_Widget`):** `cds_discord_server_id`, `cds_discord_invite` e `cds_discord_label` agora atuam na cadeia de fallback do widget e `[cds_discord]`.
  - **Limpeza de controles legados inertes (`inc/cds-tts-reader.php`, `inc/cds-customizer-5-0.php`, `inc/cds-admin-3-5.php`):** com **Ouvir Notícia (`CDSOV_VERSION`)** ativo no tema, os 11 controles antigos inoperantes de TTS dão lugar a um aviso direto com atalho para **Ouvir Notícia**; removidos controles mortos/sobrescritos (`cds_footer_about_title`, `elv_header_show_fb_group`, `cds_grid_cols_mobile`, `cds37_cards`, `cds_share_net_*`) e bloco morto de painéis `cds35_*`.
  - **Correção de conflito CSS em cascata (`inc/cds-responsive-posts-4-8.php`):** regras padrão não modificadas de `cds478_*` não sobrescrevem mais `cds32_grid_columns`, `cds32_mobile_columns`, `CDS_Single_Post_Customizer` e a prévia ao vivo de post único.
- **Personalizador mais intuitivo, dinâmico e organizado (`inc/cds-admin-4-0.php`, `inc/cds-customizer-5-0.php`, `assets/js/customizer-controls.js`, `assets/css/customizer-nav-4-1.css`):**
  - Regras `active_callback` no PHP + reatividade instantânea em JS recolhendo campos dependentes (sidebar/seções compactas, logos dual/canal, fonte personalizada, banner hero, breaking news, botão flutuante CTA, compartilhamento, comentários/relacionados e redes sociais individuais no header, rodapé e post).
  - Consolidação de `cds_sidebar_width` e `cds_posts_per_page_grid` dentro de **Layout dos posts, sidebar e seções**, divisores visuais leves por assunto nas seções longas e botão **Prévia celular** rápido. Loja Reserva Ink intocada.

**5.4.7:**
- **100% do Admin e do Tema ao Vivo (Personalizar) organizados hierarquicamente por assunto, com ícones SVG e cores leves (`inc/cds-admin-4-0.php`, `assets/css/customizer-nav-4-1.css`, `inc/theme-core-features.php`, `inc/cds-admin-3-5.php`, `inc/cds-experience-3-6.php`, `assets/css/admin-3-5.css`, `assets/css/theme-features.css`):**
  - **Personalizar ao Vivo (`customizer-nav-4-1.css` + `cds-admin-4-0.php`):** ordenação hierárquica completa (Identidade & Design → Cabeçalho, Menu & Busca → Página Inicial & Seções → Post Único & Leitura → Banner Rotativo → Rodapé & Comunidade → Mobile & Responsividade → Integrações & Recursos → Achadinhos · Lojas e Vitrines), com pílulas em **cores leves por assunto** e **ícones SVG** em **100% dos painéis, subseções do tema e painéis nativos do WordPress** (`Menus`, `Widgets`, `Página inicial`, `CSS adicional`).
  - **Admin Principal, Organizar o Site e Design & Visual:** todos os grupos, abas, cartões KPI, cartões de atalho e painéis de configuração passam a usar **cores leves codificadas por assunto** (`layout`, `single`, `header`, `visual`, `mobile`, `community`, `media`, `ads`, `shop`), ícones SVG padronizados em todos os títulos/submenus e acesso direto aos **Achadinhos · Lojas e vitrines** e **Seções Compactas**. Loja Reserva Ink intocada.

**5.4.6:**
- **Remoção do widget `widget_cds_schedule` (`CDS_Schedule_Widget`):** desregistrado de `widgets_init` em `inc/widgets.php` e removido do fallback de `sidebar.php`; a Agenda de Lives continua 100% gerenciada pela aba **Agenda de lives** do painel, `[cds_agenda]` e posições automáticas no tema.
- **Seções Grandes & Compactas abaixo do conteúdo evoluídas (`functions.php`, `sidebar.php`, `responsive-5-1-13.css`):**
  - Novos controles em **Página inicial e notícias → Layout dos posts e sidebar**: escopo de aplicação (`cds_widgets_section_scope`: Todo o site, Somente Home/Arquivos ou Somente Posts) e estilo visual (`cds_widgets_section_style`: Cartões modernos, Cartões elevados com destaque ou Faixas limpas), além de colunas (`auto`, `1`, `2`, `3`), densidade (`compact`, `comfortable`) e título opcional com ícone SVG.
- **Admin do Tema e Tema ao Vivo (Personalizar) organizados hierarquicamente com ícones SVG em tudo (`inc/theme-core-features.php`, `inc/cds-admin-3-5.php`, `assets/css/customizer-nav-4-1.css`, `assets/css/theme-features.css`):**
  - Submenus hierárquicos no menu lateral do WordPress sob **Cidade dos Sims** (Visão geral, Agenda de lives, Comunidade & Discord, SEO e Ouvir Notícia, AdSense, Organizar o site, Design e visual, Personalizar ao vivo).
  - Ícones SVG padronizados em todos os títulos de grupo e cartões da **Visão geral** e **Organizar o site**, e em **todos os painéis e subseções** do Personalizar ao vivo. Loja Reserva Ink intocada.

**5.4.5:**
- **Personalização completa do Cabeçalho Mobile e Busca Mobile (`inc/cds-assets-5-0.php`, `inc/cds-header-customizer-5-1.php`, `searchform.php`, `responsive-5-1-13.css`, `skin-creator-5-2.css`):**
  - Novos controles no Personalizador (**Identidade e design → Visual do tema e logotipo**): altura do 2º logo no celular (`cds_lk_h_chan_mob`), espaço entre os dois logos no celular (`cds_lk_gap_mob`), altura da barra no celular (`cds_mob_header_h`), margem lateral (`cds_mob_header_px`), tamanho dos botões de busca/tema/menu (`cds_mob_btn_size`), espaço entre botões (`cds_mob_btn_gap`) e texto de dica da busca (`cds_mob_search_placeholder`). CSS mobile agora lê as variáveis `--lk-hm`, `--lk-hcm`, `--lk-gapm` e `--cds-mob-*` ao vivo.
  - **Sistema de Busca Mobile aprimorado:** overlay alinhado ao topo com `safe-area-inset-top`, cartão limpo com campo `16px` (sem zoom automático no iOS), botão de envio integrado e botão fechar `40×40px` adaptado aos modos escuro, claro e Creator.
- **Organização do site em Seções Compactas abaixo do conteúdo (`functions.php`, `sidebar.php`, `composition-3-2.css`, `responsive-5-1-13.css`, `skin-creator-5-2.css`):**
  - Nova opção em **Página inicial e notícias → Layout dos posts e sidebar (`cds32_sidebar_position`)**: **"Seções compactas abaixo do conteúdo (sem barra lateral)"** (`sections`).
  - Quando ativa, remove a barra lateral lateralizada (conteúdo principal em largura total) e transforma os widgets em seções grandes e compactas uma embaixo da outra ou em grade (`cds_widgets_section_cols`: Automático, 1 empilhada, 2 ou 3 colunas), com controle de densidade (`cds_widgets_section_density`: Compacta / Confortável) e título opcional (`cds_widgets_section_title`). Em 1 coluna empilhada, listas internas de posts e categorias se organizam em sub-grade compacta. Loja Reserva Ink intocada.

**5.4.4:**
- **Cabeçalho Mobile e Menu Gaveta aprimorados (`<=1200px` e `<=767px`):**
  - **Proporção e respiro dos logos no celular (`responsive-5-1-13.css` + `skin-creator-5-2.css`):** grade corrigida para `36px minmax(0, 1fr) auto` (`34px` em `<=380px`) com altura de `64px`, botões de ícone mais leves e compactos (`36x36px`, borda sutil) que liberam espaço real no centro; logotipos ampliados e mais nítidos (`28px` / `25px` em `<=767px`, `24px` / `21px` em `<=380px`) com espaçamento equilibrado (`gap: 10px` e `padding-inline: 4px`) para nunca encostarem nos botões laterais.
  - **Menu gaveta e tablet mais confortáveis (`menu-5-1-4.css`):** espaçamento limpo entre itens (`gap: 4px`, `padding: 12px`), botão chevron destacado com área de toque clara (`44x44px`), submenus com guia lateral de cor de destaque e melhor respiro entre botões no tablet (`768px–1200px`). Mantém todas as correções do sistema de voz automático da v5.4.3 e Loja Reserva Ink intocada.

**5.4.3:**
- **Sistema de voz 100% automático e auto-reparável (Ouvir Notícia v2.1.0):**
  - **Auto-reparo automático na instalação/atualização (`CDSOV::auto_heal_on_upgrade`):** detecta chaves Azure antigas herdadas de `theme_mods_*` e, se retornarem HTTP 401/403/404, remove e quarentena automaticamente sem precisar de nenhum clique manual no painel; também quarentena na primeira falha em tempo real e limpa o cache LiteSpeed/WP (com proteção anti-tempestade).
  - **Circuit Breaker por credencial + salvamento inteligente:** erros de autenticação (401/403/404) pausam aquela credencial específica por 6h (429 por 5 min) e o salvamento de outras abas do painel (Agenda, Comunidade, AdSense) não reseta mais o circuit breaker nem acorda chaves mortas.
  - **Pré-geração automática via WP-Cron (`cdsov_warm_post`):** ao publicar ou atualizar posts com motor na nuvem saudável (Google Chirp 3 HD, Azure F0 ou Custom), pré-gera e salva os MP3s de forma atômica em `uploads/cds-ouvir/{post}/` e limpa automaticamente os arquivos ao excluir o post.
  - **Player resiliente com failover automático entre vozes do navegador:** cache de sessão (`sessionStorage`, 10 min) evita atraso de fallback assíncrono em páginas cacheadas; detector universal de início (`wdStart`), fila ordenada de vozes PT-BR com troca automática se uma voz travar/falhar, chunks `<=130` chars + proteção contra `S.paused` no Chrome, normalização editorial PT-BR (`R$`, `US$`, `19h30`, `%`, `PS5/PS4`) também na voz local e exclusão de Achadinhos/navegação de categorias da leitura. Loja Reserva Ink intocada.

**5.4.2:**
- **Agenda de Lives limpa e 100% personalizável para qualquer área do site:** removidos os campos e links de X/Twitter, Instagram e Discord do widget e do card da Agenda; adicionados controles globais e por widget/shortcode para `layout` (`auto | card | wide | strip`), `surface` (`glass | solid | minimal | creator`), `density`, `radius`, `limit`, `accent`, `bg` e visibilidade individual de cada bloco (`show_header`, `show_next`, `cta`, `daystrip`, `show_past`, `show_note`, `player`, `effects`). Novas posições automáticas no tema (Home acima/abaixo das notícias, após o artigo, topo/base da sidebar, antes do rodapé) + gerador de shortcode `[cds_agenda ...]` com cópia em 1 clique.
- **Servidor Discord com efeitos e estilos configuráveis no botão "Juntar-se ao Servidor":** 6 efeitos (`shine`, `glow`, `gradient`, `lift`, `border`, `none`) e 4 estilos (`solid`, `pill`, `glass`, `outline`) selecionáveis no widget `CDS_Discord_Widget` e no shortcode `[cds_discord btn_effect="..." btn_style="..."]`.
- **Admin UX/UI de alta leitura e ícones SVG padronizados:** seções organizadas em cartões limpos (`.cds-panel-card`) com cabeçalho de ícone SVG em badge (`src/Assets/Icons.php`), melhor contraste e tipografia nas abas do painel principal e na subpágina "Design e visual". Loja Reserva Ink intocada.

**5.4.1:**
- **Correção definitiva do sistema de voz (Ouvir Notícia v2.0.0):**
  - **Fim do loop HTTP 401 por chave antiga:** adicionados botão 1-clique **Remover chave antiga do tema** (`cdsov_clear_legacy`), flag `ignore_legacy`, respeito prioritário à região salva no painel e bloqueio do WP-Cron legado `CDS_MS_TTS::boot()`.
  - **Circuit Breaker automático + fallback sem perda de gesto:** falhas HTTP 401/403/429 pausam o provedor com erro por 5–15 min e fazem `active_engine()` entregar imediatamente o próximo provedor saudável ou a voz síncrona do aparelho (`speechSynthesis`) dentro do clique do visitante.
  - **Correção do motor do navegador (Chrome/Android/Safari):** referência forte `st.utt` (evita GC do Chrome cortando a fala no meio), pré-aquecimento de `getVoices()`, chunks <= 145 chars, detecção de bloqueio silencioso (1,8s) e watchdog anti-travamento.
  - **Pipeline editorial PT-BR + 4º motor (OpenAI / Kokoro-82M / Piper):** expansão automática de `R$`, `US$`, horários (`19h30`), `%`, `PS5/PS4` e pausas SSML; diagnóstico ao vivo e botão **Testar voz do navegador (grátis)** em **Cidade dos Sims > SEO e áudio**. Loja Reserva Ink intocada.

**5.4.0:**
- **Agenda Global 2026 v2 (Front-End + Back-End + UX):**
  - **Layout ultra-compacto e moderno no site (`.cds-tw2.is-v2026`):** cabeçalho slim (68 px) com botão `Canal ↗` integrado, barra de próxima live com contagem regressiva e 2 ações rápidas inline (**Avisar** + **Calendário .ics**, eliminando o bloco gigante anterior e reduzindo ~40% da altura na sidebar), faixa interativa de **7 dias (Seg-Dom)** com pontos coloridos por tipo e filtro instantâneo por clique, linhas compactas com capa limpa do jogo (pôster 40x52 sem texto sobreposto), lives anteriores recolhidas em `<details>`, rodapé enxuto e container queries responsivas (sidebar estreita, celular e página larga).
  - **Painel Admin avançado (`Cidade dos Sims > Agenda de lives`):** resumo dinâmico ao vivo (lives, oficiais, extras, férias), seletor de horário único (`<input type="time">`), botão **Duplicar linha**, botão **Semana padrão** e novo endpoint REST `cds/v1/twitch-schedule` (**Sincronizar da Twitch**) que importa automaticamente a agenda oficial cadastrada na Twitch com as capas dos jogos.
  - **Widget `CDS_Schedule_Widget`:** aviso moderno apontando direto para `#tab-agenda` + controles visuais para `daystrip` (faixa de 7 dias) e `density` (ultra-compacta ou confortável). Corrigida também a posição da caixa de orientação Azure na aba **SEO e áudio**. Loja Reserva Ink intocada.

**5.3.9:**
- **Legibilidade e espaçamento no painel admin:** labels mais curtos com maior respiro entre colunas (`gap: 18px 20px`), inputs de 40 px com contraste elevado (`#f8fafc` / `#141c3b`), contenção de avisos de plugins no topo do painel e orientação clara para resolver o erro `Azure HTTP 401` quando uma chave antiga/inválida estava guardada. Loja Reserva Ink intocada.

**5.3.8:**
- **Ouvir Notícia v1.4.0 — sistema de voz automatizado, realista e fácil de configurar:**
  - Auto-descoberta de credenciais (campos salvos, constantes `CDS_AZURE_SPEECH_KEY` / `CDS_AZURE_SPEECH_REGION` / `CDS_GOOGLE_TTS_KEY` e `theme_mods_*` de temas anteriores) com fallback automático entre **Microsoft Azure Free F0** (500 mil caracteres neurais/mês), **Google Cloud Chirp 3 HD / Neural2** (1 milhão de caracteres/mês grátis) e **Voz do aparelho** (sem chave).
  - Normalização de leitura de notícias (números, barras e pausas naturais), guia passo a passo com links oficiais direto na aba **SEO e áudio**, player unificado com linha do tempo arrastável (`-15s` / `+15s` / velocidade / `MediaSession`) e cache MP3 com limpeza automática na troca de versão. Loja Reserva Ink intocada.

**5.3.7:**
- **Layout de ícones em Categorias, Tags, Arquivos e demais widgets da barra lateral:** corrigida a cascata que mantinha `display: block` nos títulos da sidebar, removida a barra duplicada `::before` quando há ícone, adicionada pílula SVG padronizada (28x28) tanto nos widgets clássicos quanto nos Widgets de Bloco do WordPress (`widget_block_content`), e contagem de posts em Categorias/Arquivos alinhada à direita em badge (`.cds-cat-count`).
- **Discord mostrando total de membros do servidor com segurança:** API de convite atualizada para v10 com `User-Agent`, extração automática do código caso seja colada a URL completa, padrão `VCmjKsp9` para o servidor oficial, pré-carregamento SSR com cache reserva de 24h (`cds_discord_fetch_invite`) e fallback direto via browser CORS se o servidor estiver limitado, exibindo **Online** e **Membros** lado a lado.
- **Cabeçalho Mobile UX (`<=767px`):** grade óptica balanceada com **Pesquisar** à esquerda, **os dois logotipos centralizados** no meio (visíveis por padrão no celular, com área de toque >= 36 px) e **Tema claro/escuro + Menu hambúrguer** à direita; os 3 botões de ícone agora compartilham exatamente o mesmo tamanho, borda e acabamento no visual Clássico e no Creator. Loja Reserva Ink intocada.

**5.3.6:**
- **Ouvir Notícia v1.3.0 — player unificado em cartão único + motores gratuitos mais atuais (2026):**
  - **UX tudo junto (`.cdsov-card`):** play/pause circular, equalizador animado de 3 barras, selo de tempo estimado (`~2 min`), botão `✕` para parar, linha do tempo arrastável (`0:00` / `2:45`), botões `-15s` / `+15s` com ícones SVG, selo do motor de voz e seletor de velocidade (`1x` a `1,75x` + `0,85x`) todos dentro do mesmo card unificado (adaptado para Clássico e Creator escuro/claro).
  - **Tecnologias gratuitas mais atuais integradas:** modo **Automático** com suporte a **Google Cloud TTS Chirp 3 HD / Neural2** (até 1 milhão de caracteres grátis/mês, 11 vozes pt-BR), **Microsoft Azure Speech DragonHD / Multilíngue / Neural** (500 mil caracteres grátis/mês no F0, 18 vozes pt-BR com fallback automático se DragonHD não existir na região) e **Voz do aparelho** (zero chave, fallback instantâneo). Tudo configurável e testável em **Cidade dos Sims > SEO e áudio**. Loja Reserva Ink intocada.

**5.3.5:**
- **Dois logotipos separados no Cabeçalho e no Rodapé (independentes entre si):** `cds_render_brand_logos('header')` e `cds_render_brand_logos('footer')` renderizam os dois logotipos oficiais (Cidade dos Sims + Elvis Play Live) como dois links independentes (`<a>` separados + filete opcional) tanto no visual Creator quanto no Clássico. Cabeçalho e rodapé têm controles próprios no Personalizador (imagens, alturas, espaçamento, filete, link do segundo logo e opção de exibir os dois no celular).
- **Ouvir Notícia 100% embutido no tema e automatizado:** se o plugin antigo `cds-ouvir-noticia/cds-ouvir-noticia.php` ainda estiver ativo, o tema desativa automaticamente em `admin_init` preservando `cdsov_settings` e os MP3s em cache, e limpa o cache automaticamente na troca de versão. Todos os controles do Ouvir Notícia (ativar, chave Azure, região, 15 vozes neurais, 96/48 kbps, testar voz e limpar cache MP3) agora ficam integrados direto na aba **SEO e áudio** do painel **Cidade dos Sims**. Loja Reserva Ink intocada.

**5.3.4:**
- **Ouvir Notícia v1.2.0 com linha do tempo interativa, áudio 96 kbps e melhorias do sistema:**
  - Linha do tempo interativa (`.cdsov-tl` + `.cdsov-seek`) com tempo decorrido e duração total (`0:00` / `2:45`), selo de tempo estimado antes de apertar play (`~2 min`), botões `-15s` e `+15s`, velocidade (`1x`, `1,25x`, `1,5x`, `1,75x`, `0,85x`) salva em `localStorage`, e suporte a arrastar/pular tanto no MP3 do Azure (atravessando partes sem erro) quanto na voz do aparelho e na tela bloqueada (`MediaSession` seek).
  - Qualidade do áudio Azure elevada para `audio-24khz-96kbitrate-mono-mp3` por padrão (selecionável entre 96 kbps e 48 kbps em Configurações -> Ouvir Notícia), pausas naturais sutis (`<break time="220ms"/>`) no SSML, 15 vozes neurais pt-BR disponíveis e botão **Limpar cache de áudios (MP3)** no admin.
  - Visual adaptado para o tema Clássico e para o visual Creator (`skin-creator-5-2.css`). Mantém intactos captura H1-fim, filtro de anúncios/share/comentários, fallback automático, proteção contra PageSpeed e Loja Reserva Ink.

**5.3.3:**
- **API de jogos e categorias da Twitch na Agenda (`cds/v1/twitch-games`):** o campo "Jogo ou categoria" no painel **Cidade dos Sims > Agenda de lives** agora busca ao vivo as categorias oficiais da Twitch (`/helix/games/top` e `/helix/search/categories`) com prévia da capa (`box_art_url` 285x380). Ao escolher um jogo (ou ao salvar um nome digitado), a capa oficial fica salva e aparece direto no card da agenda do site (SSR e JS) e também quando o canal está ao vivo. Loja Reserva Ink intocada.

**5.3.2:**
- **Agenda sem datas erradas e sem duplicação:** seletor de dias do admin alinhado à semana ISO (1=Segunda até 7=Domingo, com prévia da data real da semana), deduplicação e ordenação automática no PHP e no JS (mais botão "Ordenar e limpar duplicados"), cálculo seguro da segunda-feira no `.ics` (inclusive no domingo), suporte a múltiplas instâncias sem conflito de ID.
- **Data do dia e ano organizados + SSR sem salto:** agenda já sai renderizada do servidor com "Hoje: Dia, DD de mês de AAAA", "Semana de ... de AAAA", card da próxima live pronto, mês na miniatura da data e lives passadas recolhidas em `<details>` ("Ver as lives que já passaram"). Aviso `⚠️` substituído por ícone SVG.
- **Painel Admin reorganizado por tema com ícones SVG padronizados (18x18):** selo geométrico próprio do Cidade dos Sims no menu lateral (adapta ao esquema claro/escuro do WP), 5 abas temáticas (Visão geral com atalhos categorizados, Agenda de lives, Comunidade, SEO e áudio, AdSense), emojis removidos do admin, SEO, widgets, Personalizador e "Editar tema ao vivo", link quebrado `cds36_experience` corrigido e seção `cds_skin_section` agrupada em Identidade e design.
- **Discord, Nuvem de Tags e Widgets:** Discord mostra "Em call agora" (salas de voz ativas, avatares e contagem) e mantém linha de fotos estável; nuvem de tags em pílulas uniformes (24 mais usadas, `#`, contagem e top 5 em destaque); títulos de widgets do site ganham ícones SVG padronizados na cor de destaque via `dynamic_sidebar_params`.
- **Desempenho e estabilidade (PageSpeed):** bloqueio do Google Fonts `Outfit` (9 pesos + itálicos) quando o visual Creator está ativo (DM Sans + Rubik) e redução de pesos no Clássico; espaço reservado nos blocos AdSense com colapso automático se `unfilled`; rodapé com `content-visibility: auto`. Loja Reserva Ink intocada.

**5.3.0:** nova miniatura (screenshot.png 1200×900: site no desktop e no celular, "Tema V2 2026", "feito por @elvisplaylive"); cabeçalho do style.css com Author @elvisplaylive, Author URI twitch.tv/elvisplaylive e Theme URI corrigida (cidadedossims.com.br).

**5.2.11:** agenda sem letreiros em maiúsculas (só "AO VIVO" fica em caixa alta); faixa da próxima live no formato "Hoje, 19:30: The Sims 4 (começa em 35 min)"; semana como "Semana de 14 a 20 de dezembro"; dia abreviado "Ter".

**5.2.10:** celular ≤767px (bloco 8 do responsive-5-1-13.css): cards e rodapé alinhados a 16px (sem padding interno em `.cds-posts-grid` e `.cds-footer-col`), imagem e tabela da notícia alinhadas, título da notícia 24–30px. Agenda: destaque "Ativar notificações" (OneSignal v16/v15 ou Notification do navegador; sem suporte vira "Seguir na Twitch") + "Adicionar à minha agenda" (assinatura `/?cds_agenda_ics=1` → Google `calendar/render?cid=webcal://…`, webcal para iPhone/Outlook, download .ics; atualiza sozinha, alarme 15 min). Faixa "Próxima live" com contagem; estados `is-soon` (≤60 min ou na janela) e `is-onair` (borda girando, faixa AO VIVO, foto pulsando) com `has-fx`. Opções no widget/shortcode: accent, cta, cta_title, cta_text, player, effects. Discord: title, logo, layout card|wide|compact, counts, avatars, effects (status pulsando quando há gente online, brilho no botão).

**5.2.9:** Agenda Premium no `[cds_agenda]` / widget "CDS — Agenda de Lives" (capa, perfil, semana, linhas com data/jogo/Oficial-Extra/horário/status Agendada-Ao vivo-Replay-Finalizada, redes). Dados: painel Configurações do Tema (agenda vazia usa a semana padrão `default_agenda()`), status por `cds/v1/twitch-status` e VODs por `cds/v1/twitch-gql` (sem corsproxy/jQuery). Responsiva por container query (`.cds-tw2`, compacta ≤560px do card). Férias com datas só valem dentro das datas. Widget guarda só o visual (nome, selo, capa, foto, X, Instagram, Discord, aviso). Discord: campo de capa (splash) e shortcode `[cds_discord]`. Slide da home ≤767px: setas 40×40 redondas e indicadores em pílula (botão 20×32 + ::after de toque), bloco 7 do responsive-5-1-13.css.

**5.2.8:** chips `cds_cat_nav()` saíram do `.cds-container` acima da área de conteúdo e viraram o 1º item do `<article>` no single.php (mesma coluna de player, share e texto; regra em responsive-5-1-13.css). Ícones do player com seletores por estado (`.cdsov.is-X .cdsov-ico .i-Y`), porque `.cdsov .cdsov-ico svg` escondia todos.

**5.2.7: leitor "Ouvir notícia" embutido** (`inc/cds-ouvir-noticia.php`, carregado no functions.php antes de cds-ms-tts; cópia idêntica do plugin cds-ouvir-noticia 1.1, que tem prioridade se ativo). Lê a página do H1 da notícia até a última linha (captura do HTML no `template_redirect`, transient `cdsov_dom_{id}`), pula autor/data, share, anúncios, relacionados e comentários; linha fina ausente entra após o título. Com `CDSOV_VERSION` definida o tts-reader.js e o `.cds-ouvir` antigos ficam desligados. Testes: tests/ouvir/harness.php + test.js. Ao editar o leitor, mudar nos DOIS arquivos.

Contrato de "não quebrar". Antes de qualquer mudança, conferir a seção afetada
e rodar o kit de regressão (`tests/smoke`). Atualizar este arquivo a cada versão.

## 0. Regras de ouro

**Visual "Creator" (5.2.0):** `assets/css/skin-creator-5-2.css` (última camada do bundle e do fallback), tudo escopado em `body.cds-skin-creator`. Liga em Personalizar → Visual do tema (`cds_skin`), ou prévia de admin com `?cds_skin=creator`. Nunca usar seletores `.cds-reserva-*` nele.


**Plugin "Ouvir Notícia" (cds-ouvir-noticia 1.0, 5.1.22):** quando ativo (`CDSOV_VERSION` definida) o tema NÃO carrega `tts-reader.js` nem o botão `.cds-ouvir`; `cds_ouvir_render()` chama `cdsov_render()` (player logo após o título). Sem o tema, o plugin entra no topo do `the_content` ou, como reserva, pelo rodapé. Rota própria `cdsov/v1/audio`, MP3 em `uploads/cds-ouvir/{post}/`, chave do Azure lida do plugin ou de QUALQUER pasta de tema (`theme_mods_*`). Testes: `ovtest/harness.php` + `ovtest/test.js` (jsdom).


**Leitura em voz (5.1.21):** começa SEMPRE pelo título + linha fina (`cds_ouvir_intro()`, também no `data-intro` do botão). No leitor do navegador nunca chamar `speechSynthesis.cancel()` logo antes do 1º `speak()` sem folga: Chrome/Samsung engolem a 1ª frase. Trecho que "termina" em <250 ms é refeito (até 2x). Widget Transmissão: status é pílula (`.cds-twitch-status`, estados `is-live`/`is-vod`), sem caixa dupla dentro de `.widget`.


**ANTES DE TUDO: conferir qual pasta de tema está ATIVA no site.** Em 07/12/2026 descobriu-se que o site público rodava uma cópia antiga do tema em outra pasta, enquanto os uploads iam para `cidadedosims-theme` (inativa); nenhuma correção chegava ao público. Verificação remota: `/wp-content/themes/cidadedosims-theme/style.css` mostra a versão instalada; o índice `/wp-json/` mostra as rotas `cds/v1` do tema ATIVO (ex.: `ms-tts` existe desde 5.1.9). A 5.1.20 copia Personalizador e CSS adicional ao ser ativada a partir de outra variação do Cidade dos Sims (`after_switch_theme` em `cds-assets-5-0.php`).


**Servidor do site roda Google mod_pagespeed** (confirmado: `/pagespeed_static/`; player só funcionava com `?PageSpeed=off`). O tema envia `PageSpeedFilters: -defer_javascript,-combine_javascript,-rewrite_javascript,...` (cds-assets-5-0.php) e marca scripts `cds*` com `data-pagespeed-no-defer`. Bug que só aparece no site real: testar primeiro com `?PageSpeed=off`.

**Botão "Ouvir notícia" (5.1.17) é renderizado no SERVIDOR** (filtro `the_content` em `cds-tts-reader.php`, classe `.cds-ouvir-btn`, estilos inline, leitor mínimo no `onclick`). Funciona sem nenhum JS/CSS do tema; quando `tts-reader.js` roda, ele adota esse botão. Nunca voltar a criar o botão só via JS. Com chave Azure o botão recebe `data-ms`/`data-post` e o próprio `onclick` toca o MP3 em partes sem nenhum JS do tema. Desde 5.1.18 o bloco `.cds-ouvir` é o 1º item do `<article>` (`cds_ouvir_render()` no single.php, logo após o título; `the_content` só como reserva) e o player abre DENTRO dele (`.cds-tts-player--inline`, nada de fixed). Coluna do post única: chips, Ouvir/player, redes, texto, tags e autor na mesma borda (camada 5-1-13, blocos 5 e 6); `sweep.py` reprova desalinhamento. Não usar "banner"/"ad" em classes (bloqueadores do Samsung Internet).


1. **Reserva Ink é intocável**: `inc/cds-reserva-ink.php`, `assets/css/reserva-ink-4-7-5.css`,
   `assets/js/reserva-ink-4-7-5.js`. O shortcode `[cds_camisetas]` / `cds_ink_vitrine_2026()`
   NÃO está no tema (vive em plugin/snippet do site). Nunca renomear classes `.cds-ink-*` nem
   o handle `cds-reserva-ink`.
2. **Ordem das camadas CSS é cascata**: nunca reordenar `LAYERS` em `inc/cds-assets-5-0.php`.
   Correção nova entra na última camada (`menu-5-1-4.css` para menu, `fixes-5-0.css` para o resto)
   ou corrige a regra na camada de origem. Não empilhar `!important` sem rastrear quem vence.
3. **Toda mudança de JS/CSS sobe `CDS_VERSION`** (`functions.php`) e `Version:` (`style.css`).
   O bundle CSS se versiona sozinho por `filemtime`; o JS não.
4. **IDs e classes que o JS usa são API pública** (seção 4). Não renomear no PHP.
5. **Uma implementação por recurso**: TOC só em `toc.js`; menu só em `main.js`. Não ressuscitar
   `navigation-4-3.js` nem TOC no `main.js`.
6. Depois de mudar CSS: reconstruir `assets/dist/cds-bundle.css` (ou deixar o PHP reconstruir) e
   rodar `tests/smoke`.

## 1. Estrutura

| Área | Arquivos |
|---|---|
| Templates | `index.php`, `single.php`, `page.php`, `page-elementor-wide.php`, `search.php`, `404.php`, `comments.php`, `sidebar.php`, `searchform.php`, `header.php`, `footer.php`, `template-parts/content/post-card.php`, `post-featured.php` |
| Bootstrap OO | `src/` (PSR-4 `CidadeDoSims\Theme\`): `Theme.php`, `Setup/ThemeSetup.php` (menus `primary`, `footer`), `Assets/Icons.php` (SVG de `cds_icon()`), `Seo/*` (Schema graph) |
| Ícones | `cds_icon()` em `functions.php` → `Icons::render()`. Nome sem SVG vira ponto, nunca texto cru |
| Opções do painel | `get_option('cds_theme_settings')` (agenda, agenda_off, social/Twitch, seo, ads) |

## 2. Includes (ordem de carga em `functions.php`)

`widgets.php`, `class-single-customizer.php`, `theme-core-features.php`, `theme-twitch-api.php`,
`theme-seo.php`, `theme-adsense.php`, `cds-design-controls.php`, `cds-refinement-3-3.php`,
`cds-layout-3-4.php`, `cds-admin-3-5.php`, `cds-experience-3-6.php`, `cds-mobile-3-7.php`,
`cds-design-3-8.php`, `cds-design-3-9.php`, `cds-admin-4-0.php`, `cds-responsive-editor-4-5.php`,
`cds-responsive-4-6.php`, `cds-reserva-ink.php`, `cds-responsive-posts-4-8.php`, `cds-achadinhos.php`,
`cds-assets-5-0.php`, `cds-customizer-5-0.php`, `cds-home-sources-5-0.php`, `cds-prisma-5-0.php`,
`cds-header-customizer-5-1.php`, `cds-ms-tts.php`, `cds-tts-reader.php` (o MS TTS carrega ANTES: o Customizer do leitor usa `CDS_MS_TTS::VOICES`).

## 3. Pipeline de CSS (24 camadas → `assets/dist/cds-bundle.css`)

`style.css` → `css/editorial.css` → `css/cds-finish.css` → `composition-3-2` → `banner-mobile-4-4`
→ `navigation-4-3` (2 linhas: overflow visível + focus) → `responsive-4-5` → `achadinhos-native`
→ `reserva-ink-4-7-5` → `editorial-refinement-3-3` → `layout-3-4` → `layout-3-5` → `experience-3-6`
→ `mobile-3-7` → `design-3-8` → `editorial-3-9` → `share-4-2` → `responsive-4-6`
→ `mobile-chrome-4-7-9` → `fixes-5-0` → `header-custom-5-1` → `mobile-5-1-3` → `menu-5-1-4` → `responsive-5-1-13` (última: varredura responsiva).
Sem bundle gravável, o fallback agora também carrega `menu-5-1-4` e `responsive-5-1-13` (antes o menu ficava sem estilo).
Comportamentos garantidos (testados por `sweep.py`): capa do post cresce com título longo (overlay `position:relative`); layout empilhado ≤1100px estica o conteúdo (`align-items:stretch` em `mobile-5-1-3`); bolinhas do banner redondas ≤767px; alvos de toque ≥32px e texto ≥11px até 1024px.

Fora do bundle: `tts-reader.css`, `theme-features.css`, `admin*.css`, `editor.css`, `customizer-nav-4-1.css`.
Home (5.1.8, `fixes-5-0.css`): `body.home` com fundo `#0c0035 !important` (só fora do modo claro) e `padding:0 !important`.
Fallback: se `assets/dist` não for gravável, carrega as camadas soltas (nunca quebra o visual).

## 4. JavaScript

| Handle | Arquivo | Global | Faz |
|---|---|---|---|
| `cds-main` | `js/main.js` v2.2 | `cdsData` | menu (drawer, accordion, "Mais"), busca, ticker, barra de leitura, voltar ao topo, copiar link, banner, Discord widget |
| `cds-toc` | `js/toc.js` | | sumário (único dono) |
| `cds-tts` | `js/tts-reader.js` | `cdsTTS` | leitor TTS 2 motores, ambos leem a notícia COMPLETA: **Microsoft** (padrão: Azure AI Speech oficial, F0 grátis, MP3 por partes com cache; único que toca em 100% dos navegadores, inclusive os internos de Instagram/Facebook/WhatsApp), Web Speech (fila de frases ≤180 caracteres; pausa/velocidade/mudo/seek reais; prioriza vozes Natural/Google). **Nunca** voltar a uma fala única nem a `speechSynthesis.pause()`. Celular (5.1.14): `unlockSpeech()` destrava a voz no toque; sem chave Azure (`cdsTTS.msReady=false`) vai direto para a voz do aparelho; áudio bloqueado vira "Toque ▶ para ouvir"; `SILENT` precisa ser WAV com amostras. Botão "Ouvir" (5.1.15) nunca some: meta → banner acima do texto → flutuante; com AtlasVoice ativo o tema fica em espera (`standby`) e assume em 2,5s se o player do plugin não estiver visível; `tts-reader.js` sai do atraso de JS do WP Rocket/LiteSpeed/Autoptimize/Rocket Loader. Gemini removido na 5.1.19 (cortava em 4.500 caracteres). Sem chave/erro → voz do navegador |
| `cds-core-js` / `cds-core-front-js` | `assets/js/theme-features.js` | `cdsCoreData` | admin (abas, repeaters agenda/ads, salvar via REST) e widget Twitch v1 da sidebar |
| `cds-prisma` | `assets/js/cds-prisma.js` | | efeito `[cds_prisma]` |
| `cds-achad-native` | `assets/js/achadinhos-native.js` | | Achadinhos |
| Reserva Ink | `assets/js/reserva-ink-4-7-5.js` | | NÃO MEXER |
| Customizer | `js/customizer-preview.js`, `customizer-single-preview.js` | `wp.customize` | preview ao vivo (com guarda) |
| órfão | `js/widget-twitch.js` | | widget v2 (`.cds-tw-root.cds-tw-v2`): nenhum PHP enfileira nem gera o HTML. Inofensivo; ligar só com o markup |
| aposentado | `assets/js/navigation-4-3.js` | | não enfileirado desde 5.1.4 |

### Contrato de seletores do menu (header.php ↔ main.js ↔ menu-5-1-4.css)

`#cds-header.cds-header`, `#cds-primary-nav.cds-nav-primary > ul` (wp_nav_menu `primary`, depth 2,
`container => false`), `#cds-menu-toggle`, `#cds-search-open`, `#cds-search-close`,
`#cds-search-overlay`, `#cds-theme-toggle`, `.cds-header-end`, `.cds-nav-mobile-socials`,
`.cds-topbar-ticker`, `#cds-reading-progress`, `#cds-back-top`, `#cds-banner-*`.
Criados pelo JS: `.cds-nav-backdrop`, `.cds-nav-chevron`, `.cds-nav-arrow`, `li.cds-nav-more`,
classes `active`, `sub-open`, `cds-nav-hidden`, variável `--cds-drawer-top`.

### Comportamento garantido do menu (5.1.5, testado)

- Desktop >1200px: dropdown por hover e por foco (`:focus-within`), nav com overflow visível,
  seta inline, itens que não cabem vão pro "Mais" (recalcula no resize e após fontes).
- ≤1200px: drawer lateral começa no fim real do header (`--cds-drawer-top`), lista nunca mais larga
  que o drawer, chevron visível, item-pai com href `#` abre o submenu no toque, swipe para fechar,
  Esc fecha e devolve foco, trap de foco inclui o X, drawer fechado fica `inert`,
  resize para desktop fecha o drawer e destrava a rolagem.
- **Proibido** voltar `overflow-x:auto` ou `width:max-content` no `.cds-nav-primary` fora de
  `min-width:1201px` (era a causa dos bugs da 5.1.4).

## 5. Endpoints e integrações

| Tipo | Rota/Ação | Arquivo |
|---|---|---|
| REST | `cds/v1/save-core` (admin, nonce) | `theme-core-features.php` |
| REST | `cds/v1/twitch-status` (Helix, cache 2 min live / 1 h VOD) | `theme-twitch-api.php` |
| REST | `cds/v1/twitch-gql?user=` (cache 60 s) | `theme-twitch-api.php` |
| REST | `cds/v1/discord-invite?code=` (cache 10 min) | `theme-twitch-api.php` |
| REST | `cds/v1/ms-tts?post=&part=` → `{url,part,total,pending,chars}` (só posts publicados, sem texto livre) | `cds-ms-tts.php` |
| REST | `cds/v1/ms-tts-test` (POST, só `edit_theme_options` + nonce): botão "Testar voz agora" do Personalizador; usa chave/região/voz da tela sem salvar | `cds-ms-tts.php` + `cds-tts-reader.php` |
| Cron | `cds_ms_tts_warm` pré-gera ao publicar/atualizar (só com chave); MP3 em `uploads/cds-tts/{post}/`, apagado ao excluir o post | `cds-ms-tts.php` |
| AJAX | `cds_load_more`, `cds_record_view` | `functions.php` |
| AJAX | (nenhum para TTS: `cds_azure_tts` saiu na 5.1.9; `cds_gemini_tts` e `cds_get_post_text` na 5.1.19) | `cds-tts-reader.php` |

Plugin AtlasVoice ("Text To Speech TTS Accessibility", `[atlasvoice]`): com ele ativo e `cds_tts_provider` em `auto`/`atlasvoice`, o leitor do tema não carrega e o Azure não é chamado; o filtro `tta__content_description` recebe o texto limpo por `CDS_MS_TTS::clean_html()`. `theme` força o leitor do tema.

TTS Microsoft = API oficial do Azure (`https://{região}.tts.speech.microsoft.com/cognitiveservices/v1`, chave + região no Personalizador, padrão `brazilsouth`). **Não usar** o serviço interno do "Ler em voz alta" do Edge: exige reproduzir o token de proteção da Microsoft (removido na 5.1.9). Texto lido exclui `.cds-ad-slot`, `.cds-ink-shop`, embeds, `pre`/`code`.

Sem proxies CORS externos (allorigins / corsproxy removidos na 5.1.4). Não reintroduzir.

## 6. Shortcodes e widgets

Shortcodes: `[cds_cat_nav]`, `[cds_prisma]`, `[cds_ad]`, `[cds_agenda]`, `[cds_achadinhos]`,
`[cds_reserva_ink]` / `[elvis_reserva_produtos]` (neutralizados para string vazia quando desativados).
Widgets: `CDS_Discord_Widget`, `CDS_Schedule_Widget`, `CDS_Recent_Posts_Widget`, `CDS_Popular_Posts_Widget`.
Sidebar: body class `cds32-sidebar-{right|left|none}`.

## 7. Customizer (123 settings)

Seções: `cds_color_scheme_section`, `cds_colors`, `cds_cat_colors`, `cds_typography`, `cds_layout`,
`cds_topbar`, `cds_discord`, `cds_hero_banner`, `cds_floating_cta`, `cds_share`, `cds_community`,
`cds_footer`, `cds_post_content`, `elv_header_custom`, `elv_header_advanced`, `cds_cat_nav_section`,
`cds32_composition`, `cds33_typography`, `cds34_article_image`, `cds36_structure`, `cds36_style`,
`cds36_speed`, `cds37_mobile`, `cds39_editorial`, `cds_achad_*`, `cds50_prisma`, `cds50_home_sources`,
`cds_reserva_ink`, `cds478_home_posts_responsive`, `cds478_single_responsive`, `cds_finish`.
Não renomear chaves de `theme_mod`: o valor salvo do usuário some.

## 8. Pendências conhecidas (não são quebras)

- Imagem destacada customizável (tamanho, posição, título dentro da imagem, efeitos por tag): não iniciado.
- `widget-twitch.js` órfão.
- Débito: 23 camadas com regras sobrepostas; consolidar aos poucos, sempre com o kit de regressão.

## 9. Kit de regressão

`bash tests/smoke/run.sh` roda (1) o teste do menu e (2) a varredura de páginas completas via `wp-emu.php` (mini-WordPress com o `functions.php` real) em 6 larguras. Rodar antes de entregar qualquer versão.


`tests/smoke/` renderiza o `header.php` real com stubs do WP e testa o menu no Chrome em 1440, 1280,
1024 e 390 px (screenshots + checagens), já com as classes e variáveis reais do Personalizador. Variáveis: `CDS_BODY` (classes do body, ex. testar `elv-header-style-transparent`), `CDS_EXTRA_CSS` (simular CSS de plugin), `BIGMENU=1`. Ver `tests/smoke/README.md`.
