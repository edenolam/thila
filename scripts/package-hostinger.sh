#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
project_dir=$(pwd)
build_dir=$(mktemp -d)
container_id=
cleanup() {
    if [ -n "$container_id" ]; then docker rm "$container_id" >/dev/null; fi
    rm -rf "$build_dir"
}
trap cleanup EXIT HUP INT TERM

docker build --target production -t thila-hostinger-package .
container_id=$(docker create --entrypoint /bin/true thila-hostinger-package)
mkdir -p "$build_dir/thila" "$project_dir/dist"
docker cp "$container_id:/var/www/html/." "$build_dir/thila/"
mv "$build_dir/thila/public" "$build_dir/public_html"
rm -rf "$build_dir/thila/var"
mkdir -p "$build_dir/thila/var" "$build_dir/public_html/uploads/images"
# Le choix PHP est propre à cette livraison Hostinger, sans toucher au Docker local.
cat > "$build_dir/hostinger-php.conf" <<'PHP_HANDLER'
<FilesMatch "\.php$">
    SetHandler application/x-lsphp84
</FilesMatch>
PHP_HANDLER
cat "$build_dir/public_html/.htaccess" >> "$build_dir/hostinger-php.conf"
mv "$build_dir/hostinger-php.conf" "$build_dir/public_html/.htaccess"
# Le projet Symfony et ses dépendances restent hors de public_html.
sed "s@dirname(__DIR__).'/vendor/autoload_runtime.php'@dirname(__DIR__).'/thila/vendor/autoload_runtime.php'@" "$build_dir/public_html/index.php" > "$build_dir/index.php"
mv "$build_dir/index.php" "$build_dir/public_html/index.php"
sed -e 's/^APP_ENV=dev$/APP_ENV=prod/' -e 's/^APP_SECRET=.*/APP_SECRET=/' "$build_dir/thila/.env" > "$build_dir/production.env"
mv "$build_dir/production.env" "$build_dir/thila/.env"
cat > "$build_dir/INSTALLATION.txt" <<'END'
THILA - hébergement PHP Hostinger
Conserver thila/ et public_html/ comme dossiers voisins.
Configurer thila/.env.local AVANT d'exposer le domaine : APP_ENV=prod, APP_DEBUG=0,
APP_SECRET aléatoire, DEFAULT_URI, DATABASE_URL, SMTP et adresses de contact.
Ajouter PUBLIC_DIR="%kernel.project_dir%/../public_html".
Depuis thila/ : php bin/console doctrine:migrations:migrate --no-interaction,
php bin/console app:seed-content et php bin/console app:create-admin.
Accorder au processus PHP l'écriture sur thila/var et public_html/uploads/images.
Ne pas écraser les photos ni .env.local lors d'une mise à jour.
Voir thila/docs/hostinger.md pour les instructions détaillées.
END
# Aucun secret local, aucune base ou photo téléversée n’est inclus dans l’image.
tar -czf "$project_dir/dist/thila-hostinger.tar.gz" -C "$build_dir" thila public_html INSTALLATION.txt
printf '\nArchive créée : %s/dist/thila-hostinger.tar.gz\n' "$project_dir"
