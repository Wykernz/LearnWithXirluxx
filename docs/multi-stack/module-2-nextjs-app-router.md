# Module 2: Next.js App Router Study Hub

Path: `apps/web-next/` | Port: `http://localhost:3000`

## Must-Know Topics Checklist
- [ ] **Server vs. Client Components:** Keep data fetching, cookies, and API client logic in Server Components; add `'use client'` only for interactive leaves.
- [ ] **Streaming / Suspense:** Wrap slow API panels (`ProgressBanner`, `LearningPathsSection`) in `<Suspense>` with lightweight skeletons.
- [ ] **Route Handlers:** Use `/api/auth/login` to store the Laravel JWT in an `HttpOnly`, `SameSite=Lax` cookie — never `localStorage`.
- [ ] **Caching / Revalidation:** Use `revalidate = 60` (ISR) for public roadmaps and `cache: 'no-store'` for authenticated user progress.
- [ ] **Environment Boundaries:** Only public branding uses `NEXT_PUBLIC_*`; secrets and internal URLs stay strictly server-side.
- [ ] **Error Boundaries:** Provide `error.tsx` and `loading.tsx` so failed API fetches degrade gracefully.

## Local Run (Windows PowerShell)
```powershell
cd apps\web-next
Copy-Item .env.example .env.local
npm install
npm run dev
```

## Known Pitfalls
- Never put `CODEQUEST_JWT_SECRET`, `GEMINI_API_KEY`, or database URLs in `NEXT_PUBLIC_*` variables.
- Keep `LARAVEL_API_URL` running on `:8000` for live SSR data.
