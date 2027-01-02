# CodeQuest — System Architecture & Implementation Blueprint

> **Philosophy:** *"Learn by understanding, practice by doing, and become job-ready by building real projects."*
> **Document Status:** Draft v1 — Awaiting your review and approval before generating any application files.
> **Target Stack:** PHP 8.3+ (verified locally: `8.5.13`), Laravel 12, Livewire 3, Alpine.js, Tailwind CSS v4, PostgreSQL, Google Gemini API.

---

## 1. Environment Readiness & Compatibility Check

Before designing anything on paper, we inspected your active workspace (`d:\VsCode\Projects\RoadMap`) and installed development tools.

| Tool / Check | Local Status | Compatibility & Action Needed |
| --- | --- | --- |
| Workspace directory | Empty | Clean slate for `composer create-project laravel/laravel:^12.0`. |
| PHP CLI | `8.5.13` (`D:\xampp\php\php.exe`) | Laravel 12 officially supports PHP `8.2`–`8.5`. Extensions verified: `curl`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `pdo_mysql`, `zip`. |
| Composer | `2.11.4` | Compatible with Laravel 12 and Pest. |
| Node.js / npm | `v26.15.0` / `11.21.3` | Compatible with Vite and Tailwind CSS v4. |
| Git | `2.55.0.windows.5` | Ready for branch-per-phase version control. |
| `laravel` installer CLI | Not installed | Not required; we will scaffold via `composer create-project laravel/laravel:^12.0`. |
| PostgreSQL (`psql`) | **Not found on `PATH`** | PHP already has `pdo_pgsql` and `pgsql` enabled, so only the PostgreSQL server/service needs to be installed (or confirmed if installed outside `PATH`) before Phase 2. |
| Docker CLI | **Not found on `PATH`** | Expected for v1. Code execution will use a safe deterministic validator until an isolated sandbox/container runner is added. |

### Verified Package Compatibility Matrix

| Layer | Package / Tool | Version / Notes |
| --- | --- | --- |
| Backend Framework | `laravel/framework` | `^12.0` (supports PHP `8.2`–`8.5`) |
| Reactive UI | `livewire/livewire` | `^3.0` (bundles Alpine.js automatically — do **not** install a second copy of Alpine via npm) |
| Styling | `tailwindcss` + `@tailwindcss/vite` | `^4.x` CSS-first configuration (`@import "tailwindcss";` and `@theme` — no legacy `tailwind.config.js` required) |
| Icons | `mallardduck/blade-lucide-icons` | Blade Icons integration (`<x-lucide-book-open class="w-5 h-5" />`), verified on Packagist for Laravel 12 |
| AI Integration | Laravel HTTP Client (`Illuminate\Support\Facades\Http`) | Calls Gemini REST API directly; zero risky third-party wrapper lock-in |
| AI Model (`GEMINI_MODEL`) | Configurable via `.env` | Use a **currently supported Free-Tier Flash/Lite model** (e.g., `gemini-3.8-flash`, `gemini-3.5-flash-lite`, or `gemini-2.5-flash` depending on live availability in your Google AI Studio project). Deprecated models (`gemini-1.5-*`, `gemini-2.0-*`) are strictly excluded. |
| Testing | `pestphp/pest` + `pestphp/pest-plugin-laravel` | Feature + Unit tests with database factories & `RefreshDatabase` |
| Formatting / Analysis | `laravel/pint` (built-in) + optional `larastan/larastan` | Automated PSR-12/Laravel style checks and static analysis |
| Markdown Rendering | Laravel `Str::markdown()` (`league/commonmark`) | Configured with `html_input => 'strip'` and `allow_unsafe_links => false` to sanitize AI/admin Markdown against XSS |

> [!NOTE]
> **Mentor Tip — Why Livewire 3 without a separate JS framework?**
> In a monolithic Laravel app, you stay in one language (PHP + Blade) instead of juggling two separate repos, CORS, JWT refresh flows, and duplicated validation rules. Livewire 3 handles interactive quizzes, exercises, quick notes, and AI Tutor chat over standard Laravel routes with built-in CSRF protection, while Alpine.js handles lightweight UI-only state (dark/light toggle, drawers, modals, keyboard shortcuts).

---

## 2. High-Level System Architecture

CodeQuest uses a **Modular Monolith** inside Laravel 12. Business logic is grouped into clear domain folders under `app/Services/` so you can navigate the codebase easily without over-engineering microservices or needless repository layers.

```mermaid
flowchart TD
    Browser["Learner / Admin Browser (Blade + Livewire 3 + Alpine.js + Tailwind v4)"]
    Routes["Routes and Middleware (web.php, api.php | Auth, CSRF, RBAC, Rate Limits)"]
    Entry["Thin Controllers and Livewire Components"]
    Guard["Form Requests + Policies / Gates"]

    subgraph Domain["Domain Services and Actions (app/Services, app/Actions)"]
        LearningSvc["Learning and Roadmap Service"]
        AssessmentSvc["Exercise and Quiz Validator"]
        GamificationSvc["XP, Streak, Mission and Achievement Service"]
        ProjectSvc["Project and Job-Readiness Service"]
        AiSvc["GeminiService + PromptBuilder + QuotaService"]
        AdminSvc["Admin Curriculum Management Service"]
    end

    Events["Domain Events and Listeners (LessonCompleted, ExercisePassed, ProjectMilestoneApproved)"]
    Queue["Queue Worker (database driver in dev, Redis optional in prod)"]
    DB[("PostgreSQL (Normalized Relational Schema + Transactions)")]
    Gemini["Google Gemini REST API (Free-Tier Flash/Lite Model)"]
    Sandbox["CodeExecutionContract (v1: Deterministic Validator | Future: Isolated Container Runner)"]

    Browser -->|"HTTPS / Livewire XHR"| Routes
    Routes --> Entry
    Entry --> Guard
    Guard --> Domain
    LearningSvc --> DB
    AssessmentSvc --> Sandbox
    AssessmentSvc --> DB
    GamificationSvc --> DB
    ProjectSvc --> DB
    AdminSvc --> DB
    Domain --> Events
    Events --> GamificationSvc
    Events --> Queue
    Queue --> AiSvc
    AiSvc -->|"HTTPS + Server-side API Key"| Gemini
    AiSvc --> DB
```

