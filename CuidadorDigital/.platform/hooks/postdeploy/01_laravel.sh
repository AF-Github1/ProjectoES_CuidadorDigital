#!/usr/bin/env bash
set -euo pipefail

cd /var/app/current

mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache
chown -R webapp:webapp storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

su -s /bin/bash webapp -c "php artisan migrate --force"
su -s /bin/bash webapp -c "php artisan config:cache"
su -s /bin/bash webapp -c "php artisan route:cache"
su -s /bin/bash webapp -c "php artisan view:cache"
su -s /bin/bash webapp -c "php artisan queue:restart || true"
