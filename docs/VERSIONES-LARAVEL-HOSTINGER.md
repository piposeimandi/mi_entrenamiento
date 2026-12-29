# Version de Laravel y PHP en Hostinger

Esta plantilla **no fija la version de Laravel**: cada proyecto elige la suya.
Lo unico que cambia respecto de la version es que binario de PHP usan los cron y
los comandos manuales en Hostinger.

## Resumen

| Version | PHP minimo | PHP recomendado en Hostinger | Impacto en comandos |
| --- | --- | --- | --- |
| **Laravel 12** | PHP 8.2+ | PHP del sistema (8.2) | `php artisan` y `composer` funcionan con el `php` por defecto. Ideal si no hace falta nada de Laravel 13. |
| **Laravel 13** | PHP 8.3+ (Symfony 8 pide 8.4.1+) | `/opt/cloudlinux/alt-php85/root/usr/bin/php` o el alt-phpXX mas alto disponible | Hay que invocar siempre el binario explicito: el `php` y el `composer` del sistema (8.2) son demasiado viejos. |

## Por que Laravel 12 encaja mejor por defecto en Hostinger

Hostinger Cloud trae un PHP del sistema que hoy suele ser **8.2**, y el wrapper
`composer` usa ese mismo PHP. Con **Laravel 12** (PHP 8.2+) los comandos
estandar (`php artisan ...`, `composer install`, `php artisan schedule:run`)
corren sin configuracion extra.

Con **Laravel 13** (que exige PHP mas nuevo) aparecen dos problemas distintos:

1. `composer install` falla si lo ejecuta el PHP del sistema.
2. En los cron de hPanel, llamar `php artisan` a secas corre el PHP 8.2 y falla
   aunque el proyecto este bien.

Por eso, para Laravel 13 (o cualquier proyecto que pida PHP > 8.2):

- Confirmar los binarios disponibles:

  ```bash
  ls /opt/cloudlinux/
  /opt/cloudlinux/alt-php85/root/usr/bin/php -v
  ```

- Usar ese path **en los dos cron** (el de `sync.php` y el de `schedule:run`).
  `sync.php` usa `PHP_BINARY` para llamar a `artisan` y `composer`, asi que con
  el cron apuntando al binario correcto no hace falta tocar nada mas.
- Si se corre algo por SSH, usar tambien el binario explicito:

  ```bash
  /opt/cloudlinux/alt-php85/root/usr/bin/php artisan migrate --force
  ```

## Como se elige en un proyecto

1. En `composer.json`, el `require.php` declara el minimo real del proyecto.
2. Si el proyecto usa una herramienta que lee version de PHP, agregar
   `.php-version` con la version elegida (por ejemplo `8.2` o `8.4`).
3. En los cron de hPanel definir `<PHP_BIN>` segun la tabla:

   ```cron
   # Laravel 12 con PHP del sistema
   */5 * * * *  php /home/USUARIO/domains/{{DOMINIO}}/public_html/{{SUBDIR}}/deploy/hostinger/sync.php

   # Laravel 13 con PHP alternativo
   */5 * * * *  /opt/cloudlinux/alt-php85/root/usr/bin/php /home/USUARIO/domains/{{DOMINIO}}/public_html/{{SUBDIR}}/deploy/hostinger/sync.php
   ```

   Lo mismo para `schedule:run`, siempre con `cd` a la raiz del proyecto.
4. Si el cron no encuentra `php` en el PATH, poner la ruta absoluta del PHP del
   sistema (`/usr/local/bin/php` o la que indique el host).

## Recomendacion

- **Default para proyectos nuevos: Laravel 12.** Menos friccion con el PHP y
  los comandos del host; la plantilla funciona tal cual con `php` del sistema.
- **Laravel 13: solo si el proyecto lo necesita.** Todo sigue funcionando igual,
  pero el binario alt-php explicito deja de ser opcional en los cron.
