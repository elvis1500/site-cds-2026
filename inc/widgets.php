<?php
defined( 'ABSPATH' ) || exit;

/* ============================================================
   Seletor de Mídia nativo do WordPress para todos os Widgets (v5.6.0)
   ============================================================ */
add_action( 'admin_enqueue_scripts', static function ( string $hook ): void {
    if ( ! in_array( $hook, [ 'widgets.php', 'customize.php' ], true ) ) {
        return;
    }
    $js = get_template_directory() . '/assets/js/widget-media-admin.js';
    if ( file_exists( $js ) ) {
        wp_enqueue_media();
        wp_enqueue_script(
            'cds-widget-media-admin',
            get_template_directory_uri() . '/assets/js/widget-media-admin.js',
            [ 'jquery' ],
            (string) filemtime( $js ),
            true
        );
    }
} );

add_action( 'customize_controls_enqueue_scripts', static function (): void {
    $js = get_template_directory() . '/assets/js/widget-media-admin.js';
    if ( file_exists( $js ) ) {
        wp_enqueue_media();
        wp_enqueue_script(
            'cds-widget-media-admin',
            get_template_directory_uri() . '/assets/js/widget-media-admin.js',
            [ 'jquery' ],
            (string) filemtime( $js ),
            true
        );
    }
} );

/**
 * Renderiza campo de imagem com Biblioteca de Mídia do WordPress + prévia instantânea.
 */
function cds_render_widget_media_field( string $id, string $name, string $label, string $value = '' ): void {
    $has = '' !== trim( $value );
    ?>
    <div class="cds-wmedia-field" style="margin:8px 0 12px">
        <label for="<?php echo esc_attr( $id ); ?>" style="display:block;font-weight:600;margin-bottom:4px"><?php echo esc_html( $label ); ?></label>
        <div class="cds-wmedia-preview" style="margin-bottom:6px;<?php echo $has ? '' : 'display:none;'; ?>">
            <?php if ( $has ) : ?>
                <img src="<?php echo esc_url( $value ); ?>" alt="" style="max-width:100%;max-height:72px;border-radius:6px;display:block;object-fit:cover;">
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:6px;align-items:center">
            <input type="url" class="widefat cds-wmedia-url" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="https://...">
            <button type="button" class="button cds-wmedia-pick" data-title="<?php echo esc_attr( $label ); ?>"><?php esc_html_e( 'Escolher', 'cidadedosims' ); ?></button>
            <button type="button" class="button cds-wmedia-clear" style="<?php echo $has ? '' : 'display:none;'; ?>">&times;</button>
        </div>
    </div>
    <?php
}

/* ============================================================
   Widget: Discord Server (Premium)
   ============================================================ */
class CDS_Discord_Widget extends WP_Widget {

    private const BTN_EFFECTS = [
        'shine'    => 'Brilho deslizante (padrão)',
        'glow'     => 'Pulso neon luminoso',
        'gradient' => 'Gradiente animado contínuo',
        'lift'     => 'Elevação suave com sombra',
        'border'   => 'Borda luminosa giratória',
        'none'     => 'Sem efeito (estático)',
    ];

    private const BTN_STYLES = [
        'solid'   => 'Preenchido gradiente (padrão)',
        'pill'    => 'Pílula arredondada',
        'glass'   => 'Vidro translúcido (Glass)',
        'outline' => 'Contorno colorido (preenche no hover)',
    ];

    public function __construct() {
        parent::__construct( 'cds_discord', __( 'CDS — Servidor Discord', 'cidadedosims' ), [
            'description' => __( 'Card premium do servidor Discord com membros, salas de voz e efeito personalizável do botão.', 'cidadedosims' ),
        ] );
    }

