# Obra — seguimiento de obra (CodeIgniter 4)

Aplicación web en **PHP 8.1+** (compatible con **8.3**), **CodeIgniter 4**, **MySQL** (o SQLite para desarrollo), **CSS** y sesión con roles:

- **admin**: proyectos, plano y equipos en canvas, rack, asignación de colaboradores, eliminar trazos de ductería/cableado.
- **colaborador**: solo proyectos asignados; **ductería y cableado** (alta de trazos y actualización de avance % y color). Sin plano interactivo ni rack.

## Requisitos

- PHP 8.1+ con extensiones `intl`, `mbstring`, `json`, `mysqlnd` o `sqlite3`.
- Composer.
- MySQL en servidor (Bluehost / MAMP) o SQLite local.

## Instalación local

```bash
cd /Applications/MAMP/htdocs/obra   # o tu ruta
composer install --no-dev
cp env .env
php spark key:generate
```

### Base de datos

**Opción A — SQLite (rápido en local)**  
En `.env`:

```ini
database.default.database = obra.sqlite
database.default.DBDriver = SQLite3
database.default.DBPrefix =
```

(El nombre **sin** `/` hace que CI4 use `writable/obra.sqlite`.)

**Opción B — MySQL (MAMP / Bluehost)**  
Comenta SQLite y descomenta el bloque MySQL en `.env`, crea la base `obra` y ajusta host, usuario, contraseña y puerto.

Migraciones y datos demo:

```bash
php spark migrate --all
php spark db:seed ObraSeeder
```

Usuarios de prueba (cámbialos en producción):

| Rol           | Email                    | Contraseña |
|---------------|--------------------------|------------|
| admin         | admin@obra.local         | admin123   |
| colaborador   | colaborador@obra.local   | colab123   |

El colaborador demo está asignado al proyecto “Proyecto demo”.

## Ejecutar en desarrollo

```bash
php spark serve
```

Ajusta `app.baseURL` y `app.indexPage` en `.env`. Con MAMP (puerto 8888) y carpeta **`htdocs/obra`**, la URL es **`http://localhost:8888/obra/`** sin `/public/` en la barra de direcciones: [`.htaccess`](.htaccess) en la raíz + [`index.php`](index.php) en la raíz (evita **403 Forbidden** si Apache no usa bien `DirectoryIndex`). En [`public/.htaccess`](public/.htaccess), **`RewriteBase`** debe ser **`/obra/public/`** (carpeta `htdocs/obra`).

## Bluehost (resumen)

1. Sube el proyecto; el **document root** del dominio debe apuntar a la carpeta **`public`** (o equivalente en cPanel “public_html” apuntando a `public`).
2. Crea base MySQL y usuario en cPanel; vuelca esos datos en `.env`.
3. En el servidor: `composer install --no-dev`, `php spark migrate --all`, crea un usuario admin (puedes sembrar solo en entorno controlado o insertar usuario a mano con `password_hash`).
4. `CI_ENVIRONMENT = production`, `app.baseURL` con `https://tudominio.com/`, permisos de escritura en `writable/`.
5. Desactiva la barra de depuración: en `app/Config/Boot/production.php` o asegúrate de que el entorno sea `production` y revisa filtros en `app/Config/Filters.php` (quitar `toolbar` del array `required` → `after` en producción si aplica).

## Usuario administrador

Si no existe aún:

```bash
php spark db:seed AdminUserSeeder
```

- **Correo:** `admin@obra.local`  
- **Contraseña:** `admin123` (cámbiala en producción)

La interfaz usa **Bootstrap 5** (CDN) para layout responsive en móvil y tablet.

## Logo (login y panel admin)

Coloca **`public/assets/img/logo.png`** (recomendado) o deja / sustituye **`public/assets/img/logo.svg`**. Detalle en [`public/assets/img/README.txt`](public/assets/img/README.txt).

## Estructura relevante

- `app/Controllers/*` — MVC principal.
- `app/Filters/AuthFilter.php`, `AdminFilter.php`, `GuestFilter.php` — acceso.
- `app/Database/Migrations/` — esquema.
- `public/assets/css/app.css`, `public/assets/js/plan.js` — plano (Fabric.js vía CDN en la vista).

## Plano

Sube PNG/JPG/WEBP como administrador; los archivos van a `writable/uploads/floorplans/`. El canvas usa **Fabric.js**; las posiciones se guardan en `plan_placements` vía `POST .../plano/placements` con JSON (incluye token CSRF).
