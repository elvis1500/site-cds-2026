<?php
/** Controles de imagem destacada e navegação, v3.4. */
defined( 'ABSPATH' ) || exit;
function cds34_featured_choices() {
    return [
        'overlay' => 'Imagem de fundo com título sobreposto (original)',
        'above' => 'Imagem acima do título',
        'below' => 'Imagem abaixo do título',
        'left' => 'Imagem à esquerda do título',
        'right' => 'Imagem à direita do título',
        'hidden' => 'Não mostrar imagem no topo do artigo',
    ];
}
add_action( 'customize_register', function( $customizer ) {
    $customizer->add_section( 'cds34_article_image', [
        'title' => 'Imagem destacada e cabeçalho do post',
        'description' => 'Escolha a posição padrão da imagem. Cada post também pode sobrescrever esse padrão no editor.',
        'priority' => 37,
    ] );
    $choices = cds34_featured_choices();
    $customizer->add_setting( 'cds34_featured_layout', [
        'default' => 'overlay',
        'sanitize_callback' => static function( $value ) use ( $choices ) { return isset( $choices[ $value ] ) ? $value : 'overlay'; },
    ] );
    $customizer->add_control( 'cds34_featured_layout', [
        'label' => 'Posição padrão da imagem no artigo', 'type' => 'select', 'choices' => $choices, 'section' => 'cds34_article_image',
    ] );
    $customizer->add_setting( 'cds34_image_fit', [
        'default' => 'cover',
        'sanitize_callback' => static function( $v ) { return in_array( $v, [ 'cover', 'contain' ], true ) ? $v : 'cover'; },
    ] );
    $customizer->add_control( 'cds34_image_fit', [
        'label' => 'Enquadramento da imagem', 'type' => 'select',
        'choices' => [ 'cover' => 'Preencher (corta se necessário)', 'contain' => 'Mostrar imagem inteira' ],
        'section' => 'cds34_article_image',
    ] );
} );
add_action( 'add_meta_boxes_post', function() {
    add_meta_box( 'cds34_featured_position', 'Posição da imagem destacada', 'cds34_image_meta_box', 'post', 'side', 'default' );
} );
function cds34_image_meta_box( $post ) {
    wp_nonce_field( 'cds34_save_featured_layout', 'cds34_featured_nonce' );
    $value = get_post_meta( $post->ID, '_cds34_featured_layout', true );
    echo '<p><label for="cds34_featured_layout">Layout do topo deste post</label></p>';
    echo '<select style="width:100%" name="cds34_featured_layout" id="cds34_featured_layout">';
    echo '<option value="">Usar padrão do tema</option>';
    foreach ( cds34_featured_choices() as $key => $label ) {
        echo '<option value="' . esc_attr( $key ) . '" ' . selected( $value, $key, false ) . '>' . esc_html( $label ) . '</option>';
    }
    echo '</select><p class="description">A imagem destacada deve estar definida no painel do post.</p>';
}
add_action( 'save_post_post', function( $post_id ) {
    if ( ! isset( $_POST['cds34_featured_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cds34_featured_nonce'] ) ), 'cds34_save_featured_layout' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) return;
    $value = isset( $_POST['cds34_featured_layout'] ) ? sanitize_key( wp_unslash( $_POST['cds34_featured_layout'] ) ) : '';
    if ( $value === '' ) { delete_post_meta( $post_id, '_cds34_featured_layout' ); return; }
    if ( isset( cds34_featured_choices()[ $value ] ) ) update_post_meta( $post_id, '_cds34_featured_layout', $value );
} );
add_action( 'wp_enqueue_scripts', function() {
    wp_enqueue_style( 'cds34-layout', get_template_directory_uri() . '/assets/css/layout-3-4.css', [ 'cds33-refinement' ], '3.4.0' );
}, 1001 );