    public function widget( $args, $instance ): void {
        $core_social = (array) ( get_option( 'cds_theme_settings', [] )['social'] ?? [] );
        $cz_server   = sanitize_text_field( (string) get_theme_mod( 'cds_discord_server_id', '' ) );
        $cz_invite   = sanitize_text_field( (string) get_theme_mod( 'cds_discord_invite', '' ) );
        $cz_label    = sanitize_text_field( (string) get_theme_mod( 'cds_discord_label', '' ) );
        $def_server  = $cz_server ?: ( sanitize_text_field( (string) ( $core_social['discord_server_id'] ?? '' ) ) ?: '707249726281482280' );
        $def_invite  = $cz_invite ?: sanitize_text_field( (string) ( $core_social['discord_invite_code'] ?? '' ) );
        $server_id   = sanitize_text_field( (string) ( $instance['server_id'] ?? '' ) ) ?: $def_server;
        $raw_invite  = sanitize_text_field( (string) ( $instance['invite_code'] ?? '' ) ) ?: $def_invite;
        $invite_code = function_exists( 'cds_discord_clean_invite_code' ) ? cds_discord_clean_invite_code( $raw_invite ) : $raw_invite;
        if ( $invite_code === '' && $server_id === '707249726281482280' ) {
            $invite_code = 'VCmjKsp9';
        }
        $description = esc_html( $instance['description'] ?? 'Comunidade Oficial Discord' );
        $btn_raw     = trim( (string) ( $instance['btn_text'] ?? '' ) );
        if ( $btn_raw === '' || $btn_raw === 'Juntar-se ao Servidor' ) {
            $btn_raw = $cz_label !== '' ? $cz_label : ( $btn_raw !== '' ? $btn_raw : 'Entrar no Servidor' );
        }
        $btn_text    = esc_html( $btn_raw );
        $accent      = sanitize_hex_color( $instance['accent'] ?? '' ) ?: '#5865F2';
        $title       = sanitize_text_field( $instance['title'] ?? '' );
        $logo        = esc_url( $instance['logo'] ?? '' );
        $layout      = in_array( $instance['layout'] ?? 'card', [ 'card', 'wide', 'compact' ], true ) ? ( $instance['layout'] ?? 'card' ) : 'card';
        $btn_effect  = isset( self::BTN_EFFECTS[ $instance['btn_effect'] ?? '' ] ) ? (string) $instance['btn_effect'] : 'shine';
        $btn_style   = isset( self::BTN_STYLES[ $instance['btn_style'] ?? '' ] ) ? (string) $instance['btn_style'] : 'solid';
        $flag        = static fn( $k, $d = '1' ) => ( $instance[ $k ] ?? $d ) === '1';

        $inv_data    = ( $invite_code !== '' && function_exists( 'cds_discord_fetch_invite' ) ) ? cds_discord_fetch_invite( $invite_code ) : null;
        $ssr_total   = ( is_array( $inv_data ) && ! empty( $inv_data['approximate_member_count'] ) )
            ? number_format( (int) $inv_data['approximate_member_count'], 0, ',', '.' )
            : '--';
        $ssr_online  = ( is_array( $inv_data ) && isset( $inv_data['approximate_presence_count'] ) )
            ? number_format( (int) $inv_data['approximate_presence_count'], 0, ',', '.' )
            : '--';
        $ssr_name    = $title ?: ( ( is_array( $inv_data ) && ! empty( $inv_data['guild']['name'] ) ) ? (string) $inv_data['guild']['name'] : 'Servidor Discord' );
        $ssr_logo    = $logo;
        if ( $ssr_logo === '' && is_array( $inv_data ) && ! empty( $inv_data['guild']['id'] ) && ! empty( $inv_data['guild']['icon'] ) ) {
            $ssr_logo = 'https://cdn.discordapp.com/icons/' . rawurlencode( (string) $inv_data['guild']['id'] ) . '/' . rawurlencode( (string) $inv_data['guild']['icon'] ) . '.png?size=256';
        }
        $ssr_online_cls = ( is_array( $inv_data ) && ! empty( $inv_data['approximate_presence_count'] ) ) ? ' is-online' : '';
        $classes        = 'cds-dw-root is-' . $layout . $ssr_online_cls
            . ' btn-fx-' . $btn_effect
            . ' btn-style-' . $btn_style
            . ( $flag( 'show_avatars' ) ? '' : ' no-avatars' )
            . ( $flag( 'show_counts' ) ? '' : ' no-counts' )
            . ( $flag( 'show_voice' ) ? '' : ' no-voice' )
            . ( $flag( 'effects' ) ? ' has-fx' : '' );
        $splash         = esc_url( $instance['splash'] ?? 'https://cdn.discordapp.com/splashes/707249726281482280/bed080cec2b1fa5b34ec1ef91570a1f4.jpg?size=1024' );
        $splash_h       = max( 70, min( 220, absint( $instance['splash_height'] ?? 110 ) ) );
        $radius         = max( 0, min( 28, absint( $instance['radius'] ?? 16 ) ) );
        $join_href      = $invite_code !== '' ? 'https://discord.gg/' . rawurlencode( $invite_code ) : '#';
        $uid            = 'dw-' . $this->number;
        $dw_style       = '--dw-accent:' . esc_attr( $accent ) . ';--dw-splash-h:' . $splash_h . 'px;--dw-radius:' . $radius . 'px';

        echo $args['before_widget'];
        ?>
        <div class="<?php echo esc_attr( $classes ); ?>" id="<?php echo esc_attr( $uid ); ?>" style="<?php echo esc_attr( $dw_style ); ?>" data-server="<?php echo esc_attr( $server_id ); ?>" data-invite="<?php echo esc_attr( $invite_code ); ?>"<?php echo $title ? ' data-title="1"' : ''; ?><?php echo $logo ? ' data-logo="1"' : ''; ?>>
            <div class="cds-dw-card">
                <div class="cds-dw-header"<?php echo $splash ? ' style="background-image:url(\'' . $splash . '\')"' : ''; ?>>
                    <div class="cds-dw-icon-box">
                        <div class="cds-dw-icon" data-el="logo"<?php echo $ssr_logo ? ' style="background-image:url(\'' . esc_url( $ssr_logo ) . '\')"' : ''; ?>></div>
                        <div class="cds-dw-status-dot"></div>
                    </div>
                </div>
                <div class="cds-dw-body">
                    <div class="cds-dw-name" data-el="name"><?php echo esc_html( $ssr_name ); ?></div>
                    <span class="cds-dw-desc"><?php echo $description; ?></span>
                    <div class="cds-dw-stats">
                        <div class="cds-dw-stat is-online-stat" title="Online Agora">
                            <span class="cds-dw-dot-on"></span>
                            <span class="cds-dw-val" data-el="online"><?php echo esc_html( $ssr_online ); ?></span> Online
                        </div>
                        <div class="cds-dw-stat is-members-stat" title="Total de Membros no Servidor">
                            <span class="cds-dw-dot-all"></span>
                            <span class="cds-dw-val" data-el="total"><?php echo esc_html( $ssr_total ); ?></span> Membros
                        </div>
                    </div>
                    <div class="cds-dw-voice" data-el="voice" hidden></div>
                    <div class="cds-dw-avatars" data-el="avatars"></div>
                    <a href="<?php echo esc_url( $join_href ); ?>" target="_blank" rel="noopener" class="cds-dw-btn" data-el="link">
                        <span class="cds-dw-btn-inner">
                            <svg class="cds-dw-btn-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037 14.417 14.417 0 0 0-1.042 2.149 18.288 18.288 0 0 0-4.631 0c-.266-.757-.611-1.488-1.04-2.149a.078.078 0 0 0-.079-.037 19.803 19.803 0 0 0-4.888 1.515.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057a.082.082 0 0 0 .031.057 19.904 19.904 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028 14.09 14.09 0 0 0 1.226-1.994.076.076 0 0 0-.041-.106 13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03zM8.02 15.33c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.956-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.956 2.418-2.157 2.418zm7.975 0c-1.183 0-2.157-1.085-2.157-2.419 0-1.333.955-2.419 2.157-2.419 1.21 0 2.176 1.096 2.157 2.42 0 1.333-.946 2.418-2.157 2.418z"/></svg>
                            <span><?php echo $btn_text; ?></span>
                        </span>
                    </a>
                </div>
            </div>
        </div>
        <?php
        echo $args['after_widget'];
    }