### How a Request Flows (Concrete Example for Learning)

Suppose you click **"Complete Lesson"**:
1. **Route & Middleware** checks you are logged in (`auth`) and verifies CSRF automatically.
2. **Thin Controller / Livewire Component** calls `LessonPolicy::complete($user, $lesson)` to confirm prerequisites are met.
3. **`LessonProgressService`** opens a **PostgreSQL transaction** (`DB::transaction()`):
   - Inserts/updates `user_lesson_progress` (`unique(user_id, lesson_id)`).
   - Recalculates `user_module_progress` and unlocks the next eligible lesson.
   - Fires `LessonCompleted` event *after commit* (`DB::afterCommit()`).
4. **Listeners** react cleanly without bloating `LessonProgressService`:
   - `AwardLessonXp` adds an idempotent row to `user_xp` (unique key prevents double XP if you click twice).
   - `UpdateLearningStreak` updates `user_streaks` using the learner's timezone.
   - `AdvanceDailyMissions` checks today's matching `user_missions`.
   - `EvaluateAchievements` unlocks badges like *First Lesson* or *PHP Beginner*.
5. **UI updates** immediately with the XP earned, streak status, unlocked lesson, and any new badge.

---

## 3. Core User Flows

### 3.1 Onboarding & Path Selection

```mermaid
flowchart TD
    Start["Guest Visits CodeQuest"] --> Register["Register Account (Name, Email, Password, Timezone)"]
    Register --> Verify["Optional Email Verification + Auth Session"]
    Verify --> SelectPath["Select Learning Path (PHP+Laravel / Java+Spring / JS+Next / JS+Nest)"]
    SelectPath --> Assign["UserLearningPathService Assigns Published Roadmap Stages 1 to 8"]
    Assign --> Init["Initialize user_streaks, Stage 1 Unlock, First Lesson Unlocked, Daily Missions"]
    Init --> Dash["Redirect to Dashboard (Clear 'Continue Learning' CTA)"]
```

### 3.2 Prerequisite-Gated Learning & Exercise Loop

```mermaid
flowchart TD
    Roadmap["My Roadmap (Stages 1 to 8)"] --> Check{"All Required Prerequisites Completed?"}
    Check -->|"No"| Locked["Show Locked Lesson + Link to Missing Prerequisite"]
    Check -->|"Yes"| Lesson["Open 12-Step Interactive Lesson"]
    Lesson --> ReviewMode{"Already Completed?"}
    ReviewMode -->|"Yes"| Review["Review Mode (Never Resets Progress; Optional Practice Mission)"]
    ReviewMode -->|"No"| Study["Read Steps 1 to 7 + Use Quick Notes or AI Tutor"]
    Study --> Exercise["Attempt Steps 8 to 10 Exercises / Knowledge Check"]
    Exercise --> Validate["Validate via Deterministic Validator"]
    Validate -->|"Pass"| RecordPass["Save Attempt, Complete Required Check, Mark Lesson Complete"]
    RecordPass --> Reward["After-Commit Events: Idempotent XP, Streak, Mission, Achievements, Unlock Next"]
    Validate -->|"Fail"| RecordFail["Save Attempt (No Answer Revealed Yet)"]
    RecordFail --> Feedback["Show Targeted Explanation + Unlock Next Progressive Hint"]
    Feedback --> Tutor["Optional: Ask CodeQuest AI Tutor (Receives Mistake Context, No PII)"]
    Tutor --> Exercise
```

### 3.3 CodeQuest AI Tutor — 3-Tier Hint & Debugging Sequence

```mermaid
sequenceDiagram
    actor Learner
    participant UI as "Livewire AI Tutor Drawer"
    participant Quota as "AiQuotaService"
    participant Builder as "AiPromptBuilder"
    participant Service as "GeminiService"
    participant API as "Google Gemini API"
    participant DB as "PostgreSQL"

    Learner->>UI: Submit question or broken code
    UI->>Quota: Check per-user daily cap, per-minute rate limit, and global kill switch
    alt Quota Exceeded or AI Disabled
        Quota-->>UI: Return friendly limit message + offline lesson hints
    else Allowed
        Quota->>DB: Load lesson context, exercise prompt, starter code, hint_level, recent messages
        UI->>Builder: Build PII-free system + context prompt
        Builder->>Service: Send validated payload (timeout, retry transient 5xx/network)
        Service->>API: POST generateContent (server-side API key, structured JSON schema)
        alt API Error (401/429/503/Timeout/Invalid JSON)
            API-->>Service: Failure
            Service->>DB: Log ai_usage_logs (status=error, zero secrets)
            Service-->>UI: Return graceful fallback message + manual debugging checklist
        else Success
            API-->>Service: Structured debug JSON + token metadata
            Service->>Service: Validate JSON schema + sanitize Markdown
            Service->>DB: Persist ai_messages + increment hint_level + write ai_usage_logs
            Service-->>UI: Render structured response (Hint 1 -> Specific Hint 2 -> Full Step-by-Step 3+)
        end
    end
```

### 3.4 Real-World Projects & Job-Readiness Verification

