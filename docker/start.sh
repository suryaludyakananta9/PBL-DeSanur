#!/bin/sh
# Dijalankan setiap kontainer menyala (Render free tidak punya disk permanen):
# database SQLite dibuat ulang lalu diisi seeder, jadi data demo selalu bersih.
set -e
cd /var/www/html
PORT="${PORT:-10000}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
  DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
  [ -f "$DB_FILE" ] || touch "$DB_FILE"
  chown www-data:www-data "$DB_FILE"
fi

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
