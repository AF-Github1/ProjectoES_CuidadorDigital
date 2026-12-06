# Cuidador Digital — Setup, Demo Accounts & AWS Terraform Guide

---

## 1. Initial Demo Accounts & Pre-Seeded Data (`Núcleo de Teste`)

Seeded automatically by `CuidadorDigital/database/seeders/DatabaseSeeder.php` (both locally via `php artisan migrate --seed` and on AWS when `seed_demo_data = true` in `terraform.tfvars`).

**Password for all 4 accounts:** `password`

| Email | Name | Account Role | Nucleus Permission | Intended Testing Scope |
| --- | --- | --- | --- | --- |
| `admin@cuidadordigital.store` | Teresa Vieira | `patient` | `full` + **Super Admin** | Patient Home screen, confirming own doses, invites, member permissions, nucleus config, transfer Super Admin, delete nucleus |
| `caregiverFull@cuidadordigital.store` | João Pereira | `caregiver` | `full` | Caregiver view, managing meds/schedules/metrics, creating invites, editing member permissions & nucleus config (cannot delete nucleus or transfer Super Admin) |
| `caregiverEdit@cuidadordigital.store` | Ana Silva | `caregiver` | `edit` | Editing medications, schedules, biometrics, channels, and resolving notifications (cannot manage invites, members, or nucleus config) |
| `caregiverBasic@cuidadordigital.store` | Maria Costa | `caregiver` | `basic` | Read-only caregiver access (cannot confirm patient doses or edit resources) |

### Pre-Seeded Data Inside `Núcleo de Teste`
- **Medications:**
  - `Ben-u-ron 1000 mg` — 24 comprimidos (min 5, `normal`)
  - `Omeprazol 20 mg` — 18 comprimidos (min 5, `normal`)
  - `Brufen 400 mg` — 5 comprimidos (min 5, `low_stock`)
- **Schedules & Dose History:**
  - `Manhã` (`08:30`), `Almoço` (`12:30`), `Tarde` (`16:30`), all 7 days of the week
  - 7 days of historical dose logs (including 3 missed doses) + 3 pending doses for today
- **Biometrics & Location:**
  - 7 days of `Oxigénio` (`94–100%`) and `Frequência Cardíaca` (`55–105 bpm`) readings
  - Location record `Em casa` (`37.7412, -25.6756`, Ponta Delgada)
- **Notifications & External Channel:**
  - 3 sample notifications (1 resolved info, 1 unread warning for low stock, 1 pending critical for missed dose)
  - Active email notification channel `alertas@cuidadordigital.store`

---

## 2. AWS Resources Created by Terraform (`terraform/`)

All infrastructure definitions live under `terraform/`:

| File | AWS Resources Provisioned |
| --- | --- |
| `terraform/versions.tf` & `terraform/variables.tf` | Terraform `>= 1.6`, AWS provider `~> 5.60`, default tags (`Project`, `Environment`, `ManagedBy`), and 30 configurable input variables |
| `terraform/network_and_rds.tf` | 3 chained Security Groups (`alb` 80/443 -> `eb_ec2` 80 -> `rds` 3306), `aws_db_subnet_group`, private encrypted **RDS MySQL 8.0** (`db.t3.micro`, 20 GB `gp3`, `publicly_accessible = false`, `backup_retention_period = 0` by default for Free Tier compatibility), plus auto-generated Laravel `APP_KEY` and RDS master password |
| `terraform/beanstalk.tf` | Private AES-256 **S3 bucket** (`elasticbeanstalk-<project>-<suffix>`) with public access block and versioned ZIP upload (`aws_s3_object`), **Elastic Beanstalk Application**, **Application Version** (`create_before_destroy`), and Load-Balanced **PHP 8.3 (Amazon Linux 2023) Environment** (ALB HTTP 80 + HTTPS 443, `/up` health check, Auto Scaling `1–2` × `t3.micro`, IMDSv2 enforced, CloudWatch log streaming, and all Laravel production environment variables) |
| `terraform/messaging_and_mail.tf` | Encrypted **Amazon SQS** primary queue (`cuidador-digital-alerts`) + **Dead-Letter Queue** (`cuidador-digital-alerts-dlq`, `maxReceiveCount = 3`), **Amazon SES** domain identity + DKIM + Route 53 verification records (when `enable_ses = true`) |
| `terraform/iam.tf` | **EB EC2 Instance Role & Instance Profile** (`AWSElasticBeanstalkWebTier`, `CloudWatchAgentServerPolicy`, inline policy for S3 artifact read + SQS + SES) and **EB Service Role** (`AWSElasticBeanstalkEnhancedHealth`, `AWSElasticBeanstalkManagedUpdatesCustomerRolePolicy`), with optional `use_existing_iam_roles` toggle |
| `terraform/dns_and_tls.tf` | **ACM TLS certificate** (`cuidadordigital.store` + `www.cuidadordigital.store`) with automatic **Route 53** DNS validation + `A` alias records pointing apex and `www` to the EB environment (when `enable_custom_domain = true`) |
| `terraform/observability.tf` | **CloudWatch Dashboard** (`CuidadorDigital-production-eu-north-1`), 4 **CloudWatch Alarms** (`rds-high-cpu`, `rds-high-connections`, `sqs-dlq-not-empty`, `sqs-backlog-high`), and optional **SNS Topic** + email subscription (`alarm_email`) |

