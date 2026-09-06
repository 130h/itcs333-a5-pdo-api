#!/usr/bin/env bash
# ITCS333 A5 — local test runner (mirrors GitHub Actions).
set -euo pipefail
cd "$(dirname "$0")"
if [ ! -d tests/vendor ]; then
  echo "Installing test dependencies (first run only)..."
  composer install --working-dir=tests --no-interaction --quiet
fi
export DB_DRIVER="${DB_DRIVER:-sqlite}"
export A5_PORT="${A5_PORT:-8092}"
php tests/vendor/bin/phpunit -c tests/phpunit.xml --testdox
