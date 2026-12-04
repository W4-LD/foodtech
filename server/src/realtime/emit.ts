import type { NotificationDTO, OrderDTO } from '@foodtech/shared';
import { getIO, rooms } from './socket';

/** Thin, typed wrappers so services never touch Socket.IO directly. */
export const realtime = {
  orderCreated(order: OrderDTO) {
    getIO()?.to(rooms.kitchen).to(rooms.user(order.customer.id)).emit('order:created', order);
  },

  orderUpdated(order: OrderDTO) {
    getIO()?.to(rooms.kitchen).to(rooms.user(order.customer.id)).emit('order:updated', order);
  },

  notification(userId: string, n: NotificationDTO) {
    getIO()?.to(rooms.user(userId)).emit('notification:new', n);
  },

  inventory(change: { ingredientId: string; canOrder: boolean; stock: number | null }) {
    getIO()?.emit('inventory:updated', change);
  },

  cameraSession(s: { status: 'LIVE' | 'ENDED'; sessionId: string }) {
    getIO()?.emit('camera:session', s);
  },
};
