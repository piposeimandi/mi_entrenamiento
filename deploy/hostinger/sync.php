<?php

/**
 * Sincroniza el host despues de que la herramienta Git de Hostinger despliegue.
 *
 * PHP plano, a proposito, sin bootstrap de Laravel. La razon es concreta: si el
 * repo agregado un paquete y vendor/ todavia no lo tiene, `php artisan` peta al
 * arrancar y nunca llega a correr composer. Un script que no depende del
 * framework puede arreglar justamente ese caso.
 *
 * Lo corre el cron (hPanel > Avanzado > Cronjobs), no una persona.
 *
 * Que hace:
 *   1. Toma un lock: dos cron solapados no se pisan.
 *   2. Lee el commit actual y el hash de composer.lock.
 *   3. Si NO cambiaron, sale en silencio. Es el caso normal: el cron corre cada
 *      5 minutos y 4 de cada 5 no hay nada que hacer.
 *   4. Si cambiaron, entra en mantenimiento y corre:
 *        - composer install (vendor esta en .gitignore, el deploy no lo trae)
 *        - optimize:clear (los caches de config y rutas quedan viejos con el
 *          codigo nuevo, y el checklist corre `optimize`, o sea que hay cache)
 *   5. Anota el commit y la rama en deploy_versions y escribe version.json, que
 *      es lo que despues lee el panel.
 *
 * Migraciones: no corre migraciones nuevas automaticamente (son DDL sobre
 * produccion). La unica excepcion es el bootstrap de una base vacia: si la
 * tabla `migrations` todavia no existe, corre `migrate --force` una vez para
 * poder levantar el panel sin SSH. Despues, las migraciones pendientes se
 * aplican desde /admin/database-migrations, que deja registro de quien.
 */
$proyecto = dirname(__DIR__, 2);

// ------------------------------------------------------------------
// Configuracion
// ------------------------------------------------------------------

// Dejar en false: las migraciones las corre una persona desde el panel.
// Poner en true si quiere que el deploy sea totalmente automatico, sabiendo
// que un fallo a mitad deja el sitio en mantenimiento sin que nadie mire.
const AUTO_MIGRATE = false;

// La herramienta Git de Hostinger deja el repo en HEAD DESPRENDIDO: hace
// checkout de un commit suelto, no de la rama. En ese estado
// `git rev-parse --abbrev-ref HEAD` devuelve literalmente "HEAD", asi que
// deploy:record no puede deducir la rama y el historial del panel queda con una
// columna Rama que no dice nada.
//
// No alcanza con preguntar "que rama remota apunta a HEAD": otras ramas y la rama de deploy apuntan al MISMO commit cada vez que hostinger se actualiza
// por fast-forward, y quedarse con la primera que devuelva git es inventar. La
// rama se declara, que es donde vive la configuracion del deploy.
const DEPLOY_BRANCH = 'hostinger';

const LOCK_PATH = '/tmp/mi-entrenamiento-deploy-sync.lock';
const STATE_PATH = '/tmp/mi-entrenamiento-deploy-sync-state.json';

// El PHP que corre este script (PHP_BINARY) es el unico que sirve para
// artisan y composer. Si el proyecto usa Laravel 12, el PHP del sistema (8.2)
// alcanza; si pide una version mas nueva (Laravel 13 / Symfony 8), el cron
// tiene que llamar a este script con el binario alterno
// (/opt/cloudlinux/alt-phpXX/root/usr/bin/php). El wrapper `composer` de
// Hostinger tiene el shebang al PHP del sistema, asi que se invoca a traves
// de este mismo binario.
$PHP = escapeshellarg(getenv('PHP_BIN') ?: PHP_BINARY);
$COMPOSER = getenv('COMPOSER_BIN') ?: '/usr/local/bin/composer';

// ------------------------------------------------------------------

function registrar(string $linea): void
{
    $log = getenv('HOME').'/deploy-sync.log';
    @file_put_contents($log, '['.date('Y-m-d H:i:s').'] '.$linea.PHP_EOL, FILE_APPEND);
}

