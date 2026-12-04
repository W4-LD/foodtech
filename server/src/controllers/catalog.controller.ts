import type { Request, Response } from 'express';
import { quoteSchema } from '@foodtech/shared';
import { catalogService } from '../services/catalog.service';
import { mealService } from '../services/meal.service';
import { settingsService } from '../services/settings.service';
import { idParam } from '../utils/params';
import { sendSuccess } from '../utils/response';

/** Public, read-only menu endpoints (no login needed to browse). */
export const catalogController = {
  async catalog(_req: Request, res: Response) {
    return sendSuccess(res, await catalogService.getCatalog());
  },

  async meals(_req: Request, res: Response) {
    return sendSuccess(res, await mealService.list());
  },

  async meal(req: Request, res: Response) {
    return sendSuccess(res, await mealService.get(idParam(req)));
  },

  /** Server-side price/macro quote for a builder selection. */
  async quote(req: Request, res: Response) {
    const { ingredients } = quoteSchema.parse(req.body ?? {});
    const { totals, problems, unavailable } = await catalogService.evaluateSelection(ingredients);
    return sendSuccess(res, { totals, problems, unavailable });
  },

  async settings(_req: Request, res: Response) {
    const s = await settingsService.get();
    return sendSuccess(res, s);
  },
};
