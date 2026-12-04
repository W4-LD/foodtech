import type { Request, Response } from 'express';
import { savedMealInputSchema } from '@foodtech/shared';
import { z } from 'zod';
import { notificationService } from '../services/notification.service';
import { savedMealService } from '../services/savedMeal.service';
import { idParam } from '../utils/params';
import { sendSuccess } from '../utils/response';

const addToCartSchema = z.object({ quantity: z.coerce.number().int().min(1).max(20).default(1) });

/** Per-user features: notifications (7) and saved meals (8). */
export const accountController = {
  async notifications(req: Request, res: Response) {
    return sendSuccess(res, await notificationService.list(req.auth!.user.id));
  },

  async readNotification(req: Request, res: Response) {
    await notificationService.markRead(req.auth!.user.id, idParam(req));
    return sendSuccess(res, await notificationService.list(req.auth!.user.id));
  },

  async readAllNotifications(req: Request, res: Response) {
    await notificationService.markAllRead(req.auth!.user.id);
    return sendSuccess(res, await notificationService.list(req.auth!.user.id));
  },

  async savedMeals(req: Request, res: Response) {
    return sendSuccess(res, await savedMealService.list(req.auth!.user.id));
  },

  async createSavedMeal(req: Request, res: Response) {
    const data = savedMealInputSchema.parse(req.body ?? {});
    return sendSuccess(res, await savedMealService.create(req.auth!.user.id, data), 201, 'Meal saved');
  },

  async deleteSavedMeal(req: Request, res: Response) {
    await savedMealService.remove(req.auth!.user.id, idParam(req));
    return sendSuccess(res, null, 200, 'Saved meal deleted');
  },

  async savedMealToCart(req: Request, res: Response) {
    const { quantity } = addToCartSchema.parse(req.body ?? {});
    return sendSuccess(res, await savedMealService.addToCart(req.auth!.user.id, idParam(req), quantity), 201, 'Added to cart');
  },
};
