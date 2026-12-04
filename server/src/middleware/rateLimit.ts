import type { Request } from 'express';
import rateLimit, { ipKeyGenerator } from 'express-rate-limit';
import type { ApiFailure } from '@foodtech/shared';
import { env } from '../config/env';
import { readSessionCookie } from '../utils/cookies';
import { hashToken } from '../utils/token';

const FIFTEEN_MIN = 15 * 60 * 1000;

function limitMessage(message: string): ApiFailure {
  return { success: false, message };
}

/**
 * Signed-in requests are counted per session (the cookie is signed, so it
 * can't be forged to get a fresh bucket); anonymous ones per IP. This keeps
 * many customers behind one NAT (office, campus) from throttling each other.
 */
function sessionOrIpKey(req: Request): string {
  const token = readSessionCookie(req);
  return token ? `s:${hashToken(token).slice(0, 32)}` : `ip:${ipKeyGenerator(req.ip ?? '')}`;
}

/** Whole API: generous ceiling to blunt scraping / abuse. */
export const apiLimiter = rateLimit({
  windowMs: FIFTEEN_MIN,
  limit: env.API_RATE_LIMIT_MAX,
  keyGenerator: sessionOrIpKey,
  standardHeaders: 'draft-8',
  legacyHeaders: false,
  message: limitMessage('Too many requests. Please slow down.'),
});

/** Login: only failed attempts count, to slow down password guessing. */
export const loginLimiter = rateLimit({
  windowMs: FIFTEEN_MIN,
  limit: env.AUTH_RATE_LIMIT_MAX,
  skipSuccessfulRequests: true,
  standardHeaders: 'draft-8',
  legacyHeaders: false,
  message: limitMessage('Too many login attempts. Please try again in a few minutes.'),
});

/** Registration: every attempt counts, to slow down mass account creation. */
export const registerLimiter = rateLimit({
  windowMs: FIFTEEN_MIN,
  limit: env.AUTH_RATE_LIMIT_MAX,
  standardHeaders: 'draft-8',
  legacyHeaders: false,
  message: limitMessage('Too many registration attempts. Please try again later.'),
});
