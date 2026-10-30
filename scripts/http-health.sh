#!/usr/bin/env bash
# Fonctions appelées sur Hostinger et dans les tests de déploiement.
check_deployment_health() {
    local url=$1 expected=$2 php_bin=$3 body attempt
    for attempt in 1 2 3 4 5; do
        if body=$(curl --fail --silent --show-error --max-time 10 "$url?deployment=$expected") &&
            printf '%s' "$body" | "$php_bin" -r '$r=json_decode(stream_get_contents(STDIN),true); exit(is_array($r) && ($r["status"] ?? null)==="ok" && ($r["release"] ?? null)===$argv[1] ? 0 : 1);' "$expected"; then
            return 0
        fi
        sleep 2
    done
    echo 'Le contrôle HTTPS ne confirme pas la nouvelle version.' >&2
    return 1
}
