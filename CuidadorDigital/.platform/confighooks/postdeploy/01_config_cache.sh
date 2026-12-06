#!/usr/bin/env bash
set -euo pipefail

cd /var/app/current

if [ -f /opt/elasticbeanstalk/deployment/env ]; then
    while IFS='=' read -r key value; do
        if [[ "$key" =~ ^[A-Za-z_][A-Za-z0-9_]*$ ]]; then
            export "$key=$value"
        fi
    done < /opt/elasticbeanstalk/deployment/env
fi

su -m -s /bin/bash webapp -c "php artisan config:cache"
su -m -s /bin/bash webapp -c "php artisan route:cache"
su -m -s /bin/bash webapp -c "php artisan view:cache"
su -m -s /bin/bash webapp -c "php artisan queue:restart || true"
systemctl restart cuidador-worker.service || true
