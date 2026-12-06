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

## One-Command Deployment (Auto-Create or In-Place Update)

`deploy.ps1` automatically configures an encrypted, versioned per-account S3 remote state bucket (`cuidador-digital-tfstate-<AWS_ACCOUNT_ID>-eu-north-1`), builds the Linux-safe Laravel ZIP bundle, and runs Terraform:

- **Existing stack in the AWS account** (even from a brand-new machine after `git clone`): pulls shared state from S3, leaves RDS/SQS/SES/IAM/DNS/TLS untouched, and rolls out only the new Laravel ZIP.
- **No stack yet** (brand-new AWS account or after `-Destroy`): provisions the entire greenfield stack from scratch.

From `cmd`:
```cmd
cd ProjectoES_CuidadorDigital\terraform
powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1
```

Optional flags:
- `-SkipBuild` — reuse the existing `.build/cuidador-digital.zip` (also ideal for migrating your existing local `terraform.tfstate` into S3 on the first run)
- `-PlanOnly` — preview changes without applying
- `-Destroy` — tear down all provisioned AWS resources (leaves the small S3 state bucket intact)
- `-StackName staging` — deploy a separate named state key (`stacks/staging/terraform.tfstate`)

*(If you want an isolated side-by-side test stack without touching live DNS, copy `terraform.tfvars.example` to `terraform.tfvars` and set `enable_custom_domain = false` and `enable_ses = false` before running `deploy.ps1`.)*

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
cd ProjectoES_CuidadorDigital\terraform
.\build-bundle.ps1
terraform apply
```

Terraform detects the new bundle MD5, uploads the new ZIP to S3, creates a new Elastic Beanstalk application version, and rolls it out automatically.

---

## Teardown (Stop AWS Billing)

```powershell
cd ProjectoES_CuidadorDigital\terraform
terraform destroy
```
