# Cuidador Digital — Greenfield AWS Deployment (Terraform)

This directory contains a complete, reproducible Terraform stack to provision and deploy **Cuidador Digital** (`CuidadorDigital/`) from scratch on AWS (`eu-north-1`, `https://cuidadordigital.store`).

## What Terraform Provisions

| Layer | AWS Resources |
| --- | --- |
| **Compute & Web** | Elastic Beanstalk (`PHP 8.3` on Amazon Linux 2023), Application Load Balancer (HTTP 80 + HTTPS 443), Auto Scaling (`1–2` × `t3.micro`), IMDSv2 enforced, CloudWatch log streaming |
| **Database** | Private encrypted RDS MySQL 8.0 (`db.t3.micro`, `gp3`, 7-day backups, port `3306` accessible only from EB EC2 security group) |
| **Artifacts** | Private AES-256 encrypted S3 bucket storing versioned ZIP bundles |
| **Async Messaging & Mail** | Amazon SQS primary queue (`cuidador-digital-alerts`) + Dead-Letter Queue (`cuidador-digital-alerts-dlq`, `maxReceiveCount = 3`), Amazon SES domain identity + Route 53 DKIM/verification records |
| **DNS & TLS** | ACM TLS certificate (`cuidadordigital.store` + `www.cuidadordigital.store`) with automatic Route 53 DNS validation and `A` alias records |
| **IAM** | Dedicated least-privilege EB EC2 instance role (`AWSElasticBeanstalkWebTier`, `CloudWatchAgentServerPolicy`, S3 artifact read, SQS queue read/write, SES send) + EB Service role |
| **Observability** | CloudWatch Dashboard (`CuidadorDigital-production-eu-north-1`) + Alarms for RDS CPU, RDS Connections, SQS DLQ non-empty, and SQS backlog (optional SNS email alerts) |

On every deployment, Elastic Beanstalk automatically runs:
- `CuidadorDigital/.platform/hooks/postdeploy/01_laravel.sh`: loads `/opt/elasticbeanstalk/deployment/env`, runs `package:discover`, `migrate --force`, optional idempotent `db:seed --force` (controlled by `seed_demo_data`), and caches config/routes/views.
- `CuidadorDigital/.platform/hooks/postdeploy/02_worker_and_cron.sh`: installs the `cuidador-worker.service` systemd queue worker (`queue:work` against SQS) and the 1-minute `schedule:run` cron job.

---

## Prerequisites (Windows)

Install the AWS CLI and Terraform if they are not already in your `PATH`:

```powershell
winget install Amazon.AWSCLI
winget install Hashicorp.Terraform
```

Restart your terminal after installing, then verify:

```powershell
aws --version
terraform -version
```

Configure AWS credentials with permission to manage Elastic Beanstalk, EC2, RDS, S3, SQS, SES, ACM, Route 53, IAM, and CloudWatch in `eu-north-1`:

```powershell
aws configure
# Default region name: eu-north-1
# Default output format: json
aws sts get-caller-identity
```

---

## Step-by-Step Deployment

### 1. Build the Linux-Safe Deployment Bundle

From the `terraform/` directory:

```powershell
cd c:\Users\Antonio\Desktop\Rep2\ProjectoES_CuidadorDigital\terraform
.\build-bundle.ps1
```

This builds Vite assets, stages production files in a temporary directory (leaving your local dev `CuidadorDigital/vendor` untouched), installs `--no-dev` Composer dependencies (including `aws/aws-sdk-php`), enforces Unix LF line endings on `.platform/hooks/*.sh`, and outputs `.build/cuidador-digital.zip`.

### 2. Configure Variables

```powershell
Copy-Item terraform.tfvars.example terraform.tfvars
```

Edit `terraform.tfvars` if needed:
- **Full production cutover on `cuidadordigital.store`**: keep `enable_custom_domain = true` (requires a public Route 53 hosted zone for `cuidadordigital.store` in the same AWS account).
  - *Note*: If an older Elastic Beanstalk environment named `Cuidador-digital-env` or RDS instance named `cuidador-db` already exists in `eu-north-1`, either destroy the old stack first or pick new names (e.g. `eb_environment_name = "Cuidador-digital-v2"`, `db_identifier = "cuidador-db-v2"`).
- **Safe side-by-side test stack (without touching live DNS)**: set `enable_custom_domain = false`, `enable_ses = false`, and choose a unique `eb_environment_name` + `db_identifier`.
- **AWS Academy / restricted IAM accounts**: set `use_existing_iam_roles = true` and supply `existing_ec2_instance_profile` / `existing_service_role_arn`.

### 3. Provision & Deploy

```powershell
terraform init
terraform plan
terraform apply
```

Provisioning a fresh RDS MySQL 8.0 instance + Elastic Beanstalk environment typically takes **8–12 minutes**. When finished, Terraform prints `app_url`, `health_url`, `cloudwatch_dashboard_url`, and all resource endpoints.

---

## Post-Deploy Verification

1. **Health checks**:
   - `GET <app_url>/up` → `200 OK`
   - `GET <app_url>/api/health` → `200 OK` with `"status": "ok"` and `"database": "ok"`
2. **Demo login** (when `seed_demo_data = true`, seeded on `Núcleo de Teste`):
   - Super Admin (`patient`): `admin@cuidadordigital.store` / `password`
   - Caregiver (`basic`): `caregiverBasic@cuidadordigital.store` / `password`
   - Caregiver (`edit`): `caregiverEdit@cuidadordigital.store` / `password`
   - Caregiver (`full`): `caregiverFull@cuidadordigital.store` / `password`
3. **Amazon SES Sandbox note**:
   - New AWS accounts start in SES Sandbox mode (only able to send emails to verified addresses). Verify your test recipient email in **SES Console → Verified identities** (or request Production Access), or set `enable_ses = false` to log emails in CloudWatch instead.
4. **Simulate IoT wearables / anomaly alerts** (via AWS Systems Manager Session Manager or SSH on an EB EC2 instance):
   ```bash
   cd /var/app/current
   set -a; source /opt/elasticbeanstalk/deployment/env; set +a
   sudo -E -u webapp php artisan device:simulate --anomaly
   ```

---

## Deploying Code Updates Later

Whenever you change application code in `CuidadorDigital/`:

```powershell
cd c:\Users\Antonio\Desktop\Rep2\ProjectoES_CuidadorDigital\terraform
.\build-bundle.ps1
terraform apply
```

Terraform detects the new bundle MD5, uploads the new ZIP to S3, creates a new Elastic Beanstalk application version, and rolls it out automatically.

---

## Teardown (Stop AWS Billing)

```powershell
cd c:\Users\Antonio\Desktop\Rep2\ProjectoES_CuidadorDigital\terraform
terraform destroy
```
