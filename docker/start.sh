#!/bin/sh
# Container start: listen on $PORT (Render sets it), prepare Laravel, run migrations, start Apache.
set -e
cd /var/www/html

PORT="${PORT:-8080}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ -z "$APP_KEY" ]; then
  # Fine for running on your laptop. On Render, set APP_KEY once (see README) so logins survive restarts.
  APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
  export APP_KEY
  echo "APP_KEY was not set: using a temporary key for this run."
fi

php artisan config:cache
php artisan migrate --force

exec apache2-foreground
