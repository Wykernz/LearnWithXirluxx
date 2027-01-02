import { serverApiFetch } from '@/lib/api-client';
import { FALLBACK_OFFICIAL_RESOURCES, type OfficialResource } from '@/lib/official-resources';

export const dynamic = 'force-dynamic';

const TONE_CLASSES: Record<string, string> = {
  'Frontend & Mobile': 'bg-[#FCE8A2]/50 border-amber-200',
  'Node.js & JS Backend': 'bg-[#D5E4E0]/60 border-teal-200',
  'Backend Frameworks': 'bg-[#DAD0EC]/50 border-purple-200',
  'System Design': 'bg-white border-zinc-200',
};

export default async function ResourcesPage() {
  const result = await serverApiFetch<OfficialResource[]>('/api/v1/resources', {
    revalidateSeconds: 300,
  });

  const resources =
    result.ok && Array.isArray(result.data) && result.data.length > 0
      ? result.data
      : FALLBACK_OFFICIAL_RESOURCES;

  const grouped = new Map<string, OfficialResource[]>();
  for (const item of resources) {
    const list = grouped.get(item.category) ?? [];
    list.push(item);
    grouped.set(item.category, list);
  }

  return (
    <div className="space-y-8">
      <section className="rounded-3xl border border-zinc-200 bg-white p-6 space-y-2">
        <span className="inline-block rounded-full bg-[#D5E4E0] px-3 py-1 text-[11px] font-semibold text-zinc-900">
          {resources.length} Official Source Repositories
        </span>
        <h1 className="text-2xl font-extrabold tracking-tight text-zinc-900">
          Official Docs &amp; System Design Library
        </h1>
        <p className="max-w-2xl text-sm text-zinc-600">
          Direct links to upstream Markdown, MDX, AsciiDoc, and machine-readable documentation repositories covering every stack in CodeQuest / Xirluxxkodo.
        </p>
      </section>

      {Array.from(grouped.entries()).map(([category, items]) => (
        <section key={category} className="space-y-3">
          <h2 className="text-base font-bold text-zinc-900">{category}</h2>
          <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            {items.map((resource) => (
              <article
                key={resource.slug}
                className={`flex h-full flex-col justify-between gap-4 rounded-3xl border p-5 ${TONE_CLASSES[category] ?? 'border-zinc-200 bg-white'}`}
              >
                <div className="space-y-2.5">
                  <div className="flex items-start justify-between gap-2">
                    <div>
                      <h3 className="text-sm font-bold text-zinc-900">{resource.name}</h3>
                      <p className="font-mono text-[11px] text-zinc-600">{resource.repo_label}</p>
                    </div>
                    <span className="shrink-0 rounded-full bg-white/90 px-2.5 py-0.5 text-[10px] font-semibold text-zinc-800 border border-zinc-200/70">
                      {resource.format}
                    </span>
                  </div>

                  <p className="text-xs leading-relaxed text-zinc-700">{resource.description}</p>

                  <p className="rounded-2xl bg-white/80 px-3 py-2 text-[11px] leading-relaxed text-zinc-700">
                    <span className="font-semibold text-zinc-900">Docs path:</span> {resource.docs_location}
                  </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  <a
                    href={resource.url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center rounded-full bg-zinc-900 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-zinc-700"
                  >
                    Open Repo Docs
                  </a>
                  {resource.secondary_url && resource.secondary_label && (
                    <a
                      href={resource.secondary_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      className="inline-flex items-center rounded-full border border-zinc-300 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-900 transition hover:bg-zinc-100"
                    >
                      {resource.secondary_label}
                    </a>
                  )}
                </div>
              </article>
            ))}
          </div>
        </section>
      ))}
    </div>
  );
}
