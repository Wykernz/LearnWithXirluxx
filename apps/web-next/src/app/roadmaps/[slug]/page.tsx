import Link from 'next/link';
import { serverApiFetch } from '@/lib/api-client';

export const revalidate = 60;

interface RoadmapResponse {
  slug: string;
  name: string;
  description: string;
  stages: {
    stage_number: number;
    title: string;
    modules: {
      slug: string;
      title: string;
      lessons: {
        slug: string;
        title: string;
        summary: string;
        estimated_minutes: number;
      }[];
    }[];
  }[];
}

export default async function RoadmapPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const result = await serverApiFetch<RoadmapResponse>(`/api/v1/roadmaps/${slug}`, {
    revalidateSeconds: 60,
  });

  if (!result.ok || !result.data) {
    return (
      <div className="rounded-3xl border border-amber-200 bg-white p-6 space-y-2">
        <h1 className="text-lg font-bold text-zinc-900">Roadmap unavailable</h1>
        <p className="text-sm text-zinc-600">{result.error}</p>
        <Link href="/" className="text-xs font-semibold text-zinc-900 underline">Back to Dashboard</Link>
      </div>
    );
  }

  const roadmap = result.data;

  return (
    <div className="space-y-6">
      <div className="rounded-3xl border border-zinc-200 bg-[#DAD0EC]/60 p-6">
        <p className="text-xs font-semibold uppercase tracking-wider text-zinc-600">ISR Roadmap (revalidate: 60s)</p>
        <h1 className="mt-1 text-2xl font-extrabold text-zinc-900">{roadmap.name}</h1>
        <p className="mt-1 text-sm text-zinc-700">{roadmap.description}</p>
      </div>

      {roadmap.stages.map((stage) => (
        <section key={stage.stage_number} className="rounded-3xl border border-zinc-200 bg-white p-5 space-y-4">
          <h2 className="text-base font-bold text-zinc-900">{stage.title}</h2>
          <div className="space-y-4">
            {stage.modules.map((mod) => (
              <div key={mod.slug} className="rounded-2xl bg-zinc-50 p-4 space-y-2">
                <h3 className="text-sm font-bold text-zinc-800">{mod.title}</h3>
                <ul className="grid gap-2 md:grid-cols-2">
                  {mod.lessons.map((lesson) => (
                    <li key={lesson.slug}>
                      <Link
                        href={`/topics/${lesson.slug}`}
                        className="block rounded-xl border border-zinc-200 bg-white p-3 hover:border-zinc-400"
                      >
                        <p className="text-xs font-bold text-zinc-900">{lesson.title}</p>
                        <p className="mt-0.5 line-clamp-2 text-[11px] text-zinc-500">{lesson.summary}</p>
                      </Link>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
          </div>
        </section>
      ))}
    </div>
  );
}
