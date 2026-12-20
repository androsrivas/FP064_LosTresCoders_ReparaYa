<?php
/**
 * Bloque GCB «Estadísticas por zona».
 * Solo pinta: la petición y la validación están en /inc/estadisticas-zonas.php
 */

defined( 'ABSPATH' ) || exit;

$titulo = block_field( 'titulo', false );
$mostrar_total = (bool) block_field( 'mostrar_total', false );
$estadisticas = reparaya_get_estadisticas_zonas();
$hay_error = is_wp_error( $estadisticas );

if ( $hay_error ) {
    // El detalle técnico va al log, nunca al visitante.
    error_log( sprintf(
        '[ReparaYa] Estadísticas por zona: %s - %s',
        $estadisticas->get_error_code(),
        $estadisticas->get_error_message()
    ) );
}
?>
<section class="reparaya-estadisticas">
    <?php if ( $titulo ) : ?>
        <h2><?php echo esc_html( $titulo ); ?></h2>
    <?php endif; ?>

    <?php if ( $hay_error ) : ?>
        <p>Las estadísticas no están disponibles en este momento. Inténtalo de nuevo más tarde.</p>
    <?php else : ?>
        <ul>
            <?php foreach ( $estadisticas['zonas'] as $zona) : ?>
                <li>
                    <strong><?php echo esc_html( $zona['zona'] ); ?>:</strong>
                    <?php echo esc_html( sprintf(
                        /* translators: 1: número de servicios, 2: porcentaje del total */
                        _n( '%1$s servicio (%2$s %%)', '%1$s servicios (%2$s %%)', $zona['servicios'], 'reparaya-lostrescoders'),
                        number_format_i18n( $zona['servicios'] ),
                        number_format_i18n( $zona['porcentaje'], 1 )
                    ) );
                    ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if( $mostrar_total ) : ?>
            <p><strong>Total:</strong> <?php echo esc_html( number_format_i18n( $estadisticas['total'] ) ); ?></p>
        <?php endif; ?>
    <?php endif; ?>
</section>