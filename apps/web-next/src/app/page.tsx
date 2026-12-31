import Link from 'next/link';
import { Suspense } from 'react';
import { serverApiFetch } from '@/lib/api-client';
import { MUST_KNOW_MODULES } from '@/lib/must-know-topics';
import { MustKnowChecklist } from '@/components/MustKnowChecklist';
import { LoginCard } from '@/components/LoginCard';

export const dynamic = 'force-dynamic';

interface PathSummary {
  id: number;
  slug: string;
  name: string;
  language: string;
  framework: string;
  tagline: string;
  stages_count: number;
}

interface ProgressSummary {
  total_xp: number;
  current_level: number;
  current_streak: number;
  due_spaced_repetition_cards: number;
  weak_concepts: string[];
}

async function LearningPathsSection() {
  const result = await serverApiFetch<PathSummary[]>('/api/v1/paths?per_page=10', {
    revalidateSeconds: 60,
  });

  if (!result.ok || !result.data) {
    return (
      <div className="rounded-3xl border border-amber-200 bg-[#FCE8A2]/60 p-5 text-xs text-zinc-800">
        {result.error ?? 'Start the Laravel Core API on :8000 to browse live roadmaps.'}
      </div>
    );
  }

  return (
    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
      {result.data.map((path) => (
        <Link
          key={path.slug}
          href={`/roadmaps/${path.slug}`}
          className="rounded-3xl border border-zinc-200 bg-white p-5 transition hover:-translate-y-0.5 hover:border-zinc-400"
        >
          <span className="inline-block rounded-full bg-[#D5E4E0] px-2.5 py-0.5 text-[11px] font-semibold text-zinc-900">
            {path.stages_count} levels
          </span>
          <h3 className="mt-2.5 text-sm font-bold text-zinc-900">{path.name}</h3>
          <p className="mt-1 text-xs text-zinc-500">{path.tagline}</p>
        </Link>
      ))}
    </div>
  );
}

async function ProgressBanner() {
  const progress = await serverApiFetch<ProgressSummary>('/api/v1/progress', {
    includeAuth: true,
  });

  if (!progress.ok || !progress.data) {
    return <LoginCard />;
  }

  const p = progress.data;
  return (
    <section className="grid gap-3 rounded-3xl bg-[#D5E4E0] p-5 sm:grid-cols-4">
      <div>
        <p className="text-[11px] font-semibold uppercase tracking-wider text-zinc-600">Total XP</p>
        <p className="text-2xl font-extrabold text-zinc-900">{p.total_xp}</p>
      </div>
      <div>
        <p className="text-[11px] font-semibold uppercase tracking-wider text-zinc-600">Level</p>
        <p className="text-2xl font-extrabold text-zinc-900">{p.current_level}</p>
      </div>
      <div>
        <p className="text-[11px] font-semibold uppercase tracking-wider text-zinc-600">Streak</p>
        <p className="text-2xl font-extrabold text-zinc-900">{p.current_streak}d</p>
      </div>
      <div>
        <p className="text-[11px] font-semibold uppercase tracking-wider text-zinc-600">Due SM-2 Cards</p>
        <p className="text-2xl font-extrabold text-zinc-900">{p.due_spaced_repetition_cards}</p>
      </div>
    </section>
  );
}

export default function HomePage() {
  return (
    <div className="space-y-8">
      <section className="rounded-3xl bg-white border border-zinc-200 p-6 space-y-2">
        <span className="inline-block rounded-full bg-[#DAD0EC] px-3 py-1 text-[11px] font-semibold text-zinc-900">
          Next.js App Router Study Hub (:3000)
        </span>
        <h1 className="text-2xl font-extrabold tracking-tight text-zinc-900">
          Multi-Stack Software Engineering Study Hub
        </h1>
        <p className="max-w-2xl text-sm text-zinc-600">
          Server-rendered roadmaps, HttpOnly JWT sessions, streaming Suspense sections, and interactive Must-Know checklists across Laravel, Next.js, Express, and ASP.NET Core.
        </p>
      </section>

      <Suspense fallback={<div className="h-24 animate-pulse rounded-3xl bg-zinc-200/70" />}>
        <ProgressBanner />
      </Suspense>

      <section className="space-y-3">
        <h2 className="text-base font-bold text-zinc-900">Active Learning Paths (SSR / ISR)</h2>
        <Suspense fallback={<div className="h-32 animate-pulse rounded-3xl bg-zinc-200/70" />}>
          <LearningPathsSection />
        </Suspense>
      </section>

      <section className="space-y-3">
        <h2 className="text-base font-bold text-zinc-900">Must-Know Topics Checklist (Modules 1–5)</h2>
        <div className="grid gap-4 md:grid-cols-2">
          {MUST_KNOW_MODULES.map((mod) => (
            <MustKnowChecklist key={mod.id} moduleData={mod} />
          ))}
        </div>
      </section>
    </div>
  );
}