```mermaid
flowchart LR
    Proj["Stage 6 Project Selected (e.g. Inventory System)"] --> Milestones["Step-by-Step Milestones + Acceptance Criteria + DB Design Guide"]
    Milestones --> Submit["Learner Submits GitHub URL, Notes, Self-Checklist, Evidence"]
    Submit --> Review["Milestone Rubric Check (Automated Checklist + Admin/Mentor Review or Pending Status)"]
    Review --> Evidence["Practical Evidence Recorded in project_submissions"]
    Evidence --> JR["Job-Readiness Engine Evaluates 12 Competency Domains"]
    JR --> Gate{"Projects + Assessments + Fundamentals Threshold Met?"}
    Gate -->|"No"| Gaps["Show Specific Skill Gaps + Recommended Modules/Projects"]
    Gate -->|"Yes"| Ready["Job-Ready Badge + Portfolio Export + GitHub Checklist + Interview Prep"]
```

---

## 4. Database Architecture & Normalized ERD

All curriculum data lives in PostgreSQL so administrators can create, edit, reorder, and publish new learning paths without modifying PHP code.

```mermaid
erDiagram
    roles ||--o{ users : assigns
    users ||--o{ user_learning_paths : enrolls
    learning_paths ||--o{ user_learning_paths : selected_by
    learning_paths ||--o{ roadmap_stages : contains
    roadmap_stages ||--o{ modules : groups
    modules ||--o{ lessons : contains
    lessons ||--o{ lesson_contents : structured_as
    lessons ||--o{ lesson_prerequisites : requires
    lessons ||--o{ lesson_prerequisites : unlocks

    lessons ||--o{ exercises : practices
    exercises ||--o{ exercise_test_cases : checks
    exercises ||--o{ exercise_attempts : attempted_in
    users ||--o{ exercise_attempts : submits

    modules ||--o{ quizzes : assesses
    quizzes ||--o{ quiz_questions : contains
    quizzes ||--o{ quiz_attempts : attempted_in
    users ||--o{ quiz_attempts : takes

    users ||--o{ user_module_progress : tracks
    modules ||--o{ user_module_progress : progress_for
    users ||--o{ user_lesson_progress : tracks
    lessons ||--o{ user_lesson_progress : progress_for
    users ||--o{ user_lesson_notes : writes
    lessons ||--o{ user_lesson_notes : annotated_on

    users ||--o{ user_xp : earns
    users ||--|| user_streaks : maintains
    achievements ||--o{ user_achievements : awarded_as
    users ||--o{ user_achievements : unlocks
    daily_missions ||--o{ user_missions : instantiated_as
    users ||--o{ user_missions : completes

    learning_paths ||--o{ projects : offers
    projects ||--o{ project_milestones : breaks_into
    projects ||--o{ project_submissions : receives
    users ||--o{ project_submissions : submits
    project_milestones ||--o{ user_milestone_progress : completed_in
    users ||--o{ user_milestone_progress : tracks

    job_readiness_domains ||--o{ interview_questions : categorizes
    users ||--o{ job_readiness_assessments : evaluated_by

    users ||--o{ ai_conversations : opens
    lessons ||--o{ ai_conversations : scoped_to
    ai_conversations ||--o{ ai_messages : contains
    users ||--o{ ai_usage_logs : consumes
```

### Key Table Groups & Critical Columns

| Domain | Tables | Key Design Notes |
| --- | --- | --- |
| **Identity & RBAC** | `roles`, `users` | `users.role_id` (`learner`, `admin`), `timezone` (default `UTC` — critical for accurate daily streak boundaries), `theme_preference` (`system`/`light`/`dark`), `total_xp` (denormalized cache updated transactionally from `user_xp`), `current_level`, `leaderboard_opt_in` (default `false`). |
| **Curriculum (DB-Driven)** | `learning_paths`, `roadmap_stages`, `modules`, `lessons`, `lesson_contents`, `lesson_prerequisites` | `learning_paths` has `slug`, `language`, `framework`, `is_published`, `sort_order`. `roadmap_stages` stores the 8 canonical stages (`stage_number` 1–8). `lessons` has `is_required`, `estimated_minutes`, `is_published`, `sort_order`. `lesson_contents` stores each of the 12 Teaching Engine steps (`step_number` 1–12, `step_type`, `content_markdown`, `code_snippet`, `code_language`, `line_explanations` `JSONB`, `expected_output`). `lesson_prerequisites` joins `(lesson_id, prerequisite_lesson_id)` so a lesson can depend on multiple topics and distinguish required vs optional paths. |
| **Exercises & Quizzes** | `exercises`, `exercise_test_cases`, `exercise_attempts`, `quizzes`, `quiz_questions`, `quiz_attempts` | `exercises.type` enum (`mcq`, `fill_blank`, `predict_output`, `find_error`, `complete_code`, `write_code`, `debug_code`, `challenge`). `execution_mode` enum (`deterministic`, `sandbox_pending`) keeps v1 honest about live execution. `exercise_test_cases` stores `input_data`, `expected_output`, `is_hidden`, `match_strategy` (`exact`, `normalized`, `token_set`). `exercise_attempts` records `submitted_answer`, `is_correct`, `hints_used`, `attempt_number`, `feedback_given`. |
| **Progress & Notes** | `user_learning_paths`, `user_module_progress`, `user_lesson_progress`, `user_lesson_notes` | Tracks `status` (`locked`, `available`, `in_progress`, `completed`), `started_at`, `completed_at`, `review_count`, and per-lesson Markdown quick notes for the right-hand Learning Interface panel. |
| **Gamification (Idempotent)** | `user_xp`, `user_streaks`, `achievements`, `user_achievements`, `daily_missions`, `user_missions` | **`user_xp` is an append-only ledger** with `idempotency_key` (`UNIQUE`), `source_type`, `source_id`, `points`, `awarded_at`. Duplicate clicks or replayed events can **never** award double XP. `user_streaks` stores `current_streak`, `longest_streak`, `last_activity_date`. `user_missions` uses `UNIQUE(user_id, daily_mission_id, mission_date)`. |
| **Projects & Job Readiness** | `projects`, `project_milestones`, `project_submissions`, `user_milestone_progress`, `job_readiness_domains`, `interview_questions`, `job_readiness_assessments` | Projects carry `difficulty`, `requirements_md`, `suggested_schema_md`, `acceptance_criteria_md`, `testing_requirements_md`, `deployment_guide_md`, `portfolio_template_md`. `project_submissions` holds `repository_url`, `live_url`, `summary_md`, `status` (`draft`, `submitted`, `needs_revision`, `approved`), `reviewer_notes`. `job_readiness_assessments` snapshots the 12-domain scores (`JSONB`), `overall_score`, `is_job_ready`, and `skill_gaps` (`JSONB`). |
| **AI Tutor & Governance** | `ai_conversations`, `ai_messages`, `ai_usage_logs`, `ai_settings` | `ai_conversations` links to optional `lesson_id` & `exercise_id` and tracks `hint_level` (`0`–`3`). `ai_messages` stores `role` (`user`, `assistant`, `system_notice`), `content`, `structured_payload` (`JSONB`). `ai_usage_logs` logs `model`, `prompt_tokens`, `completion_tokens`, `latency_ms`, `status`, `error_code` (never API keys or user passwords). `ai_settings` lets admins configure daily per-user quota, RPM limit, and global enabled flag. |
| **Laravel Infrastructure** | `sessions`, `password_reset_tokens`, `cache`, `jobs`, `failed_jobs`, `job_batches` | Standard Laravel 12 database-backed session, cache, and queue tables so Redis is optional during local development. |

