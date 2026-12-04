import type { NextFunction, Request, Response } from 'express';
import type { ZodType } from 'zod';

/**
 * Validates and normalizes `req.body` with a Zod schema. On failure the
 * ZodError is handled by the central error handler (400 + field errors).
 */
export function validateBody(schema: ZodType) {
  return function validateBodyMiddleware(req: Request, _res: Response, next: NextFunction) {
    req.body = schema.parse(req.body ?? {});
    next();
  };
}
