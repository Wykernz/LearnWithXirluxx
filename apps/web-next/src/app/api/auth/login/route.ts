import { NextRequest, NextResponse } from 'next/server';
import { z } from 'zod';
import { AUTH_COOKIE_NAME, getLaravelBaseUrl } from '@/lib/api-client';

const loginSchema = z.object({
  email: z.string().email(),
  password: z.string().min(1),
});

export async function POST(request: NextRequest) {
  const body = await request.json().catch(() => null);
  const parsed = loginSchema.safeParse(body);

  if (!parsed.success) {
    return NextResponse.json(
      { title: 'Validation Failed', status: 422, detail: 'Valid email and password are required.' },
      { status: 422 },
    );
  }

  try {
    const upstream = await fetch(`${getLaravelBaseUrl()}/api/v1/auth/token`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(parsed.data),
      cache: 'no-store',
    });

    const json = await upstream.json().catch(() => null);
    if (!upstream.ok || !json?.data?.token) {
      return NextResponse.json(
        { title: json?.title ?? 'Login Failed', status: upstream.status, detail: json?.detail ?? 'Invalid credentials.' },
        { status: upstream.status || 401 },
      );
    }

    const response = NextResponse.json({
      ok: true,
      user: json.data.user,
    });

    response.cookies.set(AUTH_COOKIE_NAME, json.data.token, {
      httpOnly: true,
      sameSite: 'lax',
      secure: process.env.NODE_ENV === 'production',
      path: '/',
      maxAge: Number(json.data.expires_in ?? 3600),
    });

    return response;
  } catch {
    return NextResponse.json(
      { title: 'Core API Unreachable', status: 503, detail: 'Core Laravel API is unreachable. Verify LARAVEL_API_URL or start the Laravel backend.' },
      { status: 503 },
    );
  }
}