### Database Integrity, Indexes & Concurrency Guarantees

- **Unique Constraints (anti-duplication):**
  - `user_learning_paths(user_id, learning_path_id)`
  - `user_lesson_progress(user_id, lesson_id)`
  - `user_module_progress(user_id, module_id)`
  - `user_lesson_notes(user_id, lesson_id)`
  - `user_xp(idempotency_key)` (e.g., `lesson_completed:42:user:7`)
  - `user_achievements(user_id, achievement_id)`
  - `user_missions(user_id, daily_mission_id, mission_date)`
  - `lesson_prerequisites(lesson_id, prerequisite_lesson_id)`
  - `lesson_contents(lesson_id, step_number)`
- **PostgreSQL `CHECK` Constraints:** `xp_points >= 0`, `step_number BETWEEN 1 AND 12`, `stage_number BETWEEN 1 AND 8`, `estimated_minutes > 0`, `prerequisite_lesson_id <> lesson_id` (prevents direct self-cycles; DAG cycle check runs in `LessonPrerequisiteService` before saving!).
- **High-Value Composite Indexes:**
  - `modules(roadmap_stage_id, sort_order)`
  - `lessons(module_id, is_published, sort_order)`
  - `exercise_attempts(user_id, exercise_id, created_at)`
  - `ai_usage_logs(user_id, created_at)` (fast daily quota check)
  - `user_xp(user_id, awarded_at)` (weekly activity chart)
- **Transactions & Row Locking:** XP awards and streak updates execute inside `DB::transaction()` with `lockForUpdate()` on `user_streaks` / `users` so simultaneous requests cannot race into corrupted totals.
- **Delete Strategy:** `RESTRICT` on curriculum referenced by learner history (archive/unpublish instead of hard-deleting published lessons); `CASCADE` on pure child records (`lesson_contents`, `exercise_test_cases`, `ai_messages`); `NULL ON DELETE` where audit logs should survive lesson edits (`ai_conversations.lesson_id`).

---

## 5. Curriculum & 12-Step Teaching Engine

### 5.1 Four Learning Paths Across 8 Standardized Stages

Every path (`PHP + Laravel`, `Java + Spring Boot`, `JavaScript + Next.js`, `JavaScript + NestJS`) shares the same 8 stages so progress percentages, XP curves, and job-readiness metrics work identically:

| Stage | Label | PHP + Laravel | Java + Spring Boot | JS + Next.js | JS + NestJS |
| --- | --- | --- | --- | --- | --- |
| 1 | Absolute Beginner | How code works, variables, I/O, simple logic | How JVM/code runs, types, I/O, logic | HTML, CSS, first JS variables & logic | HTML/CSS basics, JS fundamentals |
| 2 | Programming Fundamentals | Conditions, loops, functions, arrays, error handling | Conditions, loops, methods, arrays, exceptions | Functions, arrays, objects, DOM, ES6+ | Functions, arrays, objects, async JS |
| 3 | Intermediate Programming | OOP, Composer, SQL & relational DB basics | OOP, Collections, Generics, Maven/Gradle, SQL | Async JS, TypeScript, HTTP/APIs | TypeScript, Node.js, npm, HTTP & REST |
| 4 | Framework Fundamentals | Laravel routing, Blade, MVC, Eloquent ORM | Spring Core, DI, Spring Boot, Spring Data JPA | React components, props, hooks, state | NestJS modules, controllers, providers, DI |
| 5 | Professional Development | Auth/Policies, REST APIs, validation, testing | Spring Security, DTOs, REST APIs, JUnit | Next.js App Router, RSC/Client, Auth, DB | DTOs, validation, PostgreSQL + TypeORM/Prisma, Auth, security |
| 6 | Real-World Projects | CRUD -> Auth -> Inventory / Expense / Blog / E-com | REST API -> Secured Inventory / Blog | Full-stack Task / Expense / E-commerce | Secured Inventory API / Multi-tenant Backend |
| 7 | Advanced Skills | Queues, caching, Docker, performance, CI/CD | Transactions, caching, observability, Docker | Testing, caching, perf, SSR/SEO, CI/CD | Testing, rate-limiting, queues, OpenAPI, Docker |
| 8 | Job Readiness | Portfolio, GitHub hygiene, PHP/Laravel interviews | Portfolio, GitHub, Java/Spring interviews | Portfolio, GitHub, React/Next interviews | Portfolio, GitHub, Node/Nest interviews |

