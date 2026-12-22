<?php
/**
 * Importa las imágenes de las noticias y las asigna como imagen destacada (#81).
 *
 * Simulación (no escribe nada): php asignar-imagenes.php /ruta/a/wordpress
 * Aplicar los cambios:          php asignar-imagenes.php /ruta/a/wordpress --aplicar
 *
 * Si una entrada ya tiene imagen destacada, no la modifica.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

$ruta    = rtrim( $argv[1] ?? '', '/' );
$aplicar = in_array( '--aplicar', $argv, true );

if ( ! is_file( "$ruta/wp-load.php" ) ) {
	fwrite( STDERR, "Uso: php asignar-imagenes.php /ruta/a/wordpress [--aplicar]\n" );
	exit( 1 );
}

// alt: describir lo que se ve en la imagen. credito: autor, origen y licencia.
$imagenes = array(
	array(
		'slug'    => 'ampliamos-red-5-zonas-10-especialidades',
		'archivo' => 'noticia-zonas',
		'alt'     => 'Logo de ReparaYa en fondo amarillo',
		'credito' => 'Imagen generada con Gemini.',
	),
	array(
		'slug'    => 'app-movil-reparaya-2027',
		'archivo' => 'noticia-app',
		'alt'     => 'Mano sosteniendo un móvil con un mapa en pantalla, sobre una mesa de madera',
		'credito' => 'Foto: Pexels, n.º 17500375. Licencia Pexels.',
	),
	array(
		'slug'    => 'plan-mantenimiento-preventivo-vivienda-comunidad',
		'archivo' => 'noticia-mantenimiento',
		'alt'     => 'Profesional con un taladro reparando un equipo de climatización en una azotea',
		'credito' => 'Foto: Pexels, n.º 5463581. Licencia Pexels.',
	),
);

define( 'DISABLE_WP_CRON', true );
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require "$ruta/wp-load.php";
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$errores = array();
if ( ! extension_loaded( 'gd' ) && ! extension_loaded( 'imagick' ) ) {
	// No impide importar: WordPress guarda el original y omite las miniaturas.
	echo "AVISO: PHP no tiene GD ni Imagick; se usarán las imágenes originales, sin miniaturas.\n\n";
}
foreach ( $imagenes as $i => $img ) {
	$encontrados = array();
	foreach ( array( 'jpg', 'jpeg', 'png', 'webp' ) as $ext ) {
		$f = __DIR__ . "/imagenes/{$img['archivo']}.$ext";
		if ( is_readable( $f ) && wp_getimagesize( $f ) ) {
			$encontrados[] = $f;
		}
	}
	$entrada = get_page_by_path( $img['slug'], OBJECT, 'post' );
	if ( 1 !== count( $encontrados ) ) {
		$errores[] = "Debe haber una sola imagen válida imagenes/{$img['archivo']}.(jpg|jpeg|png|webp)";
	}
	if ( ! $entrada ) {
		$errores[] = "No existe la entrada {$img['slug']}";
	}
	if ( '' === trim( $img['alt'] ) ) {
		$errores[] = "Falta el texto alternativo de {$img['archivo']}";
	}
	$imagenes[ $i ]['ruta']    = $encontrados[0] ?? '';
	$imagenes[ $i ]['entrada'] = $entrada;
}
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID' ) );
if ( ! $admins ) {
	$errores[] = 'No hay ningún administrador.';
}
if ( $errores ) {
	fwrite( STDERR, "ERROR, no se ha escrito nada:\n- " . implode( "\n- ", $errores ) . "\n" );
	exit( 1 );
}
wp_set_current_user( $admins[0]->ID );

echo $aplicar ? "APLICANDO en " : "SIMULACIÓN en ", home_url( '/' ), "\n\n";

foreach ( $imagenes as $img ) {
	$id = $img['entrada']->ID;
	if ( has_post_thumbnail( $id ) ) {
		echo "= ya tiene imagen  {$img['slug']}\n";
		continue;
	}
	list( $ancho, $alto ) = wp_getimagesize( $img['ruta'] );
	echo '+ asignar          ', basename( $img['ruta'] ), " ({$ancho}x{$alto}) -> {$img['slug']}\n";
	if ( ! $aplicar ) {
		continue;
	}

	// media_handle_sideload() mueve el archivo: se le pasa una copia.
	$copia = wp_tempnam( basename( $img['ruta'] ) );
	copy( $img['ruta'], $copia );
	$adjunto = media_handle_sideload(
		array( 'name' => basename( $img['ruta'] ), 'tmp_name' => $copia ),
		$id,
		null,
		array( 'post_excerpt' => $img['credito'] )
	);
	if ( is_wp_error( $adjunto ) ) {
		if ( is_file( $copia ) ) {
			unlink( $copia );
		}
		fwrite( STDERR, 'ERROR: ' . $adjunto->get_error_message() . "\n" );
		exit( 1 );
	}
	update_post_meta( $adjunto, '_wp_attachment_image_alt', wp_slash( $img['alt'] ) );
	set_post_thumbnail( $id, $adjunto );
	echo "                   ", wp_get_attachment_url( $adjunto ), "\n";
}

echo $aplicar ? "\nHecho.\n" : "\nNo se ha escrito nada. Añadir --aplicar para guardar los cambios.\n";
