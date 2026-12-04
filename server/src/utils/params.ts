import type { Request } from 'express';
import { z } from 'zod';
import { AppError } from './AppError';

const uuid = z.uuid();

/** Reads a UUID route param, answering 404 for malformed ids (never 500). */
export function idParam(req: Request, name = 'id'): string {
  const value = req.params[name];
  const parsed = uuid.safeParse(value);
  if (!parsed.success) throw AppError.notFound();
  return parsed.data;
}

/** Context for audit logging. */
export function actorOf(req: Request) {
  return { actorId: req.auth?.user.id ?? null, ipAddress: req.ip ?? null };
}
