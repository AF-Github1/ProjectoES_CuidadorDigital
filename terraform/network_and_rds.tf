data "aws_caller_identity" "current" {}

data "aws_vpc" "default" {
  default = true
}

data "aws_subnets" "default" {
  filter {
    name   = "vpc-id"
    values = [data.aws_vpc.default.id]
  }
}

resource "random_id" "suffix" {
  byte_length = 4
}

resource "random_password" "db_password" {
  count   = var.db_password == "" ? 1 : 0
  length  = 24
  special = false
}

resource "random_bytes" "app_key" {
  count  = var.app_key == "" ? 1 : 0
  length = 32
}

locals {
  effective_db_password = var.db_password != "" ? var.db_password : random_password.db_password[0].result
  effective_app_key     = var.app_key != "" ? var.app_key : "base64:${random_bytes.app_key[0].base64}"
  effective_app_url     = var.enable_custom_domain ? "https://${var.domain_name}" : "http://${var.eb_environment_name}.${var.aws_region}.elasticbeanstalk.com"
  use_pusher            = var.pusher_app_key != "" && var.pusher_app_secret != "" && var.pusher_app_id != ""
}

# ---------------------------------------------------------------------------
# Security Groups: Internet -> ALB (80/443) -> EB EC2 (80) -> RDS MySQL (3306)
# ---------------------------------------------------------------------------
resource "aws_security_group" "alb" {
  name        = "${var.project_name}-alb-sg-${random_id.suffix.hex}"
  description = "Allow HTTP and HTTPS traffic to the Elastic Beanstalk ALB"
  vpc_id      = data.aws_vpc.default.id

  ingress {
    description = "HTTP"
    from_port   = 80
    to_port     = 80
    protocol    = "tcp"
    cidr_blocks = ["0.0.0.0/0"]
  }

  ingress {
    description = "HTTPS"
    from_port   = 443
    to_port     = 443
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

resource "aws_security_group" "eb_ec2" {
  name        = "${var.project_name}-eb-ec2-sg-${random_id.suffix.hex}"
  description = "Allow HTTP traffic to Elastic Beanstalk EC2 instances only from the ALB"
  vpc_id      = data.aws_vpc.default.id

  ingress {
    description     = "HTTP from ALB"
    from_port       = 80
    to_port         = 80
    protocol        = "tcp"
    security_groups = [aws_security_group.alb.id]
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
  name        = "${var.project_name}-rds-sg-${random_id.suffix.hex}"
  description = "Allow MySQL 3306 only from Elastic Beanstalk EC2 instances"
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
# Private Encrypted RDS MySQL 8.0 Instance
# ---------------------------------------------------------------------------
resource "aws_db_subnet_group" "rds" {
  name       = "${var.project_name}-rds-subnets-${random_id.suffix.hex}"
  subnet_ids = data.aws_subnets.default.ids
}

resource "aws_db_instance" "mysql" {
  identifier              = var.db_identifier
  engine                  = "mysql"
  engine_version          = "8.0"
  instance_class          = var.rds_instance_class
  allocated_storage       = 20
  storage_type            = "gp3"
  storage_encrypted       = true
  db_name                 = var.db_name
  username                = var.db_username
  password                = local.effective_db_password
  db_subnet_group_name    = aws_db_subnet_group.rds.name
  vpc_security_group_ids  = [aws_security_group.rds.id]
  publicly_accessible     = false
  multi_az                = false
  backup_retention_period = var.db_backup_retention_days
  skip_final_snapshot     = var.skip_final_snapshot
  final_snapshot_identifier = var.skip_final_snapshot ? null : "${var.db_identifier}-final-${random_id.suffix.hex}"
  deletion_protection     = false
}
