import { Router } from 'express';
import { accountController } from '../controllers/account.controller';
import { requireAuth, requireRole } from '../middleware/auth';

/** /api/notifications — every signed-in role. */
export const notificationRouter = Router();
notificationRouter.use(requireAuth());
notificationRouter.get('/', accountController.notifications);
notificationRouter.post('/read-all', accountController.readAllNotifications);
notificationRouter.post('/:id/read', accountController.readNotification);

/** /api/saved-meals — customers. */
export const savedMealRouter = Router();
savedMealRouter.use(requireAuth(), requireRole('CUSTOMER'));
savedMealRouter.get('/', accountController.savedMeals);
savedMealRouter.post('/', accountController.createSavedMeal);
savedMealRouter.delete('/:id', accountController.deleteSavedMeal);
savedMealRouter.post('/:id/add-to-cart', accountController.savedMealToCart);
