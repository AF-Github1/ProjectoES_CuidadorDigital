# ---------------------------------------------------------------------------
# Private Encrypted S3 Bucket for Elastic Beanstalk Deployment Bundles
# ---------------------------------------------------------------------------
resource "aws_s3_bucket" "eb_artifacts" {
  bucket        = "elasticbeanstalk-${var.project_name}-${random_id.suffix.hex}"
  force_destroy = true
}

resource "aws_s3_bucket_public_access_block" "eb_artifacts" {
  bucket = aws_s3_bucket.eb_artifacts.id

  block_public_acls       = true
  block_public_policy     = true
  ignore_public_acls      = true
  restrict_public_buckets = true
}

resource "aws_s3_bucket_server_side_encryption_configuration" "eb_artifacts" {
  bucket = aws_s3_bucket.eb_artifacts.id

  rule {
    apply_server_side_encryption_by_default {
      sse_algorithm = "AES256"
    }
  }
}

resource "aws_s3_object" "app_bundle" {
  bucket = aws_s3_bucket.eb_artifacts.id
  key    = "releases/${var.project_name}-${filemd5(var.bundle_path)}.zip"
  source = var.bundle_path
  etag   = filemd5(var.bundle_path)

  lifecycle {
    create_before_destroy = true
  }
}

# ---------------------------------------------------------------------------
# Elastic Beanstalk Application, Version, and Load-Balanced Environment
# ---------------------------------------------------------------------------
data "aws_elastic_beanstalk_solution_stack" "php" {
  most_recent = true
  name_regex  = "^64bit Amazon Linux 2023 v.* running PHP ${replace(var.php_version, ".", "\\.")}$"
}

resource "aws_elastic_beanstalk_application" "main" {
  name        = var.eb_application_name != "" ? var.eb_application_name : "${var.project_name}-${random_id.suffix.hex}"
  description = "Cuidador Digital — Laravel 12 platform"
}

resource "aws_elastic_beanstalk_application_version" "main" {
  name        = "${var.project_name}-${substr(filemd5(var.bundle_path), 0, 12)}"
  application = aws_elastic_beanstalk_application.main.name
  description = "Bundle uploaded by Terraform"
  bucket      = aws_s3_bucket.eb_artifacts.id
  key         = aws_s3_object.app_bundle.key

  depends_on = [aws_s3_object.app_bundle]

  lifecycle {
    create_before_destroy = true
  }
}

