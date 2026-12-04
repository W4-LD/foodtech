import type { CookieOptions, Request, Response } from 'express';
import { env } from '../config/env';

/**
 * In production the `__Host-` prefix makes browsers enforce Secure, Path=/
 * and no Domain attribute, so the cookie can't be set by a subdomain.
 */
export const SESSION_COOKIE_NAME = env.isProduction ? '__Host-ft_session' : 'ft_session';

function baseOptions(): CookieOptions {
  return {
    httpOnly: true, // not readable from JavaScript
    secure: env.isProduction, // HTTPS only in production
    sameSite: 'lax', // not sent on cross-site POSTs (CSRF mitigation)
    path: '/',
    signed: true, // tamper-evident (signed with SESSION_SECRET)
  };
}

export function setSessionCookie(res: Response, token: string) {
  res.cookie(SESSION_COOKIE_NAME, token, { ...baseOptions(), maxAge: env.sessionTtlMs });
}

export function clearSessionCookie(res: Response) {
  // Same attributes as when set (so the browser matches it), minus `signed`,
  // which would otherwise sign the empty value.
  const { signed: _signed, ...options } = baseOptions();
  res.clearCookie(SESSION_COOKIE_NAME, options);
}

export function readSessionCookie(req: Request): string | null {
  const value = req.signedCookies?.[SESSION_COOKIE_NAME];
  return typeof value === 'string' && value.length > 0 ? value : null;
}
