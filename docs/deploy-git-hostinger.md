# Deploy automatico en Hostinger desde GitHub

Guia para publicar y mantener un proyecto Laravel en Hostinger con deploy
automatico desde GitHub: `push` a una rama, la herramienta Git de Hostinger
trae el commit, un cron aplica el resto (dependencias, caches, assets) sin que
nadie entre al servidor.

Sale del deploy real de un proyecto Laravel en Hostinger (`tu-dominio.com`).
Sirve para los dos casos, y no son el mismo trabajo:

- **Caso A**: el proyecto ya esta en el host, subido por FTP.
- **Caso B**: el proyecto es nuevo y no hay nada en el host.

Los archivos que hay que copiar viven en `deploy/hostinger/`. La carpeta es
autocontenida: se copia entera a cada proyecto.

---

## Camino rapido

1. **Rama de deploy dedicada.** Una rama que sea la unica que Hostinger mira
   (aca: `hostinger`). El trabajo diario va en la rama de trabajo y se mergea
   fast-forward cuando esta verde. Nunca apuntes el deploy a la rama de trabajo:
   cada commit tuyo se publicaria solo, incluidos los que estan a medias.
2. **Copia `deploy/hostinger/`** al proyecto y ajusta lo proyecto-especifico
   (tabla en *Que se adapta por proyecto*).
3. **Versiona `public/build`.** El host no tiene Node, asi que los assets de
   Vite tienen que viajar en el repo.
4. **hPanel > Git**: conecta el repo, elegi la rama, y como directorio de
   instalacion `public_html/<subdir>` — **tiene que estar vacio**. Activa la
   implementacion automatica.
5. **Escribe a mano** `public_html/index.php` y `public_html/.htaccess`, copiando
   `deploy/hostinger/index.php` y `deploy/hostinger/htaccess-public-html.txt`.
   Van una sola vez, no los toca el deploy.
6. **Arma los symlinks**: `bash deploy/hostinger/setup-docroot.sh`.
7. **Cron**: dos trabajos en hPanel (ver *Los dos cron*).

---

## Que se adapta por proyecto

El nombre del subdirectorio (`mi-entrenamiento`) aparece en los archivos principales: Si no
coinciden los tres, el deploy queda a medias de una forma que no se ve:

| Archivo | Que cambiar |
|---|---|
| `htaccess-public-html.txt` | `RewriteRule ^mi-entrenamiento($\|/) - [F,L]` -> el nombre del subdir |
| `index.php` (el proxy) | `__DIR__ . '/mi-entrenamiento'` -> el nombre del subdir |
| `sync.php` | `DEPLOY_BRANCH` -> la rama que mira Hostinger |
| `sync.php` | `LOCK_PATH` y `STATE_PATH`: reemplazar `mi-entrenamiento` por el nombre del proyecto (ver trampa 6) |
| `sync.php` | El paso `filament:assets`: borralo si el proyecto no usa Filament |
| `setup-docroot.sh` | Nada. Detecta las rutas solo a partir de su ubicacion |

Convencion sugerida para el subdir: `<proyecto>-app` (ej. `mi-entrenamiento`,
`ventas-app`). Corto, sin espacios, y no choca con `public_html` ni con el
nombre del dominio.

---

## Como funciona cada pieza

| Archivo | Rol |
|---|---|
| `sync.php` | El que hace el trabajo despues del deploy. PHP plano, **sin bootstrap de Laravel**: si el repo agrego un paquete y `vendor/` todavia no lo tiene, `php artisan` peta al arrancar y nunca llegaria a correr composer. Justamente el caso que tiene que arreglar |
| `index.php` | Proxy del docroot: carga `<subdir>/public/index.php`. Existe porque el proyecto no puede vivir en la raiz del docroot |
| `htaccess-public-html.txt` | Proteccion del docroot. Sin esto, el `.env` con las credenciales de produccion es descargable |
| `setup-docroot.sh` | Crea (o repara) los symlinks de los assets. Idempotente |
| `public/build` (en git) | Los assets de Vite. El host no tiene Node |
| `public/` de Filament (generado) | Los assets del panel. Los regenera el sync |

### Por que el proyecto no vive en la raiz del docroot