    public function form( $instance ): void {
        $text_fields = [
            [ 'server_id',   'ID do Servidor Discord:', 'text', '707249726281482280' ],
            [ 'invite_code', 'Código de Convite (ex: VCmjKsp9):', 'text', '' ],
            [ 'title',       'Nome no card (vazio = nome do servidor):', 'text', '' ],
            [ 'description', 'Descrição:', 'text', 'Comunidade Oficial Discord' ],
            [ 'btn_text',    'Texto do Botão:', 'text', 'Entrar no Servidor' ],
        ];
        echo '<details open style="border:1px solid #dcdcde;border-radius:8px;padding:8px 10px;margin:8px 0;background:#f9fafb"><summary style="font-weight:700;cursor:pointer">' . esc_html__( 'Servidor e Textos', 'cidadedosims' ) . '</summary>';
        foreach ( $text_fields as [ $key, $label, $type, $default ] ) {
            $val = esc_attr( $instance[ $key ] ?? $default );
            $fid = $this->get_field_id( $key );
            $fn  = $this->get_field_name( $key );
            echo "<p><label for='{$fid}'>{$label}</label><input type='{$type}' class='widefat' id='{$fid}' name='{$fn}' value='{$val}'></p>";
        }
        echo '</details>';

        echo '<details style="border:1px solid #dcdcde;border-radius:8px;padding:8px 10px;margin:8px 0;background:#f9fafb"><summary style="font-weight:700;cursor:pointer">' . esc_html__( 'Avatar, Capa e Estilo do Botão', 'cidadedosims' ) . '</summary>';
        cds_render_widget_media_field( $this->get_field_id( 'logo' ), $this->get_field_name( 'logo' ), __( 'Ícone / Avatar (vazio = ícone do servidor):', 'cidadedosims' ), (string) ( $instance['logo'] ?? '' ) );
        cds_render_widget_media_field( $this->get_field_id( 'splash' ), $this->get_field_name( 'splash' ), __( 'Imagem de capa do card:', 'cidadedosims' ), (string) ( $instance['splash'] ?? 'https://cdn.discordapp.com/splashes/707249726281482280/bed080cec2b1fa5b34ec1ef91570a1f4.jpg?size=1024' ) );

        $accent = esc_attr( $instance['accent'] ?? '#5865F2' );
        $sp_h   = absint( $instance['splash_height'] ?? 110 );
        $rad    = absint( $instance['radius'] ?? 16 );
        echo '<p style="display:flex;gap:8px;align-items:center">';
        echo '<label style="flex:1">' . esc_html__( 'Altura capa (px):', 'cidadedosims' ) . '<input type="number" min="70" max="220" class="widefat" name="' . esc_attr( $this->get_field_name( 'splash_height' ) ) . '" value="' . esc_attr( (string) $sp_h ) . '"></label>';
        echo '<label style="flex:1">' . esc_html__( 'Borda (px):', 'cidadedosims' ) . '<input type="number" min="0" max="28" class="widefat" name="' . esc_attr( $this->get_field_name( 'radius' ) ) . '" value="' . esc_attr( (string) $rad ) . '"></label>';
        echo '</p>';
        echo '<p><label for="' . esc_attr( $this->get_field_id( 'accent' ) ) . '">' . esc_html__( 'Cor de destaque:', 'cidadedosims' ) . '</label> <input type="color" id="' . esc_attr( $this->get_field_id( 'accent' ) ) . '" name="' . esc_attr( $this->get_field_name( 'accent' ) ) . '" value="' . $accent . '"></p>';

        $selects = [
            'layout'     => [ 'Formato do card:', 'card', [ 'card' => 'Cartão (barra lateral)', 'wide' => 'Faixa larga (página)', 'compact' => 'Compacto (sem capa)' ] ],
            'btn_effect' => [ 'Efeito do botão:', 'shine', self::BTN_EFFECTS ],
            'btn_style'  => [ 'Estilo do botão:', 'solid', self::BTN_STYLES ],
        ];
        foreach ( $selects as $k => [ $label, $def, $opts ] ) {
            $val = (string) ( $instance[ $k ] ?? $def );
            echo '<p><label for="' . esc_attr( $this->get_field_id( $k ) ) . '">' . esc_html( $label ) . '</label>';
            echo '<select class="widefat" id="' . esc_attr( $this->get_field_id( $k ) ) . '" name="' . esc_attr( $this->get_field_name( $k ) ) . '">';
            foreach ( $opts as $ok => $ol ) {
                echo '<option value="' . esc_attr( (string) $ok ) . '"' . selected( $val, $ok, false ) . '>' . esc_html( (string) $ol ) . '</option>';
            }
            echo '</select></p>';
        }
        echo '</details>';

        echo '<details style="border:1px solid #dcdcde;border-radius:8px;padding:8px 10px;margin:8px 0;background:#f9fafb"><summary style="font-weight:700;cursor:pointer">' . esc_html__( 'Elementos Visíveis', 'cidadedosims' ) . '</summary>';
        foreach ( [
            'show_counts'  => 'Mostrar online e total de membros',
            'show_voice'   => 'Mostrar salas de voz (Em call agora)',
            'show_avatars' => 'Mostrar fotos de quem está online',
            'effects'      => 'Efeitos do card (status pulsando e elevação)',
        ] as $k => $l ) {
            printf( '<p><label><input type="checkbox" name="%s" value="1" %s> %s</label></p>', esc_attr( $this->get_field_name( $k ) ), checked( $instance[ $k ] ?? '1', '1', false ), esc_html( $l ) );
        }
        echo '</details>';
    }

