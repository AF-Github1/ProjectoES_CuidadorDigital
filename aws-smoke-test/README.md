# Cuidador Digital — AWS + Terraform Smoke Test

A minimal, zero-dependency PHP application + Terraform stack to verify:
1. You can authenticate to AWS and provision infrastructure via **Terraform**.
2. **AWS Elastic Beanstalk** (Amazon Linux 2023 + PHP 8.3, document root `/public`, Nginx front-controller hook) hosts and serves the site publicly.
3. **AWS RDS MySQL 8.0** (encrypted at rest, private to the EB security group) accepts reads & writes from Elastic Beanstalk.
4. **CloudWatch Logs** receives structured JSON logs from PHP.

---

## 1. Local test (optional, before AWS)

From `aws-smoke-test/app/public`:
```powershell
php -S 127.0.0.1:8088
```
Open `http://127.0.0.1:8088` and `http://127.0.0.1:8088/health.php`.

---

## 2. Prerequisites on Windows (AWS CLI + Terraform)

Neither `aws` nor `terraform` was found in your `PATH`. Install both in PowerShell (outside sandbox):

```powershell
winget install Amazon.AWSCLI
winget install Hashicorp.Terraform
```
Restart your terminal and verify:
```powershell
aws --version
terraform -version
```

Configure AWS credentials (IAM user with permissions for EB, EC2, RDS, S3, IAM, CloudWatch — or temporary session creds if using AWS Academy):
```powershell
aws configure
# Verify identity:
aws sts get-caller-identity
```

---

## 3. Deploy with Terraform

```powershell
cd aws-smoke-test\terraform
Copy-Item terraform.tfvars.example terraform.tfvars
terraform init
terraform plan
terraform apply
```

- With `enable_rds = true` (default), expect **~6–8 minutes** (RDS creation takes ~5 min, EB ~2–3 min).
- If you want a faster hosting-only check first (~2–3 min), set `enable_rds = false` in `terraform.tfvars`.
- If you are on an **AWS Academy Learner Lab** (where `iam:CreateRole` is denied), set `use_existing_iam_roles = true` and fill in your `LabRole` ARN in `terraform.tfvars`.

---

## 4. Verify the live deployment

When `terraform apply` finishes, open the printed `app_url` and `health_url`:

1. **Hosting:** `app_url` shows `ONLINE`, PHP 8.3, and all Laravel-required PHP extensions green.
2. **RDS MySQL:** Section 2 shows `CONNECTED`. Click **Test RDS Write (INSERT)** and confirm the row persists across page reloads.
3. **Health check:** `health_url` returns HTTP `200` with `{"status":"ok","database":"ok",...}`.
4. **CloudWatch Logs:** Click **Emit Test Log Entry**, then open `cloudwatch_logs_console` and inspect `/aws/elasticbeanstalk/<env-name>/var/log/php-fpm/www-error.log` (or `web.stdout.log`) to confirm structured JSON logs arrive.

---

## 5. Tear down when done (save AWS credits!)

```powershell
cd aws-smoke-test\terraform
terraform destroy
```
