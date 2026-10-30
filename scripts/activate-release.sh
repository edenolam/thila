#!/usr/bin/env bash
set -euo pipefail
# Ce script est envoyé sur stdin par deploy.sh. Tous les chemins ont été validés.
app_root=$1 public_dir=$2 release=$3 php_bin=$4
release_dir="$app_root/releases/$release"
shared="$app_root/shared"
previous="$app_root/backups/before-$release"
failed="$app_root/backups/failed-$release"
next="$release_dir/public_html"
app="$release_dir/thila"
command -v flock >/dev/null
command -v rsync >/dev/null
"$php_bin" -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);'
test -f "$shared/.env.local"
mkdir -p "$app_root/backups" "$shared/uploads/images"
exec 9>"$shared/deploy.lock"
flock -w 120 9
# L’archive ne doit jamais remplacer la configuration privée.
tar -xzf "$release_dir/package.tar.gz" -C "$release_dir"
test -f "$app/vendor/autoload_runtime.php"
test -f "$next/index.php"
ln -s "$shared/.env.local" "$app/.env.local"
# Les photos restent au même emplacement entre toutes les versions.
if test -d "$public_dir/uploads/images"; then
    rsync -a --ignore-existing "$public_dir/uploads/images/" "$shared/uploads/images/"
fi
rm -rf "$next/uploads/images"
ln -s "$shared/uploads/images" "$next/uploads/images"
# Le point d’entrée public pointe vers le code privé de CETTE version.
"$php_bin" -r '$p=$argv[1];$s=file_get_contents($p);$pattern="~require_once [^;]+/autoload_runtime\\.php[\x27\x22];~";$s=preg_replace($pattern,"require_once ".var_export($argv[2],true).";",$s,1,$n);if($n!==1){fwrite(STDERR,"Point d’entrée inattendu.\n");exit(1);}file_put_contents($p,$s);' "$next/index.php" "$app/vendor/autoload_runtime.php"
export APP_ENV=prod APP_DEBUG=0 DEMO_MODE=0
export DEFAULT_URI=https://thila.eu PUBLIC_DIR="$public_dir"
cd "$app"
"$php_bin" bin/console lint:container
"$php_bin" bin/console lint:twig templates
"$php_bin" bin/console doctrine:schema:validate --skip-sync
old_moved=0
new_live=0
restore_previous() {
    local code=$?
    trap - ERR
    if test "$new_live" = 1; then mv "$public_dir" "$failed"; fi
    if test "$old_moved" = 1; then mv "$previous" "$public_dir"; fi
    rm -f "$public_dir/.maintenance"
    echo 'Déploiement échoué : ancien dossier public restauré si présent. La base n’a pas été restaurée ; photos et configuration sont conservées.' >&2
    exit "$code"
}
trap restore_previous ERR
# La maintenance bloque notamment l’édition pendant les migrations et la bascule.
if test -d "$public_dir"; then touch "$public_dir/.maintenance"; fi
touch "$next/.maintenance"
"$php_bin" bin/console doctrine:migrations:migrate --no-interaction
"$php_bin" bin/console app:seed-content
"$php_bin" bin/console doctrine:schema:validate
"$php_bin" bin/console cache:clear --no-debug
mkdir -p var
printf '%s\n' "$release" > var/deployed-release
if test -d "$public_dir"; then
    # Dernière copie après activation de la maintenance, avant de déplacer l’ancien dossier.
    if test -d "$public_dir/uploads/images"; then rsync -a --ignore-existing "$public_dir/uploads/images/" "$shared/uploads/images/"; fi
    mv "$public_dir" "$previous"
    old_moved=1
fi
mv "$next" "$public_dir"
new_live=1
source "$app/scripts/http-health.sh"
check_deployment_health 'https://thila.eu/health' "$release" "$php_bin"
rm -f "$public_dir/.maintenance"
# Vérifier aussi le rendu de l’accueil, pas uniquement la connexion à la base.
curl --fail --silent --show-error --max-time 15 --output /dev/null https://thila.eu/
receipt=$(mktemp "$shared/.current-release.XXXXXX")
printf '%s\n' "$release" > "$receipt"
mv "$receipt" "$shared/current-release"
trap - ERR
printf 'Version activée et vérifiée sur https://thila.eu : %s\n' "$release"
