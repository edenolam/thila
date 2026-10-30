#!/bin/sh
set -eu
APP_SECRET=${APP_SECRET:-}
case "$APP_SECRET" in REPLACE_*|local-*) echo "Remplacer le secret de démonstration." >&2; exit 1;; esac
if [ "${APP_ENV:-}" != prod ] || [ "${#APP_SECRET}" -lt 32 ]; then
    echo "Configurer APP_ENV=prod et un APP_SECRET aléatoire de 32 caractères minimum." >&2
    exit 1
fi
mkdir -p var public/uploads/images
chown -R www-data:www-data var public/uploads/images
php bin/console cache:clear --env=prod --no-debug
exec docker-php-entrypoint "$@"
