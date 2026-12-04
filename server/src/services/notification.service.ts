import type { NotificationDTO, NotificationListPayload, NotificationType } from '@foodtech/shared';
import { Prisma, type Notification } from '../generated/prisma/client';
import { realtime } from '../realtime/emit';
import { prisma } from '../utils/prisma';

function toDTO(n: Notification): NotificationDTO {
  return {
    id: n.id,
    type: n.type,
    title: n.title,
    body: n.body,
    data: (n.data as Record<string, unknown> | null) ?? null,
    readAt: n.readAt?.toISOString() ?? null,
    createdAt: n.createdAt.toISOString(),
  };
}

interface NewNotification {
  type: NotificationType;
  title: string;
  body: string;
  data?: Record<string, unknown>;
}

export const notificationService = {
  /** Stores a notification and pushes it live to the user's sockets. */
  async notify(userId: string, n: NewNotification): Promise<void> {
    try {
      const row = await prisma.notification.create({
        data: {
          userId,
          type: n.type,
          title: n.title.slice(0, 120),
          body: n.body.slice(0, 500),
          data: (n.data as Prisma.InputJsonValue) ?? Prisma.DbNull,
        },
      });
      realtime.notification(userId, toDTO(row));
    } catch (err) {
      console.error('[notifications] failed', err);
    }
  },

  /** Notifies every chef and admin (new orders, low stock). */
  async notifyStaff(n: NewNotification): Promise<void> {
    const staff = await prisma.user.findMany({
      where: { role: { in: ['CHEF', 'ADMIN'] } },
      select: { id: true },
    });
    await Promise.all(staff.map((s) => this.notify(s.id, n)));
  },

  async list(userId: string, limit = 30): Promise<NotificationListPayload> {
    const [rows, unreadCount] = await Promise.all([
      prisma.notification.findMany({ where: { userId }, orderBy: { createdAt: 'desc' }, take: limit }),
      prisma.notification.count({ where: { userId, readAt: null } }),
    ]);
    return { items: rows.map(toDTO), unreadCount };
  },

  async markRead(userId: string, id: string): Promise<void> {
    // Scoped by userId: users can only touch their own notifications.
    await prisma.notification.updateMany({ where: { id, userId, readAt: null }, data: { readAt: new Date() } });
  },

  async markAllRead(userId: string): Promise<void> {
    await prisma.notification.updateMany({ where: { userId, readAt: null }, data: { readAt: new Date() } });
  },
};
