import { Router } from 'express';
import { cartController } from '../controllers/cart.controller';
import { requireAuth, requireRole } from '../middleware/auth';

/** /api/cart — customers (and admins, for testing). */
export const cartRouter = Router();

cartRouter.use(requireAuth(), requireRole('CUSTOMER'));

cartRouter.get('/', cartController.get);
cartRouter.delete('/', cartController.clear);
cartRouter.post('/items', cartController.addItem);
cartRouter.patch('/items/:id', cartController.updateItem);
cartRouter.delete('/items/:id', cartController.removeItem);
