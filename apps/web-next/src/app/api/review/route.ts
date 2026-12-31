import { cookies } from 'next/headers';
import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { AUTH_COOKIE_NAME, getLaravelBaseUrl } from '@/lib/api-client';

const reviewSchema = z.object({
  prompt: z.string().trim().min(3).max(2000),
  submitted_code: z.string().max(5000).optional(),
  lesson_slug: z.string().max(140).optional(),
  debug_mode: z.boolean().optional(),
});

export async function POST(request: NextRequest) {
  const token = (await cookies()).get(AUTH_COOKIE_NAME)?.value;
  if (!token) {
    return NextResponse.json(
      { title: 'Unauthenticated', status: 401, detail: 'Sign in first to request an AI review.' },
      { status: 401 },
    );
  }

  const body = await request.json().catch(() => null);
  const parsed = reviewSchema.safeParse(body);
  if (!parsed.success) {
    return NextResponse.json(
      { title: 'Validation Failed', status: 422, detail: 'Provide a clear question or code snippet.' },
      { status: 422 },
    );
  }

  const upstream = await fetch(`${getLaravelBaseUrl()}/api/v1/ai/review`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    },
    body: JSON.stringify(parsed.data),
    cache: 'no-store',
  });

  const json = await upstream.json().catch(() => null);
  return NextResponse.json(json ?? { status: upstream.status }, { status: upstream.status });
}
