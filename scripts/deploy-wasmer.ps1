<#
.SYNOPSIS
  Prepares and deploys the Laravel Core (Xirluxxkodo / CodeQuest) to Wasmer Edge.
.NOTES
  Requires the Wasmer CLI (`irm https://win.wasmer.io | iex`) and `wasmer login`.
  Do NOT commit secrets. Configure APP_KEY, APP_URL, DB_*, GEMINI_API_KEY,
  CODEQUEST_JWT_SECRET, CODEQUEST_INTERNAL_WEBHOOK_SECRET, and CODEQUEST_CORS_ORIGINS
  via `wasmer app secrets create`.
#>
$ErrorActionPreference = 'Stop'

if (-not (Get-Command wasmer -ErrorAction SilentlyContinue)) {
    Write-Host "Wasmer CLI is not installed." -ForegroundColor Yellow
    Write-Host "Install it on Windows PowerShell with: irm https://win.wasmer.io | iex"
    exit 1
}

Write-Host "Building production Vite assets (public/build)..." -ForegroundColor Cyan
npm run build
if ($LASTEXITCODE -ne 0) {
    throw "Vite production build failed."
}

Write-Host ""
Write-Host "Note: .wasmerignore keeps vendor/ and public/build/ so Wasmer Edge bundles them." -ForegroundColor Yellow
Write-Host "For a smaller upload, you may optionally run:" -ForegroundColor Yellow
Write-Host "  composer install --no-dev --optimize-autoloader"
Write-Host "before deploying, then run 'composer install' afterward to restore local dev tools."
Write-Host ""

Write-Host "Deploying to Wasmer Edge..." -ForegroundColor Cyan
wasmer deploy
