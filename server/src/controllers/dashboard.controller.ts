import type { Request, Response } from 'express';
import type {
  AdminDashboardPayload,
  CustomerDashboardPayload,
  KitchenDashboardPayload,
} from '@foodtech/shared';
import { userService } from '../services/user.service';
import { sendSuccess } from '../utils/response';
import { toPublicUser } from '../utils/serializeUser';

/**
 * Dashboard endpoints. Each one sits behind requireRole() in its router, so
 * the frontend dashboards only get data when the backend allows it.
 */
export const dashboardController = {
  async customer(req: Request, res: Response) {
    const user = req.auth!.user;
    return sendSuccess<CustomerDashboardPayload>(res, {
      user: toPublicUser(user),
      memberSince: user.createdAt.toISOString(),
      ...(await userService.getCustomerOverview(user.id)),
    });
  },

  async kitchen(req: Request, res: Response) {
    return sendSuccess<KitchenDashboardPayload>(res, {
      user: toPublicUser(req.auth!.user),
      serverTime: new Date().toISOString(),
    });
  },

  async admin(req: Request, res: Response) {
    const overview = await userService.getAdminOverview();
    return sendSuccess<AdminDashboardPayload>(res, {
      user: toPublicUser(req.auth!.user),
      ...overview,
    });
  },
};
