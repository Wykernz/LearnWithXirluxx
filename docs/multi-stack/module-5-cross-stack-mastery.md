# Module 5: Cross-Stack Mastery (All Modules)

## Architecture Summary
| Service | Stack | Port | Primary Responsibility |
|---|---|---|---|
| **Core Platform** | PHP Laravel 12 + PostgreSQL | `:8000` | Auth/JWT, roadmaps, XP/streaks, Multi-LLM review engine |
| **Study Hub UI** | Next.js 15 App Router | `:3000` | SSR/ISR roadmaps, HttpOnly cookie auth, interactive review |
| **Realtime & Ingestion** | Express 5 + TypeScript | `:4000` | Idempotent note ingestion, SSE live study streams, rate-limited LLM proxy |
| **Grading & SM-2** | ASP.NET Core 10 + EF Core | `:5050` | Strongly typed grading, SM-2 spaced repetition, RBAC audit logs |

## Must-Know Topics Checklist
- [ ] **REST/JSON Versioning & Pagination:** Consistent `/api/v1/*` prefix and `{ data, meta: { correlation_id, pagination } }` envelopes.
- [ ] **Correlation IDs & Tracing:** Propagate `X-Correlation-Id` across Laravel, Next.js, Express, and ASP.NET Core logs.
- [ ] **CORS & Auth Boundaries:** Allowlist dev origins; store JWT in `HttpOnly` cookie inside Next.js — never `localStorage` or `NEXT_PUBLIC_*`.
- [ ] **Idempotency & HMAC Webhooks:** Sign inter-service events with `X-CodeQuest-Signature` (SHA-256) and deduplicate with `X-Idempotency-Key`.
- [ ] **Spaced Repetition (SM-2) & Mastery:** Ease factor floor `1.30`, lapse reset on quality `< 3`, and 90/80/70/<70 mastery rubric.
- [ ] **Local Dev Orchestration:** Native Windows PowerShell `scripts\dev-all.ps1` + optional `docker-compose.yml`.

## Windows PowerShell Quick Start
```powershell
# Launch all 4 services in separate titled windows
.\scripts\dev-all.ps1

# Verify all running services with automated smoke checks
.\scripts\smoke-test.ps1
```
