# Native Windows PowerShell Launcher for CodeQuest Multi-Stack (No Docker Required)
$Root = Resolve-Path "$PSScriptRoot\.."

Write-Host "Starting CodeQuest Multi-Stack services from $Root..." -ForegroundColor Cyan

Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$Root'; php artisan serve --host=127.0.0.1 --port=8000" -WindowStyle Normal
Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$Root\apps\web-next'; npm run dev" -WindowStyle Normal
Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$Root\services\realtime-express'; npm run dev" -WindowStyle Normal
Start-Process powershell -ArgumentList "-NoExit", "-Command", "Set-Location '$Root\services\grading-dotnet\CodeQuest.GradingApi'; dotnet run" -WindowStyle Normal

Write-Host "All 4 windows launched:" -ForegroundColor Green
Write-Host "  Laravel Core API : http://127.0.0.1:8000/api/v1/health"
Write-Host "  Next.js Study Hub: http://localhost:3000"
Write-Host "  Express Realtime : http://127.0.0.1:4000/api/v1/health"
Write-Host "  ASP.NET Grading  : http://127.0.0.1:5050/api/v1/health"
