import type { Request, Response } from 'express';
import { categoryInputSchema, ingredientInputSchema, mealInputSchema } from '@foodtech/shared';
import { auditService } from '../services/audit.service';
import { catalogService } from '../services/catalog.service';
import { inventoryService } from '../services/inventory.service';
import { mealService } from '../services/meal.service';
import { actorOf, idParam } from '../utils/params';
import { sendSuccess } from '../utils/response';

/** Admin management of categories, ingredients (Phase 2) and meals (Phase 3). */
export const adminCatalogController = {
  async catalog(_req: Request, res: Response) {
    return sendSuccess(res, await catalogService.getCatalog({ includeInactive: true }));
  },

  // Categories
  async createCategory(req: Request, res: Response) {
    const data = categoryInputSchema.parse(req.body ?? {});
    const category = await catalogService.createCategory(data);
    await auditService.log({ ...actorOf(req), action: 'category.create', entityType: 'ingredient_category', entityId: category.id, metadata: { name: category.name } });
    return sendSuccess(res, category, 201);
  },

  async updateCategory(req: Request, res: Response) {
    const id = idParam(req);
    const data = categoryInputSchema.parse(req.body ?? {});
    const category = await catalogService.updateCategory(id, data);
    await auditService.log({ ...actorOf(req), action: 'category.update', entityType: 'ingredient_category', entityId: id, metadata: { ...data } });
    return sendSuccess(res, category);
  },

  async deleteCategory(req: Request, res: Response) {
    const id = idParam(req);
    await catalogService.deleteCategory(id);
    await auditService.log({ ...actorOf(req), action: 'category.delete', entityType: 'ingredient_category', entityId: id });
    return sendSuccess(res, null, 200, 'Category deleted');
  },

  // Ingredients
  async createIngredient(req: Request, res: Response) {
    const data = ingredientInputSchema.parse(req.body ?? {});
    const ingredient = await catalogService.createIngredient(data);
    await auditService.log({ ...actorOf(req), action: 'ingredient.create', entityType: 'ingredient', entityId: ingredient.id, metadata: { name: ingredient.name, priceCents: ingredient.priceCents } });
    return sendSuccess(res, ingredient, 201);
  },

  async updateIngredient(req: Request, res: Response) {
    const id = idParam(req);
    const data = ingredientInputSchema.parse(req.body ?? {});
    const before = await catalogService.getIngredient(id);
    const ingredient = await catalogService.updateIngredient(id, data);
    await auditService.log({
      ...actorOf(req),
      action: 'ingredient.update',
      entityType: 'ingredient',
      entityId: id,
      metadata: { name: ingredient.name, priceCents: { from: before.priceCents, to: ingredient.priceCents } },
    });
    await inventoryService.broadcast([id]);
    return sendSuccess(res, ingredient);
  },

  async deleteIngredient(req: Request, res: Response) {
    const id = idParam(req);
    const removed = await catalogService.deleteIngredient(id);
    await auditService.log({ ...actorOf(req), action: 'ingredient.delete', entityType: 'ingredient', entityId: id, metadata: { name: removed.name } });
    return sendSuccess(res, null, 200, 'Ingredient deleted');
  },

  // Meals
  async meals(_req: Request, res: Response) {
    return sendSuccess(res, await mealService.list({ includeInactive: true }));
  },

  async createMeal(req: Request, res: Response) {
    const data = mealInputSchema.parse(req.body ?? {});
    const meal = await mealService.create(data);
    await auditService.log({ ...actorOf(req), action: 'meal.create', entityType: 'meal', entityId: meal.id, metadata: { name: meal.name } });
    return sendSuccess(res, meal, 201);
  },

  async updateMeal(req: Request, res: Response) {
    const id = idParam(req);
    const data = mealInputSchema.parse(req.body ?? {});
    const meal = await mealService.update(id, data);
    await auditService.log({ ...actorOf(req), action: 'meal.update', entityType: 'meal', entityId: id, metadata: { name: meal.name } });
    return sendSuccess(res, meal);
  },

  async deleteMeal(req: Request, res: Response) {
    const id = idParam(req);
    const removed = await mealService.remove(id);
    await auditService.log({ ...actorOf(req), action: 'meal.delete', entityType: 'meal', entityId: id, metadata: { name: removed.name } });
    return sendSuccess(res, null, 200, 'Meal deleted');
  },
};
