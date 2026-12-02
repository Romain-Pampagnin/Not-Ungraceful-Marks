#!/bin/sh
# Préparation au démarrage du conteneur, puis lancement de la commande (serveur web ou planificateur).
set -e

# Le volume /app/storage contient la base SQLite, les journaux et les caches
mkdir -p storage/app storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views
[ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    php artisan migrate --force --no-interaction
fi

# Configuration lue une fois pour toutes depuis les variables d'environnement
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
