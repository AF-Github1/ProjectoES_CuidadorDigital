output "app_url" {
  description = "Primary URL for Cuidador Digital."
  value       = local.effective_app_url
}

output "health_url" {
  description = "Laravel + DB health check endpoint."
  value       = "${local.effective_app_url}/api/health"
}

output "eb_environment_name" {
  description = "Elastic Beanstalk environment name."
  value       = aws_elastic_beanstalk_environment.main.name
}

output "eb_cname" {
  description = "Direct Elastic Beanstalk CNAME."
  value       = aws_elastic_beanstalk_environment.main.cname
}

output "eb_artifacts_bucket" {
  description = "Private S3 bucket storing Elastic Beanstalk deployment bundles."
  value       = aws_s3_bucket.eb_artifacts.bucket
}

output "rds_endpoint" {
  description = "Private RDS MySQL 8.0 endpoint (accessible only from EB EC2 instances)."
  value       = aws_db_instance.mysql.endpoint
}

output "sqs_queue_url" {
  description = "Primary SQS alerts queue URL."
  value       = aws_sqs_queue.alerts.url
}

output "sqs_dlq_url" {
  description = "SQS dead-letter queue URL."
  value       = aws_sqs_queue.alerts_dlq.url
}

output "ses_domain_identity_arn" {
  description = "Amazon SES domain identity ARN (empty when enable_ses = false)."
  value       = var.enable_ses ? aws_ses_domain_identity.main[0].arn : ""
}

output "cloudwatch_dashboard_url" {
  description = "Direct AWS Console link to the CloudWatch Dashboard."
  value       = "https://${var.aws_region}.console.aws.amazon.com/cloudwatch/home?region=${var.aws_region}#dashboards:name=${aws_cloudwatch_dashboard.main.dashboard_name}"
}

output "cloudwatch_logs_console" {
  description = "Direct AWS Console link to CloudWatch Logs for this Elastic Beanstalk environment."
  value       = "https://${var.aws_region}.console.aws.amazon.com/cloudwatch/home?region=${var.aws_region}#logsV2:log-groups"
}
