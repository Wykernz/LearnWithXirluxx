import 'dotenv/config';
import { z } from 'zod';

const envSchema = z.object({
  PORT: z.coerce.number().int().positive().default(4000),
  NODE_ENV: z.enum(['development', 'test', 'production']).default('development'),
  DATABASE_URL: z.string().default(''),
  LARAVEL_API_URL: z.string().url().default('http://127.0.0.1:8000'),
  CODEQUEST_JWT_SECRET: z.string().default(''),
  CODEQUEST_INTERNAL_WEBHOOK_SECRET: z.string().default(''),
  CORS_ORIGINS: z
    .string()
    .default('http://localhost:3000,http://127.0.0.1:3000,http://localhost:8000'),
});

export type AppConfig = z.infer<typeof envSchema> & {
  corsOriginList: string[];
};

export function loadConfig(overrides: Partial<NodeJS.ProcessEnv> = {}): AppConfig {
  const parsed = envSchema.parse({ ...process.env, ...overrides });
  return {
    ...parsed,
    corsOriginList: parsed.CORS_ORIGINS.split(',')
      .map((s) => s.trim())
      .filter(Boolean),
  };
}
