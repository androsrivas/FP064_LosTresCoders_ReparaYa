<?php
/**
 * Crea las páginas y entradas de ReparaYa en WordPress (#80, #81, #89).
 *
 * Simulación (no escribe nada): php crear-contenido.php /ruta/a/wordpress
 * Aplicar los cambios:          php crear-contenido.php /ruta/a/wordpress --aplicar
 *
 * Si una página o entrada ya existe con contenido, no la modifica.
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}

$ruta    = rtrim( $argv[1] ?? '', '/' );
$aplicar = in_array( '--aplicar', $argv, true );

if ( ! is_file( "$ruta/wp-load.php" ) ) {
	fwrite( STDERR, "Uso: php crear-contenido.php /ruta/a/wordpress [--aplicar]\n" );
	exit( 1 );
}

define( 'DISABLE_WP_CRON', true );
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require "$ruta/wp-load.php";

// tipo, slug, título, archivo, orden en el menú, fecha, extracto.
$contenidos = array(
	array( 'page', 'inicio', 'Inicio', 'inicio', 1, '', '' ),
	array( 'page', 'servicios', 'Servicios', 'servicios', 2, '', '' ),
	array( 'page', 'cobertura', 'Cobertura', 'cobertura', 3, '', '' ),
	array( 'page', 'noticias', 'Noticias', '', 4, '', '' ),
	array( 'page', 'contacto', 'Contacto', 'contacto', 5, '', '' ),
	array(
		'post', 'ampliamos-red-5-zonas-10-especialidades',
		'Ampliamos nuestra red a 5 zonas operativas y 10 especialidades técnicas',
		'noticia-zonas', 0, '2026-12-16 20:37:48',
		'Organizamos el servicio en cinco zonas y diez especialidades para asignar cada avería al técnico disponible más cercano.',
	),
	array(
		'post', 'app-movil-reparaya-2027',
		'Este 2027, lanzamos la aplicación móvil de ReparaYa para iOS y Android',
		'noticia-app', 0, '2026-12-16 20:42:03',
		'La nueva aplicación permitirá comunicar una avería con fotos, recibir avisos y hablar con el técnico asignado.',
	),
	array(
		'post', 'plan-mantenimiento-preventivo-vivienda-comunidad',
		'Cómo diseñar un plan de mantenimiento preventivo eficaz para tu vivienda o comunidad',
		'noticia-mantenimiento', 0, '2026-12-16 20:42:25',
		'Tres revisiones periódicas para evitar averías graves: fontanería, electricidad y climatización, y gas y cerramientos.',
	),
);

// Comprobaciones previas: sin el bloque o el patrón, Cobertura quedaría incompleta.
$errores = array();
if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'genesis-custom-blocks/estadisticas-zonas' ) ) {
	$errores[] = 'El bloque «Estadísticas por zona» no está registrado.';
}
if ( ! WP_Block_Patterns_Registry::get_instance()->is_registered( 'reparaya-lostrescoders/cta-urgencias' ) ) {
	$errores[] = 'El patrón CTA no está registrado (¿caché de patrones?).';
}
foreach ( $contenidos as $c ) {
	if ( $c[3] && ! is_readable( __DIR__ . "/corregido/$c[3].html" ) ) {
		$errores[] = "Falta corregido/$c[3].html";
	}
}
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID' ) );
if ( ! $admins ) {
	$errores[] = 'No hay ningún administrador.';
}
if ( $errores ) {
	fwrite( STDERR, "ERROR:\n- " . implode( "\n- ", $errores ) . "\n" );
	exit( 1 );
}

// Sin un usuario con permisos, WordPress eliminaría parte de los estilos del contenido.
wp_set_current_user( $admins[0]->ID );

echo $aplicar ? "APLICANDO en " : "SIMULACIÓN en ", home_url( '/' ), "\n\n";

$categoria = 0;
if ( $aplicar ) {
	$termino = term_exists( 'noticias', 'category' );
	if ( ! $termino ) {
		$termino = wp_insert_term( 'Noticias', 'category', array(
			'slug'        => 'noticias',
			'description' => 'Novedades de ReparaYa, ampliaciones del servicio y consejos de mantenimiento.',
		) );
	}
	if ( is_wp_error( $termino ) ) {
		fwrite( STDERR, $termino->get_error_message() . "\n" );
		exit( 1 );
	}
	$categoria = (int) $termino['term_id'];
}

$ids = array();
foreach ( $contenidos as list( $tipo, $slug, $titulo, $archivo, $orden, $fecha, $extracto ) ) {
	$html   = $archivo ? file_get_contents( __DIR__ . "/corregido/$archivo.html" ) : '';
	$html   = str_replace( '{{HOME}}', untrailingslashit( home_url() ), $html );
	$actual = get_page_by_path( $slug, OBJECT, $tipo );

	if ( $actual && '' !== trim( $actual->post_content ) ) {
		$ids[ $slug ] = $actual->ID;
		echo "= ya existe   $tipo $slug (id $actual->ID, $actual->post_status)\n";
		continue;
	}

	echo $actual ? '~ completar  ' : '+ crear      ', " $tipo $slug\n";
	if ( ! $aplicar ) {
		continue;
	}

	$datos = array(
		'ID'             => $actual ? $actual->ID : 0,
		'post_type'      => $tipo,
		'post_status'    => 'publish',
		'post_name'      => $slug,
		'post_title'     => $titulo,
		'post_content'   => $html,
		'post_excerpt'   => $extracto,
		'post_author'    => $admins[0]->ID,
		'menu_order'     => $orden,
		'comment_status' => 'closed',
	);
	if ( $fecha ) {
		$datos['post_date'] = $fecha;
	}
	if ( 'post' === $tipo ) {
		$datos['post_category'] = array( $categoria );
	}

	// wp_insert_post() espera los datos con barras de escape.
	$id = wp_insert_post( wp_slash( $datos ), true );
	if ( is_wp_error( $id ) ) {
		fwrite( STDERR, "ERROR en $slug: " . $id->get_error_message() . "\n" );
		exit( 1 );
	}
	$ids[ $slug ] = $id;
	echo "              id $id  ", get_permalink( $id ), "\n";
}

echo "\nLectura: portada = Inicio, página de entradas = Noticias\n";
if ( $aplicar ) {
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['inicio'] );
	update_option( 'page_for_posts', $ids['noticias'] );
	echo "Hecho.\n";
} else {
	echo "No se ha escrito nada. Añadir --aplicar para guardar los cambios.\n";
}
