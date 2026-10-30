#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
project=$(pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
real_php=$(command -v php)
mkdir -p "$work/mock"
cat > "$work/mock/rsync" <<'MOCK'
#!/usr/bin/env bash
set -euo pipefail
src=${@: -2:1}
dest=${@: -1}
mkdir -p "$dest"
cp -an "$src/." "$dest/"
MOCK
cat > "$work/mock/curl" <<'MOCK'
#!/usr/bin/env bash
set -euo pipefail
url=${@: -1}
if [[ "$url" == *'/health?'* ]]; then
    if [[ "${FAIL_HEALTH:-0}" == 1 ]]; then printf '{"status":"unavailable"}'; else printf '{"status":"ok","release":"%s"}' "$TEST_RELEASE"; fi
else
    [[ "${FAIL_HOME:-0}" != 1 ]] || exit 22
fi
MOCK
printf '#!/bin/sh\nexit 0\n' > "$work/mock/sleep"
chmod +x "$work/mock/"*
export PATH="$work/mock:$PATH"
export TEST_RELEASE=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa-10-1
for scenario in success migration health homepage; do
    root="$work/$scenario/private"
    public="$work/$scenario/public_html"
    release_dir="$root/releases/$TEST_RELEASE"
    fixture="$work/$scenario/fixture"
    mkdir -p "$root/shared" "$public/uploads/images" "$release_dir" "$fixture/thila/vendor" "$fixture/thila/scripts" "$fixture/public_html/uploads/images"
    printf 'configuration-privee' > "$root/shared/.env.local"
    printf 'old-release' > "$root/shared/current-release"
    printf 'ancien-site' > "$public/index.php"
    printf 'photo-cliente' > "$public/uploads/images/photo-client.jpg"
    cp scripts/http-health.sh "$fixture/thila/scripts/"
    printf '<?php\n' > "$fixture/thila/vendor/autoload_runtime.php"
    mkdir -p "$fixture/thila/bin"
    cat > "$fixture/thila/bin/console" <<'PHP'
<?php
if (($argv[1] ?? '') === (getenv('FAIL_COMMAND') ?: null)) { exit(1); }
PHP
    printf "<?php\nrequire_once dirname(__DIR__).'/thila/vendor/autoload_runtime.php';\n" > "$fixture/public_html/index.php"
    tar -czf "$release_dir/package.tar.gz" -C "$fixture" thila public_html
    export FAIL_COMMAND= FAIL_HEALTH=0 FAIL_HOME=0
    case "$scenario" in migration) export FAIL_COMMAND=doctrine:migrations:migrate;; health) export FAIL_HEALTH=1;; homepage) export FAIL_HOME=1;; esac
    if bash scripts/activate-release.sh "$root" "$public" "$TEST_RELEASE" "$real_php" > "$work/$scenario.log" 2>&1; then
        [[ "$scenario" == success ]] || { cat "$work/$scenario.log"; exit 1; }
        test -L "$public/uploads/images"
        grep -Fq "$release_dir/thila/vendor/autoload_runtime.php" "$public/index.php"
        test "$(cat "$root/shared/current-release")" = "$TEST_RELEASE"
        test -f "$root/backups/before-$TEST_RELEASE/index.php"
    else
        [[ "$scenario" != success ]] || { cat "$work/$scenario.log"; exit 1; }
        test "$(cat "$public/index.php")" = ancien-site
        test "$(cat "$root/shared/current-release")" = old-release
        if [[ "$scenario" != migration ]]; then test -d "$root/backups/failed-$TEST_RELEASE"; fi
    fi
    test -d "$public" && test ! -L "$public"
    test ! -e "$public/.maintenance"
    test "$(cat "$root/shared/.env.local")" = configuration-privee
    test "$(cat "$public/uploads/images/photo-client.jpg")" = photo-cliente
    test "$(cat "$root/shared/uploads/images/photo-client.jpg")" = photo-cliente
    printf 'Déploiement simulé : %s OK\n' "$scenario"
done
# Une configuration invalide doit être refusée avant tout appel SSH.
export HOSTINGER_HOST='invalid;command' HOSTINGER_USER=client HOSTINGER_PUBLIC_DIR=/home/client/public_html HOSTINGER_APP_ROOT=/home/client/thila
export GITHUB_SHA=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa GITHUB_RUN_ID=10
if bash scripts/deploy.sh > "$work/invalid.log" 2>&1; then echo 'Configuration dangereuse acceptée' >&2; exit 1; fi
printf 'Validation des paramètres SSH : OK\n'