La herramienta Git de Hostinger exige que el directorio de instalacion este
**completamente vacio**. Por eso el proyecto se clona en `public_html/<subdir>/`,
o sea **dentro** del area servible por HTTP. Ahi el `.htaccess` de Laravel no
alcanza: solo reescribe a `index.php` lo que **no** es un archivo real
(`RewriteCond %{REQUEST_FILENAME} !-f`). Un `GET /.env` encuentra un archivo
real, no se reescribe, y Apache lo sirve.

De ahi las tres reglas del `.htaccess` del docroot, en orden: el subdir no se
sirve nunca, los dotfiles no se sirven nunca (`.well-known` queda afuera a
proposito: es donde vive ACME/SSL), y los archivos sueltos del proyecto
(`artisan`, `composer.*`, `package*.json`, `phpunit.xml`, `version.json`) se
niegan por nombre.

### Los assets: symlinks, no copias

El docroot sirve `build/`, `images/`, `css/filament/`, `js/filament/`,
`fonts/filament/` y `storage/` como **symlinks** hacia `<subdir>/public/...`.
Son archivos reales para Apache, asi que la reescritura los deja servirse. El
symlink `images/` (capturas del manual de usuario) lo crea el propio `sync.php`
y tambien `setup-docroot.sh`.

No los escribas a mano. `ln -s` resuelve el destino **relativo a la carpeta del
propio symlink**: un `ln -s mi-entrenamiento/public/css/filament css/filament` desde
`public_html/` apunta a `public_html/css/mi-entrenamiento/...`, que no existe. El asset da
404, el navegador se queda sin CSS y parece un bug de la aplicacion. El script
usa rutas absolutas y valida con `readlink -f`.

---

## Las trampas

Esto es lo que costo tiempo. Vale leerlo entero antes de empezar.

| # | Sintoma | Causa | Arreglo |
|---|---|---|---|
| 1 | `composer` o `artisan` fallan con "requires PHP >= ..." | El `php` y el `composer` del host son el PHP del sistema (8.2), y el proyecto pide mas (tipico de Laravel 13) | Usa el binario alternativo explicito en los cron; con Laravel 12 no hace falta (ver docs/VERSIONES-LARAVEL-HOSTINGER.md) |
| 2 | El panel queda sin estilos | Los assets de Filament no viajan en git: los genera el framework | `php artisan filament:assets` en el sync |
| 3 | Assets en 404 y el CSS "no carga" | Symlink con destino relativo | Rutas absolutas + `readlink -f` |
| 4 | El deploy trae codigo nuevo pero nada mas cambia | Falta el cron: el codigo viaja, pero composer, caches y assets no | Los dos cron (ver abajo) |
| 5 | La columna "Rama" del historial dice `HEAD` | La herramienta Git de Hostinger hace **checkout de un commit suelto**, no de la rama: el repo queda en detached HEAD y `git rev-parse --abbrev-ref HEAD` devuelve literalmente `HEAD` | Pasa la rama explicita (`--branch`), no la deduzcas |
| 6 | Un proyecto deja de sincronizar de golpe, "habia otro sync corriendo" | `LOCK_PATH` y el log estan en `/tmp` y `$HOME`: dos proyectos en la misma cuenta comparten archivo | Nombra el lock y el log con el proyecto |
| 7 | Un archivo que la app escribe aparece modificado en cada deploy | La herramienta Git hace checkout **forzado**: pisa las modificaciones locales | No trackees lo que la app genera, o `git update-index --skip-worktree <archivo>` |
| 8 | `git` no muestra los cron que si existen | En Cloud hosting los trabajos de hPanel no viven en el crontab del usuario | Confia en hPanel, no en `crontab -l` |
| 9 | El docroot tiene un `.git` adentro | Un clone anterior en la raiz del docroot | Borralo. La regla de dotfiles lo tapa, pero el `<FilesMatch>` de respaldo no lo cubre (matchea nombres de archivo, no directorios) |

### Trampa 1, con el detalle que importa

El binario de PHP entra por dos puertas, y arreglar una sola no alcanza.

En el host, `php -v` puede dar 8.2. Si el proyecto usa Laravel 12 ese PHP
alcanza; si usa Laravel 13 (o pide mas) hace falta el binario alternativo.
El binario bueno vive bajo
`/opt/cloudlinux/`, y el nombre cambia segun la version disponible:

