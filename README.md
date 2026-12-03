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
| **Carga Movistar** | Importa el Excel de Movistar para conciliar las solicitudes. |
| **Vinculación, Llamadas, SNS, ICC** | Seguimiento de trámites, con registro (log) de cada gestión. |
| **Reportes** | Reportes de ventas y de Pospago, exportables a Excel. |
| **Catálogos** | Productos, ofertas (con imagen) y usuarios. |

### Roles

Cada usuario entra a su propio panel según su rol:

| Rol | Acceso principal |
|---|---|
| `ADMIN` | Todo el sistema, usuarios y catálogos. |
| `ENCARGADO` | Revisión, seguimiento, reportes, productos y ofertas. |
| `CAPTURA` | Revisión de eSIM y Pospago, carga de Excel de Movistar, seguimiento. |
| `VENDEDOR` | Venta de eSIM, nuevas solicitudes Pospago y "Mis solicitudes". |
| `ACTIVACION` | Carga y control del stock de eSIM. |
| `MEGATAE` | Panel propio. |

La sesión se cierra sola tras un tiempo sin actividad (configurable).

---

## Requisitos

- **PHP 7.4** o superior, con las extensiones:
  `pdo_mysql`, `curl`, `zip`, `mbstring`, `simplexml`
- **MySQL / MariaDB** (probado con XAMPP)
- Apache (o cualquier servidor que ejecute PHP)
- Una cuenta de **[Cloudinary](https://cloudinary.com/)** para guardar las fotos de INE y comprobantes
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

> Si cambias la estructura de la base, vuelve a exportarla para mantener el script al día (solo estructura y triggers, **nunca datos de clientes**).

### 3. Configurar

Los archivos con contraseñas **no se suben a GitHub**. Crea los tuyos a partir de los ejemplos:

```bash
cp app/config.example.php            app/config.php
cp app/config_cloudinary.example.php app/config_cloudinary.php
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
│   ├── Core/              # Router, controlador base, BD, Excel, Cloudinary
│   ├── Controllers/       # Un controlador por módulo
│   ├── Models/            # Un modelo por tabla
│   └── Views/             # Vistas por módulo + layout (header/footer)
├── database/
│   └── schema.sql         # Estructura de la BD + datos iniciales
├── assets/                # JS e imágenes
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

Antes de hacer commit revisa que no se cuelen contraseñas: `app/config.php`, `app/config_cloudinary.php`, `php_errorlog` y `uploads/` ya están en `.gitignore`.

---

## Notas para producción

- En `index.php` cambia `ini_set('display_errors', 1);` a `0` para no mostrar errores a los usuarios.
- Usa un usuario de MySQL con contraseña, no `root` sin contraseña.
- Zona horaria usada por el sistema: `America/Mexico_City`.
