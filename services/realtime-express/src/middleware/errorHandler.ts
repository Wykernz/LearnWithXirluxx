import type { NextFunction, Request, Response } from 'express';

export class HttpError extends Error {
  constructor(
    public status: number,
    public title: string,
    message: string,
    public typeSlug = 'error',
    public errors?: Record<string, string[]>,
  ) {
    super(message);
  }
}

export function problemDetails(
  res: Response,
  req: Request,
  status: number,
  title: string,
  detail: string,
  typeSlug = 'error',
  errors?: Record<string, string[]>,
): void {
  res
    .status(status)
    .type('application/problem+json')
    .json({
      type: `https://codequest.local/errors/${typeSlug}`,
      title,
      status,
      detail,
      correlation_id: req.correlationId ?? '',
      ...(errors ? { errors } : {}),
    });
}

export function asyncHandler(
  fn: (req: Request, res: Response, next: NextFunction) => Promise<void>,
) {
  return (req: Request, res: Response, next: NextFunction): void => {
    Promise.resolve(fn(req, res, next)).catch(next);
  };
}

export function errorHandler(err: unknown, req: Request, res: Response, _next: NextFunction): void {
  if (err instanceof HttpError) {
    problemDetails(res, req, err.status, err.title, err.message, err.typeSlug, err.errors);
    return;
  }

  const message = process.env.NODE_ENV === 'production' ? 'Unexpected internal server error.' : String(err);
  problemDetails(res, req, 500, 'Internal Server Error', message, 'internal-error');
}
