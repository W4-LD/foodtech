import { Router } from 'express';
import { dashboardController } from '../controllers/dashboard.controller';
import { kitchenController } from '../controllers/kitchen.controller';
import { requireAuth, requireRole } from '../middleware/auth';

/** /api/kitchen — chefs (and admins). Customers get 403. */
export const kitchenRouter = Router();

kitchenRouter.use(requireAuth(), requireRole('CHEF'));

kitchenRouter.get('/dashboard', dashboardController.kitchen);

// Phase 6 — order board
kitchenRouter.get('/orders', kitchenController.board);
kitchenRouter.get('/orders/:id', kitchenController.order);
kitchenRouter.patch('/orders/:id/status', kitchenController.updateStatus);

// Phase 9 — inventory
kitchenRouter.get('/inventory', kitchenController.inventory);
kitchenRouter.patch('/inventory/:ingredientId', kitchenController.updateInventory);

// Phase 10 — camera sessions
kitchenRouter.get('/camera/session', kitchenController.cameraCurrent);
kitchenRouter.post('/camera/sessions', kitchenController.cameraStart);
kitchenRouter.post('/camera/sessions/:id/end', kitchenController.cameraEnd);
