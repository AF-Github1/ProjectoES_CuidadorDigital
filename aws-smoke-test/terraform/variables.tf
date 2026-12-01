variable "aws_region" {
  description = "AWS region (eu-west-1 Ireland is closest major region to Azores/Portugal)."
  type        = string
  default     = "eu-west-1"
}

variable "project_name" {
  description = "Short lowercase prefix for AWS resources."
  type        = string
  default     = "cuidador-smoke"
}

variable "environment" {
  description = "Environment label."
  type        = string
  default     = "smoke"
}

variable "php_version" {
  description = "PHP minor version on Amazon Linux 2023 Elastic Beanstalk (8.2 or 8.3)."
  type        = string
  default     = "8.3"
}

variable "ec2_instance_type" {
  description = "EC2 instance type for Elastic Beanstalk (t3.micro is Free Tier / low credit)."
  type        = string
  default     = "t3.micro"
}

variable "enable_rds" {
  description = "Set true to provision an encrypted RDS MySQL 8.0 instance and connect the smoke app to it. Set false for a faster (~2 min) EB-only hosting test."
  type        = bool
  default     = true
}

variable "rds_instance_class" {
  description = "RDS instance class (db.t3.micro is Free Tier / low credit)."
  type        = string
  default     = "db.t3.micro"
}

variable "db_name" {
  description = "Initial MySQL database name."
  type        = string
  default     = "cuidador_smoke"
}

variable "db_username" {
  description = "RDS MySQL master username."
  type        = string
  default     = "cuidador_admin"
}

variable "use_existing_iam_roles" {
  description = "Set true if your AWS account restricts iam:CreateRole (e.g. AWS Academy Learner Lab using LabRole / LabInstanceProfile)."
  type        = bool
  default     = false
}

variable "existing_ec2_instance_profile" {
  description = "Existing EC2 instance profile name when use_existing_iam_roles = true (e.g. LabInstanceProfile)."
  type        = string
  default     = "LabInstanceProfile"
}

variable "existing_service_role_arn" {
  description = "Existing EB service role ARN when use_existing_iam_roles = true (e.g. arn:aws:iam::<account-id>:role/LabRole)."
  type        = string
  default     = ""
}
