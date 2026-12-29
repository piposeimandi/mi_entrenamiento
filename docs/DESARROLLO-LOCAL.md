# Desarrollo local

Guía técnica para correr Mi Entrenamiento en tu computadora, ejecutar los tests y entender las piezas principales del proyecto.

## Requisitos

- PHP 8.2 o superior (probado con 8.5) con extensiones `pdo_sqlite`, `pdo_mysql` (opcional), `mbstring`, `openssl` y `curl`.
- Composer 2.
- Node.js 22+ (solo para compilar los assets con Vite).

## Puesta en marcha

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

> Si usás `php artisan serve`, levantalo con `PHP_CLI_SERVER_WORKERS=8`: con un solo proceso las conexiones de preconexión del navegador lo bloquean y la página parece no cargar.

Credenciales locales creadas por el seeder:

- Admin: `admin@example.com` / `password`
- App de usuario: `http://localhost:8000`
- Panel admin: `http://localhost:8000/admin`

Para probar correos en local, `MAIL_MAILER=log` deja los correos en `storage/logs/laravel.log`.

## Tests y calidad

```bash
php artisan test
./vendor/bin/pint --test
```

Las funcionalidades nuevas se cubren con tests Feature en `tests/Feature/` (por ejemplo `WorkoutProgressionTest.php`, `WorkoutFlowTest.php`, `HostingerMoldTest.php`).

## Estructura principal

- `app/Support/TrainingProgram.php`: catálogo de ejercicios, rutinas y plan base de flexiones (semana 15).
- `app/Services/WorkoutProgression.php`: progresión automática promediada (ventana de 3 sesiones, redondeo al medio punto).
- `app/Http/Controllers/WorkoutController.php`: pantalla principal, guardado de sesiones y exportación JSON.
- `resources/views/training/index.blade.php`: UI mobile-first con pestañas Entrenar / Ejercicios / Progreso / Perfil.
- `resources/views/manual/index.blade.php`: manual de usuario en `/manual`.
- `app/Filament/`: panel admin (`/admin`) con configuración en base de datos (`settings`), usuarios, migraciones, caché y tareas programadas.
- `app/Console/Commands/`: `push:send-scheduled`, `deploy:record` y `admin:create`.
- `bootstrap/app.php`: registro de la tarea programada `push:send-scheduled` con `withoutOverlapping()`.
- `deploy/hostinger/`: `sync.php`, proxy `index.php`, `.htaccess` del docroot y script de symlinks.
- `docs/`: instalación en Hostinger, deploy técnico, versiones de PHP/Laravel.

## Convenciones del molde Hostinger

- En Hostinger no hay SSH para el usuario: nada de pedir comandos `artisan` en el servidor. Las migraciones, caché y tareas se manejan desde `/admin`.
- Todo lo configurable vive en la tabla `settings` y se edita desde el panel; `.env` es solo infraestructura.
- Deploy: push a la rama `hostinger` → `sync.php` por cron cada 5 min → `schedule:run` cada 1 min.
- `public/build/` se versiona en git porque Hostinger no compila Vite.
- Después de cada commit relevante en local: `php artisan deploy:record --note "qué cambió"`.

## Tareas programadas

| Comando | Frecuencia | Qué hace |
| --- | --- | --- |
| `push:send-scheduled` | Cada minuto | Revisa los horarios de cada usuario (en su zona horaria) y envía push y/o correo respetando sus preferencias. |
| `deploy:record` | Manual / sync | Registra commit, rama y nota en `deploy_versions` para verlo en el panel. |
