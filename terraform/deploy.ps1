<#
.SYNOPSIS
    Idempotent one-command AWS deployment wrapper for Cuidador Digital.

.DESCRIPTION
    Uses an automatic per-AWS-account S3 remote state bucket so that:
      - If the stack ALREADY exists in the target AWS account (even from another
        machine after a fresh git clone), Terraform updates the existing
        resources in place and rolls out the new Laravel ZIP.
      - If the stack does NOT exist yet (new AWS account or after -Destroy),
        Terraform provisions the entire stack from scratch.

.EXAMPLE
    powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1
    powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1 -SkipBuild
    powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1 -PlanOnly
    powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy.ps1 -Destroy
#>
[CmdletBinding()]
param(
    [string]$Region = "eu-north-1",
    [string]$StackName = "production",
    [switch]$SkipBuild,
    [switch]$SkipFrontendBuild,
    [switch]$PlanOnly,
    [switch]$Destroy,
    [switch]$AutoApprove
)

$ErrorActionPreference = "Stop"
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

foreach ($tool in @("aws", "terraform")) {
    if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) {
        throw "Required tool '$tool' was not found in PATH. Install with winget (see SETUP_AND_DEPLOY_GUIDE.md)."
    }
}

Write-Host "[1/4] Verifying AWS credentials..." -ForegroundColor Cyan
$accountId = (& aws sts get-caller-identity --query Account --output text).Trim()
if ($LASTEXITCODE -ne 0 -or [string]::IsNullOrWhiteSpace($accountId)) {
    throw "Unable to resolve AWS account ID. Run 'aws configure' first."
}

$stateBucket = "cuidador-digital-tfstate-$accountId-$Region"
$stateKey    = "stacks/$StackName/terraform.tfstate"
Write-Host "      Account: $accountId | Region: $Region | State: s3://$stateBucket/$stateKey" -ForegroundColor Gray

Write-Host "[2/4] Ensuring remote Terraform state bucket exists..." -ForegroundColor Cyan
$prevEap = $ErrorActionPreference
$ErrorActionPreference = "Continue"
& aws s3api head-bucket --bucket $stateBucket --region $Region 2>$null | Out-Null
$bucketExists = ($LASTEXITCODE -eq 0)
$ErrorActionPreference = $prevEap

if (-not $bucketExists) {
    Write-Host "      Creating private encrypted state bucket: $stateBucket" -ForegroundColor Yellow
    if ($Region -eq "us-east-1") {
        & aws s3api create-bucket --bucket $stateBucket --region $Region | Out-Null
    } else {
        & aws s3api create-bucket --bucket $stateBucket --region $Region --create-bucket-configuration "LocationConstraint=$Region" | Out-Null
    }
    if ($LASTEXITCODE -ne 0) {
        throw "Failed to create S3 state bucket $stateBucket"
    }

    & aws s3api put-public-access-block --bucket $stateBucket --region $Region `
        --public-access-block-configuration "BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=true,RestrictPublicBuckets=true" | Out-Null

    & aws s3api put-bucket-versioning --bucket $stateBucket --region $Region `
        --versioning-configuration "Status=Enabled" | Out-Null

    $encJsonPath = Join-Path ([System.IO.Path]::GetTempPath()) ("tfstate-enc-" + [Guid]::NewGuid().ToString("N") + ".json")
    try {
        [System.IO.File]::WriteAllText($encJsonPath, '{"Rules":[{"ApplyServerSideEncryptionByDefault":{"SSEAlgorithm":"AES256"}}]}', (New-Object System.Text.UTF8Encoding($false)))
        & aws s3api put-bucket-encryption --bucket $stateBucket --region $Region --server-side-encryption-configuration "file://$encJsonPath" | Out-Null
    } finally {
        if (Test-Path $encJsonPath) {
            Remove-Item -Path $encJsonPath -Force -ErrorAction SilentlyContinue
        }
    }
} else {
    Write-Host "      Reusing existing state bucket: $stateBucket" -ForegroundColor Gray
}

Push-Location $scriptDir
try {
    $tfvarsPath = Join-Path $scriptDir "terraform.tfvars"
    $examplePath = Join-Path $scriptDir "terraform.tfvars.example"
    if (-not (Test-Path $tfvarsPath) -and (Test-Path $examplePath)) {
        Write-Host "      Creating terraform.tfvars from terraform.tfvars.example..." -ForegroundColor Yellow
        Copy-Item -Path $examplePath -Destination $tfvarsPath
    }

    if (-not $Destroy -and -not $SkipBuild) {
        Write-Host "[3/4] Building Laravel Elastic Beanstalk deployment bundle..." -ForegroundColor Cyan
        $buildScript = Join-Path $scriptDir "build-bundle.ps1"
        if ($SkipFrontendBuild) {
            & $buildScript -SkipFrontendBuild
        } else {
            & $buildScript
        }
        if ($LASTEXITCODE -ne 0) {
            throw "build-bundle.ps1 failed with exit code $LASTEXITCODE"
        }
    } else {
        Write-Host "[3/4] Skipping bundle build." -ForegroundColor Gray
        $defaultBundle = Join-Path $scriptDir ".build\cuidador-digital.zip"
        if ($Destroy -and -not (Test-Path $defaultBundle)) {
            New-Item -ItemType Directory -Path (Split-Path -Parent $defaultBundle) -Force | Out-Null
            Set-Content -Path $defaultBundle -Value "" -NoNewline -Encoding Ascii
        }
    }

    Write-Host "[4/4] Initializing remote state and running Terraform..." -ForegroundColor Cyan
    & terraform init -migrate-state -force-copy `
        "-backend-config=bucket=$stateBucket" `
        "-backend-config=key=$stateKey" `
        "-backend-config=region=$Region" `
        "-backend-config=encrypt=true"
    if ($LASTEXITCODE -ne 0) {
        throw "terraform init failed with exit code $LASTEXITCODE"
    }

    if ($Destroy) {
        if ($AutoApprove) {
            & terraform destroy -auto-approve
        } else {
            & terraform destroy
        }
    } elseif ($PlanOnly) {
        & terraform plan
    } else {
        if ($AutoApprove) {
            & terraform apply -auto-approve
        } else {
            & terraform apply
        }
    }

    if ($LASTEXITCODE -ne 0) {
        throw "Terraform command exited with code $LASTEXITCODE"
    }
} finally {
    Pop-Location
}
