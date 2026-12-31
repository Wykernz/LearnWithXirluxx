# Module 4: ASP.NET Core 10 (Grading & Spaced-Repetition API)

Path: `services/grading-dotnet/` | Port: `http://127.0.0.1:5050` | OpenAPI: `/openapi/v1.json`

## Must-Know Topics Checklist
- [ ] **Minimal APIs & DI Lifetimes:** `Singleton` for pure `Sm2SchedulerService`; `Scoped` for EF Core `GradingDbContext`.
- [ ] **`record` DTOs & Validation:** Immutable request/response records with DataAnnotations + RFC 9457 `ProblemDetails`.
- [ ] **Auth & RBAC Policies:** HS256 JWT Bearer matching Laravel claims + `"AdminOnly"` policy on `/api/v1/admin/audit-logs`.
- [ ] **EF Core & Async I/O:** Snake_case mapping to shared PostgreSQL `codequest` tables + `CancellationToken` on every query.
- [ ] **Health Checks & OpenAPI:** `/health` and `/openapi/v1.json`.

## Local Run (Windows PowerShell)
```powershell
cd services\grading-dotnet\CodeQuest.GradingApi
dotnet run
```

## Known Pitfalls
- Pass `CancellationToken ct` into all EF Core async methods (`FirstOrDefaultAsync`, `ToListAsync`, `SaveChangesAsync`).
- Never drop the SM-2 ease factor below `1.30`.
