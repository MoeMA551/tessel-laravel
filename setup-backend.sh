#!/bin/sh
# One-time setup: creates the Laravel app in ./backend, then adds Tessel's own files.
# Everything runs inside Docker (the official composer image), so you don't need PHP on your Mac.
#
#   sh setup-backend.sh
#
set -e
cd "$(dirname "$0")"

if [ -f backend/artisan ]; then
  echo "backend/ already contains Laravel. Nothing to do."
  exit 0
fi

if ! docker info >/dev/null 2>&1; then
  echo "Docker isn't running. Open the Docker app and try again."
  exit 1
fi

echo "1/4  Creating a new Laravel 13 app in backend/ ..."
docker run --rm -v "$PWD":/app -w /app composer:2 \
  create-project laravel/laravel:^13.0 backend --prefer-dist --no-interaction

echo "2/4  Adding API routes (installs Laravel Sanctum, needed for login in Sprint 1) ..."
docker run --rm -v "$PWD/backend":/app -w /app composer:2 \
  php artisan install:api --without-migration-prompt --no-interaction

echo "3/4  Adding Tessel's files (health check, audit log table, tests) ..."
cp -R laravel-overlay/. backend/
# The starter example tests expect Laravel's welcome page, which we replace with the React app
rm -f backend/tests/Feature/ExampleTest.php backend/tests/Unit/ExampleTest.php

echo "4/4  Done."
echo
echo "Next:  docker compose up --build   then open http://localhost:8080"
