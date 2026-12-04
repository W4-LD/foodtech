import type { Request, Response } from 'express';
import { z } from 'zod';
import {
  analyticsQuerySchema,
  auditQuerySchema,
  orderListQuerySchema,
  ROLES,
  settingsInputSchema,
  updateUserRoleSchema,
} from '@foodtech/shared';
import { disconnectUser } from '../realtime/socket';
import { analyticsService } from '../services/analytics.service';
import { auditService } from '../services/audit.service';
import { orderService } from '../services/order.service';
import { settingsService } from '../services/settings.service';
import { userService } from '../services/user.service';
import { AppError } from '../utils/AppError';
import { actorOf, idParam } from '../utils/params';
import { sendSuccess } from '../utils/response';

const listUsersQuery = z.object({
  page: z.coerce.number().int().min(1).default(1),
  pageSize: z.coerce.number().int().min(1).max(100).default(20),
  role: z.enum(ROLES).optional(),
});

export const adminController = {
  async listUsers(req: Request, res: Response) {
    const query = listUsersQuery.parse(req.query);
    return sendSuccess(res, await userService.listUsers(query));
  },

  /** Promote / demote users (e.g. make a registered user a CHEF). */
  async updateUserRole(req: Request, res: Response) {
    const id = idParam(req);
    const { role } = updateUserRoleSchema.parse(req.body ?? {});
    if (id === req.auth!.user.id) throw AppError.badRequest('You cannot change your own role');
    const { before, user } = await userService.updateRole(id, role);
    disconnectUser(id); // sockets rejoin with the new role's rooms
    await auditService.log({ ...actorOf(req), action: 'user.role_change', entityType: 'user', entityId: id, metadata: { email: user.email, from: before, to: role } });
    return sendSuccess(res, user);
  },

  async orders(req: Request, res: Response) {
    const q = orderListQuerySchema.parse(req.query);
    return sendSuccess(res, await orderService.listAll(q.page, q.pageSize, q.status));
  },

  async analytics(req: Request, res: Response) {
    const { days } = analyticsQuerySchema.parse(req.query);
    return sendSuccess(res, await analyticsService.overview(days));
  },

  async auditLogs(req: Request, res: Response) {
    return sendSuccess(res, await auditService.list(auditQuerySchema.parse(req.query)));
  },

  async settings(_req: Request, res: Response) {
    return sendSuccess(res, await settingsService.get());
  },

  async updateSettings(req: Request, res: Response) {
    const data = settingsInputSchema.parse(req.body ?? {});
    const before = await settingsService.get();
    const settings = await settingsService.update(data);
    await auditService.log({ ...actorOf(req), action: 'settings.update', entityType: 'restaurant_settings', entityId: '1', metadata: { before, after: settings } });
    return sendSuccess(res, settings);
  },
};
