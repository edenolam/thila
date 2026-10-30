#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
HOSTINGER_HOST=${HOSTINGER_HOST:-82.25.113.135}
HOSTINGER_USER=${HOSTINGER_USER:-u206477495}
HOSTINGER_PUBLIC_DIR=${HOSTINGER_PUBLIC_DIR:-/home/u206477495/domains/thila.eu/public_html}
HOSTINGER_APP_ROOT=${HOSTINGER_APP_ROOT:-/home/u206477495/thila}
port=${HOSTINGER_PORT:-65002}
php_bin=${HOSTINGER_PHP_BIN:-/opt/alt/php84/usr/bin/php}
release="${GITHUB_SHA:?GITHUB_SHA requis}-${GITHUB_RUN_ID:?GITHUB_RUN_ID requis}-${GITHUB_RUN_ATTEMPT:-1}"
[[ "$release" =~ ^[a-f0-9]{40}-[0-9]+-[0-9]+$ ]]
[[ "$HOSTINGER_HOST" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ ]]
[[ "$HOSTINGER_USER" =~ ^[a-zA-Z0-9_-]+$ ]]
[[ "$port" =~ ^[0-9]+$ ]] && (( 10#$port > 0 && 10#$port < 65536 ))
[[ "$php_bin" =~ ^[a-zA-Z0-9_./-]+$ ]]
for path in "$HOSTINGER_APP_ROOT" "$HOSTINGER_PUBLIC_DIR"; do
    [[ "$path" =~ ^/home/[a-zA-Z0-9_./-]+$ ]] && [[ ! "$path" =~ (^|/)\.\.?(/|$) ]] && [[ "$path" != */ ]]
done
case "$HOSTINGER_APP_ROOT/" in "$HOSTINGER_PUBLIC_DIR/"*) echo 'Le code privé doit être hors du dossier public.' >&2; exit 1;; esac
case "$HOSTINGER_PUBLIC_DIR/" in "$HOSTINGER_APP_ROOT/"*) echo 'Les dossiers public et privé doivent être distincts.' >&2; exit 1;; esac
archive=dist/thila-hostinger.tar.gz
test -f "$archive"
remote="$HOSTINGER_USER@$HOSTINGER_HOST"
ssh_options=(-p "$port" -o BatchMode=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=15)
# Aucun identifiant du serveur repassage n’est repris.
ssh "${ssh_options[@]}" "$remote" "bash -se -- $HOSTINGER_APP_ROOT $HOSTINGER_PUBLIC_DIR $release" <<'REMOTE'
set -euo pipefail
app_root=$1 public_dir=$2 release=$3
[[ ! -L "$public_dir" ]]
test -f "$app_root/shared/.env.local"
test -d "$(dirname "$public_dir")"
test ! -e "$app_root/releases/$release"
umask 022
mkdir -p "$app_root/releases/$release" "$app_root/backups"
REMOTE
scp -P "$port" -o BatchMode=yes -o StrictHostKeyChecking=yes "$archive" "$remote:$HOSTINGER_APP_ROOT/releases/$release/package.tar.gz"
ssh "${ssh_options[@]}" "$remote" "bash -se -- $HOSTINGER_APP_ROOT $HOSTINGER_PUBLIC_DIR $release $php_bin" < scripts/activate-release.sh