    public function update( $new, $old ): array {
        return [
            'server_id'     => sanitize_text_field( $new['server_id'] ?? '' ),
            'invite_code'   => sanitize_text_field( $new['invite_code'] ?? '' ),
            'description'   => sanitize_text_field( $new['description'] ?? '' ),
            'btn_text'      => sanitize_text_field( $new['btn_text'] ?? '' ),
            'accent'        => sanitize_hex_color( $new['accent'] ?? '' ) ?: '#5865F2',
            'splash'        => esc_url_raw( $new['splash'] ?? '' ),
            'splash_height' => max( 70, min( 220, absint( $new['splash_height'] ?? 110 ) ) ),
            'radius'        => max( 0, min( 28, absint( $new['radius'] ?? 16 ) ) ),
            'title'         => sanitize_text_field( $new['title'] ?? '' ),
            'logo'          => esc_url_raw( $new['logo'] ?? '' ),
            'layout'        => in_array( $new['layout'] ?? '', [ 'card', 'wide', 'compact' ], true ) ? $new['layout'] : 'card',
            'btn_effect'    => isset( self::BTN_EFFECTS[ $new['btn_effect'] ?? '' ] ) ? (string) $new['btn_effect'] : 'shine',
            'btn_style'     => isset( self::BTN_STYLES[ $new['btn_style'] ?? '' ] ) ? (string) $new['btn_style'] : 'solid',
            'show_counts'   => ! empty( $new['show_counts'] ) ? '1' : '0',
            'show_voice'    => ! empty( $new['show_voice'] ) ? '1' : '0',
            'show_avatars'  => ! empty( $new['show_avatars'] ) ? '1' : '0',
            'effects'       => ! empty( $new['effects'] ) ? '1' : '0',
        ];
    }
}

/* ============================================================
   Widget: Agenda de Lives Twitch (Profissional v2 — 100% Personalizável)
   ============================================================ */
