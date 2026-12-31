import crypto from 'node:crypto';
import request from 'supertest';
import { describe, expect, it } from 'vitest';
import { createApp } from '../src/app.js';

const JWT_SECRET = 'test-jwt-secret-key-for-express';
const WEBHOOK_SECRET = 'test-webhook-secret-for-express';

function signJwt(sub = '42', role = 'learner'): string {
  const b64 = (obj: object) => Buffer.from(JSON.stringify(obj)).toString('base64url');
  const header = b64({ alg: 'HS256', typ: 'JWT' });
  const now = Math.floor(Date.now() / 1000);
  const payload = b64({
    iss: 'codequest-laravel',
    aud: 'codequest-services',
    sub,
    role,
    tz: 'UTC',
    iat: now,
    exp: now + 3600,
  });
  const sig = crypto.createHmac('sha256', JWT_SECRET).update(`${header}.${payload}`).digest('base64url');
  return `${header}.${payload}.${sig}`;
}

describe('CodeQuest Realtime Express Service', () => {
  const { app } = createApp({
    NODE_ENV: 'test',
    CODEQUEST_JWT_SECRET: JWT_SECRET,
    CODEQUEST_INTERNAL_WEBHOOK_SECRET: WEBHOOK_SECRET,
  });

  it('echoes X-Correlation-Id on health and serves must-know topics', async () => {
    const res = await request(app)
      .get('/api/v1/health')
      .set('X-Correlation-Id', 'corr-express-1');

    expect(res.status).toBe(200);
    expect(res.headers['x-correlation-id']).toBe('corr-express-1');
    expect(res.body.service).toBe('codequest-realtime-express');

    const topics = await request(app).get('/api/v1/topics/must-know');
    expect(topics.status).toBe(200);
    expect(topics.body.data.items.length).toBeGreaterThanOrEqual(3);
  });

  it('rejects unauthenticated requests with RFC 9457 ProblemDetails 401', async () => {
    const res = await request(app).post('/api/v1/ingest/notes').send({ title: 'Hi' });
    expect(res.status).toBe(401);
    expect(res.headers['content-type']).toContain('application/problem+json');
    expect(res.body.status).toBe(401);
  });

  it('validates note payloads and prevents duplicate ingestion via X-Idempotency-Key', async () => {
    const token = signJwt();

    const invalid = await request(app)
      .post('/api/v1/ingest/notes')
      .set('Authorization', `Bearer ${token}`)
      .set('X-Idempotency-Key', 'note:bad:1')
      .send({ title: 'A', content_text: 'x' });

    expect(invalid.status).toBe(422);
    expect(invalid.headers['content-type']).toContain('application/problem+json');

    const payload = {
      title: 'Event Loop Notes',
      source_type: 'markdown',
      content_text: 'Keep the Node.js event loop non-blocking by using async I/O.',
    };

    const first = await request(app)
      .post('/api/v1/ingest/notes')
      .set('Authorization', `Bearer ${token}`)
      .set('X-Idempotency-Key', 'note:event-loop:1')
      .send(payload);

    expect(first.status).toBe(201);
    expect(first.body.data.duplicate).toBe(false);
    expect(first.body.data.word_count).toBeGreaterThan(5);

    const replay = await request(app)
      .post('/api/v1/ingest/notes')
      .set('Authorization', `Bearer ${token}`)
      .set('X-Idempotency-Key', 'note:event-loop:1')
      .send(payload);

    expect(replay.status).toBe(200);
    expect(replay.body.data.duplicate).toBe(true);
    expect(replay.body.data.id).toBe(first.body.data.id);
  });

  it('verifies HMAC signature on study-events webhook', async () => {
    const raw = JSON.stringify({ room_id: 'swe-1', event_type: 'note.added', payload: { title: 'Big O' } });

    const bad = await request(app)
      .post('/api/v1/webhooks/study-events')
      .set('Content-Type', 'application/json')
      .set('X-CodeQuest-Signature', 'sha256=invalid')
      .send(raw);

    expect(bad.status).toBe(403);

    const sig = 'sha256=' + crypto.createHmac('sha256', WEBHOOK_SECRET).update(raw).digest('hex');
    const good = await request(app)
      .post('/api/v1/webhooks/study-events')
      .set('Content-Type', 'application/json')
      .set('X-CodeQuest-Signature', sig)
      .send(raw);

    expect(good.status).toBe(200);
    expect(good.body.data.accepted).toBe(true);
  });
});
