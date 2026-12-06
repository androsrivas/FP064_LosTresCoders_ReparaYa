# Producto 3 · ReparaYa en Laravel

Migración de la aplicación de gestión de reparaciones de **ReparaYa** del Producto 2 (PHP nativo) a **Laravel 13**. Los clientes particulares y las gestoras de fincas solicitan asistencias, los técnicos las atienden desde su agenda y el administrador gestiona incidencias, técnicos, gestoras, comunidades, zonas y liquidaciones desde un panel unificado.

- **Tecnología:** Laravel 13 (Eloquent, Blade, Form Requests, Policies), sin paquetes de autenticación externos.
- **Base de datos:** MySQL, compartida con WordPress y el Producto 2 (migraciones propias de Laravel).
- **URL local:** `http://localhost:<WEB_PORT>/producto3`.

> Para levantar el entorno Docker, las variables del `.env` raíz, las rutas de Apache, WordPress y el despliegue en AWS, consulta el [README principal](../../README.md). Este documento solo describe el Producto 3.

## Contenido

1. [Puesta en marcha](#puesta-en-marcha)
2. [Funcionalidades](#funcionalidades)
3. [Arquitectura](#arquitectura)
4. [Roles y permisos](#roles-y-permisos)
5. [Reglas de negocio](#reglas-de-negocio)
6. [Flujo de trabajo con Git](#flujo-de-trabajo-con-git)
---
## Puesta en marcha

Todos los comandos se ejecutan desde la raíz del repositorio (donde está `compose.yaml`), con los contenedores arrancados.

Laravel tiene su *propio* `.env`, independiente del de la raíz.

### 1. Configurar Laravel

```bash
cp laravel/reparaya/.env.example laravel/reparaya/.env
```

Edita `laravel/reparaya/.env` y asegúrate de que tenga estos valores:

```dotenv
APP_URL=http://localhost:<WEB_PORT>/producto3   # ajusta el puerto a WEB_PORT

DB_CONNECTION=mysql
DB_HOST=db                                # nombre del servicio de Docker, NO localhost
DB_PORT=3306
DB_DATABASE=...                           # el mismo que DB_DATABASE de la raíz
DB_USERNAME=...                           # el mismo que DB_USERNAME de la raíz
DB_PASSWORD=...                           # el mismo que DB_PASSWORD de la raíz
```

> Las variables `DB_*` y `APP_ENV` también las inyecta `compose.yaml` al contenedor `web`, y **tienen prioridad** sobre las del `.env` de Laravel. Mantenlas coherentes.

### 2. Instalar dependencias y preparar la aplicación

```bash
# Dependencias PHP
docker compose exec web bash -c "cd /var/www/laravel/reparaya && composer install"

# Clave de la aplicación
docker compose exec web bash -c "cd /var/www/laravel/reparaya && php artisan key:generate"

# Permisos de escritura
docker compose exec web bash -c "cd /var/www/laravel/reparaya && \
    mkdir -p storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache && \
    chown -R www-data:www-data storage bootstrap/cache && \
    chmod -R ug+rwX storage bootstrap/cache"

# Migraciones (crea las tablas, incluidas cache y sessions)
docker compose exec web bash -c "cd /var/www/laravel/reparaya && php artisan migrate"
```

### 3. Cargar datos iniciales

El catálogo (especialidades y zonas) es **imprescindible** para que la aplicación funcione:

```bash
docker compose exec web bash -c "cd /var/www/laravel/reparaya && php artisan db:seed"
```

Para probar la aplicación, carga además los **datos de demostración**: usuarios de cada rol, gestorías, comunidades e incidencias en todos los estados. Se requiere haber cargado antes el catálogo.

```bash
docker compose exec web bash -c "cd /var/www/laravel/reparaya && php artisan db:seed --class=DemoSeeder"
```

> Los *seeders* se pueden volver a ejecutar sin crear duplicados: buscan cada registro por su email o referencia y lo actualizan si ya existe.

### 4. Usuarios de demostración

Tras cargar `DemoSeeder`, puedes iniciar sesión en `/producto3/login` con cualquiera de estos usuarios:

| Rol | Email | Contraseña |
|----------------|---------------------------------------|---------------|
| Administrador | `admin@reparaya.test` | `password123` |
| Particular | `laura.garcia@reparaya.test` | `password123` |
| Técnico | `pedro.fontanero@reparaya.test` | `password123` |
| Gestora | `fincas.mediterraneo@reparaya.test` | `password123` |

Hay más usuarios de cada rol en `database/seeders/DemoUserSeeder.php` y `ManagementCompanySeeder.php`, todos con la misma contraseña.

> Estas credenciales son **solo para el entorno local**. No ejecutes `DemoSeeder` en AWS: crea usuarios con una contraseña conocida.

### 5. Ejecutar los tests

```bash
docker compose exec web bash -c "cd /var/www/laravel/reparaya && php artisan test"
```

Los tests usan una base de datos SQLite en memoria, así que **no tocan** la base de datos compartida con WordPress y el Producto 2.

> `compose.yaml` inyecta `APP_ENV` y `DB_*` como variables de entorno del sistema, y Laravel las lee antes que las de `phpunit.xml`. Por eso `phpunit.xml` las declara con `<server ... force="true">` en lugar de `<env>`. Si se cambian a `<env>`, los tests se ejecutarían contra MySQL y fallarían con errores `419` (CSRF).

---

## Funcionalidades

**Todos los roles:**

- Página de inicio pública (`/`) con registro e inicio de sesión en ventanas modales. Tras iniciar sesión, cada rol va a su página y ve solo su menú.
- **Mis Gestiones** (`/perfil`): datos del perfil, cambio de contraseña y listado de las incidencias propias, con alta, detalle y cancelación.
- **Detalle de incidencia** en ventana modal (AJAX), con el historial de estados y un foro de comentarios entre el cliente, el técnico asignado y el administrador, abierto mientras la incidencia no esté finalizada ni cancelada.

**Gestora:**

- Alta, edición y eliminación de **sus** comunidades.
- Liquidaciones: comisiones de las incidencias finalizadas en sus comunidades, agrupadas por mes.

**Técnico:**

- Agenda (`/tecnico`) con sus incidencias asignadas: listado paginado (urgentes primero) y calendario mensual, semanal o diario.
- Avance del estado en obra: *Asignada → En curso → Finalizada*.

**Administrador:** panel unificado (`/admin`) con indicadores y una pestaña por sección:

- **Incidencias:** alta a nombre de un particular o una gestora, asignación de un técnico compatible y disponible, modificación y cancelación administrativa.
- **Empresas gestoras** (alta junto con su usuario, edición, baja lógica y restauración), **comunidades**, **zonas** y **liquidaciones** mensuales.
- **Técnicos** (alta junto con su usuario, edición, baja lógica y restauración) y **especialidades**.
- **Usuarios:** alta y edición de administradores, y baja lógica y restauración de administradores y particulares (un administrador no puede darse de baja a sí mismo).
- Acceso a la agenda (`/tecnico`) con las incidencias de todos los técnicos.

**API pública:** `GET /api/servicios/zonas` devuelve los servicios finalizados agrupados por zona (ver [Incidencias por zona](#incidencias-por-zona)).

---

## Arquitectura

Se sigue la estructura estándar de Laravel. Solo se listan las carpetas con código propio:

```
laravel/reparaya/
├── app/
│   ├── Enums/              # UserRole, IncidentStatus, Urgency (valores del dominio)
│   ├── Exceptions/Incident/# Excepciones de dominio de las incidencias
│   ├── Http/
│   │   ├── Controllers/    # Auth, Admin\ (panel y CRUD), Technician\AgendaController,
│   │   │                   # Api\ServicioZonaController, IncidentController, ProfileController...
│   │   ├── Middleware/     # EnsureUserHasRole (alias "role")
│   │   ├── Requests/       # Validación de cada formulario (Form Requests)
│   │   └── Resources/      # Formato JSON de la API (ServicioZonaResource)
│   ├── Models/             # Modelos Eloquent y sus relaciones
│   ├── Policies/           # IncidentPolicy, CommunityPolicy, UserPolicy (quién puede hacer qué)
│   └── Services/           # IncidentService, CommissionCalculator (reglas de negocio)
├── database/
│   ├── migrations/         # Esquema de la base de datos
│   └── seeders/            # Catálogo y datos de demostración
├── public/js/              # JS por pantalla (adminPanel, agenda, profile...) y global (confirm, incidents)
├── resources/views/        # Vistas Blade (layout, home, admin, technician, incidents, profile...)
├── routes/                 # web.php (rutas agrupadas por rol) y api.php
└── tests/                  # Feature/ (flujos HTTP por rol) y Unit/ (cálculo de comisiones)
```

Todas las peticiones pasan primero por los mismos filtros:

1. **Rutas** (`routes/web.php`): el middleware `auth` exige sesión y `role:...` comprueba el rol.
2. **Form Request**: valida los datos antes de llegar al controlador.

A partir de aquí, el código se organiza según la complejidad de cada parte:

- **Incidencias** (con reglas de negocio): `IncidentController` no contiene lógica, solo delega en `IncidentService`. El servicio aplica las reglas de cada rol (alta y cancelación del cliente, avance del técnico, asignación, modificación y cancelación del administrador, comentarios), comprueba la autorización con `IncidentPolicy`, bloquea la fila (`lockForUpdate`) y guarda el cambio y su historial en una transacción. Si se incumple una regla, lanza una **excepción de dominio** (`app/Exceptions/Incident/`), que el controlador captura y muestra como mensaje de error.
- **CRUD del administrador y perfil** (sin capa de servicio): los controladores de `Admin\` trabajan directamente con Eloquent. Las operaciones que tocan dos tablas (gestora o técnico + su usuario) van en `DB::transaction()`. Tras cada acción se vuelve al panel en la misma pestaña (`active_tab`), y si una regla impide la acción (por ejemplo, eliminar una zona con comunidades), el error se muestra en el panel. `Admin\UserController` comprueba la autorización con `Gate::authorize()` y `UserPolicy`. `ProfileController` no necesita Policy: solo actúa sobre el usuario autenticado (`$request->user()`).
- **Interfaz**: Blade con Bootstrap, y JavaScript sin dependencias en `public/js/`. Las altas, ediciones y detalles se abren en ventanas modales. `confirm.js` (cualquier `<form data-confirm="…">`) e `incidents.js` (modal de detalle y foro) se cargan una sola vez en el layout.

---

## Roles y permisos

Cada usuario tiene un único rol (`App\Enums\UserRole`). Al iniciar sesión se le redirige a su panel (`UserRole::homeRoute()`) y el menú muestra solo sus secciones (`UserRole::menu()`).

| Rol | Valor en BD | Página tras el login | Puede hacer |
|---|---|---|---|
| Administrador | `admin` | `/admin` | Gestionar incidencias, gestoras, comunidades, zonas, liquidaciones, técnicos, especialidades y usuarios desde el panel; consultar la agenda de todos los técnicos |
| Particular | `particular` | `/` (inicio) | Crear, consultar, comentar y cancelar sus incidencias desde Mis Gestiones |
| Gestora | `gestora` | `/perfil` (Mis Gestiones) | Lo mismo que el particular, asociando cada incidencia a una de sus comunidades; gestionar sus comunidades y consultar sus liquidaciones |
| Técnico | `tecnico` | `/tecnico` | Consultar su agenda, comentar y avanzar el estado de las incidencias que tiene asignadas |

Todos los roles pueden consultar y editar su perfil (`/perfil`). El registro público (`/registro`) crea siempre un **particular**: el rol no se acepta desde el formulario.

Los permisos se comprueban en tres niveles:

1. **Middleware `role`** (`EnsureUserHasRole`): limita cada grupo de rutas a uno o más roles, por ejemplo `role:particular,gestora`. Si el rol no coincide, devuelve `403`.
2. **Policies**: deciden sobre un registro concreto. `IncidentPolicy` permite ver y comentar una incidencia a su propietario, al técnico asignado y al administrador; cancelarla, solo al propietario; y avanzar su estado, solo al técnico asignado. `CommunityPolicy` limita cada comunidad a la gestora propietaria. `UserPolicy` limita qué usuarios puede editar, dar de baja o restaurar el administrador.
3. **Consultas filtradas**: los listados solo cargan los registros del usuario autenticado (por ejemplo, `where('client_id', Auth::id())` en las incidencias, o `where('technician_id', …)` en la agenda del técnico), así que nunca se muestran datos ajenos.

Los errores `403` se muestran con la vista `resources/views/errors/403.blade.php`, dentro del layout de la aplicación.

---

## Reglas de negocio

### Ciclo de vida de una incidencia

Estados (`App\Enums\IncidentStatus`): **Pendiente → Asignada → En curso → Finalizada**, o **Cancelada**. *Finalizada* y *Cancelada* son estados finales.

Cada cambio de estado se guarda en `incident_status_logs` (estado anterior, estado nuevo, usuario y nota), dentro de la misma transacción que el cambio.

| Quién | Cambio permitido |
|---|---|
| Técnico asignado | *Asignada → En curso → Finalizada*, un paso cada vez |
| Administrador | Asignar técnico (*Pendiente/Asignada → Asignada*), modificar los datos o el estado y cancelar, solo mientras la incidencia está *Pendiente* o *Asignada*. No puede pasar de *Pendiente* a *Finalizada* |
| Cliente | Cancelar (ver [Cancelación por el cliente](#cancelación-por-el-cliente)) |

### Alta de una incidencia

- Toda incidencia nueva empieza en *Pendiente* y recibe un localizador único con el formato `REP-AAAAMMDD-XXXXXX`.
- **Estándar**: el servicio se debe solicitar con al menos **48 horas** de antelación.
- **Urgente**: basta con que la fecha del servicio sea posterior al momento actual.
- Una **gestora** debe asociar la incidencia a una de **sus** comunidades. Un **particular** no puede asociar ninguna.
- La antelación se comprueba dos veces: en `StoreIncidentRequest`, para mostrar el error en el formulario, y en `IncidentService`, para que la regla se cumpla aunque el servicio se use desde otro punto.

### Cancelación por el cliente

- Solo el propietario de la incidencia puede cancelarla (`IncidentPolicy`).
- Solo se pueden cancelar las incidencias *Pendiente* o *Asignada*.
- Debe faltar **más de 48 horas** para la fecha del servicio.
- La incidencia se bloquea (`lockForUpdate`) durante la comprobación, para que dos peticiones simultáneas no la cancelen dos veces.

Las 48 horas están definidas una sola vez, en `IncidentService::MIN_HOURS_ADVANCE`. La validación y los mensajes de error también usan esta constante.

### Asignación de técnicos

Un técnico solo se puede asignar si tiene la **misma especialidad** que la incidencia y está **disponible** (`IncidentService::resolveCompatibleTechnician()`). La regla se aplica tanto al asignar como al modificar o finalizar la incidencia desde Administración.

### Comisiones de las gestoras

Cuando una incidencia pasa a *Finalizada* y pertenece a una comunidad con empresa gestora, se registra **una sola** comisión. El precio base y el porcentaje se copian en ese momento, así que cambios posteriores en la especialidad o en la gestora no alteran las liquidaciones ya generadas.

`CommissionCalculator::amount()` es el único punto donde se calcula el importe (precio base × porcentaje de la gestora), tanto en `IncidentService` como en los datos de demostración. Trabaja en céntimos (enteros) para evitar errores de redondeo de coma flotante, y redondea el medio céntimo hacia arriba.

### Bajas y eliminaciones

- **Baja lógica** (*soft delete*, con restauración): usuarios, técnicos y empresas gestoras. Al dar de baja un técnico o una gestora también se da de baja su usuario, y al restaurarlos se restauran los dos. Las incidencias conservan los datos del cliente aunque esté de baja (`Incident::client()` usa `withTrashed()`); un técnico con incidencias no se puede dar de baja.
- **Eliminación bloqueada** para conservar el historial: una gestora con comunidades o comisiones, una zona con comunidades, una comunidad con incidencias, una especialidad con técnicos o incidencias, y un técnico con incidencias asignadas.
- Las gestoras dadas de baja no se pueden elegir al crear comunidades, ni los usuarios de baja como cliente de una incidencia.

### Incidencias por zona

- El endpoint público `GET /api/servicios/zonas` agrega únicamente las incidencias en estado **Finalizada**.
- **Incidencias de particulares (`"Sin zona"`):** como los clientes particulares no están asociados a ninguna comunidad de vecinos ni zona geográfica, sus incidencias finalizadas se agrupan bajo la etiqueta `"Sin zona"` (para que el bloque de WordPress sepa que puede llegar esa fila).
- Si no existen incidencias finalizadas, la respuesta devuelve `"data": []` y `"total_servicios_realizados": 0`.

---

## Flujo de trabajo con Git

Las normas generales (qué no se sube, mensajes de commit, `.gitignore`) están en el [README principal](../../README.md#flujo-de-trabajo-con-git). En el Producto 3 se trabaja con una rama de integración:

```
feature/<rol>-<descripcion>  ──PR──▶  migration/laravel  ──PR (en cada entrega)──▶  main
```

- **`main`** solo recibe versiones entregables.
- **`migration/laravel`** es la rama de integración del Producto 3. Todas las ramas de trabajo salen de aquí y vuelven aquí con un *pull request*.
- **Ramas de trabajo**: `feature/` para funcionalidades nuevas y `fix/` para correcciones, seguidas de la letra del rol del integrante (`a`, `b`, `c`) y una descripción. Por ejemplo, `feature/a-crud-usuarios-admin`.
- Cada *pull request* se revisa antes de fusionarlo, y debe pasar los tests (`php artisan test`).
- `main` se actualiza con un *pull request* desde `migration/laravel` y un **merge commit** (no *squash*), para conservar la autoría de cada integrante.

Después de cambiar de rama o de hacer `git pull`, actualiza las dependencias y la base de datos:

```bash
docker compose exec web bash -c "cd /var/www/laravel/reparaya && composer install && php artisan migrate"
```
