import type { Response } from 'express';
import type { ApiSuccess } from '@foodtech/shared';

export function sendSuccess<T>(res: Response, data: T, status = 200, message?: string) {
  const body: ApiSuccess<T> = { success: true, data, ...(message ? { message } : {}) };
  return res.status(status).json(body);
}
