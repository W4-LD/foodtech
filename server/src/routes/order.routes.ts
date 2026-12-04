import { Router } from 'express';
import type { Request } from 'express';
import rateLimit from 'express-rate-limit';
import { orderController } from '../controllers/order.controller';
import { requireAuth, requireRole } from '../middleware/auth';

// Keyed by user (these routes are behind requireAuth), so customers sharing
// one IP — an office, a campus — don't throttle each other.
const byUser = (req: Request) => `user:${req.auth!.user.id}`;

const checkoutLimiter = rateLimit({
  windowMs: 60_000,
  keyGenerator: byUser,
  limit: 10,
  standardHeaders: 'draft-8',
  legacyHeaders: false,
  message: { success: false, message: 'Too many orders in a short time. Please wait a minute.' },
});

/** /api/orders — a customer's own orders. */
export const orderRouter = Router();

orderRouter.use(requireAuth(), requireRole('CUSTOMER'));

orderRouter.get('/', orderController.list);
orderRouter.post('/', checkoutLimiter, orderController.checkout);
orderRouter.get('/:id', orderController.get);
orderRouter.post('/:id/cancel', orderController.cancel);
orderRouter.post('/:id/reorder', orderController.reorder);

/** /api/camera — customer access to the kitchen camera (Phase 10). */
export const cameraRouter = Router();

const tokenLimiter = rateLimit({
  windowMs: 60_000,
  keyGenerator: byUser,
  limit: 10,
  standardHeaders: 'draft-8',
  legacyHeaders: false,
  message: { success: false, message: 'Too many camera requests. Please wait a minute.' },
});

cameraRouter.use(requireAuth(), requireRole('CUSTOMER'));
cameraRouter.post('/tokens', tokenLimiter, orderController.cameraToken);
cameraRouter.get('/view', orderController.cameraView);
