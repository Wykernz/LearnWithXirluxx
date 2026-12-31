import cors from 'cors';
import express, { type Express } from 'express';
import { type AppConfig, loadConfig } from './config/env.js';
import { correlationMiddleware } from './middleware/correlation.js';
import { errorHandler, problemDetails } from './middleware/errorHandler.js';
import { createV1Router } from './routes/v1.js';
import { InMemoryNoteRepository, NoteIngestionService } from './services/noteIngestionService.js';
import { StudySessionHub } from './services/studySessionHub.js';

export function createApp(
  overrides: Partial<NodeJS.ProcessEnv> = {},
  deps?: { hub?: StudySessionHub; ingestion?: NoteIngestionService },
): { app: Express; config: AppConfig; hub: StudySessionHub } {
  const config = loadConfig(overrides);
  const hub = deps?.hub ?? new StudySessionHub();
  const ingestion = deps?.ingestion ?? new NoteIngestionService(new InMemoryNoteRepository());

  const app = express();
  app.disable('x-powered-by');
  app.use(correlationMiddleware);
  app.use(
    cors({
      origin: (origin, callback) => {
        if (!origin || config.corsOriginList.includes(origin)) {
          callback(null, true);
        } else {
          callback(null, false);
        }
      },
      credentials: true,
      exposedHeaders: ['X-Correlation-Id'],
    }),
  );

  app.use(
    express.json({
      limit: '256kb',
      verify: (req, _res, buf) => {
        (req as express.Request).rawBody = buf.toString('utf8');
      },
    }),
  );

  app.use('/api/v1', createV1Router(config, hub, ingestion));

  app.use((req, res) => {
    problemDetails(res, req, 404, 'Not Found', `Route ${req.method} ${req.originalUrl} does not exist.`, 'not-found');
  });

  app.use(errorHandler);

  return { app, config, hub };
}