> **Honest Content Seeding Strategy:** Rather than dumping shallow AI filler across 400+ lessons, Phase 3 will seed the **complete 8-stage roadmap structure** for all 4 learning paths, plus **deep, carefully crafted 12-step beginner lessons** for `PHP + Laravel` Levels 1–2 (and an introductory Level 1 module for Java, Next.js, and NestJS). Additional modules can be authored and published through the Admin Panel without touching code.

### 5.2 The 12-Step Teaching Engine (`lesson_contents`)

Each lesson renders as a calm, progressive reading flow using typed rows in `lesson_contents`:

1. `concept` — Everyday-language explanation (zero unexplained jargon)
2. `why_it_exists` — The real problem it solves
3. `analogy` — Familiar real-world comparison
4. `simple_example` — Smallest runnable example
5. `line_by_line` — Interactive code breakdown (`line_explanations` JSON: what it does, why written that way, what happens when run, what breaks if removed, what changes if edited)
6. `expected_output` — Exact output and *why* it happens
7. `common_mistakes` — Beginner traps, how to recognize the symptom, how to fix it
8. `guided_practice` — Exercise linked with progressive hints
9. `independent_practice` — Similar problem without immediate answer reveal
10. `knowledge_check` — Short conceptual verification questions
11. `practical_application` — How senior engineers use this in real apps
12. `review` — Key takeaways + quick check summary

---

## 6. Security & Code Execution Sandbox Design

1. **Zero Arbitrary Code Execution on the App Server (Strict Rule)**
   - Laravel **never** calls `eval()`, `exec()`, `shell_exec()`, `system()`, `proc_open()`, or temporary PHP/Node/Java scripts on learner submissions.
   - Define one justified interface: `App\Contracts\CodeExecutionContract`.
     - **v1 Driver (`DeterministicExerciseValidator`)**: Validates MCQs, fill-in-the-blanks, output prediction, bug spotting, and normalized/token-verified short code completions.
     - **Unsupported Runtime Challenges**: Explicitly display a clear status badge (*"Live execution sandbox not yet configured — using guided deterministic check"*) rather than simulating fake compiler output.
     - **Future Driver (`IsolatedContainerRunner`)**: Plug-in architecture for Docker / Judge0 / dedicated runner enforcing wall-clock timeout (e.g., 3s), memory cap (128 MB), `--network=none`, read-only rootfs, stdout cap (16 KB), language allowlist, and immediate container cleanup.
2. **Gemini API & AI Response Security**
   - `GEMINI_API_KEY` exists solely in `.env` and `config/services.php` — never passed to Blade, Livewire public properties, or Vite/JS.
   - `AiPromptBuilder` **never** includes email, password hash, full name, session ID, or database credentials.
   - AI Markdown output is rendered through `Str::markdown()` with `html_input => 'strip'` and `allow_unsafe_links => false` to prevent stored/reflected XSS.
   - User-submitted code and messages are treated as untrusted data (strict length caps, fenced clearly as data inside prompts to mitigate prompt injection).
3. **Application Security Baseline**
   - Laravel native CSRF, bcrypt/argon2id hashing, session regeneration on login/logout, `HttpOnly` + `SameSite=Lax` cookies (`Secure` in HTTPS prod).
   - Form Request validation on every write action; `$fillable` explicitly whitelisted on every Eloquent model.
   - Policies/Gates on every learner resource (prevent IDOR on notes, attempts, conversations, submissions) and `role:admin` middleware on `/admin/*`.
   - Rate limiters: `login` (5/min), `ai-tutor` (configurable RPM + daily cap), `exercise-submit` (30/min).
   - Production error handling: `APP_DEBUG=false`, custom 403/404/429/500 pages, structured logs with sensitive keys redacted.

---

## 7. AI Tutor Architecture (`app/Services/AI/`)

| Class | Responsibility |
| --- | --- |
| `GeminiService.php` | Single entry point to Gemini REST API via Laravel `Http::timeout()->retry()`. Reads model/key from `config('services.gemini')`. Handles structured JSON mode for debugging responses. |
| `AiPromptBuilder.php` | Builds instructor persona + strict 3-tier hint rule + sanitized lesson/exercise context (language, framework, stage, module, lesson, exercise prompt, starter code, submitted code, previous attempts, `hint_level`) with zero PII. |
| `AiQuotaService.php` | Enforces per-user daily message limit, per-minute throttle, and admin global kill switch via `ai_settings` + `ai_usage_logs`. |
| `AiResponseParser.php` | Validates expected keys (`problem_identified`, `error_explanation`, `why_it_happens`, `hint`, `suggested_correction`, `corrected_code`, `line_by_line_explanation`, `how_to_avoid`), gracefully recovers or falls back if JSON is malformed. |
| `GeneratePracticeExerciseJob.php` | Queued job for non-blocking AI tasks (extra practice exercise generation, longer code explanations). |

### Failure & Edge-Case Handling Matrix