```bash
ls /opt/cloudlinux/                                  # elegí el alt-phpXX mas alto
/opt/cloudlinux/alt-phpXX/root/usr/bin/php -v        # confirma la version real
```

Ese path va explicito en los cron. Pero `sync.php` necesita un segundo cinturon:
usa `PHP_BINARY` (el binario que lo ejecuta) para llamar a `artisan` y a
`composer`, asi que si el cron llama a `php sync.php` a secas, el 8.2 vuelve a
entrar por adelante y el arreglo no sirve de nada.

El modo de falla, si esto esta mal, no es una caida: `artisan down` falla, todo
lo demas falla, el script sale con `exit(1)` — y `exit()` **no ejecuta el
`finally`**, asi que ni siquiera pasa por `artisan up`. El estado nunca se
actualiza y el sync reintenta cada 5 minutos para siempre, con codigo nuevo,
assets viejos y nadie enterandose.

`sync.php` acepta `PHP_BIN` y `COMPOSER_BIN` por entorno si en algun host la
ruta cambia.

---

## Los dos cron

En hPanel > Avanzado > Cronjobs. Ajusta `USUARIO`, `DOMINIO` y `<subdir>`:

```cron
*/5 * * * *  /opt/cloudlinux/alt-php85/root/usr/bin/php /home/USUARIO/domains/DOMINIO/public_html/<subdir>/deploy/hostinger/sync.php

* * * * *    cd /home/USUARIO/domains/DOMINIO/public_html/<subdir> && /opt/cloudlinux/alt-php85/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

El primero aplica el deploy. El segundo corre el scheduler de Laravel, que
**necesita el `cd`**: `schedule:run` tiene que ejecutarse desde la raiz del
proyecto. Sin el segundo, no se ejecuta nada programado en el proyecto
(recordatorios, tareas de mantenimiento, lo que sea que tenga en `withSchedule`).

El de 5 minutos es barato cuando no hay nada que hacer: lee el commit, lo compara
con su estado guardado y sale en milisegundos.

---

## Caso A: el proyecto ya esta en el host (viene de FTP)

El orden importa: primero el deploy nuevo tiene que estar sano, recien despues
se apaga el viejo.

1. **Verifica que el docroot del dominio sea `public_html`.** Es el valor normal
   de Hostinger; si el dominio apuntaba a otro lado, cambialo en hPanel.
2. Segui el *Camino rapido* completo.
3. **Copia el `.env` viejo** al `<subdir>`, o escribilo de nuevo desde hPanel >
   Bases de datos. Revisa `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false` y
   `DB_*`.
4. **Corre a mano, una vez**, desde SSH y con el binario correcto:

   ```bash
   cd ~/domains/DOMINIO/public_html/<subdir>
   PHP_BIN=/opt/cloudlinux/alt-php85/root/usr/bin/php \
     /opt/cloudlinux/alt-php85/root/usr/bin/php deploy/hostinger/sync.php
   /opt/cloudlinux/alt-php85/root/usr/bin/php artisan storage:link
   /opt/cloudlinux/alt-php85/root/usr/bin/php artisan migrate --force
   ```

5. **Verifica desde afuera** (checklist de abajo) antes de tocar la app vieja.
6. **Saca la app vieja del arbol del dominio**, no la borres:

   ```bash
   cd ~/domains/DOMINIO
   mkdir -p ~/oldapp-YYYY-MM-DD
   for f in * .[!.]*; do
     case "$f" in public_html|.builds|.|..) continue;; esac
     mv -- "$f" ~/oldapp-YYYY-MM-DD/
   done
   ```

   `.builds` **no se toca**: es de la herramienta Git de Hostinger, no de la app.
   El `mv` es un rename (mismo disco, instantaneo) y te deja el rollback a mano.
   El borrado definitivo, unos dias despues y con el sitio verificado:
   `rm -rf ~/oldapp-YYYY-MM-DD`.

---

## Caso B: proyecto nuevo

1. Repo en GitHub con la rama de deploy ya pusheada, `.env` **fuera** del repo,
   `public/build` versionado y `vendor/` ignorado.
2. hPanel > Bases de datos: crea la base y el usuario.
3. hPanel > Git: conecta el repo, elegi la rama y el directorio
   `public_html/<subdir>` (vacio), activa la implementacion automatica.
4. Primer deploy: dispara el que crea el directorio de instalacion.
5. Escribi el `.env` en `<subdir>` (no en `public_html/`) y genera la clave:

   ```bash
   cd ~/domains/DOMINIO/public_html/<subdir>
   /opt/cloudlinux/alt-php85/root/usr/bin/php artisan key:generate
   ```

6. Escribi el proxy y el `.htaccess` en `public_html/`, arma los symlinks, corre
   el sync a mano y `migrate --force`.
7. Los dos cron.

---

## Migraciones: siempre a mano, nunca en el cron

`sync.php` tiene `AUTO_MIGRATE = false` y **eso no se cambia por comodidad**. Las
migraciones son DDL sobre produccion: si una falla a mitad, la base queda
inconsistente y el sitio en mantenimiento sin que nadie mire. Se corren a mano,
con alguien decidiendo, despues de un respaldo.

Si el proyecto tiene panel admin, eso se hace desde
`/admin/database-migrations` (recomendado: deja registro de quien). Si no, por
SSH con el binario correcto.

Esto tiene una consecuencia que conviene tener presente: un deploy puede traer
codigo que espera una columna que todavia no existe. Por eso el `.htaccess` y el
sync son dos cosas distintas, y por eso el deploy automatico se apaga y se
revisa, no se deja que decida solo.

---

## Verificacion

Nunca des un deploy por bueno porque el `git log` del host muestra el commit
nuevo. El commit dice que el codigo llego; no dice que el sitio funcione.

Desde afuera, con `curl`:

```bash
curl -s -o /dev/null -w "%{http_code}\n" https://DOMINIO/                    # 200
curl -s -o /dev/null -w "%{http_code}\n" https://DOMINIO/.env                 # 403
curl -s -o /dev/null -w "%{http_code}\n" https://DOMINIO/<subdir>/.env        # 403
curl -s -o /dev/null -w "%{http_code}\n" https://DOMINIO/.git/config          # 403
curl -s -o /dev/null -w "%{http_code}\n" https://DOMINIO/build/manifest.json  # 200
```

Y los assets **con su tipo de contenido**, que es lo que distingue un asset de
una pagina de error servida con 200:

```bash
curl -sI https://DOMINIO/css/filament/filament/app.css | grep -i content-type  # text/css
curl -sI https://DOMINIO/js/filament/filament/app.js   | grep -i content-type  # javascript
```

Un asset roto se ve como un panel sin estilos, no como un error. Por eso se
mira el `Content-Type`, no solo el codigo.

### Que el deploy sea automatico de verdad

Un `push` a la rama de deploy, y sin tocar el servidor:

```bash
cd ~/domains/DOMINIO/public_html/<subdir>
cat version.json      # o el artefacto que registre el deploy
tail -5 ~/deploy-sync.log
```

Si el registro avanzo solo, el circuito esta cerrado. Si no avanzo, el problema
esta en el cron o en el binario de PHP (trampas 1, 4 y 6) y el log dice cual.

---

## Checklist

- [ ] Rama de deploy dedicada, distinta de la rama de trabajo
- [ ] `public/build` en git; `vendor/` y `.env` ignorados
- [ ] El nombre del subdir coincide en `htaccess-public-html.txt`, `index.php` y `sync.php`
- [ ] `DEPLOY_BRANCH` en `sync.php` apunta a la rama correcta
- [ ] `LOCK_PATH` y el log llevan el nombre del proyecto
- [ ] El paso de `filament:assets` esta solo si el proyecto usa Filament
- [ ] `public_html/index.php` y `public_html/.htaccess` escritos a mano
- [ ] `setup-docroot.sh` corrido y verificacion en verde
- [ ] No queda ningun `.git` dentro del docroot
- [ ] Los dos cron con el PHP correcto (del sistema para Laravel 12, alt-php explicito para Laravel 13)
- [ ] `curl` de `.env`, `<subdir>/.env` y `.git/config` en 403
- [ ] Assets servidos con el `Content-Type` correcto
- [ ] Un `push` de prueba y el registro del deploy avanzo solo
- [ ] Migraciones corridas a mano, con respaldo y con registro de quien
- [ ] La app vieja, si existia, quedo guardada fuera del arbol web
