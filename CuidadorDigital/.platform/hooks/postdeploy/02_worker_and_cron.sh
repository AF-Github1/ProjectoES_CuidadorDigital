#!/usr/bin/env bash
set -euo pipefail

cat <<'EOF' > /etc/systemd/system/cuidador-scheduler.service
[Unit]
Description=Cuidador Digital Laravel Scheduler
After=network.target

[Service]
Type=oneshot
User=webapp
Group=webapp
WorkingDirectory=/var/app/current
EnvironmentFile=-/opt/elasticbeanstalk/deployment/env
ExecStart=/usr/bin/php /var/app/current/artisan schedule:run
StandardOutput=journal
StandardError=journal
EOF

cat <<'EOF' > /etc/systemd/system/cuidador-scheduler.timer
[Unit]
Description=Run Cuidador Digital Laravel Scheduler every minute

[Timer]
OnCalendar=*-*-* *:*:00
Persistent=true
Unit=cuidador-scheduler.service

[Install]
WantedBy=timers.target
EOF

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
systemctl enable --now cuidador-scheduler.timer
systemctl enable cuidador-worker.service
systemctl restart cuidador-worker.service
