import crypto from 'node:crypto';
import { Router } from 'express';
import rateLimit from 'express-rate-limit';
import { z } from 'zod';
import type { AppConfig } from '../config/env.js';
import { createAuthJwtMiddleware } from '../middleware/authJwt.js';
import { HttpError, asyncHandler, problemDetails } from '../middleware/errorHandler.js';
import type { NoteIngestionService } from '../services/noteIngestionService.js';
import type { StudySessionHub } from '../services/studySessionHub.js';

const ingestNoteSchema = z.object({
  title: z.string().trim().min(3).max(180),
  source_type: z.enum(['markdown', 'text', 'webhook']).default('markdown'),
  content_text: z.string().trim().min(5).max(20000),
  lesson_id: z.number().int().positive().nullable().optional(),
});

const webhookEventSchema = z.object({
  room_id: z.string().trim().min(1).max(80),
  event_type: z.string().trim().min(1).max(60),
  payload: z.record(z.unknown()).default({}),
});

export const EXPRESS_MUST_KNOW_TOPICS = [
  'Middleware pipelines, centralized error handling, request validation, CORS/rate limiting',
  'Async error propagation, graceful shutdown, streams/uploads, idempotency keys',
  'Event loop non-blocking habits, WebSockets/SSE, structured logging',
];

export function createV1Router(
  config: AppConfig,
  hub: StudySessionHub,
  ingestion: NoteIngestionService,
): Router {
  const router = Router();
  const requireJwt = createAuthJwtMiddleware(config.CODEQUEST_JWT_SECRET);

  const aiProxyLimiter = rateLimit({
    windowMs: 60_000,
    max: 15,
    standardHeaders: true,
    legacyHeaders: false,
    handler: (req, res) => {
      problemDetails(res, req, 429, 'Too Many Requests', 'AI proxy rate limit reached. Try again shortly.', 'rate-limited');
    },
  });

  router.get('/health', (_req, res) => {
    res.json({ status: 'ok', service: 'codequest-realtime-express', version: 'v1' });
  });

  router.get('/topics/must-know', (req, res) => {
    res.json({
      data: { module: 'Module 3: Express (Node.js API & Realtime)', items: EXPRESS_MUST_KNOW_TOPICS },
      meta: { correlation_id: req.correlationId ?? '' },
    });
  });

  // Idempotent study note ingestion pipeline
  router.post(
    '/ingest/notes',
    requireJwt,
    asyncHandler(async (req, res) => {
      const idempotencyKey = req.header('X-Idempotency-Key')?.trim() ?? '';
      if (!idempotencyKey || idempotencyKey.length > 120) {
        throw new HttpError(422, 'Missing Idempotency Key', 'Provide a valid X-Idempotency-Key header.', 'missing-idempotency-key');
      }

      const parsed = ingestNoteSchema.safeParse(req.body);
      if (!parsed.success) {
        throw new HttpError(
          422,
          'Validation Failed',
          'One or more note fields failed validation.',
          'validation',
          parsed.error.flatten().fieldErrors as Record<string, string[]>,
        );
      }

      const record = await ingestion.ingest({
        userId: req.authUser!.id,
        lessonId: parsed.data.lesson_id ?? null,
        idempotencyKey,
        title: parsed.data.title,
        sourceType: parsed.data.source_type,
        contentText: parsed.data.content_text,
      });

      res.status(record.duplicate ? 200 : 201).json({
        data: record,
        meta: { correlation_id: req.correlationId ?? '' },
      });
    }),
  );

  // HMAC-signed webhook receiver broadcasting to SSE study session rooms
  router.post('/webhooks/study-events', (req, res) => {
    if (!config.CODEQUEST_INTERNAL_WEBHOOK_SECRET) {
      problemDetails(res, req, 503, 'Webhook Disabled', 'Internal webhook secret is not configured.', 'webhook-unconfigured');
      return;
    }

    const provided = req.header('X-CodeQuest-Signature') ?? '';
    const rawBody = req.rawBody ?? JSON.stringify(req.body ?? {});
    const expected = 'sha256=' + crypto.createHmac('sha256', config.CODEQUEST_INTERNAL_WEBHOOK_SECRET).update(rawBody).digest('hex');

    const a = Buffer.from(provided);
    const b = Buffer.from(expected);
    if (a.length !== b.length || !crypto.timingSafeEqual(a, b)) {
      problemDetails(res, req, 403, 'Invalid Signature', 'HMAC signature verification failed.', 'invalid-signature');
      return;
    }

    const parsed = webhookEventSchema.safeParse(req.body);
    if (!parsed.success) {
      problemDetails(res, req, 422, 'Validation Failed', 'Invalid webhook payload.', 'validation');
      return;
    }

    hub.publish({
      roomId: parsed.data.room_id,
      eventType: parsed.data.event_type,
      payload: parsed.data.payload,
      correlationId: req.correlationId ?? '',
      occurredAt: new Date().toISOString(),
    });

    res.json({
      data: { accepted: true, room_id: parsed.data.room_id },
      meta: { correlation_id: req.correlationId ?? '' },
    });
  });

  // Server-Sent Events (SSE) realtime study session stream
  router.get('/sessions/:roomId/stream', requireJwt, (req, res) => {
    const roomId = String(req.params.roomId);
    res.setHeader('Content-Type', 'text/event-stream');
    res.setHeader('Cache-Control', 'no-cache');
    res.setHeader('Connection', 'keep-alive');
    res.flushHeaders?.();

    res.write(`event: connected\ndata: ${JSON.stringify({ room_id: roomId, correlation_id: req.correlationId })}\n\n`);

    const unsubscribe = hub.subscribe(roomId, (event) => {
      res.write(`event: ${event.eventType}\ndata: ${JSON.stringify(event)}\n\n`);
    });

    const heartbeat = setInterval(() => {
      res.write(': heartbeat\n\n');
    }, 25_000);

    req.on('close', () => {
      clearInterval(heartbeat);
      unsubscribe();
    });
  });

  // Rate-limited LLM proxy forwarding to Laravel /api/v1/ai/review
  router.post(
    '/ai/proxy',
    requireJwt,
    aiProxyLimiter,
    asyncHandler(async (req, res) => {
      const upstream = await fetch(`${config.LARAVEL_API_URL.replace(/\/$/, '')}/api/v1/ai/review`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          Authorization: req.header('Authorization') ?? '',
          'X-Correlation-Id': req.correlationId ?? '',
        },
        body: JSON.stringify(req.body ?? {}),
      });

      const body = await upstream.json().catch(() => null);
      res.status(upstream.status).json(body ?? { status: upstream.status });
    }),
  );

  return router;
}
