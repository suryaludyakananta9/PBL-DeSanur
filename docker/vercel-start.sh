#!/bin/sh
# Dijalankan setiap instance Vercel menyala.
# Server langsung dinyalakan agar pengunjung pertama (dan pratinjau link WhatsApp)
# tidak menunggu lama; seeder dan sinkron foto berjalan di belakang.
# migrate & seeder aman diulang: migrate hanya menjalankan migration baru,
# seeder dilewati bila data sudah ada (lihat DatabaseSeeder).
set -e
cd /app
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan migrate --force --no-interaction || echo "migrate gagal, cek DB_* di Vercel"
( php artisan db:seed --force --no-interaction || true; php artisan desanur:foto-lokal || true ) &
exec frankenphp run --config /etc/frankenphp/Caddyfile
