<?php
/**
 * Template de comentários — exibido só quando ativados no Customizer.
 *
 * @package CidadeDosims
 */

defined( 'ABSPATH' ) || exit;

// Não exibe nada se a senha do post não foi inserida.
if ( post_password_required() ) {
    return;
}
?>

<section id="comments" class="cds-comments" aria-label="<?php esc_attr_e( 'Comentários', 'cidadedosims' ); ?>">

    <?php if ( have_comments() ) : ?>
        <h2 class="cds-comments-title cds-section-title">
            <?php echo cds_icon( 'forum', '', [ 'size' => 20 ] ); ?>
            <?php
            $cds_count = get_comments_number();
            printf(
                esc_html( _n( '%s comentário', '%s comentários', $cds_count, 'cidadedosims' ) ),
                number_format_i18n( $cds_count )
            );
            ?>
        </h2>

        <ol class="cds-comment-list">
            <?php
            wp_list_comments( [
                'style'       => 'ol',
                'short_ping'  => true,
                'avatar_size' => 48,
            ] );
            ?>
        </ol>

        <?php
        // Navegação de comentários (quando paginados).
        the_comments_navigation( [
            'prev_text' => '&larr; ' . __( 'Anteriores', 'cidadedosims' ),
            'next_text' => __( 'Próximos', 'cidadedosims' ) . ' &rarr;',
        ] );
        ?>

    <?php endif; ?>

    <?php if ( ! comments_open() && get_comments_number() ) : ?>
        <p class="cds-comments-closed"><?php esc_html_e( 'Os comentários estão encerrados.', 'cidadedosims' ); ?></p>
    <?php endif; ?>

    <?php
    // Formulário de comentário.
    comment_form( [
        'class_container' => 'cds-comment-form',
        'title_reply'     => __( 'Deixe um comentário', 'cidadedosims' ),
        'title_reply_before' => '<h3 id="reply-title" class="cds-comment-form-title cds-section-title">',
        'title_reply_after'  => '</h3>',
        'class_submit'    => 'cds-btn cds-comment-submit',
    ] );
    ?>

</section>