function correr(string $comando, string $cwd): array
{
    $descriptores = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proceso = proc_open($comando, $descriptores, $pipes, $cwd);

    if (! is_resource($proceso)) {
        return [127, 'no se pudo ejecutar'];
    }

    $salida = stream_get_contents($pipes[1]);
    $errores = stream_get_contents($pipes[2]);

    fclose($pipes[1]);
    fclose($pipes[2]);

    $codigo = proc_close($proceso);

    return [$codigo, trim($salida."\n".$errores)];
}

function git(string $args, string $cwd): ?string
{
    [$codigo, $salida] = correr('git '.$args.' 2>/dev/null', $cwd);

    return $codigo === 0 && $salida !== '' ? $salida : null;
}

// ------------------------------------------------------------------
// 1. Lock: si otro sync esta corriendo, este sale sin hacer nada.
// ------------------------------------------------------------------

$lock = @fopen(LOCK_PATH, 'c');

if ($lock === false) {
    registrar('No se pudo abrir el lock en '.LOCK_PATH);

    exit(0);
}

if (! flock($lock, LOCK_EX | LOCK_NB)) {
    registrar('Omitido: habia otro sync corriendo.');
    exit(0);
}

// ------------------------------------------------------------------
// 2. Estado actual
// ------------------------------------------------------------------

$commit = git('rev-parse HEAD', $proyecto);

if ($commit === null) {
    registrar('No se pudo leer el commit. Revisar que git funcione en el host.');
    exit(0);
}

$composerLock = $proyecto.'/composer.lock';
$hashLock = is_file($composerLock) ? sha1_file($composerLock) : null;

$anterior = is_file(STATE_PATH)
    ? json_decode((string) file_get_contents(STATE_PATH), true)
    : [];

$anterior = is_array($anterior) ? $anterior : [];

$cambioCodigo = ($anterior['commit'] ?? null) !== $commit;
$cambioDependencias = ($anterior['composer_lock'] ?? null) !== $hashLock;

// ------------------------------------------------------------------
// 3. Nada que hacer: el caso normal
// ------------------------------------------------------------------

if (! $cambioCodigo && ! $cambioDependencias) {
    flock($lock, LOCK_UN);
    fclose($lock);

    exit(0);
}

$motivo = [];

if ($cambioCodigo) {
    $motivo[] = 'codigo '.substr($anterior['commit'] ?? '?', 0, 7).' -> '.substr($commit, 0, 7);
}

if ($cambioDependencias) {
    $motivo[] = 'composer.lock cambio';
}

registrar('Sync: '.implode(', ', $motivo));

// ------------------------------------------------------------------
// 4. Mantenimiento
// ------------------------------------------------------------------
// El sitio queda en "en mantenimiento" mientras se tocan las dependencias.
// Si composer falla a mitad, el vendor puede quedar incompleto y sin esto el
// proximo visitante se comeria un error feo en vez de una pantalla util.

correr($PHP.' artisan down --render="errors::503"', $proyecto);

