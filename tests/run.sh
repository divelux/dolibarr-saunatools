#!/bin/sh
# Compares the PHP port (saunatools/class) with the JavaScript original (tests/reference/heater.js).
# Needs node and either php on PATH or docker (php:cli image).
set -e
cd "$(dirname "$0")/.."
REF=${TMPDIR:-/tmp}/sauna_tools_reference.jsonl
node tests/make_reference.js > "$REF"
if command -v php >/dev/null 2>&1; then
  php -d memory_limit=512M tests/heater_test.php "$REF"
else
  docker run --rm --network none -v "$PWD":/app:ro -v "$REF":/ref.jsonl:ro -w /app --entrypoint php dolibarr/dolibarr:latest -d memory_limit=512M tests/heater_test.php /ref.jsonl
fi
