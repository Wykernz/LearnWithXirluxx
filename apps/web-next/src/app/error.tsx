'use client';

export default function ErrorBoundary({
  error,
  reset,
}: {
  error: Error & { digest?: string };
  reset: () => void;
}) {
  return (
    <div className="rounded-3xl border border-red-200 bg-white p-6 space-y-3" role="alert">
      <h2 className="text-lg font-bold text-zinc-900">Something went wrong loading this view</h2>
      <p className="text-sm text-zinc-600">{error.message || 'Please retry or check that the core API is running.'}</p>
      <button
        type="button"
        onClick={reset}
        className="rounded-full bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-700"
      >
        Try again
      </button>
    </div>
  );
}