### Deployment Hooks Executed on Every EC2 Rollout
- `CuidadorDigital/.platform/hooks/postdeploy/01_laravel.sh`: safely loads `/opt/elasticbeanstalk/deployment/env`, sets writable permissions on `storage/` and `bootstrap/cache/`, runs `package:discover`, `migrate --force`, optional `db:seed --force` (when `SEED_DEMO_DATA=true`), and caches config, routes, and views.
- `CuidadorDigital/.platform/hooks/postdeploy/02_worker_and_cron.sh`: installs and starts the 1-minute `cuidador-scheduler.timer` systemd timer (`schedule:run`) and the `cuidador-worker.service` systemd queue worker (`queue:work` against SQS).

---

## 3. How to Apply Terraform

### Prerequisites (One-Time Setup on Windows)
```cmd
winget install Amazon.AWSCLI
winget install Hashicorp.Terraform
```

Restart your terminal, verify both CLIs, and configure AWS credentials (`eu-north-1`, `json`):
```cmd
aws --version
terraform -version
aws configure
aws sts get-caller-identity
```

### One-Command Deploy (Auto-Create Fresh Stack OR Update Existing Resources From Any Machine)

`terraform/deploy.ps1` automatically stores Terraform state in a private, encrypted, versioned S3 bucket (`cuidador-digital-tfstate-<AWS_ACCOUNT_ID>-eu-north-1`) inside your AWS account:
- **If the stack already exists in that AWS account** (even from a different PC after a fresh `git clone`), Terraform pulls the shared S3 state, leaves RDS, SQS, SES, IAM, DNS, and TLS untouched, uploads only the new Laravel ZIP, and rolls out the update in place.
- **If the stack does not exist yet** (brand-new AWS account, or after running `-Destroy`), Terraform launches the complete fresh stack automatically.

Run from `cmd`:
```cmd
cd ProjectoES_CuidadorDigital\terraform
powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1
```

Useful flags:
- **Sync/migrate local state into S3 or apply without rebuilding the ZIP:**
  ```cmd
  powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1 -SkipBuild
  ```
- **Preview changes without applying:**
  ```cmd
  powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1 -PlanOnly
  ```
- **Custom settings:** On first run `deploy.ps1` copies `terraform.tfvars.example` to `terraform.tfvars` if missing. Edit `terraform.tfvars` if you want `enable_custom_domain = false` / `enable_ses = false` for an isolated test stack.
- **Fast rebuilds:** `build-bundle.ps1` caches the `--no-dev` production `vendor/` folder in `terraform/.build/_vendor_cache` keyed by `composer.lock` MD5. Pass `-CleanVendorCache` to `build-bundle.ps1` to force a fresh Composer install.

### Teardown (Stop AWS Billing)
```cmd
cd ProjectoES_CuidadorDigital\terraform
powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1 -Destroy
```

---

## 4. Setting Up Local Testing with SQLite on a New Machine (Fresh Git Clone)

### Prerequisites
- **PHP 8.2+** with extensions `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, and `curl` enabled in `php.ini`
- **Composer**
- **Node.js 20+ & npm**
- *(No XAMPP or local MySQL server required.)*

### Setup Steps (`cmd` on Windows)
```cmd
git clone <YOUR_GITHUB_REPO_URL> ProjectoES_CuidadorDigital
cd ProjectoES_CuidadorDigital\CuidadorDigital

composer install
npm install
npm run build

copy .env.example .env
```

Edit `CuidadorDigital\.env` so the database section uses SQLite:
```dotenv
DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=cuidador_digital
# DB_USERNAME=root
# DB_PASSWORD=
```

Create the SQLite database file, generate the application key, run migrations, and seed the demo accounts:
```cmd
type nul > database\database.sqlite
php artisan key:generate
php artisan migrate --seed
```

### Run & Verify Locally
Start the local development server:
```cmd
php artisan serve
```

Open `http://127.0.0.1:8000` in your browser and sign in with any of the demo accounts from Section 1 (e.g., `admin@cuidadordigital.store` / `password`).

If you are editing CSS or JavaScript locally and want hot reload, run Vite in a second terminal:
```cmd
npm run dev
```

To run the automated test suite:
```cmd
php artisan test
```
