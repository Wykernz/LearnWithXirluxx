export default function Loading() {
  return (
    <div className="space-y-4" role="status" aria-live="polite">
      <div className="h-24 animate-pulse rounded-3xl bg-zinc-200/70" />
      <div className="grid gap-4 md:grid-cols-2">
        <div className="h-40 animate-pulse rounded-3xl bg-zinc-200/70" />
        <div className="h-40 animate-pulse rounded-3xl bg-zinc-200/70" />
      </div>
      <span className="sr-only">Loading study hub content...</span>
    </div>
  );
}
