# Cidade dos Sims · Tema para WordPress

**Versão 5.6.4 · Cópia para revisão · GPL-2.0-or-later**

Tema editorial desenvolvido por Elvis Couto (@elvisplaylive) para o [Cidade dos Sims](https://www.cidadedossims.com.br/cidade-dos-sims-quem-somos/), portal brasileiro criado em 2002. A data marca a fundação do portal. Esta versão reúne recursos para organizar notícias, divulgar transmissões e oferecer leitura em voz alta em português brasileiro.

**English summary.** A configurable WordPress theme for a Brazilian gaming publication. Editors can arrange stories by category, display a livestream schedule and offer text-to-speech using the reader's device. The included tests cover Brazilian currency, time, percentages and console names. Some defaults still refer to the original publication.

## O que um editor consegue fazer

- Definir as categorias e tags da capa, destacar matérias e escolher a ordem da lista. Há três espaços para seções editoriais e opções de apresentação em grade, revista e faixas de capas.
- Personalizar logotipos, cores, tipografia e a disposição de artigos e widgets para diferentes tamanhos de tela.
- Exibir uma agenda de transmissões e um convite para o Discord.
- Oferecer a opção **Ouvir notícia** com a voz do aparelho em navegadores compatíveis. Provedores externos são opcionais e podem ter custos próprios.

## Exemplo de leitura em português brasileiro

O artigo exibe “Às 19h30, o pacote de PS5 sai por R$ 39,90 com 25% de desconto.” O tema prepara a frase “Às 19 horas e 30, o pacote de PlayStation 5 sai por 39 reais e 90 centavos com 25 por cento de desconto.” A transformação preserva a versão escrita no artigo.

Os [oito exemplos de entrada e saída](tests/pt-BR.json) cobrem as rotinas de PHP e JavaScript. A pronúncia final varia com a voz escolhida.

## Como experimentar em uma instalação de teste

1. Use WordPress 6.4 ou superior e PHP 8.1 ou superior, conforme os requisitos de `style.css`. A validação desta cópia usou WordPress 6.9 e PHP 8.3.
2. Em **Aparência → Temas → Adicionar tema → Enviar tema**, envie o ZIP com a pasta `cidadedosims-theme` e ative o tema no ambiente de teste. Se estiver usando o código descompactado, a pasta com `style.css` deve ficar em `wp-content/themes/`.
3. Configure a página inicial para exibir os posts recentes. Cadastre matérias em mais de uma categoria. Se os únicos posts estiverem no banner e a exclusão de repetidos estiver ativa, a lista abaixo pode ficar vazia.
4. Em **Aparência → Personalizar**, altere o título, o subtítulo e a cor da lista de notícias. Salve as alterações e recarregue a capa.
5. Em **Cidade dos Sims → SEO e Ouvir Notícia**, escolha a voz do aparelho. Abra uma matéria longa em um navegador com suporte à síntese de voz e experimente o botão **Ouvir notícia**.

Ao adaptar o tema, revise os logotipos, as imagens, os links, a identificação do site e as integrações com terceiros. A pasta contém elementos da identidade visual do portal. Use material próprio ou autorizado. Guarde credenciais fora do repositório. A ativação pode desativar o antigo plugin separado de leitura do Cidade dos Sims.

## Como conferir os dados

Os testes de texto rodam na raiz do tema com PHP de linha de comando e Node.js. Eles chamam as funções existentes em [inc/cds-ouvir-noticia.php](inc/cds-ouvir-noticia.php) e dispensam credenciais. O teste em JavaScript extrai a função do player. Se a estrutura do script mudar, confira a extração.

```sh
php tests/leitura-pt-br.php
node tests/leitura-pt-br.mjs
```

Para contar os controles, use uma instalação de teste com o tema ativo e WP-CLI. Troque o valor de `--user` pelo login de um administrador local.

```sh
wp --user=administrador eval-file wp-content/themes/cidadedosims-theme/tests/controles.php
```

O inventário filtra os identificadores iniciados por `cds` ou `elv_` após o registro dos controles. Alguns controles só aparecem quando uma opção específica está ativa. Configurações e controles são objetos diferentes e suas contagens não devem ser somadas.

## Validação desta cópia

| Verificação local | Resultado |
| --- | --- |
| Sintaxe com PHP 8.3.37 | 57 arquivos do tema e dois testes PHP passaram |
| Ativação em WordPress 6.9 com SQLite | Tema ativo, capa e artigo com resposta HTTP 200 |
| Personalizador | 569 controles registrados e 591 configurações registradas |
| Edição da seção de notícias | Alterações de título, subtítulo e cor confirmadas no HTML da capa |
| Leitura em português | Oito casos passaram em PHP e os mesmos oito em JavaScript |
| Artigo de teste | Botão “Ouvir notícia” presente no HTML |

Nesta cópia, a verificação de `ABSPATH` foi movida para depois de `declare(strict_types=1)` e `namespace` em 11 arquivos de `src/`. A numeração original foi preservada para revisão. O [mapa técnico](docs/MAPA-DO-TEMA.md) contém registros históricos de outras versões, incluindo contagens e referências a testes antigos. Os resultados acima descrevem somente esta cópia.

Os testes locais usaram uma instalação isolada, sem tráfego externo. Reprodução real de áudio, APIs de terceiros, aparência nos dispositivos, compatibilidade com outros plugins e desempenho em produção ainda exigem validação.

## Como contribuir

Para relatar um problema, informe as versões do WordPress, PHP e navegador, os passos para reproduzir o comportamento e o resultado esperado. Para sugerir uma melhoria de pronúncia, acrescente um exemplo ao arquivo de casos e rode os dois testes. Remova dados pessoais e chaves de API antes de compartilhar registros.

## Licença

O código do tema declara GNU GPL versão 2 ou posterior em [style.css](style.css). O texto da versão 2 acompanha o projeto em [LICENSE](LICENSE).
