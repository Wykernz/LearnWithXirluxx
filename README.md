# Xirluxxkodo — Gamified Software Development Learning Platform

> *"Learn by understanding, practice by doing, and become job-ready by building real projects."*

Xirluxxkodo is a production-structured, beginner-first software development learning platform built with **PHP 8.3+**, **Laravel 12**, **Livewire 3**, **Alpine.js**, **Tailwind CSS v4**, **PostgreSQL** (with SQLite local fallback), and the **Google Gemini API**.

---

## Key Features

- **4 Database-Driven Learning Paths × 8 Canonical Stages (`LEVEL 1 — Absolute Beginner` → `LEVEL 8 — Job Readiness`):**
  - `PHP + Laravel`, `Java + Spring Boot`, `JavaScript + Next.js`, and `JavaScript + NestJS`
  - Administrators can add, edit, reorder, and publish new paths and lessons without code changes.
- **12-Step Professional Teaching Engine (`/lessons/{slug}`):**
  - Plain-language concept, why it exists, real-world analogy, simple example, interactive **line-by-line breakdown** (*what / why / if removed / if changed*), expected output, common mistakes, guided & independent practice, knowledge check, real-world application, and review.
  - Strict prerequisite enforcement (with DAG circular-dependency protection) and non-destructive Review Mode.
  - Responsive 3-column learning shell with right-panel 12-step outline, AI Tutor shortcut, and private Livewire Quick Notes.
- **Interactive Exercises & Module Quizzes (`/challenges`, `/quizzes/{slug}`):**
  - Multiple-choice, fill-in-the-blank, predict-the-output, find-the-error, complete-the-code, and debug-code exercises with progressive hints and attempt history.
  - **Safe Validation Architecture:** Powered by `CodeExecutionContract` → `DeterministicExerciseValidator`. Untrusted learner code is **never** executed on the Laravel server; code-writing challenges explicitly display a guided deterministic notice until an isolated container sandbox is enabled.
- **Idempotent Gamification (`/achievements`, `/dashboard`):**
  - Append-only `user_xp` ledger with unique `idempotency_key` preventing duplicate XP awards, automatic leveling, timezone-safe daily streaks, 8 achievement badges, daily missions with anti-farming guards, 7-day activity chart, and an **opt-in leaderboard** (private by default).
- **Xirluxxkodo AI Tutor — Google Gemini API (`/ai-tutor`):**
  - Dedicated `app/Services/AI/GeminiService.php` using Laravel HTTP Client (`x-goog-api-key` header).
  - PII-free, lesson-aware instructor prompts with 3-tier progressive hints, structured JSON debugging cards, XSS-sanitized Markdown, configurable daily/RPM quotas, queued extra-practice generation (`GeneratePracticeExerciseJob`), and graceful degradation across all 6 failure modes (`401/403`, `429`, `404/503`, timeouts, empty responses, malformed JSON).
- **Real-World Projects & Honest Job Readiness (`/projects`, `/job-readiness`):**
  - Beginner, Intermediate, and Advanced project blueprints with toggleable milestones, DB design, testing/deployment guides, and validated GitHub repository submissions.
  - 12-domain Competency Assessment that **never** marks someone job-ready from completing lessons alone—requires practical project evidence, automated tests, README documentation, quizzes, and exercises.
  - Built-in Portfolio Builder, GitHub Workflow Checklist, and filterable Interview Preparation guides.
- **RBAC Administration Panel (`/admin`):**
  - Protected by `role:admin` middleware: platform analytics, Learning Path CRUD, Lesson & Prerequisite management, Project Submission review, User role management (with last-admin lockout protection), and AI quota controls.

---

## Architecture Overview

Xirluxxkodo follows a beginner-friendly **Laravel 12 Modular Monolith**:

```text
app/
├── Contracts/           # CodeExecutionContract (swappable execution driver)
├── Enums/               # UserRole, LessonStepType, LessonProgressStatus, ExerciseType, ExecutionMode, ExerciseDifficulty
├── Events/              # LessonCompleted, LessonReviewed, ExercisePassed, QuizPassed
├── Http/
│   ├── Controllers/     # Thin web controllers + Admin/* controllers
│   ├── Middleware/      # EnsureUserHasRole (RBAC), SecurityHeaders
│   └── Requests/        # Form Request validation classes
├── Jobs/                # GeneratePracticeExerciseJob (ShouldQueue)
├── Listeners/           # GamificationEventSubscriber (auto-discovered)
├── Livewire/            # ThemePreferenceToggle, LessonQuickNotes, ExerciseRunner, QuizRunner, AiTutorChat
├── Models/              # Eloquent models with explicit $fillable and typed relationships
├── Policies/            # LessonPolicy, AiConversationPolicy
└── Services/
    ├── AI/              # GeminiService, AiPromptBuilder, AiQuotaService, AiResponseParser
    ├── Assessment/      # DeterministicExerciseValidator, ExerciseAttemptService, QuizGradingService
    ├── Gamification/    # XpService, StreakService, DailyMissionService, AchievementService
    ├── Learning/        # PrerequisiteService, RoadmapService, LessonProgressService
    └── Projects/        # ProjectProgressService, JobReadinessService
```

