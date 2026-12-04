import type { NextFunction, Request, Response } from 'express';
import { Prisma } from '../generated/prisma/client';
import { ZodError } from 'zod';
import type { ApiFailure } from '@foodtech/shared';
import { AppError } from '../utils/AppError';

function send(res: Response, status: number, body: ApiFailure) {
  return res.status(status).json(body);
}

/**
 * Central error handler. Produces `{ success: false, message, errors? }`
 * and never sends stack traces or internal details to the client.
 */
export function errorHandler(err: unknown, req: Request, res: Response, _next: NextFunction) {
  if (err instanceof AppError) {
    return send(res, err.statusCode, {
      success: false,
      message: err.message,
      ...(err.errors ? { errors: err.errors } : {}),
    });
  }

  if (err instanceof ZodError) {
    return send(res, 400, {
      success: false,
      message: 'Validation failed',
      errors: err.issues.map((i) => ({ field: i.path.join('.') || '_', message: i.message })),
    });
  }

  // Errors raised by express.json() (body-parser)
  const type = (err as { type?: string } | null)?.type;
  if (type === 'entity.parse.failed') {
    return send(res, 400, { success: false, message: 'Malformed JSON body' });
  }
  if (type === 'entity.too.large') {
    return send(res, 413, { success: false, message: 'Request body is too large' });
  }

  if (err instanceof Prisma.PrismaClientKnownRequestError) {
    if (err.code === 'P2002') {
      return send(res, 409, { success: false, message: 'A record with this value already exists' });
    }
    if (err.code === 'P2025') {
      return send(res, 404, { success: false, message: 'Resource not found' });
    }
    if (err.code === 'P2003') {
      return send(res, 409, { success: false, message: 'This record is still referenced by other data' });
    }
  }

  // Unknown error: log full details server-side only.
  console.error(`[error] ${req.method} ${req.originalUrl}`, err);
  return send(res, 500, { success: false, message: 'Internal server error' });
}

export function notFoundHandler(_req: Request, res: Response) {
  return send(res, 404, { success: false, message: 'Endpoint not found' });
}
