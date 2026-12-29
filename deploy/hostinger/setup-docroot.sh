#!/usr/bin/env bash
#
# Crea (o repara) los symlinks del docroot de Hostinger.
#
# Por que existe:
#
#   El deploy por Git de Hostinger clona el proyecto en public_html/mi-entrenamiento/,
#   DENTRO del area servible por HTTP. El `.htaccess` del docroot niega
#   mi-entrenamiento/ y deja pasar solo los assets, que se sirven por symlink desde la
#   raiz del docroot. Escribir esos symlinks a mano es facil de romper: un
#   `ln -s mi-entrenamiento/public/css/filament css/filament` desde public_html/ crea un
#   destino relativo que se resuelve desde public_html/css/ y apunta a la
#   nada. El asset da 404, el navegador se queda sin CSS y parece un bug de la
#   app.
#
#   Este script calcula las rutas ABSOLUTAS a partir de su propia ubicacion y
#   usa `readlink -f` para verificar. Es idempotente: se puede correr todas las
#   veces que haga falta.
#
# Uso, desde cualquier lado:
#
#   bash /home/USUARIO/domains/DOMINIO/public_html/mi-entrenamiento/deploy/hostinger/setup-docroot.sh
#
# Antes de correrlo, `public/storage` tiene que existir (lo crea
# `php artisan storage:link`). Si falta, el script avisa y sigue con el resto.

set -uo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
DOCROOT="$(dirname "$APP_DIR")"

echo "App:     $APP_DIR"
echo "Docroot: $DOCROOT"

# El docroot tiene que llamarse public_html. Si no, abortamos: crear los
# symlinks en la raiz del dominio dejaria el proyecto servible sin la
# proteccion del .htaccess.
if [ "$(basename "$DOCROOT")" != "public_html" ]; then
    echo "ERROR: el docroot no parece ser public_html ($DOCROOT). Abortado." >&2
    exit 1
fi

fallo=0

crear_link() {
    local origen="$1"   # ruta absoluta real
    local destino="$2"  # ruta del symlink, relativa al docroot

    if [ ! -e "$origen" ]; then
        echo "FALTA: $origen no existe todavia. Correr el sync antes."
        return 1
    fi

    if [ -L "$destino" ]; then
        if [ "$(readlink -f "$destino" 2>/dev/null)" = "$(readlink -f "$origen")" ]; then
            echo "OK:    $destino ya apunta a $origen"
            return 0
        fi

        rm -f "$destino"
    elif [ -e "$destino" ]; then
        # Directorio real: se mueve a un backup con fecha, no se borra.
        mv "$destino" "$destino.viejo-$(date +%F_%H%M%S)"
        echo "Movido: $destino -> $destino.viejo-..."
    fi

    ln -s "$origen" "$destino"
    echo "Creado: $destino -> $origen"
}

cd "$DOCROOT"

crear_link "$APP_DIR/public/build"          "build"          || fallo=1
crear_link "$APP_DIR/public/images"         "images"         || fallo=1
crear_link "$APP_DIR/public/css/filament"   "css/filament"   || fallo=1
crear_link "$APP_DIR/public/js/filament"    "js/filament"    || fallo=1
crear_link "$APP_DIR/public/fonts/filament" "fonts/filament" || fallo=1
crear_link "$APP_DIR/public/storage"        "storage"        || fallo=1

echo
echo "=== Verificacion (tiene que mostrar contenido real, no HTML) ==="

for archivo in \
    "build/manifest.json" \
    "css/filament/filament/app.css" \
    "js/filament/filament/app.js" \
    "fonts/filament/filament/inter/index.css"
do
    if [ -f "$archivo" ]; then
        echo "OK:    $archivo"
    else
        echo "FALTA: $archivo"
        fallo=1
    fi
done

echo
if [ "$fallo" -ne 0 ]; then
    echo "Hay symlinks o archivos faltantes. Nada se rompio; revisar la salida de arriba."
    exit 1
fi

echo "Docroot listo."