class CDS_Schedule_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct( 'cds_schedule', __( 'CDS — Agenda de Lives', 'cidadedosims' ), [
            'description'                 => __( 'Agenda profissional da Twitch totalmente personalizável para qualquer área do site.', 'cidadedosims' ),
            'customize_selective_refresh' => true,
        ] );
    }

    /**
     * Campos visuais do bloco; dias, horários, jogos e posições automáticas ficam na Agenda Global 2026.
     * Sem links externos de X, Instagram ou Discord para manter o card limpo e focado nas lives.
     */
    private const FIELDS = [
        'layout'      => [ 'Layout do bloco', 'select', 'auto', [
            'auto'  => 'Automático (adapta-se à largura da área)',
            'card'  => 'Cartão vertical (barra lateral)',
            'wide'  => 'Horizontal 2 colunas (home, página, Elementor)',
            'strip' => 'Faixa ultra-compacta (topo ou rodapé)',
        ] ],
        'surface'     => [ 'Estilo de superfície', 'select', 'glass', [
            'glass'   => 'Vidro translúcido moderno (Glass)',
            'solid'   => 'Sólido escuro de alto contraste',
            'minimal' => 'Limpo e discreto',
            'creator' => 'Moldura Creator',
        ] ],
        'density'     => [ 'Densidade visual', 'select', 'compact', [
            'compact' => 'Compacta (recomendada)',
            'comfort' => 'Confortável',
        ] ],
        'radius'      => [ 'Arredondamento das bordas', 'select', '16', [
            '0'  => 'Reto (0 px)',
            '10' => 'Suave (10 px)',
            '16' => 'Padrão (16 px)',
            '22' => 'Arredondado (22 px)',
        ] ],
        'limit'       => [ 'Máximo de lives exibidas (0 = todas)', 'number', '0' ],
        'accent'      => [ 'Cor de destaque', 'color', '#9146FF' ],
        'bg'          => [ 'Cor de fundo (vazio = padrão escuro)', 'text', '' ],
        'name'        => [ 'Nome no topo (vazio = padrão do canal)', 'text', '' ],
        'badge'       => [ 'Selo ao lado do nome', 'text', '' ],
        'banner'      => [ 'Imagem de capa (URL; vazio = padrão)', 'url', '' ],
        'avatar'      => [ 'Foto do canal (URL; vazio = padrão)', 'url', '' ],
        'note'        => [ 'Aviso discreto no rodapé (vazio = sem aviso)', 'text', '' ],
        'show_header' => [ 'Mostrar cabeçalho com capa e perfil', 'check', '1' ],
        'show_next'   => [ 'Mostrar barra "Próxima live" com contagem', 'check', '1' ],
        'cta'         => [ 'Mostrar botões "Avisar" e "Calendário"', 'check', '1' ],
        'daystrip'    => [ 'Mostrar faixa interativa de 7 dias (Seg-Dom)', 'check', '1' ],
        'show_past'   => [ 'Mostrar botão "Ver lives anteriores"', 'check', '1' ],
        'show_note'   => [ 'Mostrar aviso discreto no rodapé', 'check', '1' ],
        'player'      => [ 'Mostrar player da Twitch quando ao vivo', 'check', '1' ],
        'effects'     => [ 'Efeitos de movimento quando ao vivo', 'check', '1' ],
    ];

    public function widget( $args, $instance ): void {
        $atts = [];
        foreach ( array_keys( self::FIELDS ) as $k ) {
            if ( isset( $instance[ $k ] ) && $instance[ $k ] !== '' ) {
                $atts[ $k ] = $instance[ $k ];
            }
        }
        $cb = $GLOBALS['shortcode_tags']['cds_agenda'] ?? null;
        echo $args['before_widget'];
        echo is_callable( $cb ) ? call_user_func( $cb, $atts ) : do_shortcode( '[cds_agenda]' ); // phpcs:ignore
        echo $args['after_widget'];
    }

    public function form( $instance ): void {
        $admin_url = admin_url( 'admin.php?page=cds-core-options#tab-agenda' );
        ?>
        <div style="background:linear-gradient(135deg,#111834,#1c1444);color:#f1f5f9;border:1px solid #334177;border-radius:10px;padding:12px 13px;margin:8px 0 12px;font-size:12px;line-height:1.45">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px">
                <strong style="display:inline-flex;align-items:center;gap:6px;color:#fff;font-size:13px"><?php echo class_exists( '\\CidadeDoSims\\Theme\\Assets\\Icons' ) ? \CidadeDoSims\Theme\Assets\Icons::ui( 'calendar_month', 16 ) : ''; ?><?php esc_html_e( 'Agenda Global 2026', 'cidadedosims' ); ?></strong>
                <span style="padding:2px 8px;border-radius:999px;background:rgba(0,255,204,.16);color:#00ffcc;font-size:10.5px;font-weight:700">Personalizável</span>
            </div>
            <p style="margin:0 0 10px;color:#cbd5e1"><?php esc_html_e( 'Dias, horários, capas da Twitch e posições automáticas ficam no painel central. Aqui você ajusta o estilo e os blocos deste widget.', 'cidadedosims' ); ?></p>
            <a href="<?php echo esc_url( $admin_url ); ?>" class="button button-primary" style="display:inline-flex;align-items:center;gap:5px">
                <?php esc_html_e( 'Abrir Agenda Global 2026', 'cidadedosims' ); ?>
            </a>
        </div>
        <?php
        foreach ( self::FIELDS as $k => $f ) {
            $label = $f[0];
            $type  = $f[1];
            $def   = $f[2] ?? '';
            $id    = esc_attr( $this->get_field_id( $k ) );
            $nm    = esc_attr( $this->get_field_name( $k ) );
            if ( $type === 'check' ) {
                $val = $instance[ $k ] ?? $def;
                printf( '<p><label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label></p>', $id, $nm, checked( $val, '1', false ), esc_html( $label ) );
            } elseif ( $type === 'select' ) {
                $val  = (string) ( $instance[ $k ] ?? $def );
                $opts = (array) ( $f[3] ?? [] );
                echo '<p><label for="' . $id . '">' . esc_html( $label ) . '</label><select class="widefat" id="' . $id . '" name="' . $nm . '">';
                foreach ( $opts as $ok => $ol ) {
                    echo '<option value="' . esc_attr( (string) $ok ) . '"' . selected( $val, (string) $ok, false ) . '>' . esc_html( (string) $ol ) . '</option>';
                }
                echo '</select></p>';
            } elseif ( $type === 'number' ) {
                printf( '<p><label for="%1$s">%3$s</label><input type="number" min="0" max="14" class="widefat" id="%1$s" name="%2$s" value="%4$s"></p>',
                    $id, $nm, esc_html( $label ), esc_attr( (string) ( $instance[ $k ] ?? $def ) ) );
            } else {
                printf( '<p><label for="%1$s">%3$s</label><input type="%4$s" class="%6$s" id="%1$s" name="%2$s" value="%5$s"></p>',
                    $id, $nm, esc_html( $label ), $type === 'color' ? 'color' : $type, esc_attr( (string) ( $instance[ $k ] ?? $def ) ), $type === 'color' ? '' : 'widefat' );
            }
        }
    }

    public function update( $new, $old ): array {
        $out = [];
        foreach ( self::FIELDS as $k => $f ) {
            $type = $f[1];
            $v    = (string) ( $new[ $k ] ?? '' );
            if ( $type === 'check' )       $out[ $k ] = $v === '1' ? '1' : '0';
            elseif ( $type === 'select' )  $out[ $k ] = isset( $f[3][ $v ] ) ? $v : (string) ( $f[2] ?? '' );
            elseif ( $type === 'number' )  $out[ $k ] = (string) min( 14, absint( $v ) );
            elseif ( $type === 'url' )     $out[ $k ] = esc_url_raw( $v );
            elseif ( $type === 'color' )   $out[ $k ] = sanitize_hex_color( $v ) ?: '';
            else                           $out[ $k ] = sanitize_text_field( $v );
        }
        return $out;
    }
}

/* ============================================================
   Widget: Posts Recentes (customizado)
   ============================================================ */