| Condition | Detection | User Experience | Logging |
| --- | --- | --- | --- |
| Missing/Invalid API Key | Empty key or HTTP `401`/`403` | Friendly banner: *"AI Tutor is temporarily unavailable. Lesson hints remain active."* | `warning` with `error_code=invalid_key` (key never logged) |
| Free-Tier Quota Exceeded | HTTP `429` or daily `ai_usage_logs` cap | Show remaining reset window + built-in static hints | `info` with `error_code=quota_exceeded` |
| Network Timeout / DNS | `ConnectionException` / timeout | Offer retry button; lesson remains fully usable | `warning` with latency & error class |
| Model Unavailable | HTTP `404` / `503` | Suggest admin check `GEMINI_MODEL`; fallback to static tips | `error` with configured model name |
| Malformed JSON / Empty Candidate | Parser validation failure | Gracefully render safe plain-text fallback or retry notice | `warning` with `error_code=malformed_response` |
| Free-Tier Data Privacy | Policy design | UI notice near code input: *"Avoid pasting real passwords, API keys, or personal data."* | N/A |

> [!WARNING]
> **Free-Tier Privacy Reminder:** As verified against Google Gemini API documentation, prompts submitted on the **Free Tier** may be used by Google to improve its models. Never send learner PII or real production credentials to Gemini; display a subtle reminder inside the AI Tutor panel.

---

## 8. Folder Structure (Beginner-Friendly Modular Monolith)

```text
RoadMap/
├── app/
│   ├── Actions/                  # Focused single-purpose operations (e.g., EnrollInLearningPathAction.php)
│   ├── Contracts/                # Only justified interfaces (CodeExecutionContract.php)
│   ├── Enums/                    # PHP 8.1+ backed enums (ExerciseType, LessonStepType, SubmissionStatus, UserRole)
│   ├── Events/                   # LessonCompleted, ExercisePassed, QuizPassed, ProjectMilestoneApproved
│   ├── Http/
│   │   ├── Controllers/          # Thin web & API controllers (Dashboard, Roadmap, Lesson, Project, Admin/*)
│   │   ├── Middleware/           # EnsureUserHasRole, SecurityHeaders
│   │   ├── Requests/             # Form Request validation classes
│   │   └── Resources/            # Laravel API Resources for JSON endpoints
│   ├── Jobs/                     # GeneratePracticeExerciseJob, EvaluateAiCodeReviewJob
│   ├── Listeners/                # AwardXpListener, UpdateStreakListener, AdvanceDailyMissionListener, UnlockAchievementListener
│   ├── Livewire/                 # Interactive components (ExerciseRunner, QuizRunner, AiTutorChat, QuickNotes, ThemeToggle)
│   ├── Models/                   # Eloquent models with explicit $fillable, casts(), and typed relationships
│   ├── Policies/                 # Authorization rules (LessonPolicy, AiConversationPolicy, ProjectSubmissionPolicy, AdminPolicy)
│   └── Services/
│       ├── AI/                   # GeminiService, AiPromptBuilder, AiQuotaService, AiResponseParser
│       ├── Assessment/           # DeterministicExerciseValidator, QuizGradingService
│       ├── Gamification/         # XpService, StreakService, AchievementService, DailyMissionService
│       ├── Learning/             # RoadmapService, LessonProgressService, PrerequisiteService
│       ├── Projects/             # ProjectProgressService, JobReadinessService
│       └── Admin/                # CurriculumManagementService, PlatformAnalyticsService
├── config/
│   ├── codequest.php             # XP weights, level curve, streak grace rules, pagination defaults
│   └── services.php              # Gemini API base URL, key, model, timeouts, retry rules
├── database/
│   ├── factories/                # Repeatable test data generators
│   ├── migrations/               # Timestamped PostgreSQL schema migrations
│   └── seeders/                  # RoleSeeder, LearningPathSeeder, RoadmapSeeder, AchievementSeeder, DailyMissionSeeder
├── resources/
│   ├── css/app.css               # Tailwind v4 @import + @theme design tokens (light & dark)
│   ├── js/app.js                 # Vite entry (minimal helpers, theme persistence, keyboard shortcuts)
│   └── views/
│       ├── layouts/              # app.blade.php (3-col learning shell), admin.blade.php, guest.blade.php
│       ├── components/           # Reusable Blade UI primitives (button, card, badge, code-block, progress-ring, alert)
│       ├── dashboard/            # Learner home dashboard
│       ├── roadmap/              # 8-stage roadmap tree & path switcher
│       ├── learning/             # 12-step lesson reader + livewire partials
│       ├── exercises/            # Exercise catalog & standalone challenges
│       ├── projects/             # Real-world projects, milestones, portfolio, job-readiness
│       ├── ai/                   # Full-page AI Tutor workspace & drawer
│       ├── achievements/         # Badges, missions, optional leaderboard
│       ├── settings/             # Profile, timezone, theme, leaderboard opt-in, path switch
│       └── admin/                # Admin CRUD & analytics views
├── routes/
│   ├── web.php                   # Authenticated learner & admin routes
│   └── api.php                   # Versioned JSON API endpoints (if/where needed)
└── tests/
    ├── Feature/                  # Auth, Roadmap, Prerequisites, Exercises, Gamification, AI (Http::fake()), Admin RBAC
    └── Unit/                     # XpService level curve, StreakService timezone edges, Prerequisite DAG cycle detection, AiResponseParser
```

---

## 9. UI/UX Design Direction & Accessibility System

Design inspiration: **calm, high-craft developer tool** (think Linear / Stripe Docs / Exercism) — optimized for long reading sessions and genuine focus, with zero generic "AI dashboard" clutter.

### Design Tokens (Tailwind v4 `@theme` — Semantic, High Contrast)

