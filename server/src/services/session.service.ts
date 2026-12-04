import type { Session, User } from '../generated/prisma/client';
import { env } from '../config/env';
import { prisma } from '../utils/prisma';
import { generateSessionToken, hashToken } from '../utils/token';

/** Don't write last_used_at on every request; once per interval is enough. */
const TOUCH_INTERVAL_MS = 5 * 60 * 1000;

export interface SessionContext {
  userAgent?: string;
  ipAddress?: string;
}

export type SessionWithUser = Session & { user: User };

export const sessionService = {
  /** Creates a session and returns the raw token (to be put in the cookie). */
  async create(userId: string, ctx: SessionContext = {}): Promise<string> {
    const token = generateSessionToken();
    await prisma.session.create({
      data: {
        tokenHash: hashToken(token),
        userId,
        expiresAt: new Date(Date.now() + env.sessionTtlMs),
        userAgent: ctx.userAgent?.slice(0, 512),
        ipAddress: ctx.ipAddress?.slice(0, 64),
      },
    });
    return token;
  },

  /** Returns the session + user for a raw token, or null if missing/expired. */
  async findValid(token: string): Promise<SessionWithUser | null> {
    const session = await prisma.session.findUnique({
      where: { tokenHash: hashToken(token) },
      include: { user: true },
    });
    if (!session) return null;

    if (session.expiresAt.getTime() <= Date.now()) {
      await prisma.session.delete({ where: { id: session.id } }).catch(() => undefined);
      return null;
    }

    if (Date.now() - session.lastUsedAt.getTime() > TOUCH_INTERVAL_MS) {
      await prisma.session
        .update({ where: { id: session.id }, data: { lastUsedAt: new Date() } })
        .catch(() => undefined);
    }
    return session;
  },

  async revoke(token: string): Promise<void> {
    await prisma.session.deleteMany({ where: { tokenHash: hashToken(token) } });
  },

  async revokeAllForUser(userId: string): Promise<void> {
    await prisma.session.deleteMany({ where: { userId } });
  },

  async purgeExpiredForUser(userId: string): Promise<void> {
    await prisma.session.deleteMany({ where: { userId, expiresAt: { lte: new Date() } } });
  },

  async purgeAllExpired(): Promise<number> {
    const { count } = await prisma.session.deleteMany({
      where: { expiresAt: { lte: new Date() } },
    });
    return count;
  },
};
