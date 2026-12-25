#!/bin/sh
set -e

# Installe les dépendances au premier démarrage
if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --no-progress
fi

exec "$@"
