'use client';

import { useState, FormEvent } from 'react';
import { useRouter } from 'next/navigation';

export function LoginCard() {
  const router = useRouter();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [status, setStatus] = useState<'idle' | 'submitting' | 'error'>('idle');
  const [error, setError] = useState('');

  async function onSubmit(event: FormEvent) {
    event.preventDefault();
    setStatus('submitting');
    setError('');

    const res = await fetch('/api/auth/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password }),
    });

    const json = await res.json().catch(() => null);
    if (!res.ok) {
      setStatus('error');
      setError(json?.detail ?? 'Could not sign in.');
      return;
    }

    setStatus('idle');
    router.refresh();
  }

  return (
    <form onSubmit={onSubmit} className="rounded-3xl border border-zinc-200 bg-white p-5 space-y-3">
      <h2 className="text-sm font-bold text-zinc-900">Sign In (HttpOnly JWT Cookie)</h2>
      <p className="text-xs text-zinc-500">Authenticates against Laravel <code>/api/v1/auth/token</code> without exposing tokens to JS.</p>

      <div className="grid gap-2.5 sm:grid-cols-2">
        <input
          type="email"
          required
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          placeholder="learner@codequest.test"
          aria-label="Email"
          className="rounded-xl border border-zinc-300 px-3 py-2 text-xs"
        />
        <input
          type="password"
          required
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          placeholder="Password"
          aria-label="Password"
          className="rounded-xl border border-zinc-300 px-3 py-2 text-xs"
        />
      </div>

      {status === 'error' && (
        <p className="text-xs font-medium text-red-600" role="alert">{error}</p>
      )}

      <button
        type="submit"
        disabled={status === 'submitting'}
        className="rounded-full bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-700 disabled:opacity-60"
      >
        {status === 'submitting' ? 'Signing in...' : 'Sign In'}
      </button>
    </form>
  );
}
