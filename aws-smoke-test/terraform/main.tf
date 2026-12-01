data "aws_vpc" "default" {
  default = true
}

data "aws_subnets" "default" {
  filter {
    name   = "vpc-id"
    values = [data.aws_vpc.default.id]
  }
}

data "aws_elastic_beanstalk_solution_stack" "php" {
  most_recent = true
  name_regex  = "^64bit Amazon Linux 2023 v.* running PHP ${replace(var.php_version, ".", "\\.")}$"
}

resource "random_id" "suffix" {
  byte_length = 4
}

resource "random_password" "db_password" {
  count   = var.enable_rds ? 1 : 0
  length  = 24
  special = false
}

# ---------------------------------------------------------------------------
# 1. Package the PHP smoke app automatically into a ZIP and upload to S3
# ---------------------------------------------------------------------------
data "archive_file" "app_zip" {
  type        = "zip"
  source_dir  = "${path.module}/../app"
  output_path = "${path.module}/.build/smoke-app.zip"
}

resource "aws_s3_bucket" "eb_artifacts" {
  bucket        = "${var.project_name}-artifacts-${random_id.suffix.hex}"
  force_destroy = true
}

resource "aws_s3_bucket_public_access_block" "eb_artifacts" {
  bucket                  = aws_s3_bucket.eb_artifacts.id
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
  key    = "releases/smoke-${data.archive_file.app_zip.output_md5}.zip"
  source = data.archive_file.app_zip.output_path
  etag   = data.archive_file.app_zip.output_md5
}

# ---------------------------------------------------------------------------
# 2. IAM Roles for Elastic Beanstalk (skipped if use_existing_iam_roles=true)
# ---------------------------------------------------------------------------
resource "aws_iam_role" "eb_ec2" {
  count = var.use_existing_iam_roles ? 0 : 1
  name  = "${var.project_name}-eb-ec2-${random_id.suffix.hex}"

  assume_role_policy = jsonencode({
    Version = "2012-10-17"
    Statement = [{
      Effect    = "Allow"
      Principal = { Service = "ec2.amazonaws.com" }
      Action    = "sts:AssumeRole"
    }]
  })
}

resource "aws_iam_role_policy_attachment" "eb_ec2_web" {
  count      = var.use_existing_iam_roles ? 0 : 1
  role       = aws_iam_role.eb_ec2[0].name
  policy_arn = "arn:aws:iam::aws:policy/AWSElasticBeanstalkWebTier"
}

resource "aws_iam_role_policy_attachment" "eb_ec2_cw" {
  count      = var.use_existing_iam_roles ? 0 : 1
  role       = aws_iam_role.eb_ec2[0].name
  policy_arn = "arn:aws:iam::aws:policy/CloudWatchAgentServerPolicy"
}

resource "aws_iam_instance_profile" "eb_ec2" {
  count = var.use_existing_iam_roles ? 0 : 1
  name  = "${var.project_name}-eb-ec2-profile-${random_id.suffix.hex}"
  role  = aws_iam_role.eb_ec2[0].name
}

resource "aws_iam_role" "eb_service" {
  count = var.use_existing_iam_roles ? 0 : 1
  name  = "${var.project_name}-eb-service-${random_id.suffix.hex}"

  assume_role_policy = jsonencode({
    Version = "2012-10-17"
    Statement = [{
      Effect    = "Allow"
      Principal = { Service = "elasticbeanstalk.amazonaws.com" }
      Action    = "sts:AssumeRole"
    }]
  })
}

resource "aws_iam_role_policy_attachment" "eb_service_health" {
  count      = var.use_existing_iam_roles ? 0 : 1
  role       = aws_iam_role.eb_service[0].name
  policy_arn = "arn:aws:iam::aws:policy/service-role/AWSElasticBeanstalkEnhancedHealth"
}

resource "aws_iam_role_policy_attachment" "eb_service_updates" {
  count      = var.use_existing_iam_roles ? 0 : 1
  role       = aws_iam_role.eb_service[0].name
  policy_arn = "arn:aws:iam::aws:policy/service-role/AWSElasticBeanstalkManagedUpdatesCustomerRolePolicy"
}

locals {
  eb_instance_profile = var.use_existing_iam_roles ? var.existing_ec2_instance_profile : aws_iam_instance_profile.eb_ec2[0].name
  eb_service_role_arn = var.use_existing_iam_roles ? var.existing_service_role_arn : aws_iam_role.eb_service[0].arn
}

# ---------------------------------------------------------------------------
# 3. Networking / Security Groups (EB -> RDS MySQL only)
# ---------------------------------------------------------------------------
resource "aws_security_group" "eb_ec2" {
  name        = "${var.project_name}-eb-sg-${random_id.suffix.hex}"
  description = "Security group for Elastic Beanstalk EC2 instance"
  vpc_id      = data.aws_vpc.default.id

  ingress {
    description = "HTTP from internet"
    from_port   = 80
    to_port     = 80
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"]
  }

  egress {
    description = "All outbound"
    from_port   = 0
    to_port     = 0
    protocol    = "-1"
    cidr_blocks = ["0.0.0.0/0"]
  }
}

