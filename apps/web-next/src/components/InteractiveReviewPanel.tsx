'use client';

import { useState, FormEvent } from 'react';

interface Props {
  lessonSlug: string;
  lessonTitle: string;
}

export function InteractiveReviewPanel({ lessonSlug, lessonTitle }: Props) {
  const [prompt, setPrompt] = useState('');
  const [code, setCode] = useState('');
  const [reply, setReply] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  async function handleReview(event: FormEvent) {
    event.preventDefault();
    if (!prompt.trim()) return;

    setLoading(true);
    setError(null);
    setReply('Analyzing your question...');

    const res = await fetch('/api/review', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        prompt,
        submitted_code: code.trim() || undefined,
        lesson_slug: lessonSlug,
        debug_mode: code.trim().length > 0,
      }),
    });

    const json = await res.json().catch(() => null);
    setLoading(false);

    if (!res.ok) {
      setReply(null);
      setError(json?.detail ?? 'Could not complete review. Make sure you are signed in.');
      return;
    }

    setReply(json?.data?.content ?? 'Review completed.');
  }

  return (
    <section className="rounded-3xl border border-zinc-200 bg-[#DAD0EC]/50 p-5 space-y-3">
      <h2 className="text-sm font-bold text-zinc-900">Interactive Code &amp; Quiz Reviewer</h2>
      <p className="text-xs text-zinc-600">Ask about <strong>{lessonTitle}</strong> — requests flow securely through Next.js Route Handler &rarr; Laravel Multi-LLM Engine.</p>

      <form onSubmit={handleReview} className="space-y-2.5">
        <textarea
          rows={2}
          value={prompt}
          onChange={(e) => setPrompt(e.target.value)}
          placeholder="Ask a question or request a hint (e.g. Give me a quick quiz question)..."
          aria-label="Question for AI reviewer"
          className="w-full rounded-xl border border-zinc-300 bg-white px-3 py-2 text-xs"
        />
        <textarea
          rows={3}
          value={code}
          onChange={(e) => setCode(e.target.value)}
          placeholder="Optional code snippet to review or debug..."
          aria-label="Optional code snippet"
          className="w-full rounded-xl border border-zinc-300 bg-zinc-950 px-3 py-2 font-mono text-xs text-zinc-100"
        />
        <button
          type="submit"
          disabled={loading}
          className="rounded-full bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-700 disabled:opacity-60"
        >
          {loading ? 'Reviewing...' : 'Request Review'}
        </button>
      </form>

      {error && <p className="text-xs font-medium text-red-700" role="alert">{error}</p>}
      {reply && (
        <div className="rounded-2xl bg-white p-3.5 text-xs leading-relaxed text-zinc-800 whitespace-pre-wrap">
          {reply}
        </div>
      )}
    </section>
  );
}
