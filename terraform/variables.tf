variable "aws_region" {
  description = "AWS region for all Cuidador Digital resources."
  type        = string
  default     = "eu-north-1"
}

variable "project_name" {
  description = "Lowercase prefix used to name AWS resources and the Elastic Beanstalk application."
  type        = string
  default     = "cuidador-digital"
}

variable "environment" {
  description = "Deployment environment label (e.g. production, staging)."
  type        = string
  default     = "production"
}

variable "eb_application_name" {
  description = "Optional Elastic Beanstalk application name. Leave empty to generate a unique greenfield name (<project_name>-<suffix>)."
  type        = string
  default     = ""
}

variable "eb_environment_name" {
  description = "Elastic Beanstalk environment name (globally unique per region)."
  type        = string
  default     = "Cuidador-digital-v2-env"
}

variable "php_version" {
  description = "PHP minor version on Amazon Linux 2023 Elastic Beanstalk."
  type        = string
  default     = "8.3"
}

variable "ec2_instance_type" {
  description = "EC2 instance type for Elastic Beanstalk web/worker nodes."
  type        = string
  default     = "t3.micro"
}

variable "min_instances" {
  description = "Minimum Auto Scaling instance count."
  type        = number
  default     = 1
}

variable "max_instances" {
  description = "Maximum Auto Scaling instance count."
  type        = number
  default     = 2
}

variable "rds_instance_class" {
  description = "RDS MySQL 8.0 instance class."
  type        = string
  default     = "db.t3.micro"
}

variable "db_identifier" {
  description = "RDS DB instance identifier."
  type        = string
  default     = "cuidador-db-v2"
}

variable "db_name" {
  description = "Initial MySQL database name."
  type        = string
  default     = "cuidador_digital"
}

variable "db_username" {
  description = "RDS MySQL master username."
  type        = string
  default     = "cuidador_admin"
}

variable "db_password" {
  description = "Optional RDS master password. Leave empty to auto-generate a strong 24-character password."
  type        = string
  default     = ""
  sensitive   = true
}

variable "db_backup_retention_days" {
  description = "RDS automated backup retention period in days (0 is Free-Tier safe; set 7 on paid accounts)."
  type        = number
  default     = 0
}

variable "skip_final_snapshot" {
  description = "Set false in long-lived production to take a final RDS snapshot on destroy."
  type        = bool
  default     = true
}

variable "app_key" {
  description = "Optional Laravel APP_KEY (base64:...). Leave empty to auto-generate one."
  type        = string
  default     = ""
  sensitive   = true
}

variable "bundle_path" {
  description = "Path to the pre-built Elastic Beanstalk ZIP archive created by build-bundle.ps1."
  type        = string
  default     = ".build/cuidador-digital.zip"
}

variable "domain_name" {
  description = "Primary domain hosted in Route 53 (e.g. cuidadordigital.store)."
  type        = string
  default     = "cuidadordigital.store"
}

variable "enable_custom_domain" {
  description = "Enable Route 53 DNS alias, ACM TLS certificate, and ALB HTTPS (443) + HTTP->HTTPS redirect."
  type        = bool
  default     = true
}

variable "enable_ses" {
  description = "Provision Amazon SES domain identity and configure MAIL_MAILER=ses (falls back to log if false)."
  type        = bool
  default     = true
}

variable "seed_demo_data" {
  description = "Run idempotent DatabaseSeeder on deploy (creates demo accounts on Núcleo de Teste)."
  type        = bool
  default     = true
}

variable "use_existing_iam_roles" {
  description = "Set true when reusing pre-existing IAM roles (e.g. AWS Academy LabRole or pre-created EB roles)."
  type        = bool
  default     = false
}

variable "existing_ec2_instance_profile" {
  description = "Existing EC2 instance profile name when use_existing_iam_roles = true."
  type        = string
  default     = "aws-elasticbeanstalk-ec2-role"
}

variable "existing_service_role_arn" {
  description = "Existing Elastic Beanstalk service role ARN when use_existing_iam_roles = true."
  type        = string
  default     = ""
}

variable "pusher_app_id" {
  description = "Optional Pusher App ID (leave empty to use automatic live polling fallback)."
  type        = string
  default     = ""
}

variable "pusher_app_key" {
  description = "Optional Pusher App Key."
  type        = string
  default     = ""
}

variable "pusher_app_secret" {
  description = "Optional Pusher App Secret."
  type        = string
  default     = ""
  sensitive   = true
}

variable "pusher_app_cluster" {
  description = "Pusher cluster region."
  type        = string
  default     = "eu"
}

variable "alarm_email" {
  description = "Optional email address to subscribe to CloudWatch Alarms via SNS."
  type        = string
  default     = ""
}
