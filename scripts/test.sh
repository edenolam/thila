#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
export APP_ENV=test
export DATABASE_URL="${TEST_DATABASE_URL:-sqlite:///%kernel.project_dir%/var/test.db}"
export DEMO_MODE=0
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed-content
php vendor/bin/phpunit "$@"
php bin/console doctrine:schema:validate
