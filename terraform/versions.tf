terraform {
  required_version = ">= 1.6.0"

  # Remote state stored per AWS account in S3 (configured automatically by deploy.ps1)
  backend "s3" {}

  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = "~> 5.60"
    }
    random = {
      source  = "hashicorp/random"
      version = "~> 3.6"
    }
  }
}

provider "aws" {
  region = var.aws_region

  default_tags {
    tags = {
      Project     = "CuidadorDigital"
      Environment = var.environment
      ManagedBy   = "Terraform"
    }
  }
}
