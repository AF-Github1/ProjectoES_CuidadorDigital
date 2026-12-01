output "app_url" {
  description = "Public URL of the Elastic Beanstalk smoke-test app."
  value       = "http://${aws_elastic_beanstalk_environment.smoke.cname}"
}

output "health_url" {
  description = "JSON health check endpoint (includes DB check when RDS is enabled)."
  value       = var.enable_rds ? "http://${aws_elastic_beanstalk_environment.smoke.cname}/health.php?check_db=1" : "http://${aws_elastic_beanstalk_environment.smoke.cname}/health.php"
}

output "solution_stack_used" {
  description = "Resolved Elastic Beanstalk PHP solution stack."
  value       = data.aws_elastic_beanstalk_solution_stack.php.name
}

output "rds_endpoint" {
  description = "RDS MySQL endpoint (internal to VPC)."
  value       = var.enable_rds ? aws_db_instance.mysql[0].endpoint : "disabled"
}

output "cloudwatch_logs_console" {
  description = "Where to check streamed Elastic Beanstalk logs in AWS Console."
  value       = "https://${var.aws_region}.console.aws.amazon.com/cloudwatch/home?region=${var.aws_region}#logsV2:log-groups"
}
