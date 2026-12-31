import { cookies } from 'next/headers';
import crypto from 'node:crypto';

export const AUTH_COOKIE_NAME = 'cq_token';

export function getLaravelBaseUrl(): string {
  return (process.env.LARAVEL_API_URL ?? 'http://127.0.0.1:8000').replace(/\/$/, '');
}

export interface ApiResult<T> {
  ok: boolean;
  status: number;
  data: T | null;
  error: string | null;
  correlationId: string;
}

export async function serverApiFetch<T>(
  path: string,
  options: RequestInit & { revalidateSeconds?: number; includeAuth?: boolean } = {},
): Promise<ApiResult<T>> {
  const correlationId = crypto.randomUUID();
  const headers = new Headers(options.headers);
  headers.set('Accept', 'application/json');
  headers.set('X-Correlation-Id', correlationId);

  const { revalidateSeconds, includeAuth, ...requestInit } = options;

  if (includeAuth) {
    const store = await cookies();
    const token = store.get(AUTH_COOKIE_NAME)?.value;
    if (token) {
      headers.set('Authorization', `Bearer ${token}`);
    }
  }

  try {
    const fetchOptions: RequestInit & { next?: { revalidate?: number | false } } = {
      ...requestInit,
      headers,
    };

    if (typeof revalidateSeconds === 'number') {
      fetchOptions.next = { revalidate: revalidateSeconds };
    } else {
      fetchOptions.cache = 'no-store';
    }

    const res = await fetch(`${getLaravelBaseUrl()}${path}`, fetchOptions);
    const json = await res.json().catch(() => null);

    if (!res.ok) {
      return {
        ok: false,
        status: res.status,
        data: null,
        error: json?.detail ?? json?.title ?? `Request failed (${res.status})`,
        correlationId: res.headers.get('X-Correlation-Id') ?? correlationId,
      };
    }

    return {
      ok: true,
      status: res.status,
      data: (json?.data ?? json) as T,
      error: null,
      correlationId: res.headers.get('X-Correlation-Id') ?? correlationId,
    };
  } catch {
    return {
      ok: false,
      status: 503,
      data: null,
      error: 'Core Laravel API is unreachable. Verify LARAVEL_API_URL or start the Laravel backend.',
      correlationId,
    };
  }
}
