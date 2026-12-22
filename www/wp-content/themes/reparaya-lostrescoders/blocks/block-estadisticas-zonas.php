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

if ( $hay_error && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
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
        <p class="reparaya-estadisticas__aviso" role="status">Las estadísticas no están disponibles en este momento. Inténtalo de nuevo más tarde.</p>
    <?php else : ?>
        <div class="reparaya-estadisticas__contenedor">
            <table class="reparaya-estadisticas__tabla">
                <caption>Zonas ordenadas de mayor a menor número de servicios</caption>
                <thead>
                    <tr>
                        <th scope="col">Zona</th>
                        <th scope="col">Número de servicios</th>
                        <th scope="col">Porcentaje del total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $estadisticas['zonas'] as $zona ) :  ?>
                        <?php $destacada = $estadisticas['maximo'] > 0 && $zona['servicios'] === $estadisticas['maximo']; ?>
                        <?php $decimales = floor( $zona['porcentaje'] ) === $zona['porcentaje'] ? 0 : 2; ?>
                        <tr<?php echo $destacada ? ' class="es-destacada"' : ''; ?>>
                            <th scope="row">
                                <?php echo esc_html( $zona['zona'] ); ?>
                                <?php if ( $destacada ) : ?>
                                    <span class="reparaya-badge">Mayor actividad</span>
                                <?php endif ?>
                            </th>
                            <td><?php echo esc_html( number_format_i18n( $zona['servicios'] ) ); ?></td>
                            <td><?php echo esc_html( number_format_i18n( $zona['porcentaje'], $decimales ) ); ?> %</td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <?php if( $mostrar_total ) : ?>
            <p class="reparaya-estadisticas__total"><strong>Total de servicios:</strong> <?php echo esc_html( number_format_i18n( $estadisticas['total'] ) ); ?></p>
        <?php endif; ?>
    <?php endif; ?>
</section>