class CDS_Recent_Posts_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct( 'cds_recent_posts', __( 'CDS — Posts Recentes', 'cidadedosims' ), [
            'description' => __( 'Lista posts recentes com thumbnail.', 'cidadedosims' ),
        ] );
    }

    public function widget( $args, $instance ): void {
        $title      = $instance['title'] ?? __( 'Mais Notícias', 'cidadedosims' );
        $limit      = max( 1, min( 12, absint( $instance['limit'] ?? 5 ) ) );
        $cat        = absint( $instance['cat'] ?? 0 );
        $layout     = in_array( $instance['layout'] ?? 'list', [ 'list', 'cards', 'grid' ], true ) ? (string) $instance['layout'] : 'list';
        $show_thumb = ( $instance['show_thumb'] ?? '1' ) === '1';
        $show_date  = ( $instance['show_date'] ?? '1' ) === '1';
        $show_cat   = ( $instance['show_cat'] ?? '0' ) === '1';
        $cache_key  = 'cds_widget_recent_' . $limit . '_' . $cat;
        $post_ids   = get_transient( $cache_key );

        if ( $post_ids === false ) {
            $q = new WP_Query( [
                'posts_per_page' => $limit,
                'post_status'    => 'publish',
                'cat'            => $cat ?: null,
                'no_found_rows'  => true,
                'fields'         => 'ids',
            ] );
            $post_ids = $q->posts;
            set_transient( $cache_key, $post_ids, 5 * MINUTE_IN_SECONDS );
        }

        $query = new WP_Query( [
            'post__in'       => $post_ids ?: [0],
            'posts_per_page' => $limit,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
            'orderby'        => 'post__in',
        ] );

        echo $args['before_widget'];
        $ico = ( strpos( (string) $args['before_title'], 'cds-widget-ico' ) === false && function_exists( 'cds_widget_title_icon' ) ) ? cds_widget_title_icon( 'recent' ) : '';
        echo $args['before_title'] . $ico . '<span class="cds-widget-title-txt">' . esc_html( $title ) . '</span>' . $args['after_title'];

        echo '<div class="cds-mini-posts cds-mp-layout-' . esc_attr( $layout ) . '">';
        while ( $query->have_posts() ) {
            $query->the_post();
            $cats = $show_cat ? get_the_category() : [];
            ?>
            <div class="cds-mini-post<?php echo $show_thumb ? '' : ' no-thumb'; ?>">
                <?php if ( $show_thumb ) : ?>
                <div class="cds-mini-post-thumb">
                    <?php if ( has_post_thumbnail() ) : ?>
                        <a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'cds-mini' ); ?></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="cds-mini-post-info">
                    <?php if ( ! empty( $cats ) ) : ?>
                        <em class="cds-mini-post-cat"><?php echo esc_html( $cats[0]->name ); ?></em>
                    <?php endif; ?>
                    <strong><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></strong>
                    <?php if ( $show_date ) : ?>
                        <span><?php echo esc_html( get_the_date() ); ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        }
        echo '</div>';
        wp_reset_postdata();
        echo $args['after_widget'];
    }

    public function form( $instance ): void {
        $title      = (string) ( $instance['title'] ?? __( 'Mais Notícias', 'cidadedosims' ) );
        $limit      = absint( $instance['limit'] ?? 5 );
        $cat        = absint( $instance['cat'] ?? 0 );
        $layout     = (string) ( $instance['layout'] ?? 'list' );
        $show_thumb = (string) ( $instance['show_thumb'] ?? '1' );
        $show_date  = (string) ( $instance['show_date'] ?? '1' );
        $show_cat   = (string) ( $instance['show_cat'] ?? '0' );
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Título:', 'cidadedosims' ); ?></label>
            <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
        </p>
        <p style="display:flex;gap:8px">
            <label style="flex:1"><?php esc_html_e( 'Nº de posts:', 'cidadedosims' ); ?>
                <input type="number" min="1" max="12" class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" value="<?php echo esc_attr( (string) $limit ); ?>">
            </label>
            <label style="flex:1.4"><?php esc_html_e( 'Estilo visual:', 'cidadedosims' ); ?>
                <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'layout' ) ); ?>">
                    <option value="list" <?php selected( $layout, 'list' ); ?>>Lista compacta</option>
                    <option value="cards" <?php selected( $layout, 'cards' ); ?>>Cartões destacados</option>
                    <option value="grid" <?php selected( $layout, 'grid' ); ?>>Grade 2 colunas</option>
                </select>
            </label>
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'cat' ) ); ?>"><?php esc_html_e( 'Filtrar categoria:', 'cidadedosims' ); ?></label>
            <?php
            wp_dropdown_categories( [
                'show_option_all' => __( 'Todas as categorias', 'cidadedosims' ),
                'name'            => $this->get_field_name( 'cat' ),
                'id'              => $this->get_field_id( 'cat' ),
                'selected'        => $cat,
                'class'           => 'widefat',
                'hide_empty'      => false,
            ] );
            ?>
        </p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_thumb' ) ); ?>" value="1" <?php checked( $show_thumb, '1' ); ?>> <?php esc_html_e( 'Mostrar miniatura (foto)', 'cidadedosims' ); ?></label></p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_date' ) ); ?>" value="1" <?php checked( $show_date, '1' ); ?>> <?php esc_html_e( 'Mostrar data de publicação', 'cidadedosims' ); ?></label></p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_cat' ) ); ?>" value="1" <?php checked( $show_cat, '1' ); ?>> <?php esc_html_e( 'Mostrar categoria acima do título', 'cidadedosims' ); ?></label></p>
        <?php
    }

    public function update( $new, $old ): array {
        return [
            'title'      => sanitize_text_field( $new['title'] ?? '' ),
            'limit'      => max( 1, min( 12, absint( $new['limit'] ?? 5 ) ) ),
            'cat'        => absint( $new['cat'] ?? 0 ),
            'layout'     => in_array( $new['layout'] ?? 'list', [ 'list', 'cards', 'grid' ], true ) ? (string) $new['layout'] : 'list',
            'show_thumb' => ! empty( $new['show_thumb'] ) ? '1' : '0',
            'show_date'  => ! empty( $new['show_date'] ) ? '1' : '0',
            'show_cat'   => ! empty( $new['show_cat'] ) ? '1' : '0',
        ];
    }
}

