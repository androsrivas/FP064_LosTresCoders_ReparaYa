# Producto 4 · Web institucional en WordPress

Web corporativa de **ReparaYa**: presenta la empresa, sus servicios y sus zonas de cobertura, y muestra en directo los servicios realizados que registra la aplicación del Producto 3.

- **Tecnología:** WordPress con un tema de bloques propio (Full Site Editing) y un bloque dinámico hecho con Genesis Custom Blocks.
- **Base de datos:** la misma que los Productos 2 y 3. WordPress solo usa las tablas `wp_*`.
- **URL local:** `http://localhost:<WEB_PORT>/`
- **URL en AWS:** <https://fp064.techlab.uoc.edu/~uocx1/>

> Para levantar el entorno Docker e instalar WordPress, consulta el [README principal](../README.md). Este documento solo describe el Producto 4.

## Contenido

1. [Versiones](#versiones)
2. [Estructura](#estructura)
3. [Endpoint REST](#endpoint-rest)
4. [Instalación](#instalación)
5. [Tema](#tema)
6. [Bloque «Estadísticas por zona»](#bloque-estadísticas-por-zona)
7. [Contenido de la web](#contenido-de-la-web)
8. [Despliegue en AWS](#despliegue-en-aws)
9. [Imágenes y licencias](#imágenes-y-licencias)

---

## Versiones

| Componente                       | Local (Docker) | AWS          |
|----------------------------------|----------------|--------------|
| WordPress                        | 7.1.3          | 7.1.3        |
| PHP                              | 8.3.36         | 8.3.6        |
| MySQL                            | 8.0.46         | 8.0.46       |
| Genesis Custom Blocks            | 1.7.4          | 1.7.4        |
| Tema `reparaya-lostrescoders`    | 1.1.0          | 1.1.0        |

Create Block Theme 2.10.2 se usó solo para crear y exportar el tema: no hace falta para que la web funcione.

## Estructura

```
producto4/
├── README.md
└── contenido/
    ├── crear-contenido.php      # Crea las páginas y las entradas
    ├── asignar-imagenes.php     # Importa las imágenes destacadas
    ├── corregido/               # Contenido de cada página y entrada (HTML de bloques)
    └── imagenes/                # Imágenes de las noticias

www/wp-content/themes/reparaya-lostrescoders/
├── blocks/                      # Plantilla, estilos y definición JSON del bloque
├── inc/estadisticas-zonas.php   # Petición a la API, validación y orden
├── parts/                       # Cabecera y pie
├── patterns/                    # Logotipo y llamada a la acción (CTA)
├── templates/                   # Portada, página, noticias, archivo y entrada
├── functions.php
├── style.css
└── theme.json                   # Colores, tipografías y espacios
```

## Endpoint REST

Lo publica la aplicación Laravel del Producto 3. Es público y de solo lectura.

| Entorno | URL                                                                          |
|---------|------------------------------------------------------------------------------|
| AWS     | `https://fp064.techlab.uoc.edu/~uocx1/producto3/api/servicios/zonas`         |
| Local   | `http://localhost:<WEB_PORT>/producto3/api/servicios/zonas`                  |

`GET` devuelve las incidencias en estado **Finalizada**, agrupadas por la zona de su comunidad:

```json
{
  "data": [
    { "zona": "Centro", "servicios_realizados": 6, "porcentaje_total": 27.27 },
    { "zona": "Norte", "servicios_realizados": 6, "porcentaje_total": 27.27 }
  ],
  "total_servicios_realizados": 22
}
```

El ejemplo está recortado: la respuesta incluye todas las zonas.

## Instalación

Requisitos: un WordPress instalado y el Producto 3 en marcha con datos de demostración.

### 1. Instalar el plugin

En **Plugins → Añadir nuevo**, instalar y activar **Genesis Custom Blocks**.

### 2. Instalar el tema

En **Apariencia → Temas → Añadir nuevo → Subir tema**, subir `reparaya-lostrescoders.zip` y activarlo.

Con el repositorio clonado no hace falta: el tema ya está en `www/wp-content/themes/` y solo hay que activarlo. Para generar el ZIP desde la raíz del repositorio:

```bash
git archive --format=zip --prefix=reparaya-lostrescoders/ -o reparaya-lostrescoders.zip HEAD:www/wp-content/themes/reparaya-lostrescoders
```

### 3. Importar el bloque

En **Herramientas → Importar → Genesis Custom Blocks**, importar `blocks/gcb-estadisticas-zonas.json`, que está dentro del tema.

### 4. Definir la URL de la API

En `wp-config.php`, antes de la línea «That's all, stop editing!»:

```php
// Local: la petición sale del propio contenedor, por eso no lleva el puerto WEB_PORT.
define( 'REPARAYA_API_URL', 'http://localhost/producto3/api/servicios/zonas' );
```

En AWS, el valor es la URL de AWS de la tabla anterior. Si no se define, se usa la URL local.

### 5. Crear el contenido

Los dos scripts se ejecutan por consola. Sin `--aplicar` solo **simulan** y no escriben nada. En local, desde la raíz del repositorio (Git Bash):

```bash
# Copiar los archivos al contenedor
tar -C producto4/contenido -cf - . | docker compose exec -T web sh -c "mkdir -p /tmp/contenido-p4 && tar -xf - -C /tmp/contenido-p4"

# Páginas, entradas, categoría y ajustes de lectura
docker compose exec web sh -c "php /tmp/contenido-p4/crear-contenido.php /var/www/html"
docker compose exec web sh -c "php /tmp/contenido-p4/crear-contenido.php /var/www/html --aplicar"

# Imágenes destacadas de las noticias
docker compose exec web sh -c "php /tmp/contenido-p4/asignar-imagenes.php /var/www/html"
docker compose exec web sh -c "php /tmp/contenido-p4/asignar-imagenes.php /var/www/html --aplicar"
```

No modifican las páginas o entradas que ya tienen contenido, ni las que ya tienen imagen destacada.

> El contenido no se distribuye como volcado SQL: un volcado arrastra la URL del sitio, los plugins activos y los usuarios de la instalación de origen.

### 6. Enlaces permanentes y menú

- En **Ajustes → Enlaces permanentes**, elegir **Nombre de la entrada** y guardar.
- El menú muestra todas las páginas publicadas. Las de ejemplo de WordPress se pueden pasar a borrador.

### 7. Comprobar

| Página         | Qué debe mostrar                                                     |
|----------------|----------------------------------------------------------------------|
| `/`            | Portada con la presentación y los accesos                            |
| `/servicios/`  | Las 10 especialidades y la llamada a la acción                       |
| `/cobertura/`  | Las 5 zonas y la tabla de servicios, con la zona destacada y el total |
| `/noticias/`   | Tres noticias con imagen y la llamada a la acción                    |
| `/contacto/`   | Teléfono, correo y acceso al portal                                  |

## Tema

Las plantillas se diferencian según su función:

| Plantilla         | Se usa en                          | Particularidad                                             |
|-------------------|------------------------------------|------------------------------------------------------------|
| `front-page.html` | Portada                            | Presentación y tres bloques de servicio                    |
| `page.html`       | Servicios, Cobertura y Contacto    | Título y contenido, sin datos de publicación               |
| `home.html`       | Noticias                           | Rejilla de tarjetas, paginación y CTA                      |
| `archive.html`    | Categorías, etiquetas, autor, fecha | Rejilla con título y descripción dinámicos                |
| `single.html`     | Entrada individual                 | Fecha, autor, navegación entre entradas y CTA              |

Los patrones `logo-link` y `cta-urgencias` se llaman por su slug (`wp:pattern`), no se copian: un cambio en el patrón se refleja en todas las plantillas que lo usan.

WordPress guarda en caché la lista de patrones del tema durante 30 minutos. Al añadir uno, hay que subir la versión en `style.css` o, solo en local, definir `WP_DEVELOPMENT_MODE` como `'theme'` en `wp-config.php`.

## Bloque «Estadísticas por zona»

Variante asignada: **tabla ordenada**.

| Requisito                          | Cómo se resuelve                                                         |
|------------------------------------|--------------------------------------------------------------------------|
| Orden de mayor a menor             | `reparaya_ordenar_zonas()`; los empates, por nombre                      |
| Zona con mayor actividad           | Valor máximo de servicios. Si hay empate, se destacan todas              |
| Total de servicios                 | Opcional, con el campo «Mostrar total»                                   |
| Fallo de la API o respuesta vacía  | Mensaje genérico para el visitante; el detalle va al log si `WP_DEBUG` está activo |

La petición se hace en el servidor cada vez que se carga la página, con un límite de 5 segundos. No hay caché: un servicio finalizado en el Producto 3 aparece al recargar.

## Contenido de la web

El contenido de `contenido/corregido/` usa la marca `{{HOME}}` en los enlaces. El script la sustituye por la URL de cada sitio, por lo que los mismos archivos sirven en local y en AWS.

## Despliegue en AWS

El sitio está en una subcarpeta (`/~uocx1/`) y Apache no puede escribir en los archivos del usuario. Por eso los archivos se suben por SSH y no desde el panel de WordPress.

1. Hacer una copia de la base de datos y del tema, **fuera de `public_html`**.
2. Subir y extraer el tema en `wp-content/themes/reparaya-lostrescoders`.
3. Subir `producto4/contenido/` fuera de `public_html` y ejecutar los dos scripts con la ruta de WordPress: primero la simulación y después `--aplicar`.
4. Los enlaces permanentes necesitan estas reglas en el `.htaccess`, entre `# BEGIN WordPress` y `# END WordPress`, porque WordPress no puede escribirlas:

```apache
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /~uocx1/
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /~uocx1/index.php [L]
</IfModule>
```

El PHP de consola del servidor no tiene GD, así que no se crean miniaturas: las imágenes se deben subir ya reducidas (máximo 1920 px de ancho).

## Imágenes y licencias

| Archivo                     | Origen                                                       | Licencia         |
|-----------------------------|--------------------------------------------------------------|------------------|
| `noticia-zonas.jpeg`        | Generada con IA (Gemini)                                     | No aplica        |
| `noticia-app.jpg`           | [Pexels, foto 17500375](https://www.pexels.com/photo/17500375/) | Licencia Pexels  |
| `noticia-mantenimiento.jpg` | [Pexels, foto 5463581](https://www.pexels.com/photo/5463581/)   | Licencia Pexels  |