resource "aws_elastic_beanstalk_environment" "main" {
  name                = var.eb_environment_name
  application         = aws_elastic_beanstalk_application.main.name
  solution_stack_name = data.aws_elastic_beanstalk_solution_stack.php.name
  version_label       = aws_elastic_beanstalk_application_version.main.name
  tier                = "WebServer"

  # VPC & Networking
  setting {
    namespace = "aws:ec2:vpc"
    name      = "VPCId"
    value     = data.aws_vpc.default.id
  }

  setting {
    namespace = "aws:ec2:vpc"
    name      = "Subnets"
    value     = join(",", data.aws_subnets.default.ids)
  }

  setting {
    namespace = "aws:ec2:vpc"
    name      = "ELBSubnets"
    value     = join(",", data.aws_subnets.default.ids)
  }

  setting {
    namespace = "aws:ec2:vpc"
    name      = "ELBScheme"
    value     = "public"
  }

  setting {
    namespace = "aws:ec2:vpc"
    name      = "AssociatePublicIpAddress"
    value     = "true"
  }

  # Compute, Security & Auto Scaling
  setting {
    namespace = "aws:ec2:instances"
    name      = "InstanceTypes"
    value     = var.ec2_instance_type
  }

  setting {
    namespace = "aws:autoscaling:launchconfiguration"
    name      = "IamInstanceProfile"
    value     = local.eb_instance_profile
  }

  setting {
    namespace = "aws:autoscaling:launchconfiguration"
    name      = "SecurityGroups"
    value     = aws_security_group.eb_ec2.id
  }

  setting {
    namespace = "aws:autoscaling:launchconfiguration"
    name      = "DisableIMDSv1"
    value     = "true"
  }

  setting {
    namespace = "aws:autoscaling:launchconfiguration"
    name      = "RootVolumeType"
    value     = "gp3"
  }

  setting {
    namespace = "aws:autoscaling:launchconfiguration"
    name      = "RootVolumeSize"
    value     = "20"
  }

  setting {
    namespace = "aws:autoscaling:asg"
    name      = "MinSize"
    value     = tostring(var.min_instances)
  }

  setting {
    namespace = "aws:autoscaling:asg"
    name      = "MaxSize"
    value     = tostring(var.max_instances)
  }

  # Load Balancer (ALB) & Health Checks
  setting {
    namespace = "aws:elasticbeanstalk:environment"
    name      = "EnvironmentType"
    value     = "LoadBalanced"
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment"
    name      = "LoadBalancerType"
    value     = "application"
  }

  dynamic "setting" {
    for_each = local.eb_service_role_arn != "" ? [1] : []
    content {
      namespace = "aws:elasticbeanstalk:environment"
      name      = "ServiceRole"
      value     = local.eb_service_role_arn
    }
  }

  setting {
    namespace = "aws:elbv2:loadbalancer"
    name      = "SecurityGroups"
    value     = aws_security_group.alb.id
  }

  setting {
    namespace = "aws:elbv2:loadbalancer"
    name      = "ManagedSecurityGroup"
    value     = aws_security_group.alb.id
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment:process:default"
    name      = "HealthCheckPath"
    value     = "/up"
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment:process:default"
    name      = "HealthCheckInterval"
    value     = "15"
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment:process:default"
    name      = "HealthCheckTimeout"
    value     = "5"
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment:process:default"
    name      = "HealthyThresholdCount"
    value     = "2"
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment:process:default"
    name      = "UnhealthyThresholdCount"
    value     = "3"
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment:process:default"
    name      = "MatcherHTTPCode"
    value     = "200"
  }

  setting {
    namespace = "aws:elbv2:listener:default"
    name      = "ListenerEnabled"
    value     = "true"
  }

  setting {
    namespace = "aws:elbv2:listener:default"
    name      = "Protocol"
    value     = "HTTP"
  }

  dynamic "setting" {
    for_each = var.enable_custom_domain ? [1] : []
    content {
      namespace = "aws:elbv2:listener:443"
      name      = "ListenerEnabled"
      value     = "true"
    }
  }

  dynamic "setting" {
    for_each = var.enable_custom_domain ? [1] : []
    content {
      namespace = "aws:elbv2:listener:443"
      name      = "Protocol"
      value     = "HTTPS"
    }
  }

  dynamic "setting" {
    for_each = var.enable_custom_domain ? [1] : []
    content {
      namespace = "aws:elbv2:listener:443"
      name      = "SSLCertificateArns"
      value     = aws_acm_certificate_validation.main[0].certificate_arn
    }
  }

  dynamic "setting" {
    for_each = var.enable_custom_domain ? [1] : []
    content {
      namespace = "aws:elbv2:listener:443"
      name      = "SSLPolicy"
      value     = "ELBSecurityPolicy-TLS13-1-2-2021-06"
    }
  }

  # PHP Document Root & CloudWatch Log Streaming
  setting {
    namespace = "aws:elasticbeanstalk:container:php:phpini"
    name      = "document_root"
    value     = "/public"
  }

  setting {
    namespace = "aws:elasticbeanstalk:container:php:phpini"
    name      = "memory_limit"
    value     = "256M"
  }

  setting {
    namespace = "aws:elasticbeanstalk:cloudwatch:logs"
    name      = "StreamLogs"
    value     = "true"
  }

  setting {
    namespace = "aws:elasticbeanstalk:cloudwatch:logs"
    name      = "DeleteOnTerminate"
    value     = "true"
  }

  setting {
    namespace = "aws:elasticbeanstalk:cloudwatch:logs"
    name      = "RetentionInDays"
    value     = "14"
  }

  setting {
    namespace = "aws:elasticbeanstalk:healthreporting:system"
    name      = "SystemType"
    value     = "enhanced"
  }

  # -------------------------------------------------------------------------
  # Laravel Production Environment Variables
  # -------------------------------------------------------------------------
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_NAME"
    value     = "Cuidador Digital"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_ENV"
    value     = var.environment
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_DEBUG"
    value     = "false"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_KEY"
    value     = local.effective_app_key
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_URL"
    value     = local.effective_app_url
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_LOCALE"
    value     = "pt"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_FALLBACK_LOCALE"
    value     = "pt"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "LOG_CHANNEL"
    value     = "cloudwatch_json"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "LOG_LEVEL"
    value     = "info"
  }

  # RDS MySQL Connection
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "DB_CONNECTION"
    value     = "mysql"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "DB_HOST"
    value     = aws_db_instance.mysql.address
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "DB_PORT"
    value     = tostring(aws_db_instance.mysql.port)
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "DB_DATABASE"
    value     = var.db_name
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "DB_USERNAME"
    value     = var.db_username
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "DB_PASSWORD"
    value     = local.effective_db_password
  }

  # Sessions & Cache (Shared in MySQL across Auto Scaling instances)
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "SESSION_DRIVER"
    value     = "database"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "SESSION_SECURE_COOKIE"
    value     = var.enable_custom_domain ? "true" : "false"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "SESSION_HTTP_ONLY"
    value     = "true"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "SESSION_SAME_SITE"
    value     = "lax"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "CACHE_STORE"
    value     = "database"
  }

  # Amazon SQS Queue
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "QUEUE_CONNECTION"
    value     = "sqs"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "AWS_DEFAULT_REGION"
    value     = var.aws_region
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "SQS_PREFIX"
    value     = local.sqs_prefix
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "SQS_QUEUE"
    value     = aws_sqs_queue.alerts.name
  }

  # Amazon SES Mail
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "MAIL_MAILER"
    value     = var.enable_ses ? "ses" : "log"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "MAIL_FROM_ADDRESS"
    value     = "noreply@${var.domain_name}"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "MAIL_FROM_NAME"
    value     = "Cuidador Digital"
  }

  # Real-time Broadcasting (Pusher if configured, otherwise log + live UI polling)
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "BROADCAST_CONNECTION"
    value     = local.use_pusher ? "pusher" : "log"
  }

  dynamic "setting" {
    for_each = local.use_pusher ? [1] : []
    content {
      namespace = "aws:elasticbeanstalk:application:environment"
      name      = "PUSHER_APP_ID"
      value     = var.pusher_app_id
    }
  }

  dynamic "setting" {
    for_each = local.use_pusher ? [1] : []
    content {
      namespace = "aws:elasticbeanstalk:application:environment"
      name      = "PUSHER_APP_KEY"
      value     = var.pusher_app_key
    }
  }

  dynamic "setting" {
    for_each = local.use_pusher ? [1] : []
    content {
      namespace = "aws:elasticbeanstalk:application:environment"
      name      = "PUSHER_APP_SECRET"
      value     = var.pusher_app_secret
    }
  }

  dynamic "setting" {
    for_each = local.use_pusher ? [1] : []
    content {
      namespace = "aws:elasticbeanstalk:application:environment"
      name      = "PUSHER_APP_CLUSTER"
      value     = var.pusher_app_cluster
    }
  }

  # Demo Data Seeding Gate (idempotent DatabaseSeeder)
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "SEED_DEMO_DATA"
    value     = var.seed_demo_data ? "true" : "false"
  }

  depends_on = [
    aws_db_instance.mysql,
    aws_sqs_queue.alerts,
    aws_iam_role_policy_attachment.eb_ec2_web,
    aws_iam_role_policy_attachment.eb_ec2_cw,
    aws_iam_role_policy.eb_ec2_sqs_ses,
    aws_iam_role_policy_attachment.eb_service_health,
    aws_iam_role_policy_attachment.eb_service_updates,
  ]
}
