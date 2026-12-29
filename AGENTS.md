<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>

---

# Convenciones del proyecto (molde Hostinger sin SSH)

- **Hostinger no tiene SSH ni terminal para el usuario.** Nunca pedir comandos `php artisan …` ni `composer …` en el servidor. Todo mantenimiento va por botones/páginas en `/admin` (Migraciones, Caché, Tareas programadas) o por crons.
- **Deploy**: push a la rama `hostinger` → Hostinger Git en `public_html/mi-entrenamiento` → cron cada 5 min `deploy/hostinger/sync.php` (PHP plano) → cron cada 1 min `artisan schedule:run`.
- **No correr migraciones automáticamente** en `sync.php` salvo el bootstrap de una base vacía (`migrations` no existe). Las migraciones nuevas se aplican desde `/admin/database-migrations`.
- **`public/build/` se versiona en git** (Hostinger no compila Vite). `vendor/`, `.env`, `public/hot` y assets generados de Filament sí están ignorados.
- **Laravel 12 + PHP 8.2** (PHP del sistema de Hostinger). Los crons usan `/usr/local/bin/php`; no cambiar a Laravel 13 sin actualizar ambos crons al binario `/opt/cloudlinux/alt-php85/root/usr/bin/php`.
- **Tareas programadas**: comando en `app/Console/Commands`, registro en `bootstrap/app.php` `->withSchedule(...)` con `->withoutOverlapping()`, y alta en `App\Filament\Pages\ScheduledTasks::knownTasks()` para poder ejecutarla a mano desde el panel. Test Feature con `$this->artisan(...)->assertSuccessful()`.
- **Registro de deploy**: después de cada commit relevante en local, `php artisan deploy:record --note "…"` (tabla `deploy_versions`).
- **Configuración (sin `.env` para el usuario)**: todo lo configurable vive en la tabla `settings` (`App\Support\Settings`) editable desde `/admin/configuracion` o `/admin/settings`; los secretos se guardan cifrados. El `.env` es solo infraestructura. Toda integración externa nueva debe exponer su configuración y una prueba desde el panel (SMTP con mail de prueba, VAPID con generación de claves y push de prueba, plantillas de mensajes y configuración general).
- **Bootstrap inicial sin consola**: el primer usuario registrado queda como admin y verificado; el primer deploy crea las tablas si la base está vacía.
- **UI**: Blade + JS vanilla mobile-first en `resources/views/training/index.blade.php`; el panel admin usa Filament 5. El manual de usuario vive en `/manual` (`resources/views/manual/index.blade.php`).
- **Documentación**: `README.md` es público y no técnico (qué es, para qué sirve, beneficios y enlaces); lo técnico va aparte en `docs/`. Mantener `docs/INSTALACION-HOSTINGER.md` (instalación paso a paso sin SSH), `docs/DESARROLLO-LOCAL.md` (local, tests, estructura y tareas programadas) y `docs/deploy-git-hostinger.md` al día cuando cambie el flujo.
