# Mi Entrenamiento

App de entrenamiento en casa, multiusuario, con backend en **Laravel 12 + Filament 5** y base de datos configurable (SQLite en local, MySQL/MariaDB recomendado en Hostinger).

> `reference/index.html` conserva el prototipo original de una sola página que sirvió de base para la interfaz móvil.

El despliegue sigue el **molde operativo Hostinger sin SSH**: push a la rama `hostinger`, sincronización automática por cron y todas las tareas de mantenimiento desde `/admin`.

---

## Qué incluye

- **App para usuarios (mobile-first, instalable como PWA)**
  - Registro abierto con verificación de correo electrónico. El **primer usuario registrado** queda como admin y verificado (bootstrap sin consola).
  - Rutinas por día (Lunes / Miércoles / Viernes) con programa de flexiones y mancuernas.
  - **Progresión automática promediada**: los objetivos de reps, peso y flexiones salen del techo del promedio de las últimas 3 sesiones del usuario. Si hace siempre lo mismo se mantiene; si un día hace una repetición más (o sube 0.5 kg), el siguiente objetivo sube a ese promedio; un día flojo suaviza en vez de tirar el objetivo al piso. Los valores se precargan en el formulario.
  - Biblioteca de ejercicios con explicaciones y cuidados.
  - Progreso: historial de sesiones, medidas corporales (peso / cintura) y **Exportar mis datos (JSON)**.
  - Perfil: nombre, email, contraseña, peso actual, zona horaria y eliminación de cuenta.
  - **Manual de uso** en `/manual` (también accesible desde Perfil).
  - Notificaciones configurables por usuario (opt-in por defecto): push, correo y horarios personales de recordatorio.
- **Panel administrador (`/admin`, solo usuarios con `is_admin = 1`)**
  - **Usuarios** (`/admin/users`): crear, editar, marcar admin y ver sesiones.
  - **Configuración** (`/admin/configuracion`) guardada en la tabla `settings`:
    - **Correo (SMTP)**: host, puerto, seguridad, usuario, contraseña cifrada, remitente y **mail de prueba**.
    - **Push (Web Push / VAPID)**: interruptor global, claves VAPID (privada cifrada), **Generar claves VAPID** y **Probar push**.
    - **Aplicación**: nombre y mensajes por defecto de las alertas.
  - **Claves y valores** (`/admin/settings`): editor libre de configuración.
  - **Migraciones** (`/admin/database-migrations`): lista pendientes, historial y botón **Ejecutar migraciones pendientes** (deja registro en `deploy_versions`).
  - **Caché** (`/admin/clear-cache`): botón para `optimize:clear`.
  - **Tareas programadas** (`/admin/scheduled-tasks`): tareas del scheduler, próximo vencimiento, últimos deploys y botón para **ejecutar una tarea a mano**.

---

## Requisitos (desarrollo local)

- PHP 8.2 o superior (probado con 8.5) y extensiones `pdo_sqlite`, `mbstring`, `openssl`, `curl`.
- Composer 2.
- Node.js 22+ (solo para compilar assets con Vite).

## Correr en local

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
PHP_CLI_SERVER_WORKERS=8 php artisan serve
```

Credenciales locales creadas por el seeder:
- Admin: `admin@example.com` / `password`
- App de usuario: `http://localhost:8000`
- Panel admin: `http://localhost:8000/admin`

> Nota local: si usás `artisan serve`, levantalo con `PHP_CLI_SERVER_WORKERS=8`; con un solo proceso las conexiones de preconexión del navegador lo bloquean y la página parece no cargar.

Para probar correos en local, `MAIL_MAILER=log` deja los correos en `storage/logs/laravel.log`.

---

## Tareas programadas

| Comando | Frecuencia | Qué hace |
| --- | --- | --- |
| `push:send-scheduled` | Cada minuto | Revisa los horarios de cada usuario (en su zona horaria) y envía push y/o correo respetando sus preferencias. |
| `deploy:record` | Manual / cron de sync | Registra commit, rama y nota en `deploy_versions` para verlo en el panel. |

Registradas en `bootstrap/app.php` (`->withSchedule(...)`) con `->withoutOverlapping()`. Se ejecutan por el cron de Hostinger (`schedule:run` cada minuto) o a mano desde `/admin/scheduled-tasks`.

---

## Despliegue en Hostinger (sin SSH ni terminal)

El proyecto usa el molde de `docs/deploy-git-hostinger.md`:

```
push a rama hostinger
  -> Hostinger Git clona en public_html/mi-entrenamiento (detached HEAD)
  -> Cron 1 (cada 5 min): deploy/hostinger/sync.php
       lock, composer install --no-dev, optimize:clear, filament:assets,
       storage:link, index.php/.htaccess si faltan, symlinks absolutos,
       deploy:record y bootstrap de migraciones SOLO si la base está vacía
  -> Cron 2 (cada 1 min): artisan schedule:run
```

`sync.php` es **PHP plano** (no arranca Laravel) para poder reparar `vendor/` aunque una actualización haya agregado paquetes nuevos.

### 1. Preparar el repositorio

El proyecto local tiene que ser un repo Git pusheado a GitHub/GitLab con una rama llamada `hostinger` (por ejemplo `main` como desarrollo y `hostinger` como rama de deploy). `public/build/` **se versiona** (Hostinger no compila Vite); `vendor/`, `.env` y los assets generados de Filament están en `.gitignore`.

### 2. Configurar Hostinger (una sola vez, todo por hPanel)