resource "aws_security_group" "rds" {
  count       = var.enable_rds ? 1 : 0
  name        = "${var.project_name}-rds-sg-${random_id.suffix.hex}"
  description = "Allow MySQL ONLY from the Elastic Beanstalk EC2 security group"
  vpc_id      = data.aws_vpc.default.id

  ingress {
    description     = "MySQL from EB EC2"
    from_port       = 3306
    to_port         = 3306
    protocol        = "tcp"
    security_groups = [aws_security_group.eb_ec2.id]
  }

  egress {
    from_port   = 0
    to_port     = 0
    protocol    = "-1"
    cidr_blocks = ["0.0.0.0/0"]
  }
}

# ---------------------------------------------------------------------------
# 4. RDS MySQL 8.0 (encrypted at rest, not publicly accessible)
# ---------------------------------------------------------------------------
resource "aws_db_subnet_group" "rds" {
  count      = var.enable_rds ? 1 : 0
  name       = "${var.project_name}-rds-subnets-${random_id.suffix.hex}"
  subnet_ids = data.aws_subnets.default.ids
}

resource "aws_db_instance" "mysql" {
  count                  = var.enable_rds ? 1 : 0
  identifier             = "${var.project_name}-db-${random_id.suffix.hex}"
  engine                 = "mysql"
  engine_version         = "8.0"
  instance_class         = var.rds_instance_class
  allocated_storage      = 20
  storage_type           = "gp3"
  storage_encrypted      = true
  db_name                = var.db_name
  username               = var.db_username
  password               = random_password.db_password[0].result
  db_subnet_group_name   = aws_db_subnet_group.rds[0].name
  vpc_security_group_ids = [aws_security_group.rds[0].id]
  publicly_accessible    = false
  multi_az               = false
  backup_retention_period = 0
  skip_final_snapshot    = true
  deletion_protection    = false
}

# ---------------------------------------------------------------------------
# 5. AWS Elastic Beanstalk Application, Version, and Environment
# ---------------------------------------------------------------------------
resource "aws_elastic_beanstalk_application" "smoke" {
  name        = "${var.project_name}-app-${random_id.suffix.hex}"
  description = "Cuidador Digital AWS + Terraform connectivity smoke test"
}

resource "aws_elastic_beanstalk_application_version" "smoke" {
  name        = "v-${substr(data.archive_file.app_zip.output_md5, 0, 10)}"
  application = aws_elastic_beanstalk_application.smoke.name
  bucket      = aws_s3_bucket.eb_artifacts.id
  key         = aws_s3_object.app_bundle.key
}

resource "aws_elastic_beanstalk_environment" "smoke" {
  name                = "${var.project_name}-env-${random_id.suffix.hex}"
  application         = aws_elastic_beanstalk_application.smoke.name
  solution_stack_name = data.aws_elastic_beanstalk_solution_stack.php.name
  version_label       = aws_elastic_beanstalk_application_version.smoke.name

  depends_on = [
    aws_iam_role_policy_attachment.eb_ec2_web,
    aws_iam_role_policy_attachment.eb_ec2_cw,
    aws_iam_role_policy_attachment.eb_service_health,
    aws_iam_role_policy_attachment.eb_service_updates,
  ]

  # SingleInstance keeps smoke-test costs minimal (no ALB hourly fee)
  setting {
    namespace = "aws:elasticbeanstalk:environment"
    name      = "EnvironmentType"
    value     = "SingleInstance"
  }

  setting {
    namespace = "aws:elasticbeanstalk:environment"
    name      = "ServiceRole"
    value     = local.eb_service_role_arn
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
    namespace = "aws:ec2:instances"
    name      = "InstanceTypes"
    value     = var.ec2_instance_type
  }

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
    name      = "AssociatePublicIpAddress"
    value     = "true"
  }

  # Match Laravel's /public document root
  setting {
    namespace = "aws:elasticbeanstalk:container:php:phpini"
    name      = "document_root"
    value     = "/public"
  }

  # Enhanced health + CloudWatch Logs streaming
  setting {
    namespace = "aws:elasticbeanstalk:healthreporting:system"
    name      = "SystemType"
    value     = "enhanced"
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
    value     = "7"
  }

  # Application environment variables
  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_NAME"
    value     = "Cuidador Digital - AWS Smoke Test"
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "APP_ENV"
    value     = var.environment
  }

  setting {
    namespace = "aws:elasticbeanstalk:application:environment"
    name      = "AWS_REGION"
    value     = var.aws_region
  }

  dynamic "setting" {
    for_each = var.enable_rds ? {
      DB_HOST     = aws_db_instance.mysql[0].address
      DB_PORT     = tostring(aws_db_instance.mysql[0].port)
      DB_DATABASE = var.db_name
      DB_USERNAME = var.db_username
      DB_PASSWORD = random_password.db_password[0].result
    } : {}

    content {
      namespace = "aws:elasticbeanstalk:application:environment"
      name      = setting.key
      value     = setting.value
    }
  }
}
