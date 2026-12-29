# Instalar Mi Entrenamiento en Hostinger (sin SSH)

Esta guía deja la app funcionando en Hostinger **sin usar terminal, SSH ni FTP manual**. Todo se hace desde **hPanel**, el **Administrador de archivos** y GitHub.

La idea es simple:

1. El código se sube a la rama `hostinger` de GitHub.
2. Hostinger baja esa rama dentro de `public_html/mi-entrenamiento`.
3. Un cron ejecuta `deploy/hostinger/sync.php` cada 5 minutos y aplica los cambios (dependencias, caché, assets y permisos).
4. Otro cron ejecuta `artisan schedule:run` cada minuto para mandar los recordatorios.
5. Las migraciones, la caché y las tareas se manejan desde el panel `/admin`.

---

## 1. Lo que necesitás tener a mano

- Una cuenta de **Hostinger** con dominio o subdominio activo (y acceso a hPanel).
- El repositorio de GitHub: `https://github.com/piposeimandi/mi_entrenamiento` (o tu fork/copia).
- Acceso al proyecto en tu computadora **solo** para generar una clave `APP_KEY` y, si querés, para subir cambios a GitHub.

> Importante: el repo tiene que ser accesible por Hostinger. Si es privado, configurá las credenciales/deploy key que pida hPanel al conectar Git.

---

## 2. Preparar Hostinger (una sola vez)

### 2.1. Elegir PHP 8.2

En hPanel:

1. Entrá a **Configuración avanzada → Configuración de PHP**.
2. Seleccioná **PHP 8.2** (el proyecto usa Laravel 12, pensado para el PHP del sistema de Hostinger).
3. Verificá que estén activas estas extensiones:
   - `pdo_mysql` (si vas a usar MySQL/MariaDB, **recomendado**)
   - `pdo_sqlite` (solo si elegís SQLite)
   - `mbstring`
   - `openssl`
   - `curl`

### 2.2. Crear la base de datos

**Opción recomendada: MySQL/MariaDB**

1. En hPanel entrá a **Bases de datos → Bases de datos MySQL**.
2. Creá una base y un usuario. Anotá:
   - Nombre de la base (ej. `u123456_mi_entrenamiento`)
   - Usuario (ej. `u123456_usuario`)
   - Contraseña
   - Host: normalmente `localhost`
   - Puerto: `3306`

**Opción alternativa: SQLite**

1. En el **Administrador de archivos** de hPanel, entrá a `public_html/mi-entrenamiento/database/` (se crea recién en el primer deploy; si todavía no existe, esperá al paso 4) y creá un archivo vacío llamado `database.sqlite`.
2. Asegurate de que las carpetas `database/` y `storage/` sean escribibles por PHP.

### 2.3. Conectar el repositorio Git

1. En hPanel entrá a **Avanzado → Git** (o *Acceso Git*).
2. Creá un repositorio nuevo con:
   - **Repositorio:** la URL de tu repo de GitHub (`https://github.com/piposeimandi/mi_entrenamiento.git`).
   - **Rama:** `hostinger`.
   - **Directorio de instalación:** `public_html/mi-entrenamiento`.
3. El directorio tiene que estar **vacío** antes de conectar.
4. Si hPanel te pide una clave SSH o token para repos privados, generá/pegá la que corresponda.

> La rama `hostinger` es la que se despliega. Los commits de desarrollo pueden ir a `main` y después pasarse a `hostinger` cuando quieras publicar.

### 2.4. Crear el archivo `.env` de producción

En el **Administrador de archivos** de hPanel, entrá a `public_html/mi-entrenamiento/` (cuando exista) y creá un archivo llamado `.env` con este contenido. Reemplazá los datos por los de tu dominio y tu base:

```env
APP_NAME="Mi Entrenamiento"
APP_ENV=production
APP_KEY=base64:ACA_VA_TU_CLAVE
APP_DEBUG=false
APP_URL=https://tudominio.com

APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_TIMEZONE=America/Argentina/Buenos_Aires

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u123456_mi_entrenamiento
DB_USERNAME=u123456_usuario
DB_PASSWORD=TU_CONTRASENA

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=log
```

