import crypto from 'node:crypto';
import type { NextFunction, Request, Response } from 'express';
import { problemDetails } from './errorHandler.js';

function base64UrlDecode(input: string): Buffer {
  const pad = input.length % 4;
  const normalized = input.replace(/-/g, '+').replace(/_/g, '/') + (pad ? '='.repeat(4 - pad) : '');
  return Buffer.from(normalized, 'base64');
}

function base64UrlEncode(buf: Buffer): string {
  return buf.toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

export function verifyHs256Jwt(token: string, secret: string): { sub: string; role: string; tz: string } | null {
  if (!secret) return null;
  const parts = token.split('.');
  if (parts.length !== 3) return null;

  const [header, payload, signature] = parts;
  const expected = base64UrlEncode(crypto.createHmac('sha256', secret).update(`${header}.${payload}`).digest());

  const sigBuf = Buffer.from(signature);
  const expBuf = Buffer.from(expected);
  if (sigBuf.length !== expBuf.length || !crypto.timingSafeEqual(sigBuf, expBuf)) {
    return null;
  }

  try {
    const claims = JSON.parse(base64UrlDecode(payload).toString('utf8'));
    const now = Math.floor(Date.now() / 1000);
    if (!claims?.sub || typeof claims.exp !== 'number' || claims.exp <= now) return null;
    if (claims.iss !== 'codequest-laravel' || claims.aud !== 'codequest-services') return null;
    return {
      sub: String(claims.sub),
      role: String(claims.role ?? 'learner'),
      tz: String(claims.tz ?? 'UTC'),
    };
  } catch {
    return null;
  }
}

export function createAuthJwtMiddleware(jwtSecret: string) {
  return (req: Request, res: Response, next: NextFunction): void => {
    const header = req.header('Authorization') ?? '';
    if (!header.startsWith('Bearer ')) {
      problemDetails(res, req, 401, 'Unauthenticated', 'Missing Bearer token.', 'unauthenticated');
      return;
    }

    const token = header.slice(7).trim();
    const claims = verifyHs256Jwt(token, jwtSecret);
    if (!claims) {
      problemDetails(res, req, 401, 'Invalid Token', 'Bearer token is invalid or expired.', 'invalid-token');
      return;
    }

    req.authUser = {
      id: Number(claims.sub),
      role: claims.role,
      tz: claims.tz,
    };
    next();
  };
}
