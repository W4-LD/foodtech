import { Router } from 'express';
import { prisma } from '../utils/prisma';
import { sendSuccess } from '../utils/response';
import { notificationRouter, savedMealRouter } from './account.routes';
import { adminRouter } from './admin.routes';
import { authRouter } from './auth.routes';
import { cartRouter } from './cart.routes';
import { catalogRouter } from './catalog.routes';
import { customerRouter } from './customer.routes';
import { kitchenRouter } from './kitchen.routes';
import { cameraRouter, orderRouter } from './order.routes';

export const apiRouter = Router();

apiRouter.get('/health', async (_req, res) => {
  await prisma.$queryRaw`SELECT 1`;
  return sendSuccess(res, { status: 'ok', database: 'ok' });
});

apiRouter.use('/auth', authRouter);
apiRouter.use('/', catalogRouter); // /catalog, /meals, /builder/quote, /settings
apiRouter.use('/customer', customerRouter);
apiRouter.use('/cart', cartRouter);
apiRouter.use('/orders', orderRouter);
apiRouter.use('/camera', cameraRouter);
apiRouter.use('/saved-meals', savedMealRouter);
apiRouter.use('/notifications', notificationRouter);
apiRouter.use('/kitchen', kitchenRouter);
apiRouter.use('/admin', adminRouter);
