# Sistema Ventas · MEGATAE

Sistema web para la operación de tiendas de telefonía (Movistar). Controla el **inventario y la venta de chips / eSIM** y el **trámite de líneas Pospago**, desde que el vendedor captura la solicitud hasta su activación, con reportes y panel por rol.

Está hecho en **PHP puro con un MVC propio** (sin framework ni Composer), MySQL y Tailwind CSS.

---

## Funciones principales

| Módulo | Qué hace |
|---|---|
| **Stock eSIM** | Carga del inventario de chips desde archivo (CSV / Excel). |
| **Venta eSIM** | El vendedor busca un chip disponible y registra la venta. |
| **Revisión eSIM** | Validación del pago / comprobante de cada venta. |
| **Pospago** | Captura de solicitudes con INE y comprobante de domicilio, revisión, rechazo o corrección, y marcado como *Realizada*. Búsqueda por nombre, CURP, ID o número asignado. |
| **Gestión (validación de pago)** | Cuatro filtros en cascada que deciden qué trámites se pagan (ver abajo). |
| **Seguimiento de pagos** | A los 20 días de creado el trámite, el vendedor recibe un aviso obligatorio para recordarle al cliente su primer pago por WhatsApp y adjunta la captura como evidencia. El ADMIN ve todos los seguimientos. |
| **ICC / Carga de archivo** | Carga masiva de ICC; si el trámite ya está *Realizado* se refleja en `control_sim`. |
| **Reportes** | Reportes de ventas y de Pospago, exportables a Excel. Panel con resumen de eSIM y Pospago por vendedor. |
| **Catálogos** | Productos, ofertas (con imagen) y usuarios. |

### Filtros de validación de pago (Pospago → Gestión)

Un trámite *Realizado* avanza de un filtro al siguiente solo si cumple el anterior:

| # | Gestión | Cómo se gestiona | Pasa al siguiente si… |
|---|---|---|---|
| 1 | **Estatus** (antes "Movistar") | Movistar: Excel con *DN · Estatus actual · Estatus pago*. BAIT: Excel con *ICC · Estatus actual* | Movistar: `estatus_actual = ACTIVO` y `estatus_pago = CORRIENTE`. BAIT: `estatus_actual = ACTIVO` (la regla vive en `app/Core/FiltroEstatus.php`) |
| 2 | **Vinculación** | Movistar: botón **Consultar vinculación** (API de distribuidores). BAIT: manual, con el selector de cada fila o archivo *Línea · Estatus*. Pestañas: Pendientes / No vinculado / Vinculado | `gestion_vinculacion = VINCULADO` |
| 3 | **SNS** | Se elige la compañía telefónica de cada trámite | Compañía = `MOVISTAR` |
| 4 | **Llamadas** | Resultado de la llamada al cliente | `ACTIVA CONTESTO` o `ACTIVA NO CONTESTO` |

Cada gestión guarda quién la hizo y cuándo, y deja registro en su tabla de log.

**Reporte de pago** (en Gestión de llamadas): Excel con lo gestionado en llamadas con resultado *ACTIVA* en un rango de fechas (por defecto, **el día anterior**), según `fecha_gestion_llamada_pago`. Trae dos pestañas: **Resumen por vendedor** (planes y comisión) y **Detalle**.

**Envío a `control_sim`:** al marcar un trámite como *Realizada* se copia a la tabla `chip_propuesta` de la base `control_sim`; 

### Roles
Cada usuario entra a su propio panel según su rol:

| Rol | Acceso principal |
|---|---|
| `ADMIN` | Todo el sistema, usuarios y catálogos. |
| `ENCARGADO` | Revisión, solicitudes Pospago (puede editarlas), gestiones de Vinculación, SNS y Llamadas, reportes, productos y ofertas. El usuario especial `ENCARGADO_01` solo ve Reportes, Ofertas, y Movistar / SNS en modo consulta. |
| `CAPTURA` | Revisión de eSIM y Pospago, las cuatro gestiones de validación de pago y carga de archivos. |
| `VENDEDOR` | Venta de eSIM, nuevas solicitudes Pospago, "Mis solicitudes" y Seguimiento de pagos. |
| `ACTIVACION` | Carga y control del stock de eSIM. |