| Token | Light Mode (Default Paper) | Dark Mode (Developer Slate) | Usage |
| --- | --- | --- | --- |
| `--color-canvas` | `#F8FAFC` (Slate 50) | `#0B1120` (Deep Slate) | Page background |
| `--color-surface` | `#FFFFFF` | `#111827` | Cards, panels, lesson canvas |
| `--color-surface-muted` | `#F1F5F9` | `#1E293B` | Code explanations, secondary rows |
| `--color-border` | `#E2E8F0` | `#334155` | Hairline 1px borders |
| `--color-text-primary` | `#0F172A` (≥ 14:1 contrast) | `#F1F5F9` | Headings & primary copy |
| `--color-text-secondary` | `#475569` (≥ 7:1 contrast) | `#94A3B8` | Metadata, hints, captions |
| `--color-accent` | `#0D9488` (Teal 600) | `#2DD4BF` (Teal 400) | Primary CTAs, active nav, mastery bars |
| `--color-xp` | `#D97706` (Amber 600) | `#FBBF24` (Amber 400) | XP, streaks, daily mission highlights |
| `--color-danger` | `#BE123C` (Rose 700) | `#FB7185` (Rose 400) | Errors, failed checks, locked warnings |

- **Typography:** `Instrument Sans` / `Inter` (body `16px`, line-height `1.65`, lesson reading width capped at `68ch`) + `JetBrains Mono` (code blocks, diffs, inline tokens).
- **Icons:** Lucide Icons exclusively (`w-4 h-4` / `w-5 h-5`, uniform stroke width, no emojis as UI icons).
- **Avoid:** Purple-pink gradients, heavy drop shadows, neon glows, glassmorphism blur cards, oversized empty padding, and decorative animations.
- **Motion:** Subtle `150–250ms` opacity/transform transitions only, respecting `prefers-reduced-motion: reduce`.
- **Responsive Learning Layout:**
  - **Desktop (`>= 1280px`):** `Left Sidebar (240px)` + `Lesson / Exercise Canvas (flexible, centered 68ch prose)` + `Right Context Panel (280px: outline, progress, AI Tutor shortcut, quick notes)`.
  - **Tablet (`768px–1279px`):** Collapsible left rail + toggleable right drawer.
  - **Mobile (`< 768px`):** Clean single-column reading view + bottom/header drawer triggers + minimum `44×44px` touch targets and zero horizontal page overflow.
- **Accessibility:** Skip-to-content link, semantic `<nav>/<main>/<aside>` landmarks, visible `:focus-visible` rings, `aria-label` on icon buttons, color never used as the sole indicator (paired with icons + text labels like *Locked*, *Passed*, *Needs Retry*).

---

## 10. Architectural Decision Records (ADRs)

| ADR | Decision | Trade-Off & Rationale |
| --- | --- | --- |
| **ADR-01** | **Modular Monolith over Microservices** | Keeps deployment, transactions, debugging, and onboarding simple for a learner while cleanly separating domain services inside `app/Services/`. Can extract services later only if proven necessary. |
| **ADR-02** | **Deterministic Exercise Validation in v1 + `CodeExecutionContract`** | Satisfies strict server security without requiring Docker on day one. Unsupported arbitrary execution is clearly labeled instead of faked. |
| **ADR-03** | **Append-Only `user_xp` Ledger + Cached `users.total_xp`** | Unique `idempotency_key` guarantees zero duplicate XP rewards and gives a complete audit trail; cached column keeps dashboard queries fast. |
| **ADR-04** | **Database Queue Driver in Dev (Redis optional in prod)** | Eliminates Redis setup friction locally on Windows while preserving real async `ShouldQueue` jobs and retries. |
| **ADR-05** | **Direct Laravel HTTP Client for Gemini (No SDK wrapper)** | Full transparency over timeouts, retries, structured JSON schemas, and error handling; zero third-party SDK breakage on PHP 8.5 / Laravel 12. |
| **ADR-06** | **Livewire 3 + Alpine.js + Blade over SPA** | Faster, cleaner development, server-side validation as single source of truth, automatic CSRF/session security, zero duplicate API layer needed for web UI. |

---

## 11. Risk Register & Mitigations

| Risk | Likelihood | Impact | Mitigation |
| --- | --- | --- | --- |
| PostgreSQL (`psql`) not installed locally | High | High | Confirm installation path before Phase 2; ensure migrations avoid DB-specific magic where possible so Pest runs cleanly on PostgreSQL (or temporary SQLite during pure unit tests if ever needed). |
| Gemini Free-Tier rate limits / quota exhaustion | High | Medium | Configurable daily per-user cap (`ai_settings`), RPM throttle, `Http::fake()` in tests, graceful offline UI + static exercise hints. |
| Gemini Free-Tier data-privacy policy | Medium | High | PII-stripped prompt builder, explicit user notice not to paste secrets/personal info, option to swap to Paid-Tier key via `.env`. |
| Content authoring volume (4 paths × 8 stages) | High | Medium | Complete 8-stage DB skeleton for all 4 paths + deep gold-standard 12-step content for initial modules; empower admins to add/publish the rest in the Admin Panel. |
| PHP 8.5 deprecation warnings in older Composer packages | Medium | Low | Verify package versions prior to install; check `composer.json` constraints and run full test suite after installing dependencies. |
| Unbounded prerequisite loops created by Admin | Low | Medium | DAG cycle detection inside `PrerequisiteService` before saving `lesson_prerequisites` + DB `CHECK (lesson_id <> prerequisite_lesson_id)`. |

---

## 12. Phased Implementation Roadmap (10 Phases)

Every phase ends with a **working build, passing automated tests, mentor walkthrough**, and **waits for your confirmation** before starting the next phase.

