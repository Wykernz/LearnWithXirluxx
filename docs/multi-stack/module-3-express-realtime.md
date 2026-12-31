# Module 3: Express (Node.js API & Realtime Service)

Path: `services/realtime-express/` | Port: `http://127.0.0.1:4000` | API Prefix: `/api/v1`

## Must-Know Topics Checklist
- [ ] **Middleware Pipelines & Error Handling:** Centralized RFC 9457 `ProblemDetails` error handler + `asyncHandler` wrapper.
- [ ] **Validation, CORS & Rate Limiting:** Zod schema validation, allowlisted origins, `express-rate-limit` on AI proxy routes.
- [ ] **Idempotency Keys:** `X-Idempotency-Key` prevents duplicate note ingestion during retries.
- [ ] **Realtime SSE / Non-Blocking Event Loop:** `GET /api/v1/sessions/:roomId/stream` with heartbeat & disconnect cleanup.
- [ ] **Graceful Shutdown & Structured Logging:** JSON logs with `X-Correlation-Id` and `SIGINT`/`SIGTERM` draining.

## Local Run (Windows PowerShell)
```powershell
cd services\realtime-express
Copy-Item .env.example .env
npm install
npm run dev
```

## Known Pitfalls
- Verify HMAC signatures using `crypto.timingSafeEqual` against the raw request body (`req.rawBody`).
- Always unsubscribe EventEmitter listeners and clear heartbeat timers on `req.on('close')` to avoid memory leaks.
