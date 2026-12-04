import type { NextFunction, Request, Response } from 'express';
import { roleHasAccess, type Role } from '@foodtech/shared';
import { sessionService } from '../services/session.service';
import { AppError } from '../utils/AppError';
import { clearSessionCookie, readSessionCookie } from '../utils/cookies';

/**
 * Verifies the session cookie against the sessions table and attaches the
 * user to `req.auth`. Responds 401 when there is no valid session.
 *
 *   router.get('/me', requireAuth(), handler)
 */
export function requireAuth() {
  return async function requireAuthMiddleware(req: Request, res: Response, next: NextFunction) {
    const token = readSessionCookie(req);
    if (!token) throw AppError.unauthorized();

    const session = await sessionService.findValid(token);
    if (!session) {
      clearSessionCookie(res);
      throw AppError.unauthorized('Your session has expired. Please log in again.');
    }

    req.auth = { user: session.user, sessionId: session.id };
    next();
  };
}

/**
 * Restricts a route to the given roles. ADMIN is always allowed.
 * Must be used after requireAuth().
 *
 *   router.get('/kitchen', requireAuth(), requireRole('CHEF'), handler)
 *   router.get('/staff',   requireAuth(), requireRole('CHEF', 'CUSTOMER'), handler)
 */
export function requireRole(...allowed: Role[]) {
  return function requireRoleMiddleware(req: Request, _res: Response, next: NextFunction) {
    if (!req.auth) throw AppError.unauthorized();
    if (!roleHasAccess(req.auth.user.role, allowed)) {
      throw AppError.forbidden();
    }
    next();
  };
}
