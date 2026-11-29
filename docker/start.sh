#!/bin/sh
set -e

# Render cấp cổng qua biến PORT (mặc định 10000)
PORT="${PORT:-10000}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Chỉ cache cấu hình/route/view. KHÔNG migrate (schema nằm trong file .sql, xem AGENTS.md)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link 2>/dev/null || true

exec apache2-foreground
