import crypto from 'node:crypto';
import type { NextFunction, Request, Response } from 'express';

declare global {
  namespace Express {
    interface Request {
      correlationId?: string;
      authUser?: { id: number; role: string; tz: string };
      rawBody?: string;
    }
  }
}

export function correlationMiddleware(req: Request, res: Response, next: NextFunction): void {
  const incoming = req.header('X-Correlation-Id')?.trim();
  const correlationId = incoming && incoming.length <= 64 ? incoming : crypto.randomUUID();
  const startedAt = Date.now();

  req.correlationId = correlationId;
  res.setHeader('X-Correlation-Id', correlationId);

  res.on('finish', () => {
    if (process.env.NODE_ENV !== 'test') {
      console.log(
        JSON.stringify({
          service: 'codequest-realtime-express',
          method: req.method,
          path: req.originalUrl,
          status: res.statusCode,
          latency_ms: Date.now() - startedAt,
          correlation_id: correlationId,
        }),
      );
    }
  });

  next();
}