Si elegís SQLite, reemplazá el bloque de base por:

```env
DB_CONNECTION=sqlite
DB_DATABASE=/home/u123456/domains/tudominio.com/public_html/mi-entrenamiento/database/database.sqlite
```

**¿Cómo obtener `APP_KEY`?** En tu computadora, dentro del proyecto local, ejecutá:

```bash
php artisan key:generate --show
```

Copiá el valor completo (empieza con `base64:`) y pegalo en `APP_KEY=` del `.env` de Hostinger. Nunca subas el `.env` a GitHub.

> El correo se configura después desde el panel `/admin/configuracion`; por eso acá dejamos `MAIL_MAILER=log`.

### 2.5. Configurar los dos cron

En hPanel entrá a **Avanzado → Cron Jobs** y creá estos dos trabajos. Reemplazá:
- `u123456` por tu usuario de Hostinger.
- `tudominio.com` por tu dominio real.
- Si tu PHP del sistema no está en `/usr/local/bin/php`, usá la ruta que muestre hPanel (suele ser `/usr/local/bin/php`, `/usr/bin/php` o simplemente `php`).

**Cron 1 — sincronización del deploy (cada 5 minutos):**

```cron
*/5 * * * * /usr/local/bin/php /home/u123456/domains/tudominio.com/public_html/mi-entrenamiento/deploy/hostinger/sync.php >> /dev/null 2>&1
```

**Cron 2 — tareas programadas de Laravel (cada 1 minuto):**

```cron
* * * * * cd /home/u123456/domains/tudominio.com/public_html/mi-entrenamiento && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

> Con Laravel 12 usás el PHP del sistema (8.2). No hace falta el binario `alt-php85`.

### 2.6. Activar HTTPS

En hPanel activá el certificado **SSL** del dominio. Es importante porque los service workers y las notificaciones push solo funcionan sobre HTTPS.

---

## 3. Primer deploy

1. Asegurate de que la rama `hostinger` tenga el código en GitHub.
2. En hPanel → **Git**, tocá el botón de **desplegar / pull** (o esperá a que Hostinger sincronice según su configuración).
3. Esperá a que corra el cron de 5 minutos (o tocá *Ejecutar* el cron manualmente si hPanel lo permite).
4. El cron de `sync.php` se encarga de:
   - Instalar las dependencias de PHP (`composer install --no-dev`).
   - Limpiar cachés viejas.
   - Publicar los assets del panel Filament.
   - Crear `public_html/index.php` y `public_html/.htaccess` si faltan.
   - Crear los symlinks de `build`, `images`, `css/filament`, `js/filament`, `fonts/filament` y `storage`.
   - Registrar el deploy.
   - Correr **la primera migración** si la base está vacía (las próximas migraciones las ejecutás vos desde el panel).
5. Abrí `https://tudominio.com`. Deberías ver la pantalla de inicio de sesión.

Si algo no aparece, revisá el log del deploy en el **Administrador de archivos** de hPanel:
`/home/u123456/deploy-sync.log`.

---

## 4. Crear tu usuario administrador

No hace falta consola:

1. Entrá a `https://tudominio.com/register`.
2. Registrá tu cuenta con tu nombre, correo y contraseña.
3. El **primer usuario** registrado en una base vacía queda automáticamente como **administrador** y con el correo verificado.
4. Entrá a `https://tudominio.com/admin` con esas credenciales.

Los usuarios siguientes que se registren van a ser usuarios normales y tendrán que verificar su correo (para eso configurá el SMTP en el paso siguiente).

---

## 5. Configurar todo desde el panel

Entrá a `https://tudominio.com/admin`:

### Correo (SMTP)

1. Andá a **Configuración → Correo (SMTP)**.
2. Completá:
   - **Método:** SMTP
   - **Host:** `smtp.hostinger.com`
   - **Puerto:** `465` con seguridad `smtps` (SSL directo) o `587` con `smtp` (TLS)
   - **Usuario y contraseña:** la casilla de correo creada en hPanel (**Cuentas de correo**)
   - **Remitente:** esa misma casilla
