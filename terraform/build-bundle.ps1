<#
.SYNOPSIS
    Builds a Linux-safe Elastic Beanstalk deployment ZIP for Cuidador Digital.

.DESCRIPTION
    1. Compiles frontend assets with Vite (unless -SkipFrontendBuild is passed).
    2. Copies the Laravel application into an isolated temporary staging folder
       (leaving the local development workspace untouched).
    3. Installs production-only Composer dependencies (--no-dev) in staging.
    4. Normalizes .platform/hooks/*.sh line endings to Unix LF.
    5. Archives the staging tree with .NET ZipArchive using forward slashes (/)
       and Unix executable bits (0755) for hook scripts.
#>
[CmdletBinding()]
param(
    [string]$OutputPath = "",
    [switch]$SkipFrontendBuild,
    [switch]$CleanVendorCache
)

$ErrorActionPreference = "Stop"

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$repoRoot  = Split-Path -Parent $scriptDir
$appDir    = Join-Path $repoRoot "CuidadorDigital"

if ([string]::IsNullOrWhiteSpace($OutputPath)) {
    $OutputPath = Join-Path $scriptDir ".build\cuidador-digital.zip"
}

if (-not (Test-Path (Join-Path $appDir "artisan"))) {
    throw "Could not locate Laravel app at: $appDir"
}

foreach ($tool in @("composer")) {
    if (-not (Get-Command $tool -ErrorAction SilentlyContinue)) {
        throw "Required tool '$tool' was not found in PATH."
    }
}

if (-not $SkipFrontendBuild) {
    if (-not (Get-Command "npm.cmd" -ErrorAction SilentlyContinue)) {
        throw "Required tool 'npm.cmd' was not found in PATH. Pass -SkipFrontendBuild to reuse existing public/build assets."
    }
    Write-Host "[1/5] Building frontend assets (Vite)..." -ForegroundColor Cyan
    & npm.cmd run build --prefix $appDir
    if ($LASTEXITCODE -ne 0) {
        throw "npm run build failed with exit code $LASTEXITCODE"
    }
} else {
    Write-Host "[1/5] Skipping Vite build (-SkipFrontendBuild)." -ForegroundColor Yellow
}

$stageDir = Join-Path ([System.IO.Path]::GetTempPath()) ("cuidador-digital-stage-" + [Guid]::NewGuid().ToString("N"))
New-Item -ItemType Directory -Path $stageDir -Force | Out-Null

try {
    Write-Host "[2/5] Staging production files into $stageDir..." -ForegroundColor Cyan

    $excludeDirs = @(
        (Join-Path $appDir "vendor"),
        (Join-Path $appDir "node_modules"),
        (Join-Path $appDir "tests"),
        (Join-Path $appDir ".git"),
        (Join-Path $appDir ".github"),
        (Join-Path $appDir "storage\logs"),
        (Join-Path $appDir "storage\framework\cache\data"),
        (Join-Path $appDir "storage\framework\sessions"),
        (Join-Path $appDir "storage\framework\views"),
        (Join-Path $appDir "storage\framework\testing"),
        (Join-Path $appDir "bootstrap\cache")
    )

    $excludeFiles = @(
        ".env",
        ".env.local",
        ".env.testing",
        "database.sqlite",
        "hot",
        "*.log"
    )

    $robocopyArgs = @($appDir, $stageDir, "/E", "/NFL", "/NDL", "/NJH", "/NJS", "/NP", "/XD") + $excludeDirs + @("/XF") + $excludeFiles
    & robocopy @robocopyArgs | Out-Null
    if ($LASTEXITCODE -ge 8) {
        throw "robocopy failed with exit code $LASTEXITCODE"
    }
    $global:LASTEXITCODE = 0

    $stagedHotFile = Join-Path $stageDir "public\hot"
    if (Test-Path $stagedHotFile) {
        Remove-Item -Path $stagedHotFile -Force
    }

    foreach ($relDir in @(
        "storage\logs",
        "storage\framework\cache\data",
        "storage\framework\sessions",
        "storage\framework\views",
        "bootstrap\cache"
    )) {
        $targetDir = Join-Path $stageDir $relDir
        New-Item -ItemType Directory -Path $targetDir -Force | Out-Null
        Set-Content -Path (Join-Path $targetDir ".gitkeep") -Value "" -NoNewline -Encoding Ascii
    }

    $lockHash = (Get-FileHash -Path (Join-Path $appDir "composer.lock") -Algorithm MD5).Hash.ToLowerInvariant()
    $vendorCacheRoot = Join-Path $scriptDir ".build\_vendor_cache"
    $vendorCacheHashFile = Join-Path $vendorCacheRoot ".lock_md5"
    $vendorCacheDir = Join-Path $vendorCacheRoot "vendor"

    if (-not $CleanVendorCache -and (Test-Path $vendorCacheDir) -and (Test-Path $vendorCacheHashFile) -and ((Get-Content $vendorCacheHashFile -Raw).Trim() -eq $lockHash)) {
        Write-Host "[3/5] Reusing cached production vendor/ (composer.lock unchanged)..." -ForegroundColor Cyan
        & robocopy $vendorCacheDir (Join-Path $stageDir "vendor") /E /NFL /NDL /NJH /NJS /NP /MT:8 | Out-Null
        if ($LASTEXITCODE -ge 8) {
            throw "Failed to copy cached vendor/ (exit code $LASTEXITCODE)"
        }
        $global:LASTEXITCODE = 0
    } else {
        Write-Host "[3/5] Installing production Composer dependencies (--no-dev)..." -ForegroundColor Cyan
        & composer install --no-dev --no-autoloader --no-scripts --prefer-dist --no-interaction --no-progress --working-dir $stageDir
        if ($LASTEXITCODE -ne 0) {
            throw "composer install --no-dev failed with exit code $LASTEXITCODE"
        }
        & composer run-script pre-autoload-dump --working-dir $stageDir
        if ($LASTEXITCODE -ne 0) {
            throw "AWS SDK service pruning failed with exit code $LASTEXITCODE"
        }
        & composer dump-autoload --no-dev --optimize --no-scripts --working-dir $stageDir
        if ($LASTEXITCODE -ne 0) {
            throw "composer dump-autoload failed with exit code $LASTEXITCODE"
        }

        if (Test-Path $vendorCacheRoot) {
            Remove-Item -Path $vendorCacheRoot -Recurse -Force -ErrorAction SilentlyContinue
        }
        New-Item -ItemType Directory -Path $vendorCacheRoot -Force | Out-Null
        & robocopy (Join-Path $stageDir "vendor") $vendorCacheDir /E /NFL /NDL /NJH /NJS /NP /MT:8 | Out-Null
        if ($LASTEXITCODE -lt 8) {
            Set-Content -Path $vendorCacheHashFile -Value $lockHash -NoNewline -Encoding Ascii
        }
        $global:LASTEXITCODE = 0
    }

    Write-Host "[4/5] Normalizing Unix LF endings on Elastic Beanstalk hook scripts..." -ForegroundColor Cyan
    $utf8NoBom = New-Object System.Text.UTF8Encoding($false)
    foreach ($hookDirName in @(".platform\hooks", ".platform\confighooks")) {
        $hooksRoot = Join-Path $stageDir $hookDirName
        if (Test-Path $hooksRoot) {
            Get-ChildItem -Path $hooksRoot -Recurse -File -Filter "*.sh" | ForEach-Object {
                $raw = [System.IO.File]::ReadAllText($_.FullName)
                $normalized = $raw.Replace("`r`n", "`n").Replace("`r", "`n")
                [System.IO.File]::WriteAllText($_.FullName, $normalized, $utf8NoBom)
            }
        }
    }

    Write-Host "[5/5] Creating Linux-safe ZIP archive at $OutputPath..." -ForegroundColor Cyan
    $outDir = Split-Path -Parent $OutputPath
    if (-not (Test-Path $outDir)) {
        New-Item -ItemType Directory -Path $outDir -Force | Out-Null
    }
    if (Test-Path $OutputPath) {
        Remove-Item -Path $OutputPath -Force
    }

    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem

    $stageFull = (Resolve-Path $stageDir).Path.TrimEnd('\', '/')
    $prefixLen = $stageFull.Length + 1
    $fileCount = 0

    $fs = [System.IO.File]::Open($OutputPath, [System.IO.FileMode]::Create)
    try {
        $zip = New-Object System.IO.Compression.ZipArchive($fs, [System.IO.Compression.ZipArchiveMode]::Create, $false)
        try {
            $files = Get-ChildItem -Path $stageFull -Recurse -File -Force
            foreach ($file in $files) {
                $relPath = $file.FullName.Substring($prefixLen).Replace('\', '/')
                $entry = $zip.CreateEntry($relPath, [System.IO.Compression.CompressionLevel]::Optimal)
                $isHook = ($relPath.StartsWith(".platform/hooks/") -or $relPath.StartsWith(".platform/confighooks/")) -and $relPath.EndsWith(".sh")
                if ($isHook) {
                    $entry.ExternalAttributes = 0x81ED0000 # 0100755 << 16 (Unix rwxr-xr-x)
                } else {
                    $entry.ExternalAttributes = 0x81A40000 # 0100644 << 16 (Unix rw-r--r--)
                }
                $entryStream = $entry.Open()
                try {
                    $srcStream = [System.IO.File]::OpenRead($file.FullName)
                    try {
                        $srcStream.CopyTo($entryStream)
                    } finally {
                        $srcStream.Dispose()
                    }
                } finally {
                    $entryStream.Dispose()
                }
                $fileCount++
            }
        } finally {
            $zip.Dispose()
        }
    } finally {
        $fs.Dispose()
    }
    Write-Host "Archived $fileCount files into $OutputPath" -ForegroundColor Gray
} finally {
    if (Test-Path $stageDir) {
        Remove-Item -Path $stageDir -Recurse -Force -ErrorAction SilentlyContinue
    }
}

$zipInfo = Get-Item $OutputPath
$sizeMb  = [Math]::Round($zipInfo.Length / 1MB, 2)
$hash    = (Get-FileHash -Path $OutputPath -Algorithm MD5).Hash.ToLowerInvariant()
Write-Host ""
Write-Host "Bundle ready: $($zipInfo.FullName)" -ForegroundColor Green
Write-Host "Size:         ${sizeMb} MB" -ForegroundColor Green
Write-Host "MD5:          $hash" -ForegroundColor Green
