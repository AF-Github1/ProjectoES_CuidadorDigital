# AWS `eu-north-1` Operations, Messaging & CloudWatch Runbook

Target environment: **Elastic Beanstalk** (`cuidador-digital` / `Cuidador-digital-env`, PHP 8.3 on Amazon Linux 2023, `t3.micro`), **Amazon RDS MySQL 8.0** (`cuidador-db`, database `cuidador_digital`), **Route 53 + ACM + ALB** (`https://cuidadordigital.store`).

---

## 1. Elastic Beanstalk Environment Properties

In **Elastic Beanstalk → Cuidador-digital-env → Configuration**:

1. **Software:**
   - Set **Document root** to `/public`.
   - Configure all production environment properties from `.env.production.example` (including generated `APP_KEY`, RDS credentials, `LOG_CHANNEL=cloudwatch_json`, `QUEUE_CONNECTION=sqs`, `MAIL_MAILER=ses`).
2. **Load Balancer / Health:**
   - Set ALB target group health check path to `/up` (HTTP 200).
   - Enable HTTP (80) → HTTPS (443) redirect using the ACM certificate for `cuidadordigital.store`.

---

## 2. Amazon SQS Alert Queue + Dead-Letter Queue (`eu-north-1`)

1. Create Standard Queue **`cuidador-digital-alerts-dlq`** (message retention 14 days).
2. Create Standard Queue **`cuidador-digital-alerts`**:
   - Visibility timeout: `90` seconds.
   - Redrive policy: Enabled → Target `cuidador-digital-alerts-dlq`, **Maximum receives = `3`**.
3. Set EB environment properties:
   - `QUEUE_CONNECTION=sqs`
   - `SQS_PREFIX=https://sqs.eu-north-1.amazonaws.com/<ACCOUNT_ID>`
   - `SQS_QUEUE=cuidador-digital-alerts`
   - `AWS_DEFAULT_REGION=eu-north-1`

---

## 3. Amazon SES Domain Verification (`eu-north-1`)

1. Open **Amazon SES (`eu-north-1`) → Verified identities → Create identity → Domain**: `cuidadordigital.store`.
2. Enable **Easy DKIM (RSA 2048-bit)** and publish the 3 DKIM `CNAME` records + SPF `TXT` record (`v=spf1 include:amazonses.com ~all`) in the **Route 53** hosted zone for `cuidadordigital.store`.
3. Set `MAIL_MAILER=ses` and `MAIL_FROM_ADDRESS=noreply@cuidadordigital.store`.

---

## 4. Least-Privilege IAM Policy (`aws-elasticbeanstalk-ec2-role`)

Attach this inline policy to `aws-elasticbeanstalk-ec2-role`:

```json
{
  "Version": "2012-10-17",
  "Statement": [
    {
      "Sid": "CuidadorDigitalSQSAlerts",
      "Effect": "Allow",
      "Action": [
        "sqs:SendMessage",
        "sqs:ReceiveMessage",
        "sqs:DeleteMessage",
        "sqs:GetQueueAttributes",
        "sqs:ChangeMessageVisibility"
      ],
      "Resource": [
        "arn:aws:sqs:eu-north-1:<ACCOUNT_ID>:cuidador-digital-alerts",
        "arn:aws:sqs:eu-north-1:<ACCOUNT_ID>:cuidador-digital-alerts-dlq"
      ]
    },
    {
      "Sid": "CuidadorDigitalSESOutbound",
      "Effect": "Allow",
      "Action": [
        "ses:SendEmail",
        "ses:SendRawEmail"
      ],
      "Resource": "arn:aws:ses:eu-north-1:<ACCOUNT_ID>:identity/cuidadordigital.store"
    }
  ]
}
```

---

## 5. CloudWatch Logs Insights Saved Queries

Log group: `/aws/elasticbeanstalk/Cuidador-digital-env` (structured JSON from `cloudwatch_json`).

**Errors & Warnings (last 24h):**
```sql
fields @timestamp, level_name, message, context.request_id, context.path, context.user_id
| filter level >= 300
| sort @timestamp desc
| limit 100
```

**Trace a single request by `X-Request-Id`:**
```sql
fields @timestamp, level_name, message, context.method, context.path, context.user_id
| filter context.request_id = "<REQUEST_ID>"
| sort @timestamp asc
```

**Irregular Biometric Readings (SD2):**
```sql
fields @timestamp, context.nucleus_id, context.metric_type, context.value, context.min_limit, context.max_limit
| filter message = "biometric.irregular_detected"
| sort @timestamp desc
| limit 50
```

**External Channel Delivery Failures (UC8):**
```sql
fields @timestamp, context.nucleus_id, context.channel_id, context.channel_type, context.error
| filter message = "channel.delivery_failed"
| sort @timestamp desc
| limit 50
```

---

## 6. CloudWatch Dashboard & Alarms Blueprint

Create a CloudWatch Dashboard **`CuidadorDigital-Prod-eu-north-1`** with the following widgets & alarms:

| Service | Metric | Alarm Threshold |
|---|---|---|
| ALB | `HTTPCode_Target_5XX_Count` | `>= 5` over 5 minutes |
| ALB | `TargetResponseTime` (`p95`) | `> 0.5s` for 3 consecutive periods |
| RDS (`cuidador-db`) | `CPUUtilization` | `> 80%` for 5 minutes |
| RDS (`cuidador-db`) | `DatabaseConnections` | `> 50` connections |
| SQS (`cuidador-digital-alerts`) | `ApproximateNumberOfMessagesVisible` | `> 100` for 5 minutes |
| SQS (`cuidador-digital-alerts-dlq`) | `ApproximateNumberOfMessagesVisible` | `> 0` immediately (pages ops) |
