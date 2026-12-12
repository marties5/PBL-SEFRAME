#!/bin/sh
set -e

PORT="${PORT:-10000}"

# Sesuaikan port Apache dengan variabel PORT dinamis dari Render
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Pastikan folder runtime tersedia dan dapat ditulis www-data
mkdir -p \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/cache/data \
    storage/logs \
    storage/app/public \
    storage/app/private \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

php artisan package:discover --ansi || true
php artisan storage:link --force || true

# Optimasi konfigurasi, rute, dan view menggunakan environment variables Render
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Jalankan migrasi otomatis jika diaktifkan (default: true)
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force || echo "Peringatan: migrasi dilewati atau gagal terkoneksi sementara."
fi

# Pastikan file laravel.log ada & seluruh folder storage/cache dimiliki www-data SETELAH artisan selesai berjalan sebagai root
touch storage/logs/laravel.log
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

exec apache2-foreground
