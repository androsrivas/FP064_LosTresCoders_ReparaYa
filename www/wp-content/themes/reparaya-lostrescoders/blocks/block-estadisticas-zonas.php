<?php
/**
 * Bloque GCB «Estadísticas por zona»: plantilla provisional (#85).
 * Los datos reales del endpoint se añaden en #86
 */

defined( 'ABSPATH' ) || exit;

$titulo = block_field( 'titulo', false );
$mostrar_total = (bool) block_field( 'mostrar_total', false );
?>
<section class="reparaya-estadisticas">
    <?php if ( $titulo ) : ?>
        <h2><?php echo esc_html( $titulo ); ?></h2>
    <?php endif; ?>

    <p>Datos de ejemplo: aquí aparecerán los servicios realizados por zona.</p>

    <?php if( $mostrar_total ) : ?>
        <p><strong>Total:</strong> -</p>
    <?php endif; ?>
</section>