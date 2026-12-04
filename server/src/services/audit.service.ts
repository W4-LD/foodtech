import type { AuditLogDTO } from '@foodtech/shared';
import { Prisma } from '../generated/prisma/client';
import { prisma } from '../utils/prisma';

export interface AuditEntry {
  actorId: string | null;
  ipAddress?: string | null;
  action: string;
  entityType: string;
  entityId?: string | null;
  metadata?: Record<string, unknown>;
}

/**
 * Append-only audit trail. Writing an audit entry must never break the
 * request that triggered it, so failures are logged and swallowed.
 */
export const auditService = {
  async log(entry: AuditEntry): Promise<void> {
    try {
      await prisma.auditLog.create({
        data: {
          actorId: entry.actorId,
          ipAddress: entry.ipAddress?.slice(0, 64) ?? null,
          action: entry.action,
          entityType: entry.entityType,
          entityId: entry.entityId ?? null,
          metadata: (entry.metadata as Prisma.InputJsonValue) ?? Prisma.DbNull,
        },
      });
    } catch (err) {
      console.error('[audit] failed to write entry', entry.action, err);
    }
  },

  async list(q: { page: number; pageSize: number; action?: string; entityType?: string }) {
    const where: Prisma.AuditLogWhereInput = {
      ...(q.action ? { action: { startsWith: q.action } } : {}),
      ...(q.entityType ? { entityType: q.entityType } : {}),
    };
    const [total, rows] = await Promise.all([
      prisma.auditLog.count({ where }),
      prisma.auditLog.findMany({
        where,
        orderBy: { createdAt: 'desc' },
        skip: (q.page - 1) * q.pageSize,
        take: q.pageSize,
        include: { actor: { select: { id: true, name: true, email: true, role: true } } },
      }),
    ]);
    const items: AuditLogDTO[] = rows.map((r) => ({
      id: r.id,
      action: r.action,
      entityType: r.entityType,
      entityId: r.entityId,
      metadata: (r.metadata as Record<string, unknown> | null) ?? null,
      ipAddress: r.ipAddress,
      createdAt: r.createdAt.toISOString(),
      actor: r.actor,
    }));
    return { items, total, page: q.page, pageSize: q.pageSize };
  },
};
