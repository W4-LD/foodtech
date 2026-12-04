import { Router } from 'express';
import { adminCatalogController as catalog } from '../controllers/adminCatalog.controller';
import { adminController } from '../controllers/admin.controller';
import { dashboardController } from '../controllers/dashboard.controller';
import { requireAuth, requireRole } from '../middleware/auth';

/** /api/admin — admins only. Customers and chefs get 403. */
export const adminRouter = Router();

adminRouter.use(requireAuth(), requireRole('ADMIN'));

adminRouter.get('/dashboard', dashboardController.admin);
adminRouter.get('/users', adminController.listUsers);
adminRouter.patch('/users/:id/role', adminController.updateUserRole);

// Phase 2 — ingredients & categories
adminRouter.get('/catalog', catalog.catalog);
adminRouter.post('/categories', catalog.createCategory);
adminRouter.put('/categories/:id', catalog.updateCategory);
adminRouter.delete('/categories/:id', catalog.deleteCategory);
adminRouter.post('/ingredients', catalog.createIngredient);
adminRouter.put('/ingredients/:id', catalog.updateIngredient);
adminRouter.delete('/ingredients/:id', catalog.deleteIngredient);

// Phase 3 — meals
adminRouter.get('/meals', catalog.meals);
adminRouter.post('/meals', catalog.createMeal);
adminRouter.put('/meals/:id', catalog.updateMeal);
adminRouter.delete('/meals/:id', catalog.deleteMeal);

// Phase 5 / 11 — orders, settings, analytics, audit
adminRouter.get('/orders', adminController.orders);
adminRouter.get('/settings', adminController.settings);
adminRouter.put('/settings', adminController.updateSettings);
adminRouter.get('/analytics', adminController.analytics);
adminRouter.get('/audit-logs', adminController.auditLogs);
