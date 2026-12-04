import { computeMealTotals, type SavedMealDTO, type savedMealInputSchema } from '@foodtech/shared';
import type { z } from 'zod';
import type { Prisma } from '../generated/prisma/client';
import { AppError } from '../utils/AppError';
import { prisma } from '../utils/prisma';
import { canOrderIngredient, INGREDIENT_INCLUDE } from '../utils/serializers';
import { cartService } from './cart.service';
import { catalogService } from './catalog.service';

type SavedMealData = z.output<typeof savedMealInputSchema>;

export const MAX_SAVED_MEALS = 50;

const INCLUDE = {
  ingredients: { include: { ingredient: { include: INGREDIENT_INCLUDE } } },
} satisfies Prisma.SavedMealInclude;
type Row = Prisma.SavedMealGetPayload<{ include: typeof INCLUDE }>;

function toDTO(m: Row): SavedMealDTO {
  const ingredients = m.ingredients
    .sort((a, b) => a.ingredient.sortOrder - b.ingredient.sortOrder)
    .map((x) => ({
      ingredientId: x.ingredientId,
      name: x.ingredient.name,
      quantity: x.quantity,
      canOrder: canOrderIngredient(x.ingredient, x.quantity),
    }));
  return {
    id: m.id,
    name: m.name,
    createdAt: m.createdAt.toISOString(),
    ingredients,
    totals: computeMealTotals(m.ingredients.map((x) => ({ ...x.ingredient, quantity: x.quantity }))),
    canOrder: ingredients.length > 0 && ingredients.every((i) => i.canOrder),
  };
}

export const savedMealService = {
  async list(userId: string): Promise<SavedMealDTO[]> {
    const rows = await prisma.savedMeal.findMany({ where: { userId }, include: INCLUDE, orderBy: { updatedAt: 'desc' } });
    return rows.map(toDTO);
  },

  async create(userId: string, data: SavedMealData): Promise<SavedMealDTO> {
    // Saving doesn't require stock, but the recipe must follow the rules.
    const { problems, rows } = await catalogService.evaluateSelection(data.ingredients, { requireOrderable: false });
    if (data.ingredients.some((s) => !rows.has(s.ingredientId))) throw AppError.badRequest('Unknown ingredient');
    if (problems.length) throw AppError.badRequest(problems[0]!, problems.map((message) => ({ field: 'ingredients', message })));
    if ((await prisma.savedMeal.count({ where: { userId } })) >= MAX_SAVED_MEALS) {
      throw AppError.conflict(`You can save up to ${MAX_SAVED_MEALS} meals`);
    }
    const row = await prisma.savedMeal.create({
      data: {
        userId,
        name: data.name,
        ingredients: { create: data.ingredients.map((s) => ({ ingredientId: s.ingredientId, quantity: s.quantity })) },
      },
      include: INCLUDE,
    });
    return toDTO(row);
  },

  async remove(userId: string, id: string) {
    const { count } = await prisma.savedMeal.deleteMany({ where: { id, userId } });
    if (!count) throw AppError.notFound('Saved meal not found');
  },

  async addToCart(userId: string, id: string, quantity = 1) {
    const meal = await prisma.savedMeal.findFirst({ where: { id, userId }, include: INCLUDE });
    if (!meal) throw AppError.notFound('Saved meal not found');
    return cartService.addItem(userId, {
      name: meal.name,
      mealId: null,
      quantity,
      notes: null,
      ingredients: meal.ingredients.map((x) => ({ ingredientId: x.ingredientId, quantity: x.quantity })),
    });
  },
};
