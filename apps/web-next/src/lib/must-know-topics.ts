export interface MustKnowModule {
  id: string;
  title: string;
  port: string;
  items: string[];
}

export const MUST_KNOW_MODULES: MustKnowModule[] = [
  {
    id: 'm1-laravel',
    title: 'Module 1: PHP Laravel & PostgreSQL (Core)',
    port: ':8000',
    items: [
      'Routing, middleware, form requests, Eloquent relationships, migrations, seeders',
      'Transactions, indexing, EXPLAIN ANALYZE, connection pooling safety',
      'Queue workers, caching, API resources, structured LLM prompt/fallback handling',
    ],
  },
  {
    id: 'm2-nextjs',
    title: 'Module 2: Next.js (App Router Frontend)',
    port: ':3000',
    items: [
      'Server vs. Client Components, streaming/Suspense, Route Handlers, Server Actions',
      'Data fetching, caching/revalidation, optimistic UI, accessible keyboard/quiz UX',
      'Environment boundaries (NEXT_PUBLIC_ safety), error boundaries, bundle hygiene',
    ],
  },
  {
    id: 'm3-express',
    title: 'Module 3: Express (Node.js API & Realtime)',
    port: ':4000',
    items: [
      'Middleware pipelines, centralized error handling, request validation, CORS/rate limiting',
      'Async error propagation, graceful shutdown, streams/uploads, idempotency keys',
      'Event loop non-blocking habits, WebSockets/SSE, structured logging',
    ],
  },
  {
    id: 'm4-dotnet',
    title: 'Module 4: ASP.NET Core (C# Backend)',
    port: ':5050',
    items: [
      'Minimal APIs vs. Controllers, DI lifetimes (Transient/Scoped/Singleton)',
      'record DTOs, validation, ProblemDetails error responses, auth/policies',
      'EF Core migrations, async I/O (CancellationToken), health checks, OpenAPI docs',
    ],
  },
  {
    id: 'm5-cross-stack',
    title: 'Module 5: Cross-Stack Mastery',
    port: 'All',
    items: [
      'REST/JSON versioning, pagination, correlation IDs, CORS, JWT/session boundaries',
      'Spaced repetition (SM-2/FSRS concepts), mastery scoring, weak-topic detection',
      'Local dev orchestration, .env hygiene, seed scripts, smoke tests',
    ],
  },
];
