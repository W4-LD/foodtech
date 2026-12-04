import type { Request, Response } from 'express';
import { addCartItemSchema, updateCartItemSchema } from '@foodtech/shared';
import { cartService } from '../services/cart.service';
import { idParam } from '../utils/params';
import { sendSuccess } from '../utils/response';

export const cartController = {
  async get(req: Request, res: Response) {
    return sendSuccess(res, await cartService.get(req.auth!.user.id));
  },

  async addItem(req: Request, res: Response) {
    const data = addCartItemSchema.parse(req.body ?? {});
    return sendSuccess(res, await cartService.addItem(req.auth!.user.id, data), 201, 'Added to cart');
  },

  async updateItem(req: Request, res: Response) {
    const data = updateCartItemSchema.parse(req.body ?? {});
    return sendSuccess(res, await cartService.updateItem(req.auth!.user.id, idParam(req), data));
  },

  async removeItem(req: Request, res: Response) {
    return sendSuccess(res, await cartService.removeItem(req.auth!.user.id, idParam(req)));
  },

  async clear(req: Request, res: Response) {
    return sendSuccess(res, await cartService.clear(req.auth!.user.id));
  },
};