/* ============================================================
   Widget: Notícias Mais Acessadas (últimos meses)
   ============================================================ */
class CDS_Popular_Posts_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct( 'cds_popular_posts', __( 'CDS — Notícias Mais Acessadas', 'cidadedosims' ), [
            'description' => __( 'Posts mais acessados em um período recente (por contagem de visualizações).', 'cidadedosims' ),
        ] );
    }

    public function widget( $args, $instance ): void {
        $title      = $instance['title']  ?? __( 'Notícias Mais Acessadas', 'cidadedosims' );
        $limit      = max( 1, min( 12, absint( $instance['limit']  ?? 5 ) ) );
        $months     = max( 1, min( 24, absint( $instance['months'] ?? 4 ) ?: 4 ) );
        $cat        = absint( $instance['cat'] ?? 0 );
        $layout     = in_array( $instance['layout'] ?? 'list', [ 'list', 'cards', 'grid' ], true ) ? (string) $instance['layout'] : 'list';
        $show_thumb = ( $instance['show_thumb'] ?? '1' ) === '1';
        $show_rank  = ( $instance['show_rank'] ?? '1' ) === '1';
        $show_views = ( $instance['show_views'] ?? '1' ) === '1';

        $cache_key = 'cds_widget_popular_' . $limit . '_' . $months . '_' . $cat;
        $post_ids  = get_transient( $cache_key );

        if ( $post_ids === false ) {
            $q = new WP_Query( [
                'posts_per_page'      => $limit,
                'post_status'         => 'publish',
                'cat'                 => $cat ?: null,
                'ignore_sticky_posts' => true,
                'no_found_rows'       => true,
                'fields'              => 'ids',
                'date_query'          => [ [ 'after' => $months . ' months ago' ] ],
                'meta_key'            => 'cds_views',
                'orderby'             => 'meta_value_num',
                'order'               => 'DESC',
            ] );
            $post_ids = $q->posts;

            if ( empty( $post_ids ) ) {
                $q = new WP_Query( [
                    'posts_per_page' => $limit,
                    'post_status'    => 'publish',
                    'cat'            => $cat ?: null,
                    'no_found_rows'  => true,
                    'fields'         => 'ids',
                    'date_query'     => [ [ 'after' => $months . ' months ago' ] ],
                ] );
                $post_ids = $q->posts;
            }
            set_transient( $cache_key, $post_ids, 30 * MINUTE_IN_SECONDS );
        }

        $query = new WP_Query( [
            'post__in'       => $post_ids ?: [ 0 ],
            'posts_per_page' => $limit,
            'post_status'    => 'publish',
            'no_found_rows'  => true,
            'orderby'        => 'post__in',
        ] );

        echo $args['before_widget'];
        $ico = ( strpos( (string) $args['before_title'], 'cds-widget-ico' ) === false && function_exists( 'cds_widget_title_icon' ) ) ? cds_widget_title_icon( 'popular' ) : '';
        echo $args['before_title'] . $ico . '<span class="cds-widget-title-txt">' . esc_html( $title ) . '</span>' . $args['after_title'];

        $rank = 0;
        echo '<div class="cds-mini-posts cds-mp-layout-' . esc_attr( $layout ) . '">';
        while ( $query->have_posts() ) {
            $query->the_post();
            $rank++;
            $views = (int) get_post_meta( get_the_ID(), 'cds_views', true );
            ?>
            <div class="cds-mini-post cds-popular-post<?php echo $show_thumb ? '' : ' no-thumb'; ?>">
                <?php if ( $show_rank ) : ?>
                    <span class="cds-mp-rank<?php echo $rank <= 3 ? ' is-top' : ''; ?>" aria-hidden="true">#<?php echo (int) $rank; ?></span>
                <?php endif; ?>
                <?php if ( $show_thumb ) : ?>
                <div class="cds-mini-post-thumb">
                    <?php if ( has_post_thumbnail() ) : ?>
                        <a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'cds-mini' ); ?></a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="cds-mini-post-info">
                    <strong><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></strong>
                    <?php if ( $show_views ) : ?>
                    <span>
                        <?php if ( $views > 0 ) : ?>
                            <?php echo esc_html( number_format_i18n( $views ) ); ?> <?php esc_html_e( 'acessos', 'cidadedosims' ); ?>
                        <?php else : ?>
                            <?php echo esc_html( get_the_date() ); ?>
                        <?php endif; ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php
        }
        echo '</div>';
        wp_reset_postdata();
        echo $args['after_widget'];
    }

    public function form( $instance ): void {
        $title      = (string) ( $instance['title'] ?? __( 'Notícias Mais Acessadas', 'cidadedosims' ) );
        $limit      = absint( $instance['limit'] ?? 5 );
        $months     = absint( $instance['months'] ?? 4 ) ?: 4;
        $cat        = absint( $instance['cat'] ?? 0 );
        $layout     = (string) ( $instance['layout'] ?? 'list' );
        $show_thumb = (string) ( $instance['show_thumb'] ?? '1' );
        $show_rank  = (string) ( $instance['show_rank'] ?? '1' );
        $show_views = (string) ( $instance['show_views'] ?? '1' );
        ?>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Título:', 'cidadedosims' ); ?></label>
            <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" value="<?php echo esc_attr( $title ); ?>">
        </p>
        <p style="display:flex;gap:8px">
            <label style="flex:1"><?php esc_html_e( 'Nº de posts:', 'cidadedosims' ); ?>
                <input type="number" min="1" max="12" class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'limit' ) ); ?>" value="<?php echo esc_attr( (string) $limit ); ?>">
            </label>
            <label style="flex:1"><?php esc_html_e( 'Período (meses):', 'cidadedosims' ); ?>
                <input type="number" min="1" max="24" class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'months' ) ); ?>" value="<?php echo esc_attr( (string) $months ); ?>">
            </label>
        </p>
        <p>
            <label><?php esc_html_e( 'Estilo visual:', 'cidadedosims' ); ?></label>
            <select class="widefat" name="<?php echo esc_attr( $this->get_field_name( 'layout' ) ); ?>">
                <option value="list" <?php selected( $layout, 'list' ); ?>>Lista compacta</option>
                <option value="cards" <?php selected( $layout, 'cards' ); ?>>Cartões destacados</option>
                <option value="grid" <?php selected( $layout, 'grid' ); ?>>Grade 2 colunas</option>
            </select>
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'cat' ) ); ?>"><?php esc_html_e( 'Filtrar categoria:', 'cidadedosims' ); ?></label>
            <?php
            wp_dropdown_categories( [
                'show_option_all' => __( 'Todas as categorias', 'cidadedosims' ),
                'name'            => $this->get_field_name( 'cat' ),
                'id'              => $this->get_field_id( 'cat' ),
                'selected'        => $cat,
                'class'           => 'widefat',
                'hide_empty'      => false,
            ] );
            ?>
        </p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_thumb' ) ); ?>" value="1" <?php checked( $show_thumb, '1' ); ?>> <?php esc_html_e( 'Mostrar miniatura (foto)', 'cidadedosims' ); ?></label></p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_rank' ) ); ?>" value="1" <?php checked( $show_rank, '1' ); ?>> <?php esc_html_e( 'Mostrar selo de posição (#1, #2, #3)', 'cidadedosims' ); ?></label></p>
        <p><label><input type="checkbox" name="<?php echo esc_attr( $this->get_field_name( 'show_views' ) ); ?>" value="1" <?php checked( $show_views, '1' ); ?>> <?php esc_html_e( 'Mostrar acessos / data', 'cidadedosims' ); ?></label></p>
        <?php
    }

    public function update( $new, $old ): array {
        return [
            'title'      => sanitize_text_field( $new['title'] ?? '' ),
            'limit'      => max( 1, min( 12, absint( $new['limit'] ?? 5 ) ) ),
            'months'     => max( 1, min( 24, absint( $new['months'] ?? 4 ) ?: 4 ) ),
            'cat'        => absint( $new['cat'] ?? 0 ),
            'layout'     => in_array( $new['layout'] ?? 'list', [ 'list', 'cards', 'grid' ], true ) ? (string) $new['layout'] : 'list',
            'show_thumb' => ! empty( $new['show_thumb'] ) ? '1' : '0',
            'show_rank'  => ! empty( $new['show_rank'] ) ? '1' : '0',
            'show_views' => ! empty( $new['show_views'] ) ? '1' : '0',
        ];
    }
}

