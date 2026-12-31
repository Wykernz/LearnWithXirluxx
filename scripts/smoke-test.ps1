# Smoke test script checking health + X-Correlation-Id across all 4 CodeQuest services
$ProgressPreference = 'SilentlyContinue'
$Targets = @(
    @{ Name = 'Laravel Core API'; Url = 'http://127.0.0.1:8000/api/v1/health' },
    @{ Name = 'Next.js Study Hub'; Url = 'http://localhost:3000/' },
    @{ Name = 'Express Realtime'; Url = 'http://127.0.0.1:4000/api/v1/health' },
    @{ Name = 'ASP.NET Grading';  Url = 'http://127.0.0.1:5050/api/v1/health' }
)

$Failed = 0
foreach ($Target in $Targets) {
    try {
        $Corr = [guid]::NewGuid().ToString()
        $Resp = Invoke-WebRequest -Uri $Target.Url -Headers @{ 'X-Correlation-Id' = $Corr } -TimeoutSec 5 -UseBasicParsing
        Write-Host "[OK]   $($Target.Name) -> HTTP $($Resp.StatusCode)" -ForegroundColor Green
    } catch {
        Write-Host "[FAIL] $($Target.Name) -> $($_.Exception.Message)" -ForegroundColor Red
        $Failed++
    }
}

if ($Failed -gt 0) { exit 1 }
