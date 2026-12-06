#!/usr/bin/env bash
set -euo pipefail

cat <<'EOF' > /etc/cron.d/cuidador_scheduler
* * * * * webapp /bin/bash -c 'set -a; [ -f /opt/elasticbeanstalk/deployment/env ] && source /opt/elasticbeanstalk/deployment/env; set +a; /usr/bin/php /var/app/current/artisan schedule:run' >> /dev/null 2>&1
EOF
chmod 0644 /etc/cron.d/cuidador_scheduler

cat <<'EOF' > /etc/systemd/system/cuidador-worker.service
[Unit]
Description=Cuidador Digital Laravel Queue Worker
After=network.target

[Service]
User=webapp
Group=webapp
WorkingDirectory=/var/app/current
EnvironmentFile=-/opt/elasticbeanstalk/deployment/env
ExecStart=/usr/bin/php /var/app/current/artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5
StandardOutput=journal
StandardError=journal

[Install]
WantedBy=multi-user.target
EOF

systemctl daemon-reload
systemctl enable cuidador-worker.service
systemctl restart cuidador-worker.service
