# ---------------------------------------------------------------------------
# CloudWatch Dashboard, Alarms, and Optional SNS Alert Subscription
# ---------------------------------------------------------------------------
resource "aws_sns_topic" "ops_alerts" {
  count = var.alarm_email != "" ? 1 : 0
  name  = "${var.project_name}-ops-alerts-${random_id.suffix.hex}"
}

resource "aws_sns_topic_subscription" "ops_email" {
  count     = var.alarm_email != "" ? 1 : 0
  topic_arn = aws_sns_topic.ops_alerts[0].arn
  protocol  = "email"
  endpoint  = var.alarm_email
}

locals {
  alarm_actions = var.alarm_email != "" ? [aws_sns_topic.ops_alerts[0].arn] : []
}

resource "aws_cloudwatch_metric_alarm" "rds_high_cpu" {
  alarm_name          = "${var.project_name}-rds-high-cpu"
  alarm_description   = "RDS MySQL CPU utilization exceeded 80% for 5 minutes."
  comparison_operator = "GreaterThanThreshold"
  evaluation_periods  = 5
  metric_name         = "CPUUtilization"
  namespace           = "AWS/RDS"
  period              = 60
  statistic           = "Average"
  threshold           = 80
  treat_missing_data  = "notBreaching"
  alarm_actions       = local.alarm_actions

  dimensions = {
    DBInstanceIdentifier = aws_db_instance.mysql.identifier
  }
}

resource "aws_cloudwatch_metric_alarm" "rds_high_connections" {
  alarm_name          = "${var.project_name}-rds-high-connections"
  alarm_description   = "RDS MySQL active database connections exceeded 45."
  comparison_operator = "GreaterThanThreshold"
  evaluation_periods  = 3
  metric_name         = "DatabaseConnections"
  namespace           = "AWS/RDS"
  period              = 60
  statistic           = "Average"
  threshold           = 45
  treat_missing_data  = "notBreaching"
  alarm_actions       = local.alarm_actions

  dimensions = {
    DBInstanceIdentifier = aws_db_instance.mysql.identifier
  }
}

resource "aws_cloudwatch_metric_alarm" "sqs_dlq_not_empty" {
  alarm_name          = "${var.project_name}-sqs-dlq-not-empty"
  alarm_description   = "At least one failed alert job landed in the SQS dead-letter queue."
  comparison_operator = "GreaterThanThreshold"
  evaluation_periods  = 1
  metric_name         = "ApproximateNumberOfMessagesVisible"
  namespace           = "AWS/SQS"
  period              = 60
  statistic           = "Maximum"
  threshold           = 0
  treat_missing_data  = "notBreaching"
  alarm_actions       = local.alarm_actions

  dimensions = {
    QueueName = aws_sqs_queue.alerts_dlq.name
  }
}

resource "aws_cloudwatch_metric_alarm" "sqs_backlog_high" {
  alarm_name          = "${var.project_name}-sqs-backlog-high"
  alarm_description   = "Primary SQS alerts queue has more than 50 visible messages for 3 minutes."
  comparison_operator = "GreaterThanThreshold"
  evaluation_periods  = 3
  metric_name         = "ApproximateNumberOfMessagesVisible"
  namespace           = "AWS/SQS"
  period              = 60
  statistic           = "Maximum"
  threshold           = 50
  treat_missing_data  = "notBreaching"
  alarm_actions       = local.alarm_actions

  dimensions = {
    QueueName = aws_sqs_queue.alerts.name
  }
}

resource "aws_cloudwatch_dashboard" "main" {
  dashboard_name = "CuidadorDigital-${var.environment}-${var.aws_region}"

  dashboard_body = jsonencode({
    widgets = [
      {
        type   = "metric"
        x      = 0
        y      = 0
        width  = 12
        height = 6
        properties = {
          title  = "RDS MySQL CPU & Connections"
          region = var.aws_region
          stat   = "Average"
          period = 60
          metrics = [
            ["AWS/RDS", "CPUUtilization", "DBInstanceIdentifier", aws_db_instance.mysql.identifier],
            ["AWS/RDS", "DatabaseConnections", "DBInstanceIdentifier", aws_db_instance.mysql.identifier, { yAxis = "right" }]
          ]
        }
      },
      {
        type   = "metric"
        x      = 12
        y      = 0
        width  = 12
        height = 6
        properties = {
          title  = "SQS Alerts Queue & DLQ Depth"
          region = var.aws_region
          stat   = "Maximum"
          period = 60
          metrics = [
            ["AWS/SQS", "ApproximateNumberOfMessagesVisible", "QueueName", aws_sqs_queue.alerts.name],
            ["AWS/SQS", "ApproximateNumberOfMessagesVisible", "QueueName", aws_sqs_queue.alerts_dlq.name]
          ]
        }
      },
      {
        type   = "metric"
        x      = 0
        y      = 6
        width  = 24
        height = 6
        properties = {
          title  = "Elastic Beanstalk Environment Health"
          region = var.aws_region
          stat   = "Average"
          period = 60
          metrics = [
            ["AWS/ElasticBeanstalk", "EnvironmentHealth", "EnvironmentName", aws_elastic_beanstalk_environment.main.name],
            ["AWS/ElasticBeanstalk", "ApplicationRequests2xx", "EnvironmentName", aws_elastic_beanstalk_environment.main.name, { yAxis = "right" }],
            ["AWS/ElasticBeanstalk", "ApplicationRequests5xx", "EnvironmentName", aws_elastic_beanstalk_environment.main.name, { yAxis = "right" }]
          ]
        }
      }
    ]
  })
}
