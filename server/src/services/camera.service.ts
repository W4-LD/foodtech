import { CAMERA_ELIGIBLE_STATUSES, type CameraTokenPayload, type CameraViewPayload, type KitchenSessionDTO } from '@foodtech/shared';
import { env } from '../config/env';
import type { KitchenSession } from '../generated/prisma/client';
import { realtime } from '../realtime/emit';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import { generateSessionToken, hashToken } from '../utils/token';

const MAX_ACTIVE_TOKENS_PER_USER = 3;

async function toSessionDTO(s: KitchenSession & { startedBy: { id: string; name: string } | null }): Promise<KitchenSessionDTO> {
  const activeViewers = await prisma.cameraAccessToken.count({
    where: { kitchenSessionId: s.id, revokedAt: null, expiresAt: { gt: new Date() } },
  });
  return {
    id: s.id,
    title: s.title,
    status: s.status,
    startedAt: s.startedAt.toISOString(),
    endedAt: s.endedAt?.toISOString() ?? null,
    startedBy: s.startedBy,
    activeViewers,
  };
}

const STARTED_BY = { startedBy: { select: { id: true, name: true } } } as const;

/**
 * Kitchen camera (Phase 10). Staff start a LIVE session; customers with an
 * order being prepared get a short-lived, single-user access token. Tokens
 * die when they expire, when the session ends, or when the order moves on.
 * The stream itself is mocked for now; WebRTC can replace it later without
 * changing this access model.
 */
export const cameraService = {
  async current(): Promise<KitchenSessionDTO | null> {
    const s = await prisma.kitchenSession.findFirst({ where: { status: 'LIVE' }, include: STARTED_BY, orderBy: { startedAt: 'desc' } });
    return s ? toSessionDTO(s) : null;
  },

  async start(userId: string, title?: string): Promise<KitchenSessionDTO> {
    const existing = await this.current();
    if (existing) return existing;
    const s = await prisma.kitchenSession.create({
      data: { startedById: userId, ...(title ? { title } : {}) },
      include: STARTED_BY,
    });
    realtime.cameraSession({ status: 'LIVE', sessionId: s.id });
    return toSessionDTO(s);
  },

  async end(sessionId: string): Promise<KitchenSessionDTO> {
    const s = await prisma.kitchenSession.findUnique({ where: { id: sessionId } });
    if (!s) throw AppError.notFound('Camera session not found');
    if (s.status === 'ENDED') throw AppError.conflict('This session has already ended');
    const now = new Date();
    const [ended] = await prisma.$transaction([
      prisma.kitchenSession.update({ where: { id: sessionId }, data: { status: 'ENDED', endedAt: now }, include: STARTED_BY }),
      prisma.cameraAccessToken.updateMany({ where: { kitchenSessionId: sessionId, revokedAt: null }, data: { revokedAt: now } }),
    ]);
    realtime.cameraSession({ status: 'ENDED', sessionId });
    return toSessionDTO(ended);
  },

  /** Issues a viewer token for the customer's own order being prepared. */
  async issueToken(userId: string, orderId: string): Promise<CameraTokenPayload> {
    const order = await prisma.order.findUnique({ where: { id: orderId }, select: { userId: true, status: true } });
    if (!order || order.userId !== userId) throw AppError.notFound('Order not found');
    if (!CAMERA_ELIGIBLE_STATUSES.includes(order.status)) {
      throw AppError.conflict('The kitchen camera is available while your order is accepted or being prepared');
    }
    const session = await prisma.kitchenSession.findFirst({ where: { status: 'LIVE' } });
    if (!session) throw AppError.conflict('The kitchen camera is offline right now');

    // Keep only the newest few tokens per user alive.
    const active = await prisma.cameraAccessToken.findMany({
      where: { userId, revokedAt: null, expiresAt: { gt: new Date() } },
      orderBy: { createdAt: 'desc' },
      select: { id: true },
    });
    const surplus = active.slice(MAX_ACTIVE_TOKENS_PER_USER - 1).map((t) => t.id);
    if (surplus.length) {
      await prisma.cameraAccessToken.updateMany({ where: { id: { in: surplus } }, data: { revokedAt: new Date() } });
    }

    const token = generateSessionToken();
    const expiresAt = new Date(Date.now() + env.CAMERA_TOKEN_TTL_MINUTES * 60_000);
    await prisma.cameraAccessToken.create({
      data: { tokenHash: hashToken(token), userId, orderId, kitchenSessionId: session.id, expiresAt },
    });
    return { token, expiresAt: expiresAt.toISOString() };
  },

  /** Validates a viewer token for the signed-in user. */
  async view(userId: string, token: string): Promise<CameraViewPayload> {
    const row = await prisma.cameraAccessToken.findUnique({
      where: { tokenHash: hashToken(token) },
      include: { kitchenSession: true, order: { select: { id: true, orderNumber: true, status: true } } },
    });
    const denied = AppError.forbidden('This camera link is invalid or has expired');
    if (!row || row.userId !== userId) throw denied;
    if (row.revokedAt || row.expiresAt <= new Date()) throw denied;
    if (row.kitchenSession.status !== 'LIVE') throw denied;
    if (row.order && !CAMERA_ELIGIBLE_STATUSES.includes(row.order.status)) {
      await prisma.cameraAccessToken.update({ where: { id: row.id }, data: { revokedAt: new Date() } });
      throw AppError.forbidden('Camera access ended because your order moved on');
    }
    await prisma.cameraAccessToken.update({ where: { id: row.id }, data: { lastUsedAt: new Date() } });
    return {
      session: { id: row.kitchenSession.id, title: row.kitchenSession.title, startedAt: row.kitchenSession.startedAt.toISOString() },
      expiresAt: row.expiresAt.toISOString(),
      order: row.order,
      stream: { kind: 'mock' },
    };
  },

  async purgeExpired() {
    const cutoff = new Date(Date.now() - 24 * 60 * 60 * 1000);
    await prisma.cameraAccessToken.deleteMany({ where: { expiresAt: { lt: cutoff } } });
  },
};