| Phase | Scope & Deliverables | Key Automated Tests | Exit Gate |
| --- | --- | --- | --- |
| **1 — Planning & Architecture** *(Current)* | System architecture, ERD, user flows, security & sandbox design, UI tokens, ADRs, roadmap | N/A (document review) | **Your approval of this blueprint** |
| **2 — Laravel Foundation** | Laravel 12 install, PostgreSQL `.env`, Livewire 3 + Tailwind v4 + Lucide setup, Auth (register, login, logout, password reset, timezone), `roles` + `users` RBAC, base light/dark layouts, reusable Blade UI components, Dashboard skeleton | Auth feature tests, RBAC middleware tests, Pint pass | App boots cleanly; auth & theme toggle work |
| **3 — Learning Management** | Migrations/Models/Factories for paths, 8 stages, modules, lessons, 12-step `lesson_contents`, `lesson_prerequisites`; DAG cycle check; Seeders (4 path skeletons + deep PHP/Laravel starter lessons); Path selection; Roadmap view; 12-step Lesson Reader + Quick Notes; Prerequisite enforcement; Review mode | Path enrollment, prerequisite blocking, DAG cycle check, progress persistence, review doesn't reset progress | Learner can enroll, read 12-step lessons, progress safely |
| **4 — Interactive Exercises & Quizzes** | Migrations for exercises, test cases, attempts, quizzes, questions; `CodeExecutionContract` + `DeterministicExerciseValidator`; Livewire `ExerciseRunner` & `QuizRunner`; Progressive hints; Attempt history; Explicit badge for unsupported live execution | Correct/incorrect/empty/invalid/repeated submissions, hint unlocking, quiz scoring | Exercises & quizzes validate deterministically with tests |
| **5 — Gamification System** | `user_xp` ledger (idempotent), `user_streaks` (timezone-safe), `achievements` + `user_achievements`, `daily_missions` + `user_missions`; Domain Events/Listeners; Opt-in leaderboard; Full Dashboard KPIs & Weekly Activity chart | Duplicate XP prevention, level-up thresholds, streak rollover/reset, mission completion, badge unlock | Rewards trigger once per action; dashboard live |
| **6 — Gemini AI Tutor** | `ai_conversations`, `ai_messages`, `ai_usage_logs`, `ai_settings`; `GeminiService`, `AiPromptBuilder`, `AiQuotaService`, `AiResponseParser`, `GeneratePracticeExerciseJob`; 3-tier hint state machine; Lesson drawer + full-page Tutor view; XSS-safe Markdown rendering | `Http::fake()` for success, 401/403, 429 quota, timeout, 503, malformed JSON; rate limiting; PII exclusion check; conversation persistence | Tutor works with live key AND degrades gracefully offline |
| **7 — Projects & Job Readiness** | `projects`, `project_milestones`, `project_submissions`, `user_milestone_progress`, `job_readiness_domains`, `interview_questions`, `job_readiness_assessments`; Portfolio Builder; GitHub Checklist; Interview Prep; 12-domain assessment gate (cannot fake Job-Ready without evidence) | Project submission ownership (IDOR), milestone progression, job-readiness skill-gap scoring | Practical evidence gates readiness score accurately |
| **8 — Administration Panel** | Admin Dashboard & analytics; Full CRUD for users, paths, stages, modules, lessons, 12-step content, prerequisites, exercises, quizzes, projects, achievements, and AI quota settings; Publish/reorder controls | Non-admin gets `403`, CRUD validation, publish visibility, reorder integrity | Admin manages entire curriculum without code changes |
| **9 — QA & Optimization** | Full regression test pass, N+1 query audit, DB `EXPLAIN` index check, security header review, rate-limit check, accessibility (keyboard/ARIA/contrast) & responsive audit (`375px`, `768px`, `1024px`, `1440px`), bug fixes | Full Pest suite, Pint check, optional Larastan check, manual QA checklist | Zero critical defects; all automated checks green |
| **10 — Documentation & Deployment** | `README.md`, `.env.example` documentation, installation guide, PostgreSQL setup, queue worker & scheduler setup, deployment guide, production security checklist, known limitations list | Clean-install walkthrough verification | Ready for local portfolio demo & cloud deployment |

---

## 13. Decisions Needed From You Before Phase 2

Please review this blueprint and confirm the following 5 items so Phase 2 starts smoothly:

1. **PostgreSQL Setup:** Is PostgreSQL installed somewhere not on your Windows `PATH` (e.g., `C:\Program Files\PostgreSQL\...\bin`), or would you like instructions to install PostgreSQL locally before Phase 2? *(We can also configure migrations to stay clean ANSI SQL so PHPUnit/Pest runs cleanly.)*
2. **Authentication Scaffolding:** Do you prefer **custom, beginner-readable Auth controllers + Livewire forms** (best for learning how Laravel auth works line-by-line) or installing Laravel's **official Livewire starter kit**?
3. **Gemini API Key & Model:** Do you already have a Google AI Studio API key (`GEMINI_API_KEY`) for Phase 6, and which free-tier model does your AI Studio quota show (we'll keep `GEMINI_MODEL` configurable in `.env`)?
4. **Initial Curriculum Seeding Depth:** Confirmed that Phase 3 seeds the full **8-stage roadmap skeleton for all 4 learning paths**, plus **deep 12-step lessons for PHP + Laravel Levels 1–2** (and starter Level 1 modules for Java, Next.js, and NestJS)?
5. **Leaderboard Default:** Confirmed **opt-in (disabled by default)** per learner profile to honor non-competitive learning?

Once you approve (or request any tweaks to this architecture), we will kick off **Phase 2 — Laravel Foundation** step by step!