1. **PHP**: en hPanel → *Configuración avanzada → Configuración de PHP*, seleccioná **PHP 8.2** (el del sistema; Laravel 12 lo requiere) y activá las extensiones `pdo_sqlite` (si vas a usar SQLite), `pdo_mysql` (si vas a usar MySQL), `mbstring`, `openssl` y `curl`.
2. **Base de datos**:
   - **Recomendado: MySQL/MariaDB** desde hPanel → *Bases de datos → Bases de datos MySQL*. Anotá host (`localhost`), nombre, usuario y contraseña.
   - Alternativa: SQLite, creando `database/database.sqlite` vacío desde el Administrador de archivos (asegurate de que `database/` y `storage/` sean escribibles).
3. **Git**: en hPanel → *Avanzado → Git*, creá el repositorio apuntando a la rama `hostinger` y directorio de instalación **`public_html/mi-entrenamiento`** (tiene que estar vacío).
4. **`.env` de producción**: creá `public_html/mi-entrenamiento/.env` desde el Administrador de archivos de hPanel (nunca se versiona). Ejemplo con MySQL:

   ```env
   APP_NAME="Mi Entrenamiento"
   APP_ENV=production
   APP_KEY=base64:...   # generá una en tu local con: php artisan key:generate --show
   APP_DEBUG=false
   APP_URL=https://tudominio.com
   APP_LOCALE=es
   APP_TIMEZONE=America/Argentina/Buenos_Aires

   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=uXXXXXX_mi_entrenamiento
   DB_USERNAME=uXXXXXX_usuario
   DB_PASSWORD=...

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   MAIL_MAILER=log
   ```

   Con SQLite: `DB_CONNECTION=sqlite` y `DB_DATABASE=/home/uXXXXXX/domains/tudominio.com/public_html/mi-entrenamiento/database/database.sqlite`.
5. **Crons** en hPanel → *Avanzado → Cron Jobs* (dos trabajos):

   ```cron
   */5 * * * *  /usr/local/bin/php /home/uXXXXXX/domains/tudominio.com/public_html/mi-entrenamiento/deploy/hostinger/sync.php

   * * * * *    cd /home/uXXXXXX/domains/tudominio.com/public_html/mi-entrenamiento && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
   ```

   Si tu PHP del sistema no está en `/usr/local/bin/php`, en hPanel suele figurar la ruta exacta (por ejemplo `/usr/bin/php` o `php`). Con Laravel 12 **no hace falta** el binario `alt-php85`.
6. **SSL**: activá HTTPS en hPanel. Es obligatorio para service workers y Web Push.

### 3. Primer deploy

1. Pusheá la rama `hostinger`.
2. Esperá a que Hostinger Git actualice `public_html/mi-entrenamiento` y a que corra el cron de 5 minutos (mirá el log en `~/deploy-sync.log` desde el Administrador de archivos si hace falta).
3. `sync.php` crea automáticamente `public_html/index.php`, `public_html/.htaccess`, los symlinks absolutos de assets y corre la **primera migración** sobre la base vacía. No tenés que tocar consola ni archivos del docroot.
4. Entrá a `https://tudominio.com/register`, registrá tu cuenta: el **primer usuario** queda admin y verificado. Luego entrá a `/admin`.

### 4. Después de cada cambio

- Local: `php artisan deploy:record --note "qué cambió"`, commit, push a `hostinger`.
- En Hostinger: el cron de sync aplica dependencias, caches y assets automáticamente.
- Si el deploy trae una migración nueva, `sync.php` **no la corre** (salvo base vacía). Entrá a **`/admin → Migraciones`** y tocá **Ejecutar migraciones pendientes**.
- Si algo queda cacheado, **`/admin → Caché`**.
- Revisá el estado del scheduler en **`/admin → Tareas programadas`**.

Detalle técnico completo (seguridad del docroot, verificación, rollback): `docs/deploy-git-hostinger.md`. Versiones de Laravel/PHP en Hostinger: `docs/VERSIONES-LARAVEL-HOSTINGER.md`.

---

## Configurar el correo SMTP desde el panel

1. Entrá a `https://tudominio.com/admin` → **Configuración → Correo (SMTP)**.
2. Para Hostinger:
   - Método: `SMTP`
   - Host: `smtp.hostinger.com`
   - Puerto `465` con `smtps` (SSL directo) o `587` con `smtp` (TLS/STARTTLS).
   - Usuario y contraseña: la casilla creada en hPanel (*Cuentas de correo*).
   - Remitente: esa misma casilla.
3. Guardá y tocá **Enviar mail de prueba**.

Los mails de verificación y restablecimiento de contraseña salen automáticamente por ahí.

---

## Web Push (VAPID) sin SDK de Firebase

Usa el estándar Web Push con claves VAPID; el endpoint de Chrome ya es de Google (`fcm.googleapis.com`). Todo se configura desde `/admin/configuracion`:

- **Camino A (recomendado):** pestaña **Push → Generar claves VAPID**, activar el interruptor global y guardar.
- **Camino B (Firebase Console):** Configuración del proyecto → Cloud Messaging → Certificados de Web Push; pegá pública y privada en el panel.

Para probar como usuario: `/dashboard?tab=perfil` → **Activar push en este dispositivo**, aceptar el permiso y agregar recordatorios. En iPhone (iOS 16.4+) requiere abrir en Safari y **Agregar a pantalla de inicio**; en Android funciona directo en Chrome.

---

## Tests

```bash
php artisan test
```
