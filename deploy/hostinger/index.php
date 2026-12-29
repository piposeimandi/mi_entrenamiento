<?php

/**
 * Front controller del docroot de Hostinger.
 *
 * Como la herramienta Git de Hostinger clona dentro de public_html, el
 * proyecto queda en `public_html/mi-entrenamiento/`: esta dentro del area servible por
 * HTTP. Por eso el .htaccess del docroot tiene reglas de deny que el
 * `.htaccess` de Laravel no trae (esta en deploy/hostinger/htaccess-public-html.txt
 * y se escribe a mano en public_html/, una sola vez).
 *
 * La proteccion real NO son esas reglas: es que aca, en la raiz del docroot,
 * solo viven este archivo, el .htaccess y los symlinks de assets. Todo lo
 * sensible esta un nivel mas adentro.
 *
 * ESTE ARCHIVO va en public_html/. La copia del repositorio esta en
 * deploy/hostinger/index.php y se copia a mano, una sola vez.
 *
 * Si clonaste el proyecto en otra carpeta, cambialo en la linea de abajo.
 */
$proyecto = __DIR__.'/mi-entrenamiento';

if (! is_file($proyecto.'/public/index.php')) {
    // Fallar con un mensaje claro es mejor que una pantalla en blanco: si esto
    // aparece, el problema es la ruta, no la aplicacion.
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit("El proyecto no esta en {$proyecto}.\n\n"
        ."Revisa que la carpeta exista y que el nombre sea el correcto en este archivo.\n");
}

// El index.php real corre con __DIR__ apuntando a mi-entrenamiento/public, asi que las
// rutas de assets (Vite, Filament) se resuelven bien sin tocar nada.
require $proyecto.'/public/index.php';
