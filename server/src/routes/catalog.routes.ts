import { Router } from 'express';
import { catalogController } from '../controllers/catalog.controller';

/** Public menu browsing (Phases 2–4). Ordering still requires login. */
export const catalogRouter = Router();

catalogRouter.get('/catalog', catalogController.catalog);
catalogRouter.get('/meals', catalogController.meals);
catalogRouter.get('/meals/:id', catalogController.meal);
catalogRouter.post('/builder/quote', catalogController.quote);
catalogRouter.get('/settings', catalogController.settings);