---

## Prerequisites

- **PHP 8.3+** (verified on PHP `8.5.13`) with extensions: `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `curl`, `mbstring`, `openssl`, `intl`, `zip`, `gd`
- **Composer 2+**
- **Node.js 20+** and **npm**
- **PostgreSQL 16+** (preferred for production/dev; SQLite works out of the box for instant local startup)

---

## Local Installation

```powershell
# 1. Install PHP and frontend dependencies
composer install
npm install

# 2. Create environment file and application key
copy .env.example .env
php artisan key:generate

# 3. Run migrations and seeders (all 4 paths, 8 stages, starter 12-step lessons, exercises, quizzes, projects, achievements)
php artisan migrate:fresh --seed

# 4. Build frontend assets
npm run build

# 5. Start the local development server
php artisan serve
```

Open `http://127.0.0.1:8000`.

### Demo Accounts (Non-Production Only)

Seeded automatically only when `APP_ENV` is **not** `production`:
- **Learner:** `learner@codequest.test` / `password`
- **Administrator:** `admin@codequest.test` / `password`

---

## Switching to PostgreSQL

1. Create a PostgreSQL database named `codequest`:
   ```sql
   CREATE DATABASE codequest;
   ```
2. Update `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=codequest
   DB_USERNAME=postgres
   DB_PASSWORD=your_postgres_password
   ```
3. Clear cached config and run migrations + seeders (PostgreSQL `CHECK` constraints activate automatically):
   ```powershell
   php artisan config:clear
   php artisan migrate:fresh --seed
   ```

---

## Google Gemini AI Tutor Configuration

Xirluxxkodo works 100% offline/without an API key (displaying a friendly notice while keeping all lessons, exercises, quizzes, and built-in hints active). To enable live AI Tutor responses:

1. Generate a free-tier API key in [Google AI Studio](https://aistudio.google.com/).
2. Configure `.env` (never commit `.env` or expose keys to Vite/JavaScript):
   ```env
   GEMINI_ENABLED=true
   GEMINI_API_KEY=your-google-ai-studio-api-key
   GEMINI_MODEL=gemini-3.5-flash-lite
   GEMINI_TIMEOUT_SECONDS=20
   GEMINI_MAX_OUTPUT_TOKENS=1024
   GEMINI_FREE_TIER_DAILY_LIMIT=15
   ```
3. Clear config cache: `php artisan config:clear`.
4. To process queued extra-practice requests (`GeneratePracticeExerciseJob`), run a queue worker in a second terminal:
   ```powershell
   php artisan queue:work --tries=2
   ```

> **Free-Tier Privacy Note:** Prompts sent via the Gemini API Free Tier may be used by Google to improve its models. Xirluxxkodo strips all user PII (name, email, ID) from outbound prompts; remind learners not to paste real passwords or production secrets.

---

## Testing & Code Quality

```powershell
# Run full Pest automated test suite (45 tests, 286 assertions, N+1 lazy-loading guard active)
php artisan test

# Check PSR-12 / Laravel code style with Pint
php vendor/bin/pint --test

# Rebuild production CSS/JS bundle
npm run build
```

---

## Production Deployment Checklist

- [ ] Set `APP_ENV=production` and `APP_DEBUG=false` in `.env`
- [ ] Configure PostgreSQL (`DB_CONNECTION=pgsql`) and automated daily backups
- [ ] Serve exclusively over HTTPS (enables HSTS header automatically via `SecurityHeaders`)
- [ ] Run `composer install --no-dev --optimize-autoloader`
- [ ] Run `npm ci && npm run build`
- [ ] Run `php artisan migrate --force`
- [ ] Seed only canonical reference data (never demo passwords) and create your real admin account securely
- [ ] Cache framework manifests: `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`
- [ ] Run a supervised queue worker (`php artisan queue:work --sleep=3 --tries=2`)
- [ ] Set conservative `daily_user_limit` and `requests_per_minute` under `/admin/ai-settings`

---

## Known Limitations & Future Roadmap

1. **Isolated Live Code Execution Sandbox:** Arbitrary code execution is intentionally disabled on the Laravel server for security. Exercises marked `sandbox_pending` use safe deterministic validation behind `CodeExecutionContract` and are clearly labeled in the UI. Future integration can swap in an isolated Docker or hosted sandbox runner implementing `CodeExecutionContract`.
2. **Additional Curriculum Authoring:** All 4 learning paths × 8 stages are seeded in PostgreSQL/SQLite with complete 12-step starter lessons (`PHP + Laravel` Levels 1–2 and Level 1 starters for Java, Next.js, and NestJS). Administrators can publish additional lessons and modules directly via `/admin/lessons`.
