import { Router } from 'express';
import { dashboardController } from '../controllers/dashboard.controller';
import { requireAuth, requireRole } from '../middleware/auth';

/** /api/customer — customers (and admins). */
export const customerRouter = Router();

customerRouter.use(requireAuth(), requireRole('CUSTOMER'));

customerRouter.get('/dashboard', dashboardController.customer);
