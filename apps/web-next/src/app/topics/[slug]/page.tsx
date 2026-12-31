import Link from 'next/link';
import { serverApiFetch } from '@/lib/api-client';
import { InteractiveReviewPanel } from '@/components/InteractiveReviewPanel';

export const dynamic = 'force-dynamic';

interface LessonDetail {
  slug: string;
  title: string;
  summary: string;
  estimated_minutes: number;
  module: { slug: string; title: string };
  path: { slug: string; name: string };
  contents: {
    step_number: number;
    heading: string;
    content_markdown: string;
    code_snippet: string | null;
    code_language: string | null;
  }[];
}

export default async function TopicPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const result = await serverApiFetch<LessonDetail>(`/api/v1/lessons/${slug}`, {
    includeAuth: true,
  });

  if (!result.ok || !result.data) {
    return (
      <div className="rounded-3xl border border-amber-200 bg-white p-6 space-y-2">
        <h1 className="text-lg font-bold text-zinc-900">Topic unavailable</h1>
        <p className="text-sm text-zinc-600">{result.error}</p>
        <Link href="/" className="text-xs font-semibold text-zinc-900 underline">Back to Dashboard</Link>
      </div>
    );
  }

  const lesson = result.data;

  return (
    <div className="space-y-6">
      <div className="rounded-3xl border border-zinc-200 bg-white p-6 space-y-2">
        <div className="flex flex-wrap items-center gap-2 text-xs text-zinc-500">
          <Link href={`/roadmaps/${lesson.path.slug}`} className="hover:underline">{lesson.path.name}</Link>
          <span>/</span>
          <span>{lesson.module.title}</span>
          <span>&bull; {lesson.estimated_minutes} min</span>
        </div>
        <h1 className="text-2xl font-extrabold text-zinc-900">{lesson.title}</h1>
        <p className="text-sm text-zinc-600">{lesson.summary}</p>
      </div>

      <div className="space-y-4">
        {lesson.contents.map((step) => (
          <article key={step.step_number} className="rounded-3xl border border-zinc-200 bg-white p-5 space-y-3">
            <h2 className="text-sm font-bold text-zinc-900">
              {step.step_number}. {step.heading}
            </h2>
            <p className="whitespace-pre-wrap text-xs leading-relaxed text-zinc-700">{step.content_markdown}</p>
            {step.code_snippet && (
              <pre className="overflow-x-auto rounded-2xl bg-zinc-950 p-4 font-mono text-xs text-zinc-100">
                <code>{step.code_snippet}</code>
              </pre>
            )}
          </article>
        ))}
      </div>

      <InteractiveReviewPanel lessonSlug={lesson.slug} lessonTitle={lesson.title} />
    </div>
  );
}