---

## Requisitos

- **PHP 7.4** o superior, con las extensiones:
  `pdo_mysql`, `curl`, `zip`, `mbstring`, `simplexml`
- **MySQL / MariaDB** (probado con XAMPP)
- Apache (o cualquier servidor que ejecute PHP)
- Una cuenta de **[Cloudinary](https://cloudinary.com/)** para guardar las fotos de INE, comprobantes y capturas de seguimiento (se guardan privadas)
- Credenciales de la **API de distribuidores** (API key y consumerName) para consultar la vinculación
- Conexión a internet en el servidor (consulta de códigos postales con [Postali](https://postali.app)) y en el navegador (Tailwind se carga por CDN)

---

## Instalación

### 1. Descargar el proyecto

Dentro de la carpeta pública del servidor (en XAMPP: `C:\xampp\htdocs`):

```bash
git clone https://github.com/Ricard011180/sistema_ventas_megatae.git sistema_ventas
```

### 2. Crear la base de datos

El script [`database/schema.sql`](database/schema.sql) crea todas las tablas, los *triggers* y los datos iniciales (roles y planes Pospago):

```bash
mysql -u root -p -e "CREATE DATABASE sistema_ventas CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
mysql -u root -p sistema_ventas < database/schema.sql
```

O en phpMyAdmin: crea la base → pestaña **Importar** → elige `database/schema.sql`.

**Primer usuario ADMIN.** La contraseña se guarda cifrada. Genera el hash:

```bash
php -r "echo password_hash('TU_CONTRASEÑA', PASSWORD_BCRYPT);"
```

y créalo (el `rol_id` 1 es ADMIN):

```sql
INSERT INTO usuarios (nombre, apellido, correo, contrasena, rol_id)
VALUES ('Admin', 'Sistema', 'admin@tu-dominio.com', 'PEGA_AQUI_EL_HASH', 1);
```

Tablas: `usuarios`, `roles`, `chip_esim`, `solicitudes_pospago`, `planes_pospago`, `producto`, `ofertas`, `cuentas_pago` y las de log (`gestion_*_log`, `validacion_pago_log`). Las cuentas de pago (`cuentas_pago`) se dan de alta a mano.

#### Actualizar una base que ya existe (migraciones)

`schema.sql` es para instalar desde cero. Si la base ya está en uso, aplica **en orden** los scripts de [`database/migraciones/`](database/migraciones/) que todavía no hayas corrido, **siempre con un respaldo antes**:

| Script | Qué cambia |
|---|---|
| `2026-12-03_seguimiento_pospago.sql` | Columnas del seguimiento del primer pago (`fecha_confirmacion_seguimiento`, captura de evidencia). |
| `2026-12-05_filtros_validacion_pago.sql` | Filtros de validación de pago: agrega `estatus_actual` / `estatus_pago`; renombra vinculación (`gestion_vinculacion`, `gestion_fecha_vinculacion`, `gestion_usuario_vinculacion`, valores VINCULADO / NO VINCULADO) y llamadas (`usuario_gestion_llamada`, `fecha_gestion_llamada_pago`). **Borra** `fecha_pago_movistar` y `comentarios_movistar`. |
| `2026-12-07_usuario_realizada_rechazada.sql` | Renombra `realizada_por` → `usuario_realizada` y `rechazada_por` → `usuario_rechazada` (conserva los datos). |
| `2026-12-07_vinculacion_esim.sql` | Revisión → Pendientes (SIM): agrega a `chip_esim` el resultado de "Consultar vinculación" (`gestion_vinculacion`, `gestion_fecha_vinculacion`, `gestion_usuario_vinculacion`); solo MOVISTAR. |
| `2026-12-08_pospago_bait.sql` | Pospago BAIT: agrega `compania_original` (MOVISTAR / BAIT; lo existente queda MOVISTAR) e `imei` a `solicitudes_pospago`, `compania` a `planes_pospago` y los 5 planes BAIT. |

```bash
mysql -u USUARIO -p --default-character-set=utf8mb4 NOMBRE_BASE < database/migraciones/ARCHIVO.sql
```

> [`database/pruebas/`](database/pruebas/) tiene datos de prueba (solicitudes ficticias). **Nunca** lo corras en producción.

> Si cambias la estructura de la base, agrega un script en `database/migraciones/` y vuelve a exportar `schema.sql` (solo estructura y triggers, **nunca datos de clientes**). Exporta con `--default-character-set=utf8mb4` para que no se dañen los acentos.

### 3. Configurar

Los archivos con contraseñas **no se suben a GitHub**. Crea los tuyos a partir de los ejemplos:

```bash
cp app/config.example.php                 app/config.php
cp app/config_cloudinary.example.php      app/config_cloudinary.php
cp app/config_vinculacion_api.example.php app/config_vinculacion_api.php
```

**`app/config.php`**: conexión a la base de datos

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'nombre_de_tu_base');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SESION_INACTIVIDAD', 600);   // segundos sin actividad antes de cerrar sesión
```

**`app/config_cloudinary.php`**: credenciales de Cloudinary (Dashboard → Settings → API Keys)

```php
'cloud_name' => 'TU_CLOUD_NAME',
'api_key'    => 'TU_API_KEY',
'api_secret' => 'TU_API_SECRET',
```

**`app/config_vinculacion_api.php`**: API para el botón **Consultar vinculación**

```php
'url'           => 'http://94.74.74.161:8010/api/v1/distribuidores/enrolamiento/{dn}',
'api_key'       => 'TU_API_KEY',
'consumer_name' => 'TU_CONSUMER_NAME',
```

En el mismo archivo se ajustan los nombres de los headers y cómo se lee la respuesta (`campo`, `valores_vinculado`, `http_no_vinculado`). Si una respuesta no se reconoce, el trámite **no se modifica** y se muestra como error.

**`app/config_control_sim.php`**: envío automático de los trámites Pospago *Realizados* a la tabla `chip_propuesta` de la base `control_sim`. Ajusta el nombre de la base o pon `'activo' => false` si no lo usas.

### 4. Abrir el sistema

```
http://localhost/sistema_ventas/
```

Las URLs tienen la forma `index.php?url=controlador/accion/parametro` y funcionan sin `.htaccess`.

---

## Estructura del proyecto

```
sistema_ventas/
├── index.php              # Punto de entrada
├── .htaccess              # URLs amigables (opcional)
├── app/
│   ├── config*.php        # Configuración (los reales NO van en git)
│   ├── Core/              # Router, controlador base, BD, Excel, Cloudinary, control_sim, API de vinculación
│   ├── Controllers/       # Un controlador por módulo
│   ├── Models/            # Un modelo por tabla
│   └── Views/             # Vistas por módulo + layout (header/footer)
├── database/
│   ├── schema.sql         # Estructura de la BD + datos iniciales (instalación desde cero)
│   ├── migraciones/       # Cambios para bases que ya existen (correr en orden)
│   └── pruebas/           # Datos de prueba, NO usar en producción
├── assets/
│   ├── css/app.css        # Estilo general (sobre Tailwind)
│   ├── js/                # Búsqueda en tiempo real, indicador de carga, confirmaciones
│   └── img/
└── uploads/               # Imágenes subidas (ofertas), no van en git
```

**Cómo se atiende una petición:** `index.php` → `App` (router) → `XxxController->accion()` → modelo (`Database` con consultas preparadas PDO) → vista.

Para agregar una pantalla nueva: crea el método en el controlador, protégelo con `$this->requireRole([...])` y crea su vista en `app/Views/`.

---

## Subir cambios

```bash
git add -A
git commit -m "Describe el cambio"
git push
```

Antes de hacer commit revisa que no se cuelen contraseñas: `app/config.php`, `app/config_cloudinary.php`, `app/config_vinculacion_api.php`, `php_errorlog` y `uploads/` ya están en `.gitignore`.

---

## Notas para producción

- En `index.php` cambia `ini_set('display_errors', 1);` a `0` para no mostrar errores a los usuarios.
- Usa un usuario de MySQL con contraseña, no `root` sin contraseña.
- Zona horaria usada por el sistema: `America/Mexico_City`.
- Al actualizar el código, corre primero las migraciones pendientes (con respaldo) y crea en el servidor los archivos de configuración nuevos (`app/config_vinculacion_api.php`).
