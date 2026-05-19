#!/bin/bash
php-fpm -D

php artisan config:cache
php artisan route:cache
php artisan view:cache

until php artisan migrate --force 2>&1; do
    echo "Waiting for MySQL..."
    sleep 3
done

php artisan storage:link --force

php artisan queue:work redis --timeout=90 --tries=3 --daemon &

nginx -g "daemon off;"
