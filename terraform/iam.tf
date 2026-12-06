# ---------------------------------------------------------------------------
# Elastic Beanstalk EC2 & Service IAM Roles (with least-privilege SQS + SES)
# ---------------------------------------------------------------------------
resource "aws_iam_role" "eb_ec2" {
  count = var.use_existing_iam_roles ? 0 : 1
  name  = "${var.project_name}-eb-ec2-role-${random_id.suffix.hex}"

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

resource "aws_iam_role_policy" "eb_ec2_sqs_ses" {
  count = var.use_existing_iam_roles ? 0 : 1
  name  = "${var.project_name}-sqs-ses-policy"
  role  = aws_iam_role.eb_ec2[0].id

  policy = jsonencode({
    Version = "2012-10-17"
    Statement = concat(
      [
        {
          Sid    = "CuidadorDigitalS3Artifacts"
          Effect = "Allow"
          Action = [
            "s3:GetObject",
            "s3:GetObjectVersion",
          ]
          Resource = "${aws_s3_bucket.eb_artifacts.arn}/*"
        },
        {
          Sid    = "CuidadorDigitalSQSAlerts"
          Effect = "Allow"
          Action = [
            "sqs:SendMessage",
            "sqs:ReceiveMessage",
            "sqs:DeleteMessage",
            "sqs:GetQueueAttributes",
            "sqs:ChangeMessageVisibility",
          ]
          Resource = [
            aws_sqs_queue.alerts.arn,
            aws_sqs_queue.alerts_dlq.arn,
          ]
        }
      ],
      var.enable_ses ? [
        {
          Sid    = "CuidadorDigitalSESOutbound"
          Effect = "Allow"
          Action = [
            "ses:SendEmail",
            "ses:SendRawEmail",
          ]
          Resource = "arn:aws:ses:${var.aws_region}:${data.aws_caller_identity.current.account_id}:identity/*"
        }
      ] : []
    )
  })
}

resource "aws_iam_instance_profile" "eb_ec2" {
  count = var.use_existing_iam_roles ? 0 : 1
  name  = "${var.project_name}-eb-ec2-profile-${random_id.suffix.hex}"
  role  = aws_iam_role.eb_ec2[0].name
}

resource "aws_iam_role" "eb_service" {
  count = var.use_existing_iam_roles ? 0 : 1
  name  = "${var.project_name}-eb-service-role-${random_id.suffix.hex}"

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
  policy_arn = "arn:aws:iam::aws:policy/AWSElasticBeanstalkManagedUpdatesCustomerRolePolicy"
}

locals {
  eb_instance_profile = var.use_existing_iam_roles ? var.existing_ec2_instance_profile : aws_iam_instance_profile.eb_ec2[0].name
  eb_service_role_arn = var.use_existing_iam_roles ? var.existing_service_role_arn : aws_iam_role.eb_service[0].arn
}