3. Guardá y tocá **Enviar mail de prueba**. Si llega, ya funcionan las verificaciones de cuenta y los recordatorios por correo.

### Notificaciones Push (Web Push / VAPID)

1. En **Configuración → Push (Google / Web Push)**.
2. Tocá **Generar claves VAPID**.
3. Activá el interruptor global de notificaciones push.
4. Guardá.
5. Podés probar con el botón **Probar push** desde tu usuario con el dispositivo suscripto.

### Otras configuraciones

- **Aplicación:** nombre de la app y mensajes por defecto.
- **Claves y valores** (`/admin/settings`): ajustes libres en base de datos.
- **Usuarios** (`/admin/users`): crear, editar o marcar administradores.
- **Migraciones** (`/admin/database-migrations`): aplicar cambios de base después de un deploy.
- **Caché** (`/admin/clear-cache`): limpiar caché si algo quedó viejo.
- **Tareas programadas** (`/admin/scheduled-tasks`): ver el scheduler, últimos deploys y ejecutar una tarea a mano.

---

## 6. Cómo usan la app los usuarios

1. Entran a `https://tudominio.com/register` y crean su cuenta.
2. Verifican el correo con el enlace que les llega (si el SMTP está configurado).
3. En **Perfil** pueden:
   - Activar push en este dispositivo y aceptar el permiso del navegador.
   - Elegir si quieren avisos por push y/o correo.
   - Agregar recordatorios por día y horario.
4. En el celular pueden instalar la app:
   - **Android (Chrome):** menú → *Agregar a la pantalla de inicio*.
   - **iPhone (Safari, iOS 16.4+):** Compartir → *Agregar a pantalla de inicio*; abrir desde ese ícono para que funcionen las push.

Tienen un **Manual** dentro de la app en `/manual`.

---

## 7. Actualizar la app más adelante

1. Hacé los cambios y commitealos en la rama `hostinger` (o pasalos de `main` a `hostinger`).
2. Pusheá a GitHub.
3. Hostinger Git actualiza el código en el próximo sync.
4. El cron `sync.php` aplica dependencias, caché y assets automáticamente.
5. Si el deploy trae una migración nueva, entrá a **`/admin/database-migrations`** y tocá **Ejecutar migraciones pendientes** (no se corren solas).
6. Si algo queda cacheado, usá **`/admin/clear-cache`**.

> Regla de oro: las migraciones nuevas no se ejecutan automáticamente en producción. Solo se aplica la primera sobre una base vacía para poder arrancar sin consola.

---

## 8. Problemas comunes

- **Error 500 al abrir el sitio:** revisá que el `.env` exista, que `APP_KEY` esté completa y que los datos de base sean correctos. Mirá también `storage/logs/laravel.log` desde el Administrador de archivos.
- **No cargan los estilos o el panel `/admin` se ve roto:** esperá a que termine el cron de sync (o revisá `~/deploy-sync.log`). `sync.php` regenera los assets de Filament y los symlinks; después probá `/admin/clear-cache`.
- **El deploy no se aplica:** revisá que la rama sea `hostinger`, que el directorio de instalación sea `public_html/mi-entrenamiento` y que la ruta de PHP del cron exista. Mirá `~/deploy-sync.log`.
- **No llegan los correos:** reenviá un mail de prueba desde **Configuración → Correo** y revisá host/puerto/seguridad/credenciales.
- **No llegan las push:** verificá HTTPS, que el interruptor global esté activo, que las claves VAPID estén guardadas y que el usuario tenga push activado y el dispositivo suscripto.
- **No corren los recordatorios:** confirmá que el cron de `schedule:run` esté cada minuto y que en `/admin/scheduled-tasks` aparezca `push:send-scheduled`.
- **La base quedó vacía o falló la primera migración:** revisá credenciales de base en `.env`; el primer sync reintenta mientras la tabla `migrations` no exista.

---

Para el detalle técnico del deploy (seguridad del docroot, archivos, verificación y rollback) ver [deploy-git-hostinger.md](deploy-git-hostinger.md). Para trabajar en local ver [DESARROLLO-LOCAL.md](DESARROLLO-LOCAL.md).