/* ============================================================
   Invalidar caches de widgets
   ============================================================ */
add_action( 'save_post', function () {
    global $wpdb;
    foreach ( [ '_transient_cds_widget_', '_transient_timeout_cds_widget_' ] as $prefix ) {
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like( $prefix ) . '%'
        ) );
    }
} );

/* ============================================================
   Registrar Widgets
   ============================================================ */
add_action( 'widgets_init', function () {
    register_widget( 'CDS_Discord_Widget' );
    unregister_widget( 'CDS_Schedule_Widget' );
    register_widget( 'CDS_Recent_Posts_Widget' );
    register_widget( 'CDS_Popular_Posts_Widget' );
} );


/**
 * [cds_discord] — o mesmo card do widget "CDS — Servidor Discord" em qualquer página/Elementor.
 * Atributos: server, invite, description, btn_text, accent, splash, title, logo,
 * layout (card | wide | compact), counts, avatars, effects (1/0).
 */
add_shortcode( 'cds_discord', static function ( $atts ): string {
    $a = shortcode_atts( [ 'server' => '707249726281482280', 'invite' => '', 'description' => 'Comunidade Oficial Discord', 'btn_text' => 'Juntar-se ao Servidor', 'accent' => '#5865F2', 'splash' => null,
        'title' => '', 'logo' => '', 'layout' => 'card', 'btn_effect' => 'shine', 'btn_style' => 'solid', 'counts' => '1', 'voice' => '1', 'avatars' => '1', 'effects' => '1' ], (array) $atts, 'cds_discord' );
    $yes  = static fn( $v ) => in_array( strtolower( (string) $v ), [ '1', 'sim', 'yes', 'true', 'on' ], true ) ? '1' : '0';
    $inst = [ 'server_id' => $a['server'], 'invite_code' => $a['invite'], 'description' => $a['description'], 'btn_text' => $a['btn_text'], 'accent' => $a['accent'],
        'title' => $a['title'], 'logo' => $a['logo'], 'layout' => $a['layout'], 'btn_effect' => $a['btn_effect'], 'btn_style' => $a['btn_style'], 'show_counts' => $yes( $a['counts'] ), 'show_voice' => $yes( $a['voice'] ), 'show_avatars' => $yes( $a['avatars'] ), 'effects' => $yes( $a['effects'] ) ];
    if ( $a['splash'] !== null ) $inst['splash'] = $a['splash'];
    ob_start();
    the_widget( 'CDS_Discord_Widget', $inst, [ 'before_widget' => '<div class="cds-dw-shortcode">', 'after_widget' => '</div>' ] );
    return (string) ob_get_clean();
} );
