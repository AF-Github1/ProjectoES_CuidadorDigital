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

mkdir -p storage/framework/{sessions,views,cache/data} storage/logs bootstrap/cache
chown -R webapp:webapp storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Ensure PHP-FPM forwards worker stderr cleanly for cloudwatch_json logging.
if [ -d /etc/php-fpm.d ]; then
    cat <<'EOF' > /etc/php-fpm.d/zz-cuidador-logging.conf
[www]
catch_workers_output = yes
decorate_workers_output = no
EOF
fi

su -m -s /bin/bash webapp -c "php artisan package:discover --ansi"

# Serialize migrations and demo seeding across Auto Scaling instances using a MySQL advisory lock.
su -m -s /bin/bash webapp -c 'php -r "
require \"vendor/autoload.php\";
\$app = require \"bootstrap/app.php\";
\$kernel = \$app->make(Illuminate\\Contracts\\Console\\Kernel::class);
\$kernel->bootstrap();
\$conn = Illuminate\\Support\\Facades\\DB::connection();
\$locked = false;
if (\$conn->getDriverName() === \"mysql\") {
    \$row = \$conn->selectOne(\"SELECT GET_LOCK(\x27cuidador_digital_deploy\x27, 120) AS acquired\");
    \$locked = ((int) (\$row->acquired ?? 0)) === 1;
}
try {
    \$exit = Illuminate\\Support\\Facades\\Artisan::call(\"migrate\", [\"--force\" => true]);
    echo Illuminate\\Support\\Facades\\Artisan::output();
    if (\$exit !== 0) {
        exit(\$exit);
    }
    if (getenv(\"SEED_DEMO_DATA\") === \"true\") {
        \$exit = Illuminate\\Support\\Facades\\Artisan::call(\"db:seed\", [\"--force\" => true]);
        echo Illuminate\\Support\\Facades\\Artisan::output();
        if (\$exit !== 0) {
            exit(\$exit);
        }
    }
} finally {
    if (\$locked) {
        \$conn->selectOne(\"SELECT RELEASE_LOCK(\x27cuidador_digital_deploy\x27)\");
    }
}
"'

su -m -s /bin/bash webapp -c "php artisan config:cache"
su -m -s /bin/bash webapp -c "php artisan route:cache"
su -m -s /bin/bash webapp -c "php artisan view:cache"
su -m -s /bin/bash webapp -c "php artisan queue:restart || true"
