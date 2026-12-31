# Free-Tier Deployment Guide: Supabase + Wasmer.io + Vercel

This guide deploys **CodeQuest / Xirluxxkodo** across three free-tier platforms:

| Component | Platform | Path | Free-Tier Role |
| :--- | :--- | :--- | :--- |
| PostgreSQL Database | **Supabase** | Shared DB | Free managed PostgreSQL with SSL (`sslmode=require`) |
| Laravel 12 Core + Livewire + AI Tutor + `/api/v1/*` | **Wasmer.io** (Wasmer Edge) | Root `/` | Free PHP 8.3 WASI Edge runtime |
| Next.js 15 App Router Study Hub | **Vercel** | `apps/web-next` | Free SSR/ISR frontend + HttpOnly JWT auth routes |

> **Scope note on optional companion services:**
> `services/realtime-express` (persistent SSE streams) and `services/grading-dotnet` (ASP.NET Core 10 Minimal API) do not deploy natively to Wasmer PHP or Vercel free serverless functions. Keep them local or host them separately on a free container tier (such as Render or Koyeb) if needed later.

---

## 1. Supabase (Free PostgreSQL Database)

1. Create a free project at [https://supabase.com](https://supabase.com) (or connect the Supabase plugin inside Antigravity).
2. Go to **Connect → Connection Pooling** and copy the **Session Pooler** settings (**port `5432`**).
   > **Important:** Use **Session Pooler (`:5432`)** — **NOT** Transaction Pooler (`:6543`) — when running Laravel migrations. Transaction pooling breaks prepared statements and schema migrations.
3. Run migrations and seeders from your local machine against Supabase (set the values in your shell session only; do **not** commit credentials):

   ```powershell
   $env:DB_CONNECTION="pgsql"
   $env:DB_HOST="aws-0-<region>.pooler.supabase.com"
   $env:DB_PORT="5432"
   $env:DB_DATABASE="postgres"
   $env:DB_USERNAME="postgres.<project-ref>"
   $env:DB_PASSWORD="<your-supabase-db-password>"
   $env:DB_SSLMODE="require"

   php artisan migrate --force
   php artisan db:seed --force
   ```

4. Reset your local shell env vars when done so you do not accidentally migrate Supabase during local dev.

---

## 2. Wasmer.io (Free Laravel Core API & Livewire App)

The repository already includes:
- [`wasmer.toml`](../../wasmer.toml) — PHP `8.3.4` WASI runtime with `wasmer-router.php`
- [`wasmer-router.php`](../../wasmer-router.php) — serves static files under `public/` and routes all other paths (including Livewire & `/api/v1/*`) through `public/index.php`
- [`app.yaml`](../../app.yaml) — non-secret production environment defaults (`APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`, `LOG_CHANNEL=stderr`)
- [`.wasmerignore`](../../.wasmerignore) — excludes `.env`, `node_modules/`, `apps/`, `services/`, tests, and logs while keeping `vendor/` and `public/build/`
- [`scripts/deploy-wasmer.ps1`](../../scripts/deploy-wasmer.ps1) — Windows helper script to build assets and run `wasmer deploy`

### Steps

1. Install the Wasmer CLI on Windows PowerShell:

   ```powershell
   irm https://win.wasmer.io | iex
   ```

2. Authenticate with Wasmer:

   ```powershell
   wasmer login
   ```

3. Update `owner:` in `app.yaml` if your Wasmer username differs from `wykernz`.
4. Add your **secrets** in Wasmer Edge (never put secrets in `app.yaml` or Git):

   ```powershell
   wasmer app secrets create APP_KEY "base64:<your-generated-app-key>"
   wasmer app secrets create APP_URL "https://xirluxxkodo-api.wasmer.app"

   wasmer app secrets create DB_HOST "aws-0-<region>.pooler.supabase.com"
   wasmer app secrets create DB_PORT "5432"
   wasmer app secrets create DB_DATABASE "postgres"
   wasmer app secrets create DB_USERNAME "postgres.<project-ref>"
   wasmer app secrets create DB_PASSWORD "<your-supabase-db-password>"

   wasmer app secrets create GEMINI_ENABLED "true"
   wasmer app secrets create GEMINI_API_KEY "<your-gemini-api-key>"

   # Cross-stack API secrets (server-side only)
   wasmer app secrets create CODEQUEST_JWT_SECRET "<random-64-char-secret>"
   wasmer app secrets create CODEQUEST_INTERNAL_WEBHOOK_SECRET "<random-64-char-secret>"
   wasmer app secrets create CODEQUEST_CORS_ORIGINS "https://<your-vercel-domain>.vercel.app"
   ```

   Optional free-tier AI keys you can add anytime:
   `OPENROUTER_API_KEY`, `GROQ_API_KEY`, `CLOUDFLARE_ACCOUNT_ID`, `CLOUDFLARE_AI_API_TOKEN`, `NVIDIA_NIM_API_KEY`, `CEREBRAS_API_KEY`.

5. Build production assets and deploy:

   ```powershell
   .\scripts\deploy-wasmer.ps1
   ```

6. Verify the health endpoint returns HTTP 200:

   ```powershell
   Invoke-WebRequest -UseBasicParsing "https://xirluxxkodo-api.wasmer.app/up" | Select-Object StatusCode
   ```

---

## 3. Vercel (Free Next.js 15 App Router Study Hub)

The Next.js Study Hub lives in `apps/web-next` and includes [`apps/web-next/vercel.json`](../../apps/web-next/vercel.json) with baseline security headers.

1. Deploy from `apps/web-next`:

   ```powershell
   cd apps\web-next
   vercel deploy --prod --yes
   ```

2. Once your Wasmer Laravel URL is live, wire the server-only API URL into Vercel and redeploy:

   ```powershell
   cd apps\web-next
   vercel env add LARAVEL_API_URL production
   # Enter: https://xirluxxkodo-api.wasmer.app

   vercel deploy --prod --yes
   ```

   > **Security reminder:** Keep `LARAVEL_API_URL` server-only. Never place API keys, database URLs, or JWT secrets inside any `NEXT_PUBLIC_*` variable.

3. Update `CODEQUEST_CORS_ORIGINS` on Wasmer to include your live Vercel URL (`https://<your-vercel-domain>.vercel.app`).

---

## 4. Verification Checklist

- [ ] Supabase Session Pooler (`:5432`) accepts SSL connections and all migrations + seeders completed.
- [ ] `https://<wasmer-app>.wasmer.app/up` returns `200 OK`.
- [ ] `https://<wasmer-app>.wasmer.app/api/v1/paths?per_page=10` returns the 5 seeded learning paths as JSON.
- [ ] `https://<vercel-app>.vercel.app` returns `200 OK` and displays the active learning paths from Laravel.
- [ ] Signing in on Vercel sets an `HttpOnly`, `Secure`, `SameSite=Lax` JWT cookie (`cq_token`) and loads XP/level/streak from `/api/v1/progress`.
- [ ] No `.env`, API keys, or `.vercel/` folders are committed to Git.