try {
    // --- Dependencias ---------------------------------------------------
    if ($cambioDependencias || ! is_file($proyecto.'/vendor/autoload.php')) {
        registrar('composer install');

        [$codigo, $salida] = correr(
            $PHP.' '.escapeshellarg($COMPOSER).' install --no-dev --optimize-autoloader --no-interaction --quiet',
            $proyecto
        );

        if ($codigo !== 0) {
            registrar('FALLO composer: '.$salida);
            registrar('El sitio queda en mantenimiento. Revisar a mano: '.$proyecto);

            exit(1);
        }
    }

    if (! is_file($proyecto.'/vendor/autoload.php')) {
        registrar('FALLO: vendor/autoload.php no existe despues de composer install.');
        registrar('El sitio queda en mantenimiento. Revisar a mano.');

        exit(1);
    }

    // --- Caches ---------------------------------------------------------
    // El checklist corre `php artisan optimize`, que cachea config y rutas.
    // Con codigo nuevo esos caches estan viejos y el sitio puede arrancar con
    // rutas de la version anterior.
    registrar('optimize:clear');
    correr($PHP.' artisan optimize:clear --no-interaction', $proyecto);

    // --- Assets de Filament (panel /admin) ------------------------------
    // public/build (Vite) viaja con el repo para este despliegue automatico,
    // pero los assets de Filament no: los genera el framework y viven en
    // public/, que estan ignorados. Si no se regeneran, el panel queda sin
    // estilos despues de cada actualizacion.
    registrar('filament:assets');
    [$codigoAssets, $salidaAssets] = correr(
        $PHP.' artisan filament:assets --no-interaction',
        $proyecto
    );

    if ($codigoAssets !== 0) {
        registrar('FALLO filament:assets: '.$salidaAssets);
    }

    // --- Docroot sin SSH: index.php, .htaccess y symlinks absolutos --------
    // En Hostinger no hay terminal: el deploy Git deja el proyecto en
    // public_html/mi-entrenamiento y el docroot necesita el proxy, el
    // .htaccess de proteccion y los symlinks de assets. Se crean aca una sola
    // vez (si faltan) para que el primer deploy quede servible sin tocar nada.
    $docroot = dirname($proyecto);

    $archivosDocroot = [
        'index.php' => 'deploy/hostinger/index.php',
        '.htaccess' => 'deploy/hostinger/htaccess-public-html.txt',
    ];
    foreach ($archivosDocroot as $destino => $origen) {
        $rutaDestino = $docroot.'/'.$destino;
        $rutaOrigen = $proyecto.'/'.$origen;
        if (! file_exists($rutaDestino) && is_file($rutaOrigen)) {
            @copy($rutaOrigen, $rutaDestino);
            registrar('docroot: copiado '.$destino);
        }
    }

    correr($PHP.' artisan storage:link --no-interaction', $proyecto);

    $enlaces = [
        'build' => 'public/build',
        'images' => 'public/images',
        'css/filament' => 'public/css/filament',
        'js/filament' => 'public/js/filament',
        'fonts/filament' => 'public/fonts/filament',
        'storage' => 'public/storage',
    ];
    foreach ($enlaces as $destinoRel => $origenRel) {
        $origen = $proyecto.'/'.$origenRel;
        $destino = $docroot.'/'.$destinoRel;
        if (! file_exists($origen)) {
            continue;
        }
        if (is_link($destino) || file_exists($destino)) {
            continue;
        }
        $padre = dirname($destino);
        if (! is_dir($padre)) {
            @mkdir($padre, 0755, true);
        }
        if (@symlink($origen, $destino)) {
            registrar('docroot: symlink '.$destinoRel.' -> '.$origen);
        } else {
            registrar('FALLO symlink '.$destinoRel);
        }
    }

    // --- Registro de la version -----------------------------------------
    registrar('deploy:record');
    correr(
        $PHP.' artisan deploy:record --no-interaction --branch '.escapeshellarg(DEPLOY_BRANCH).' --note "sync automatico"',
        $proyecto
    );

    // --- Bootstrap: primera migracion sobre base vacia ---------------------
    // Sin SSH no habria forma de crear las tablas iniciales antes de que exista
    // un admin que use /admin/database-migrations. Solo corre si la tabla
    // `migrations` no existe; despues las migraciones son manuales desde el
    // panel.
    if (! AUTO_MIGRATE) {
        [$codigoStatus, $salidaStatus] = correr($PHP.' artisan migrate:status --no-interaction', $proyecto);

        if ($codigoStatus !== 0 && str_contains($salidaStatus, 'Migration table not found')) {
            registrar('bootstrap migrate (base vacia)');
            [$codigo, $salida] = correr($PHP.' artisan migrate --force --no-interaction', $proyecto);

            if ($codigo !== 0) {
                registrar('FALLO bootstrap migrate: '.$salida);
                registrar('El sitio queda en mantenimiento. Revisar a mano.');
                exit(1);
            }
        }
    }

    // --- Migraciones, solo si se pidio ------------------------------------
    if (AUTO_MIGRATE) {
        registrar('migrate (AUTO_MIGRATE)');
        [$codigo, $salida] = correr($PHP.' artisan migrate --force --no-interaction', $proyecto);

        if ($codigo !== 0) {
            registrar('FALLO migrate: '.$salida);
            registrar('El sitio queda en mantenimiento. Revisar a mano.');

            exit(1);
        }
    }

    file_put_contents(STATE_PATH, json_encode([
        'commit' => $commit,
        'composer_lock' => $hashLock,
        'synced_at' => date('c'),
    ]));

    registrar('Sync OK en '.substr($commit, 0, 7));
} finally {
    correr($PHP.' artisan up', $proyecto);

    flock($lock, LOCK_UN);
    fclose($lock);
}

exit(0);
