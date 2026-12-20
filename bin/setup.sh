#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")/.."
composer install --no-interaction --prefer-dist
php bin/reset-db.php --if-empty
php bin/local-fixtures.php
