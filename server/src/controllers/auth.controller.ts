import type { Request, Response } from 'express';
import type { AuthUserPayload, LoginData, RegisterData } from '@foodtech/shared';
import { disconnectSession } from '../realtime/socket';
import { auditService } from '../services/audit.service';
import { authService } from '../services/auth.service';
import { sessionService, type SessionContext } from '../services/session.service';
import { AppError } from '../utils/AppError';
import { clearSessionCookie, readSessionCookie, setSessionCookie } from '../utils/cookies';
import { sendSuccess } from '../utils/response';
import { toPublicUser } from '../utils/serializeUser';

function sessionContext(req: Request): SessionContext {
  return { userAgent: req.get('user-agent') ?? undefined, ipAddress: req.ip };
}

/** Drop any session the browser already had, so a new login always gets a fresh token. */
async function revokeExistingSession(req: Request) {
  const existing = readSessionCookie(req);
  if (!existing) return;
  const session = await sessionService.findValid(existing);
  await sessionService.revoke(existing);
  if (session) disconnectSession(session.id);
}

export const authController = {
  async register(req: Request, res: Response) {
    await revokeExistingSession(req);
    const { user, token } = await authService.register(req.body as RegisterData, sessionContext(req));
    setSessionCookie(res, token);
    await auditService.log({ actorId: user.id, ipAddress: req.ip, action: 'auth.register', entityType: 'user', entityId: user.id });
    return sendSuccess<AuthUserPayload>(res, { user: toPublicUser(user) }, 201, 'Account created');
  },

  async login(req: Request, res: Response) {
    await revokeExistingSession(req);
    const data = req.body as LoginData;
    try {
      const { user, token } = await authService.login(data, sessionContext(req));
      setSessionCookie(res, token);
      await auditService.log({ actorId: user.id, ipAddress: req.ip, action: 'auth.login', entityType: 'user', entityId: user.id });
      return sendSuccess<AuthUserPayload>(res, { user: toPublicUser(user) }, 200, 'Logged in');
    } catch (err) {
      if (err instanceof AppError && err.statusCode === 401) {
        await auditService.log({ actorId: null, ipAddress: req.ip, action: 'auth.login_failed', entityType: 'user', metadata: { email: data.email } });
      }
      throw err;
    }
  },

  async logout(req: Request, res: Response) {
    const token = readSessionCookie(req);
    const session = token ? await sessionService.findValid(token) : null;
    await authService.logout(token);
    if (session) {
      disconnectSession(session.id);
      await auditService.log({ actorId: session.userId, ipAddress: req.ip, action: 'auth.logout', entityType: 'user', entityId: session.userId });
    }
    clearSessionCookie(res);
    return sendSuccess(res, null, 200, 'Logged out');
  },

  async me(req: Request, res: Response) {
    return sendSuccess<AuthUserPayload>(res, { user: toPublicUser(req.auth!.user) });
  },
};
