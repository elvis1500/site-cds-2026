<?php
/**
 * Testa o texto preparado para síntese de voz. Execute na raiz do tema
 * com php tests/leitura-pt-br.php em um processo sem WordPress.
 * SPDX-License-Identifier: GPL-2.0-or-later
 */
declare(strict_types=1);

if ( PHP_SAPI !== 'cli' || defined( 'ABSPATH' ) ) {
    exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

// Apenas os hooks que o módulo registra ao carregar, sem acesso a serviços externos.
function add_filter( ...$args ): void {}
function add_action( ...$args ): void {}
function register_activation_hook( ...$args ): void {}
function is_admin(): bool { return false; }

require dirname( __DIR__ ) . '/inc/cds-ouvir-noticia.php';

$cases = json_decode( file_get_contents( __DIR__ . '/pt-BR.json' ), true, 512, JSON_THROW_ON_ERROR );
if ( ! is_array( $cases ) || ! $cases ) {
    throw new RuntimeException( 'Não há casos de teste.' );
}

$failed = 0;
foreach ( $cases as $i => [ $input, $expected ] ) {
    $actual = CDSOV::prepare_spoken_text( $input );
    if ( $actual !== $expected ) {
        ++$failed;
        fprintf( STDERR, "Caso %d falhou. Esperado «%s». Obtido «%s».\n", $i + 1, $expected, $actual );
    }
}
printf( "PHP %s | %d de %d casos passaram.\n", PHP_VERSION, count( $cases ) - $failed, count( $cases ) );
exit( $failed ? 1 : 0 );
