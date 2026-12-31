# Module 1: PHP Laravel & PostgreSQL (Core API)

Port: `http://127.0.0.1:8000` | API Prefix: `/api/v1`

## Must-Know Topics Checklist
- [ ] **Routing & Middleware:** Separate `web.php` (session) from `api.php` (stateless JWT); prepend correlation ID + CORS middleware.
- [ ] **Form Requests & Validation:** Return RFC 9457 `application/problem+json` (`422`) on API validation failures.
- [ ] **Eloquent & N+1 Prevention:** Eager-load relations with `->with()`; enforce `Model::preventLazyLoading(! app()->isProduction())`.
- [ ] **Migrations & Seeders:** Additive, reversible migrations compatible with PostgreSQL and SQLite; idempotent seeders via `updateOrCreate`.
- [ ] **Transactions & Idempotency:** Wrap XP/ledger updates in `DB::transaction()` + `lockForUpdate()` + unique `idempotency_key`.
- [ ] **Indexing & `EXPLAIN ANALYZE`:** Index foreign keys, `(user_id, next_review_at)`, and `(service_name, created_at)` for fast reads.
- [ ] **Queue Workers & Caching:** Offload slow AI jobs to `ShouldQueue`; cache only generic, non-personalized responses.
- [ ] **Structured Multi-LLM Fallback:** Route by category, keep paid fallback disabled by default, log tokens/latency/cost safely.

## Local Run (Windows PowerShell)
```powershell
php artisan migrate --no-interaction
php artisan serve --host=127.0.0.1 --port=8000
```

## Known Pitfalls
- Always set `CODEQUEST_JWT_SECRET` and `CODEQUEST_INTERNAL_WEBHOOK_SECRET` in `.env` — never commit them.
- Replaying the same `X-Idempotency-Key` to `POST /api/v1/internal/progress-events` returns `duplicate: true` without double-awarding XP.
