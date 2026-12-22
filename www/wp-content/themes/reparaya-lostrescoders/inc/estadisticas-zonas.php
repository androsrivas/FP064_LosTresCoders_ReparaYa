<?php
/**
 * Estadísticas por zona: consumo del endpoint del Producto 3 (#86).
 * 
 * Aquí se pide y se valida la respuesta; la plantilla del bloque solo pinta el resultado.
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL del endpoint en este entorno.
 * Se define en wp-config.php (REPARAYA_API_URL), que no se versiona.
 * 
 * @return string
 */
function reparaya_estadisticas_url() {
    $por_defecto = 'http://localhost/producto3/api/servicios/zonas';

    if (defined( 'REPARAYA_API_URL' ) && filter_var(
        REPARAYA_API_URL, FILTER_VALIDATE_URL ) ) {
            return REPARAYA_API_URL;
        }

        return $por_defecto;
}

/**
 * Pide las estadísticas al endpoint y valida la respuesta paso a paso.
 * 
 * @return array|WP_Error Array con 'zonas', 'total' y maximo, o WP_Error con un código propio por cada fallo.
 */
function reparaya_get_estadisticas_zonas() {
    $respuesta = wp_remote_get(
        reparaya_estadisticas_url(),
        array(
            'timeout' => 5,
            'headers' => array( 'Accept' => 'application/json' ),
        )
    );

    // 1. Error de conexión: host inexistente, conexión rechazada o timeout.
    if ( is_wp_error( $respuesta ) ) {
        return new WP_Error( 'reparaya_conexion', $respuesta->get_error_message() );
    }

    // 2. El servidor responde, pero no con un 200
    $codigo = wp_remote_retrieve_response_code( $respuesta );
    if (200 !== $codigo) {
        return new WP_Error( 'reparaya_http', 'Código HTTP ' . $codigo );
    }

    // 3. El cuerpo tiene que ser JSON válido.
    $json = json_decode( wp_remote_retrieve_body( $respuesta ), true );
    if ( JSON_ERROR_NONE !== json_last_error() ) {
        return new WP_Error( 'reparaya_json', json_last_error_msg() );
    }

    // 4. Estructura: 'data' tiene que existir y ser un array.
    if ( ! is_array( $json ) || ! isset( $json['data'] ) || ! is_array( $json['data'] ) ) {
        return new WP_Error( 'reparaya_formato', 'Falta data o no es un array' );
    }

    // 5. Validacion de cada zona: los elementos incorrectos se descartan.
    $zonas = array();
    foreach ( $json['data'] as $item ) {
        if ( ! is_array( $item ) ) {
            continue;
        }

        if ( ! isset( $item['zona'], $item['servicios_realizados'], $item['porcentaje_total'] ) ) {
            continue;
        } 
        
        if ( ! is_string( $item['zona'] ) ) {
            continue;
        }
        $zona = trim( $item['zona'] );
        if ( $zona === '') {
            continue;
        }

        if ( ! is_int( $item['servicios_realizados'] ) || $item['servicios_realizados'] < 0 ){
            continue;
        } 
        
        if ( ! is_numeric( $item['porcentaje_total'] ) ) {
            continue;
        } 
        $porcentaje = (float) $item['porcentaje_total'];
        if ( $porcentaje < 0 || $porcentaje > 100 ) {
            continue;
        }

        $zonas[] = array(
            'zona' => $zona,
            'servicios' => $item['servicios_realizados'],
            'porcentaje' => $porcentaje,
        );
    }

    if ( empty( $zonas ) ) {
        return new WP_Error( 'reparaya_sin_datos', 'Ninguna zona válida' );
    }

    // Orden propio: no dependemos del orden en que responda la API.
    $zonas = reparaya_ordenar_zonas( $zonas );

    // Mayor actividad: se calcula aparte para que no dependa del orden.
    $maximo = max( array_column( $zonas, 'servicios' ) );

    // 6. Total: el del endpoint si coinciden con la suma; si no, la suma calculada.
    $suma = array_sum( array_column( $zonas, 'servicios' ) );
    $total = isset( $json['total_servicios_realizados'] )
        ? filter_var( $json['total_servicios_realizados'], FILTER_VALIDATE_INT)
        : false;
    
        return array(
            'zonas' => $zonas,
            'total' => ( $total === $suma ) ? $total : $suma,
            'maximo' => $maximo,
        );
}

/**
 * Ordenar las zonas de mayor a menor número de servicios.
 * En caso de empate, por nombre de zona (A-Z).
 * 
 * @param array $zonas Zonas ya validadas.
 * @return array Zonas ordenadas.
 */
function reparaya_ordenar_zonas( $zonas ) {
    usort( $zonas, function ( $a, $b ) {
        // $b antes que $a = descendente.
        $orden = $b['servicios'] <=> $a['servicios'];

        return 0 !== $orden ? $orden : strcmp( $a['zona'], $b['zona'] );
    } );

    return $zonas;
}
